<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Dados\RepositorioAssinaturas;
use DomainException;
use InvalidArgumentException;
use Nucleo\Modulos\Ia\FerramentaIa;
use Throwable;

/**
 * Serviço de Negócio para Gestão de Contratos, Assinaturas Recorrentes e Emissão PIX.
 *
 * Contém a lógica de domínio, cálculo de faturamento recorrente, geração determinística
 * de código "PIX Copia e Cola" (EMVCo BACEN) em O(1) e anotações #[FerramentaIa] para IA/MCP.
 */
class ServicoAssinaturasRecorrentes
{
    private RepositorioAssinaturas $repositorio;

    public function __construct(?RepositorioAssinaturas $repositorio = null)
    {
        $this->repositorio = $repositorio ?? new RepositorioAssinaturas();
    }

    /**
     * Gera o código estrito "PIX Copia e Cola" no padrão EMVCo do Banco Central do Brasil.
     */
    public function gerarPixCopiaECola(
        string $chavePix,
        string $nomeBeneficiario,
        string $cidadeBeneficiario,
        float $valor,
        string $identificador = 'NE4X'
    ): string {
        $chavePix = trim($chavePix);
        $nomeBeneficiario = mb_strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $nomeBeneficiario) ?: $nomeBeneficiario));
        $nomeBeneficiario = substr(trim($nomeBeneficiario), 0, 25);
        if ($nomeBeneficiario === '') {
            $nomeBeneficiario = 'NE4X SAAS';
        }

        $cidadeBeneficiario = mb_strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $cidadeBeneficiario) ?: $cidadeBeneficiario));
        $cidadeBeneficiario = substr(trim($cidadeBeneficiario), 0, 15);
        if ($cidadeBeneficiario === '') {
            $cidadeBeneficiario = 'SAO PAULO';
        }

        $valorFormatado = number_format($valor, 2, '.', '');
        $identificador = preg_replace('/[^A-Za-z0-9]/', '', $identificador);
        if ($identificador === '') {
            $identificador = 'NE4X';
        }

        // Sub-campos da conta do comerciante (ID 26)
        $guiPix = $this->formatarEmvco('00', 'BR.GOV.BCB.PIX');
        $chaveEmvco = $this->formatarEmvco('01', $chavePix);
        $campoContaComerciante = $this->formatarEmvco('26', $guiPix . $chaveEmvco);

        // Sub-campos de dados adicionais (ID 62)
        $campoTxid = $this->formatarEmvco('05', $identificador);
        $campoAdicional = $this->formatarEmvco('62', $campoTxid);

        $payloadSemCrc = 
            $this->formatarEmvco('00', '01') . // Versão do Payload
            $campoContaComerciante .           // Conta do Comerciante (PIX)
            $this->formatarEmvco('52', '0000') . // Categoria do Comerciante
            $this->formatarEmvco('53', '986') .  // Moeda Real (986 = BRL)
            $this->formatarEmvco('54', $valorFormatado) . // Valor
            $this->formatarEmvco('58', 'BR') .   // País
            $this->formatarEmvco('59', $nomeBeneficiario) . // Nome do Beneficiário
            $this->formatarEmvco('60', $cidadeBeneficiario) . // Cidade
            $campoAdicional .                  // Dados adicionais (TXID)
            '6304';                            // Início do CRC16

        $crcCalculado = $this->calcularCrc16Ccitt($payloadSemCrc);
        return $payloadSemCrc . $crcCalculado;
    }

    /**
     * Formata um par TLV (Tag-Length-Value) para a especificação EMVCo.
     */
    private function formatarEmvco(string $tag, string $valor): string
    {
        $comprimento = str_pad((string)strlen($valor), 2, '0', STR_PAD_LEFT);
        return $tag . $comprimento . $valor;
    }

    /**
     * Calcula o CRC16-CCITT (polinômio 0x1021, valor inicial 0xFFFF) exigido pelo BACEN.
     */
    private function calcularCrc16Ccitt(string $dados): string
    {
        $crc = 0xFFFF;
        $tamanho = strlen($dados);

        for ($i = 0; $i < $tamanho; $i++) {
            $crc ^= (ord($dados[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Emite a cobrança PIX para uma assinatura ativa e atualiza o registro.
     */
    public function emitirCobrancaPix(int $idAssinatura, int $idTenant, ?string $chavePix = null): array
    {
        $assinatura = $this->repositorio->obterPorId($idAssinatura, $idTenant);
        if ($assinatura === null) {
            throw new DomainException("Assinatura #{$idAssinatura} não encontrada.");
        }

        if ($assinatura['situacao'] !== 'ativa') {
            throw new DomainException("Apenas assinaturas com situação 'ativa' podem receber cobrança PIX.");
        }

        $chaveFinal = $chavePix !== null && trim($chavePix) !== '' 
            ? trim($chavePix) 
            : ($assinatura['chave_pix'] ?: 'financeiro@acme.com');

        $nomeCliente = $assinatura['nome_cliente'] ?: 'CLIENTE NE4X';
        $valor = (float)$assinatura['valor_mensal'];
        $identificador = 'ASSIN' . str_pad((string)$assinatura['id'], 5, '0', STR_PAD_LEFT);

        $payloadPix = $this->gerarPixCopiaECola(
            $chaveFinal,
            $nomeCliente,
            'SAO PAULO',
            $valor,
            $identificador
        );

        $this->repositorio->atualizarDadosPix($idAssinatura, $chaveFinal, $payloadPix, $idTenant);

        RegistradorHistoricoSistema::registrarEvento('ASSINATURAS', 'INFO', "Cobrança PIX emitida para Assinatura #{$idAssinatura}", [
            'id_tenant' => $idTenant,
            'valor' => $valor,
            'chave_pix' => $chaveFinal,
        ]);

        return [
            'sucesso' => true,
            'id_assinatura' => $idAssinatura,
            'titulo_plano' => $assinatura['titulo_plano'],
            'cliente' => $nomeCliente,
            'valor_mensal' => $valor,
            'dia_vencimento' => $assinatura['dia_vencimento'],
            'chave_pix' => $chaveFinal,
            'pix_copia_e_cola' => $payloadPix,
        ];
    }

    // =========================================================================
    // FERRAMENTAS PARA AGENTES DE IA (MODEL CONTEXT PROTOCOL / TOOL CALLING)
    // =========================================================================

    /**
     * Consulta detalhes e situação contratual de uma assinatura recorrente.
     */
    #[FerramentaIa(
        nome: 'crm_consultar_assinatura',
        descricao: 'Consulta os detalhes, valor mensal, dia de vencimento, cliente e situação de um contrato de assinatura recorrente no CRM.',
        modulo: 'crm',
        descricoesParametros: [
            'idAssinatura' => 'Identificador numérico único da assinatura a consultar'
        ],
        somenteLeitura: true
    )]
    public function consultarAssinatura(int $tenantId, int $idAssinatura): array
    {
        $assinatura = $this->repositorio->obterPorId($idAssinatura, $tenantId);
        if ($assinatura === null) {
            return [
                'sucesso' => false,
                'mensagem' => "Assinatura #{$idAssinatura} não encontrada ou excluída para o locatário #{$tenantId}.",
            ];
        }

        return [
            'sucesso' => true,
            'id' => $assinatura['id'],
            'id_cliente' => $assinatura['id_cliente'],
            'nome_cliente' => $assinatura['nome_cliente'],
            'email_cliente' => $assinatura['email_cliente'],
            'titulo_plano' => $assinatura['titulo_plano'],
            'valor_mensal' => (float)$assinatura['valor_mensal'],
            'dia_vencimento' => (int)$assinatura['dia_vencimento'],
            'situacao' => $assinatura['situacao'],
            'chave_pix' => $assinatura['chave_pix'],
            'tem_codigo_pix' => !empty($assinatura['codigo_fatura_pix']),
        ];
    }

    /**
     * Emite a cobrança PIX automática para uma assinatura do cliente no CRM.
     */
    #[FerramentaIa(
        nome: 'crm_gerar_cobranca_pix_assinatura',
        descricao: 'Emite o código PIX Copia-e-Cola padrão BACEN para uma assinatura ativa no CRM e persiste o código da fatura.',
        modulo: 'crm',
        descricoesParametros: [
            'idAssinatura' => 'Identificador numérico da assinatura ativa',
            'chavePix' => 'Chave PIX do recebedor (opcional, usa a chave cadastrada na assinatura se omitida)'
        ],
        somenteLeitura: false
    )]
    public function gerarCobrancaPixIa(int $tenantId, int $idAssinatura, ?string $chavePix = null): array
    {
        try {
            return $this->emitirCobrancaPix($idAssinatura, $tenantId, $chavePix);
        } catch (Throwable $e) {
            return [
                'sucesso' => false,
                'mensagem' => $e->getMessage(),
            ];
        }
    }
}

