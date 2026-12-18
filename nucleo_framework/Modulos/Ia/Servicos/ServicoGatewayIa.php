<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Servicos;

use Backend\RegistradorHistoricoSistema;
use Generator;
use Nucleo\Comum\ExcecaoGeral;
use Nucleo\Integracao\ClienteStreamIa;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Nucleo\Modulos\Saas\Servicos\VerificadorLimitesSaas;
use Regras\RoteadorFornecedoresIa;
use Regras\ServicoSincronizacaoModelosIa;
use Regras\SimuladorCognitivoIa;
use Throwable;

/**
 * Orquestra chamadas síncronas e streaming SSE com Generators, verificação de cotas SaaS
 * por Tenant e telemetria, delegando roteamento e simulação para a camada regras/.
 */
class ServicoGatewayIa
{
    /** @var array<string, mixed> */
    private array $config;
    private VerificadorLimitesSaas $verificadorSaas;
    private ?RepositorioChat $repositorioChat;
    private ClienteStreamIa $clienteStream;
    private ServicoSincronizacaoModelosIa $sincronizadorModelos;

    /** @param array<string, mixed>|null $config */
    public function __construct(?array $config = null, ?VerificadorLimitesSaas $verificadorSaas = null, ?RepositorioChat $repositorioChat = null, ?ClienteStreamIa $clienteStream = null, ?ServicoSincronizacaoModelosIa $sincronizador = null)
    {
        $arquivoConfig = dirname(__DIR__, 3) . '/Configuracao/ia.php';
        $this->config = $config ?? (file_exists($arquivoConfig) ? (array) require $arquivoConfig : []);
        $this->verificadorSaas = $verificadorSaas ?? new VerificadorLimitesSaas();
        $this->repositorioChat = $repositorioChat;
        $this->clienteStream = $clienteStream ?? new ClienteStreamIa((int) ($this->config['tempo_limite'] ?? 10), (int) ($this->config['tempo_limite_inatividade_stream'] ?? 45));
        $this->sincronizadorModelos = $sincronizador ?? new ServicoSincronizacaoModelosIa($this->config);
    }

    public function autenticarRequisicao(?string $cabecalhoAuth): bool
    {
        $tokenEsperado = (string) ($this->config['chave_interna'] ?? '');
        $autenticado = RoteadorFornecedoresIa::validarCabecalhoAutorizacao($cabecalhoAuth, $tokenEsperado);
        if (!$autenticado) {
            $this->registarLog('AVISO', 'Acesso negado no Ne4x IA Gateway: token ausente ou inválido.');
        }
        return $autenticado;
    }

