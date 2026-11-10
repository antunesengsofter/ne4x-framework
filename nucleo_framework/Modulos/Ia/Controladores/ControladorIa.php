<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Controladores;

use Generator;
use Nucleo\Comum\ExcecaoGeral;
use Nucleo\Http\EmissorSse;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Nucleo\Modulos\Ia\Servicos\ServicoAgenteCognitivo;
use Nucleo\Modulos\Ia\Servicos\ServicoGatewayIa;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Throwable;

/**
 * Controlador de Endpoints do Módulo IA e Ne4x AI Gateway.
 * 
 * Expõe endpoints para conversação em sessões e interface pública compatível
 * com a especificação OpenAI / Lovable AI Gateway (/v1/chat/completions).
 */
class ControladorIa
{
    private RepositorioChat $repositorioChat;
    private ServicoAgenteCognitivo $servicoAgente;
    private ServicoGatewayIa $servicoGateway;

    public function __construct(
        ?RepositorioChat $repChat = null,
        ?ServicoGatewayIa $servicoGateway = null
    ) {
        $this->repositorioChat = $repChat ?? new RepositorioChat();
        $this->servicoAgente = new ServicoAgenteCognitivo($this->repositorioChat);
        $this->servicoGateway = $servicoGateway ?? new ServicoGatewayIa(
            repositorioChat: $this->repositorioChat
        );
    }

