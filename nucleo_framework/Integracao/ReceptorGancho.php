<?php

declare(strict_types=1);

namespace Nucleo\Integracao;

use Nucleo\Http\Requisicao;
use Nucleo\Comum\ExcecaoSeguranca;

/**
 * Receptor de Webhooks de CMS com Proteção Criptográfica HMAC SHA-256.
 * 
 * Utiliza hash_equals() nativo para comparação em tempo constante,
 * neutralizando ataques de temporização (Timing Attacks).
 */
class ReceptorGancho
{
    private string $chaveSecreta;
    private string $nomeCabecalho;

    public function __construct(?string $chaveSecreta = null, string $nomeCabecalho = 'x-assinatura-webhook')
    {
        if ($chaveSecreta !== null) {
            $this->chaveSecreta = $chaveSecreta;
        } else {
            $caminhoConfig = CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'cms.php';
            $config = is_file($caminhoConfig) ? require $caminhoConfig : [];
            $this->chaveSecreta = (string)($config['chave_secreta_webhook'] ?? 'chave_padrao_ne4x');
        }

        $this->nomeCabecalho = strtolower($nomeCabecalho);
    }

    /**
     * Valida e processa um webhook recebido via requisição HTTP.
     * 
     * @throws ExcecaoSeguranca Se a assinatura for inválida, ausente ou violada
     */
    public function processar(Requisicao $requisicao): array
    {
        $assinaturaRecebida = $requisicao->obterCabecalho($this->nomeCabecalho);
        
        // Suporte alternativo ao formato padrão do GitHub/WordPress (sha256=...)
        if ($assinaturaRecebida === null) {
            $assinaturaRecebida = $requisicao->obterCabecalho('x-hub-signature-256');
            if ($assinaturaRecebida !== null && str_starts_with($assinaturaRecebida, 'sha256=')) {
                $assinaturaRecebida = substr($assinaturaRecebida, 7);
            }
        }

        if ($assinaturaRecebida === null || trim($assinaturaRecebida) === '') {
            throw new ExcecaoSeguranca("Cabeçalho de assinatura do webhook [{$this->nomeCabecalho}] ausente.", 403);
        }

        $corpoBruto = $requisicao->corpoBruto;
        if (!$this->verificarAssinatura($corpoBruto, $assinaturaRecebida)) {
            throw new ExcecaoSeguranca("Assinatura HMAC SHA-256 inválida: payload adulterado ou chave secreta incorreta.", 403);
        }

        $payload = $requisicao->obterJson();

        return [
            'valido' => true,
            'origem' => $payload['origem'] ?? 'cms_externo',
            'evento' => $payload['evento'] ?? 'evento_generico',
            'dados' => $payload['dados'] ?? $payload,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Compara a assinatura calculada com a recebida usando hash_equals em tempo constante.
     */
    public function verificarAssinatura(string $payloadBruto, string $assinaturaRecebida): bool
    {
        $assinaturaCalculada = hash_hmac('sha256', $payloadBruto, $this->chaveSecreta);
        return hash_equals($assinaturaCalculada, $assinaturaRecebida);
    }

    /**
     * Gera uma assinatura válida para envio ou testes locais.
     */
    public function gerarAssinatura(string $payloadBruto): string
    {
        return hash_hmac('sha256', $payloadBruto, $this->chaveSecreta);
    }
}