    /** @return array{0: string, 1: string} */
    public function separarFornecedorModelo(string $modelo): array
    {
        return RoteadorFornecedoresIa::separarFornecedorModelo($modelo, (string) ($this->config['modelo_padrao'] ?? 'google/gemini-2.5-flash'));
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @return array<string, mixed>|Generator
     */
    public function processarChat(array $messages, ?string $model = null, ?float $temperature = null, ?int $sessaoId = null, bool $stream = false, bool $limitarConsumo = false): array|Generator
    {
        if ($messages === []) {
            throw new ExcecaoGeral("O campo 'messages' é obrigatório e deve conter ao menos uma mensagem.", 400);
        }

        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        if (!$limitarConsumo) {
            $this->validarCotasSaaS($tenantId);
        }

        $modeloEscolhido = $model ?? (string) ($this->config['modelo_padrao'] ?? 'google/gemini-2.5-flash');
        $temperatura = $temperature ?? (float) ($this->config['temperatura_padrao'] ?? 0.7);
        [$fornecedor, $modeloReal] = $this->separarFornecedorModelo($modeloEscolhido);

        if (!isset($this->config['fornecedores'][$fornecedor])) {
            throw new ExcecaoGeral("Fornecedor de IA '{$fornecedor}' não configurado no Ne4x Gateway.", 400);
        }

        $dadosFornecedor = (array) $this->config['fornecedores'][$fornecedor];
        $chaveApi = (string) ($dadosFornecedor['chave_api'] ?? '');
        $endpoint = (string) ($dadosFornecedor['endpoint'] ?? '');
        $protocolo = (string) ($dadosFornecedor['protocolo'] ?? 'openai');

        $reserva = null;
        $maximoSaida = min(2048, max(1, (int) ($this->config['max_tokens_padrao'] ?? 2048)));
        if ($limitarConsumo) {
            if ($protocolo !== 'openai' || count($messages) > 32 || !array_is_list($messages)) {
                throw new ExcecaoGeral('Formato de provedor ou quantidade de mensagens incompatível.', 422);
            }
            $bytes = 0;
            foreach ($messages as $item) {
                if (!is_array($item) || !is_string($item['content'] ?? null)
                    || !in_array($item['role'] ?? null, ['system', 'user', 'assistant'], true)
                    || array_diff_key($item, ['role' => true, 'content' => true]) !== []) {
                    throw new ExcecaoGeral('O gateway aceita apenas mensagens de texto.', 422);
                }
                $bytes += strlen($item['content']);
            }
            if ($bytes > 32768) {
                throw new ExcecaoGeral('Mensagens excedem o limite de 32 KiB.', 422);
            }
            $reserva = (new \Dados\RepositorioConsumoIa())->reservar($tenantId, $bytes + $maximoSaida + 512);
        }

        $this->registarLog('INFO', "Tenant [{$tenantId}] solicitou {$fornecedor}/{$modeloReal}");

        if ($chaveApi === '' || str_starts_with($chaveApi, 'sua-chave') || str_starts_with($chaveApi, 'mock-')) {
            $calculo = SimuladorCognitivoIa::calcularInteracaoFallback($messages, $fornecedor, $modeloReal, $tenantId);
            $this->conciliarConsumo($tenantId, $reserva, $calculo['tokens_total']);
            $this->persistirHistoricoETelemetria($tenantId, $sessaoId, $calculo['pergunta'], $calculo['resposta'], $calculo['tokens_total'], "{$fornecedor}/{$modeloReal}");
            return $stream
                ? SimuladorCognitivoIa::criarGeneratorStreaming($calculo['resposta'])
                : SimuladorCognitivoIa::montarEnvelopeSincrono($calculo, $fornecedor, $modeloReal, $tenantId);
        }

        $payload = ['model' => $modeloReal, 'messages' => $messages, 'temperature' => $temperatura, 'stream' => $stream];
        if ($limitarConsumo) {
            $payload['max_tokens'] = $maximoSaida;
            if ($stream) {
                $payload['stream_options'] = ['include_usage' => true];
            }
        }
        $cabecalhos = RoteadorFornecedoresIa::montarCabecalhosFornecedor($fornecedor, $chaveApi);

        return $stream
            ? $this->executarStreaming($endpoint, $payload, $cabecalhos, $protocolo, $tenantId, $fornecedor, $modeloReal, $sessaoId, $messages, $reserva)
            : $this->executarSincrono($endpoint, $payload, $cabecalhos, $tenantId, $fornecedor, $modeloReal, $sessaoId, $messages, $reserva);
    }

    /** @return array<string, mixed> */
    public function obterCatalogoModelos(?int $tenantId = null): array
    {
        $base = RoteadorFornecedoresIa::formatarCatalogoModelos($this->config);
        $catalogoDinamico = $this->sincronizadorModelos->obterCatalogoConsolidado($tenantId);

        // Enriquece modelos dinâmicos por fornecedor
        foreach ($catalogoDinamico as $m) {
            $prov = (string) ($m['provedor'] ?? '');
            if (isset($base['fornecedores'][$prov])) {
                $idLimpo = (string) ($m['id_puro'] ?? str_replace("{$prov}/", '', $m['id']));
                if (!in_array($idLimpo, (array) ($base['fornecedores'][$prov]['modelos'] ?? []), true)) {
                    $base['fornecedores'][$prov]['modelos'][] = $idLimpo;
                }
            }
        }

        return $base;
    }

    /**
     * Retorna o catálogo consolidado em mapa associativo.
     *
     * @return array<string, array<string, mixed>>
     */
    public function obterCatalogoModelosConsolidado(?int $tenantId = null): array
    {
        return $this->sincronizadorModelos->obterCatalogoConsolidado($tenantId);
    }

    /**
     * Retorna os modelos no formato canônico da OpenAI GET /v1/models.
     *
     * @return array{object: string, data: array<int, array<string, mixed>>}
     */
    public function obterModelosFormatoOpenAi(?int $tenantId = null): array
    {
        $catalogo = $this->sincronizadorModelos->obterCatalogoConsolidado($tenantId);
        return ServicoSincronizacaoModelosIa::formatarParaOpenAi($catalogo);
    }

    /**
     * Sincroniza dinamicamente as APIs dos provedores cadastrados.
     *
     * @param array<string, string> $chavesSubstitutas
     * @return array{sucesso: bool, sincronizados: array<string, int>, total_modelos: int, erros: array<string, string>}
     */
    public function sincronizarCatalogoModelos(array $chavesSubstitutas = [], ?int $tenantId = null): array
    {
        return $this->sincronizadorModelos->sincronizarTodos($chavesSubstitutas, $tenantId);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $cabecalhos
     * @param array<int, array{role: string, content: string}> $messages
     * @return array<string, mixed>
     */
    private function executarSincrono(string $endpoint, array $payload, array $cabecalhos, int $tenantId, string $fornecedor, string $modeloReal, ?int $sessaoId, array $messages, ?int $reserva): array
    {
        try {
            $resultado = $this->clienteStream->executarSincrono($endpoint, $payload, $cabecalhos, (int) ($this->config['tempo_limite'] ?? 60));
        } catch (Throwable $erroRede) {
            $this->registarLog('ERRO_REDE', "Falha de comunicação com {$fornecedor}: " . $erroRede->getMessage());
            throw new ExcecaoGeral("Falha de comunicação com o provedor '{$fornecedor}': " . $erroRede->getMessage(), 502);
        }

        if ($resultado['status'] >= 400) {
            $detalhe = is_array($resultado['corpo']) ? ($resultado['corpo']['error']['message'] ?? json_encode($resultado['corpo'])) : (string) $resultado['corpo'];
            $this->registarLog('ERRO_FORNECEDOR', "[{$fornecedor} HTTP {$resultado['status']}] {$detalhe}");
            throw new ExcecaoGeral("Erro no fornecedor de IA ({$fornecedor}): {$detalhe}", $resultado['status']);
        }

        $dados = is_array($resultado['corpo']) ? $resultado['corpo'] : [];
        $this->conciliarConsumo($tenantId, $reserva, $dados['usage']['total_tokens'] ?? null);
        $textoResposta = (string) ($dados['choices'][0]['message']['content'] ?? '');
        $tokensGastos = (int) ($dados['usage']['total_tokens'] ?? ClienteStreamIa::estimarTokensO1($textoResposta));

        $this->persistirHistoricoETelemetria($tenantId, $sessaoId, SimuladorCognitivoIa::extrairUltimaPerguntaUsuario($messages), $textoResposta, $tokensGastos, "{$fornecedor}/{$modeloReal}");
        $dados['ne4x_gateway'] = ['tenant_id' => $tenantId, 'fornecedor' => $fornecedor, 'modelo' => $modeloReal, 'tokens_gastos' => $tokensGastos];

        return $dados;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $cabecalhos
     * @param array<int, array{role: string, content: string}> $messages
     */
    private function executarStreaming(string $endpoint, array $payload, array $cabecalhos, string $protocolo, int $tenantId, string $fornecedor, string $modeloReal, ?int $sessaoId, array $messages, ?int $reserva): Generator
    {
        $fluxo = $this->clienteStream->stream($endpoint, $payload, $cabecalhos, $protocolo);
        $textoCompleto = '';
        $tokensTotais = 0;
        $eventoFinal = null;

        foreach ($fluxo as $indice => $evento) {
            $this->conciliarConsumo($tenantId, $reserva, $evento['bruto']['usage']['total_tokens'] ?? null);
            if ($evento['texto'] !== '') {
                $textoCompleto .= $evento['texto'];
                $tokensTotais += $evento['tokens_estimados'];
            }
            if ($evento['finalizado']) {
                $eventoFinal = $evento;
                break;
            }
            yield $indice => $evento;
        }
        unset($fluxo);

        if (connection_aborted() === 1) {
            return;
        }

        $this->persistirHistoricoETelemetria($tenantId, $sessaoId, SimuladorCognitivoIa::extrairUltimaPerguntaUsuario($messages), $textoCompleto, $tokensTotais, "{$fornecedor}/{$modeloReal}");
        if ($eventoFinal !== null) {
            yield $indice => $eventoFinal;
        }
    }

    private function conciliarConsumo(int $empresa, ?int $reserva, mixed $tokens): void
    {
        if ($reserva === null || !is_int($tokens) || $tokens < 0 || $tokens > 4294967295) {
            return;
        }
        try {
            (new \Dados\RepositorioConsumoIa())->conciliar($empresa, $reserva, $tokens);
        } catch (\PDOException | \Nucleo\Comum\ExcecaoBanco $erro) {
            RegistradorHistoricoSistema::registrarExcecao('IA_CONSUMO', $erro, ['tenant_id' => $empresa]);
        }
    }

    private function validarCotasSaaS(int $tenantId): void
    {
        try {
            $this->verificadorSaas->validarAcessoModulo('ia');
        } catch (ExcecaoLimiteTenant $excecaoLimite) {
            throw $excecaoLimite;
        } catch (Throwable $erroContexto) {
            RegistradorHistoricoSistema::registrarExcecao('REGRAS', $erroContexto, ['tenant_id' => $tenantId]);
        }
    }

    private function persistirHistoricoETelemetria(int $tenantId, ?int $sessaoId, string $pergunta, string $resposta, int $tokensGastos, string $modelo): void
    {
        if ($this->repositorioChat !== null && $sessaoId !== null) {
            try {
                $this->repositorioChat->adicionarMensagem($sessaoId, 'user', $pergunta, ClienteStreamIa::estimarTokensO1($pergunta));
                $this->repositorioChat->adicionarMensagem($sessaoId, 'assistant', $resposta, ClienteStreamIa::estimarTokensO1($resposta));
            } catch (Throwable $erroGravacaoChat) {
                RegistradorHistoricoSistema::registrarExcecao('DADOS', $erroGravacaoChat, ['sessao_id' => $sessaoId]);
            }
        }
        $this->registarLog('SUCESSO', "Tenant [{$tenantId}] consumiu {$tokensGastos} tokens com {$modelo}");
    }

    private function registarLog(string $nivel, string $mensagem): void
    {
        RegistradorHistoricoSistema::registrarEvento('REGRAS', $nivel, $mensagem);
        $caminhoLog = (string) ($this->config['caminho_log'] ?? '');
        if ($caminhoLog !== '') {
            @mkdir(dirname($caminhoLog), 0777, true);
            @file_put_contents($caminhoLog, sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), $nivel, $mensagem), FILE_APPEND | LOCK_EX);
        }
    }
}