    /**
     * Retorna a lista de sessões ativas do tenant.
     */
    public function sessoes(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $sessoes = $this->repositorioChat->listarSessoes();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($sessoes),
            'sessoes' => array_map(static fn($s): array => [
                'id' => $s->id,
                'titulo' => $s->titulo,
                'modelo' => $s->modelo,
                'temperatura' => $s->temperatura,
            ], $sessoes),
        ]);
    }

    /**
     * Interage com o agente cognitivo em uma sessão existente.
     */
    public function conversar(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $sessaoId = (int) ($requisicao->obterDado('sessao_id') ?? 1);
        $mensagem = (string) ($requisicao->obterDado('mensagem') ?? '');

        if (trim($mensagem) === '') {
            return Resposta::json(['sucesso' => false, 'erro' => 'Mensagem não pode ser vazia.'], 422);
        }

        $resultado = $this->servicoAgente->interagir($sessaoId, $mensagem);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'resultado' => $resultado,
        ]);
    }

    /**
     * Endpoint padrão do AI Gateway compatível com a especificação OpenAI (/v1/chat/completions).
     * Suporta respostas completas em JSON e streaming em tempo real via Server-Sent Events (SSE).
     */
    public function chatCompletions(Requisicao $requisicao): Resposta
    {
        // 1. Autenticação Corporativa (Bearer Token)
        $cabecalhoAuth = $requisicao->obterCabecalho('authorization');
        if (!$this->servicoGateway->autenticarRequisicao($cabecalhoAuth)) {
            return Resposta::json([
                'error' => [
                    'message' => 'Acesso negado: Chave de API corporativa (NE4X_INTERNAL_API_KEY) ausente ou inválida.',
                    'type' => 'invalid_request_error',
                    'code' => 'unauthorized',
                ],
            ], 401);
        }

        // 2. Extração dos parâmetros
        $messages = (array) ($requisicao->obterDado('messages') ?? []);
        if ($messages === []) {
            return Resposta::json([
                'error' => [
                    'message' => "O campo 'messages' é obrigatório e deve conter ao menos uma mensagem.",
                    'type' => 'invalid_request_error',
                ],
            ], 400);
        }

        $model = $requisicao->obterDado('model');
        $model = is_string($model) && trim($model) !== '' ? trim($model) : null;

        $temperature = $requisicao->obterDado('temperature');
        $temperature = is_numeric($temperature) ? (float) $temperature : null;

        $sessaoId = $requisicao->obterDado('sessao_id');
        $sessaoId = is_numeric($sessaoId) ? (int) $sessaoId : null;

        $stream = (bool) ($requisicao->obterDado('stream') ?? false);

        // 3. Execução no Gateway com tratamento de cotas e erros
        try {
            $resultado = $this->servicoGateway->processarChat(
                messages: $messages,
                model: $model,
                temperature: $temperature,
                sessaoId: $sessaoId,
                stream: $stream
            );

            // 4. Se for streaming, transmite pacote a pacote via EmissorSse
            if ($stream && $resultado instanceof Generator) {
                $emissor = new EmissorSse();
                $emissor->transmitirGeneratorOpenAi(
                    fluxo: $resultado,
                    modelo: $model ?? 'google/gemini-2.5-flash'
                );

                return new Resposta('', 200, ['Content-Type' => 'text/event-stream']);
            }

            // 5. Retorno síncrono padrão em JSON
            return Resposta::json(is_array($resultado) ? $resultado : [], 200);
        } catch (ExcecaoLimiteTenant $e) {
            return Resposta::json([
                'error' => [
                    'message' => $e->getMessage(),
                    'type' => 'insufficient_quota',
                    'code' => 'quota_exceeded',
                ],
            ], 429);
        } catch (ExcecaoGeral $e) {
            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            return Resposta::json([
                'error' => [
                    'message' => $e->getMessage(),
                    'type' => 'api_error',
                ],
            ], $status);
        } catch (Throwable $e) {
            return Resposta::json([
                'error' => [
                    'message' => 'Erro interno ao processar requisição no Ne4x IA Gateway: ' . $e->getMessage(),
                    'type' => 'server_error',
                ],
            ], 500);
        }
    }

    /**
     * Endpoint padrão OpenAI para listagem de modelos compatíveis (GET /v1/models).
     * Permite que Claude Code, Cursor, Cline e outros agentes descubram os modelos do gateway.
     */
    public function models(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $respostaOpenAi = $this->servicoGateway->obterModelosFormatoOpenAi($tenantId);

        return Resposta::json($respostaOpenAi, 200, [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
        ]);
    }

    /**
     * Dispara a sincronização dinâmica de modelos com as APIs externas (POST /api/ia/provedores/sincronizar).
     */
    public function sincronizarModelos(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;

        // Permite envio de chaves no corpo da requisição para validação imediata
        $dadosPost = (array) ($requisicao->obterJson() ?? $requisicao->dadosPost ?? []);
        $chaves = [];
        if (isset($dadosPost['chaves']) && is_array($dadosPost['chaves'])) {
            $chaves = $dadosPost['chaves'];
        } elseif (isset($dadosPost['google']) || isset($dadosPost['openai']) || isset($dadosPost['openrouter'])) {
            $chaves = [
                'google' => (string) ($dadosPost['google'] ?? ''),
                'openai' => (string) ($dadosPost['openai'] ?? ''),
                'openrouter' => (string) ($dadosPost['openrouter'] ?? ''),
            ];
        }

        $resultado = $this->servicoGateway->sincronizarCatalogoModelos($chaves, $tenantId);

        return Resposta::json([
            'sucesso' => true,
            'mensagem' => 'Sincronização dinâmica de modelos concluída.',
            'resultado' => $resultado,
        ], 200);
    }

    /**
     * Retorna o status de conexão e configuração dos provedores (GET /api/ia/provedores/status).
     */
    public function statusProvedores(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $catalogo = $this->servicoGateway->obterCatalogoModelos();
        $modelosConsolidados = $this->servicoGateway->obterCatalogoModelosConsolidado($tenantId);

        $statusProvedores = [];
        foreach (['google', 'openai', 'openrouter'] as $prov) {
            $infoProv = $catalogo['fornecedores'][$prov] ?? null;
            $modelosProv = array_filter($modelosConsolidados, static fn(array $m) => ($m['provedor'] ?? '') === $prov);

            $statusProvedores[$prov] = [
                'nome' => $infoProv['nome'] ?? ucfirst($prov),
                'configurado' => !empty($infoProv['tem_chave']),
                'total_modelos' => count($modelosProv),
            ];
        }

        return Resposta::json([
            'sucesso' => true,
            'provedores_principais' => $statusProvedores,
            'total_modelos_disponiveis' => count($modelosConsolidados),
        ]);
    }

    /**
     * Endpoint de saúde, diagnóstico e catálogo de modelos (/v1/health).
     */
    public function health(Requisicao $requisicao): Resposta
    {
        $catalogo = $this->servicoGateway->obterCatalogoModelos();

        return Resposta::json([
            'status' => 'operacional',
            'versao' => '1.0.0',
            'gateway' => 'Ne4x AI Gateway',
            'memoria_ram_mb' => round(memory_get_usage(true) / 1048576, 2),
            'timestamp' => date('Y-m-d H:i:s'),
            'catalogo' => $catalogo,
        ]);
    }
}
