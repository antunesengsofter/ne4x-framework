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
        $config = ContextoTenant::temTenantAtivo()
            ? \Regras\ConfiguracaoProvedoresEmpresa::carregar(ContextoTenant::obterAtivo()->slug) : null;
        $this->servicoAgente = new ServicoAgenteCognitivo(
            $this->repositorioChat, chaveGemini: $config['fornecedores']['google']['chave_api'] ?? null
        );
        $this->servicoGateway = $servicoGateway ?? new ServicoGatewayIa(
            config: $config,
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

        $tenant = ContextoTenant::obterAtivo();
        $usuario = (int) ($tenant->metadados['usuario'] ?? 0);
        $sessoes = (new \Dados\RepositorioConversasPrivadas())->listar($tenant->id, $usuario);
        return Resposta::json(['sucesso' => true, 'tenant_id' => $tenant->id, 'total' => count($sessoes), 'sessoes' => $sessoes]);
    }

    public function criarConversa(Requisicao $requisicao): Resposta
    {
        $tenant = ContextoTenant::obterAtivo();
        $usuario = (int) ($tenant->metadados['usuario'] ?? 0);
        $titulo = $requisicao->obterDado('titulo');
        if (!is_string($titulo) || trim($titulo) === '' || mb_strlen($titulo) > 255) {
            return Resposta::json(['erro' => 'Informe um título de até 255 caracteres.'], 422);
        }
        $id = (new \Dados\RepositorioConversasPrivadas())->criar($tenant->id, $usuario, trim($titulo));
        return Resposta::json(['id' => $id], 201);
    }

    /**
     * Interage com o agente cognitivo em uma sessão existente.
     */
    public function conversar(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $sessaoId = filter_var($requisicao->obterDado('sessao_id'), FILTER_VALIDATE_INT);
        $tenant = ContextoTenant::obterAtivo();
        $usuario = (int) ($tenant->metadados['usuario'] ?? 0);
        if (!$sessaoId || !(new \Dados\RepositorioConversasPrivadas())->possui($tenant->id, $usuario, $sessaoId)) {
            return Resposta::json(['erro' => 'Conversa não encontrada.'], 404);
        }
        $mensagem = (string) ($requisicao->obterDado('mensagem') ?? '');

        if (trim($mensagem) === '') {
            return Resposta::json(['sucesso' => false, 'erro' => 'Mensagem não pode ser vazia.'], 422);
        }

        if (strlen($mensagem) > 8192) {
            return Resposta::json(['erro' => 'Mensagem acima de 8 KiB.'], 422);
        }
        if ($usuario > 0) {
            $contexto = $this->servicoAgente->montarJanelaContexto($sessaoId, '', 10);
            $bytes = array_sum(array_map(static fn (array $item): int => strlen($item['content']), $contexto));
            try {
                (new \Dados\RepositorioConsumoIa())->reservar($tenant->id, $bytes + strlen($mensagem) + 1536);
            } catch (ExcecaoLimiteTenant) {
                return Resposta::json(['erro' => 'Cota mensal de IA atingida.'], 429);
            }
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
        $tenant = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo() : null;
        $integracao = ($tenant?->metadados['integracao'] ?? null) === 'ia.gateway.conversar';
        if (!$integracao && !$this->servicoGateway->autenticarRequisicao($cabecalhoAuth)) {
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

        if ($integracao && $requisicao->obterDado('sessao_id') !== null) {
            return Resposta::json(['error' => ['message' => 'A integração não pode vincular conversas privadas.']], 422);
        }
        $stream = (bool) ($requisicao->obterDado('stream') ?? false);

        // 3. Execução no Gateway com tratamento de cotas e erros
        try {
            $resultado = $this->servicoGateway->processarChat(
                messages: $messages,
                model: $model,
                temperature: $temperature,
                sessaoId: $sessaoId,
                stream: $stream,
                limitarConsumo: $integracao
            );

            // 4. Se for streaming, transmite pacote a pacote via EmissorSse
            if ($stream && $resultado instanceof Generator) {
                return Resposta::sse(static function () use ($resultado, $model, $tenant): void {
                    $anterior = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo() : null;
                    ContextoTenant::limpar();
                    if ($tenant !== null) {
                        ContextoTenant::definirAtivo($tenant);
                    }
                    try {
                        (new EmissorSse())->transmitirGeneratorOpenAi($resultado, $model ?? 'google/gemini-2.5-flash');
                    } finally {
                        ContextoTenant::limpar();
                        if ($anterior !== null) {
                            ContextoTenant::definirAtivo($anterior);
                        }
                    }
                });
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
                    'message' => 'Erro interno no gateway de IA.',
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

    public function sincronizarModelos(Requisicao $requisicao): Resposta
    {
        return (new ControladorProvedoresIa($this->servicoGateway))->sincronizar($requisicao);
    }

    public function statusProvedores(Requisicao $requisicao): Resposta
    {
        return (new ControladorProvedoresIa($this->servicoGateway))->status($requisicao);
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
