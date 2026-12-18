<?php

declare(strict_types=1);

namespace Nucleo\Mcp\Controladores;

use Nucleo\Http\EmissorSse;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Mcp\ProtocoloMcp;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Modulos\Saas\ContextoTenant;
use Throwable;

/**
 * Controlador HTTP para o Servidor Nativo Model Context Protocol (MCP).
 *
 * Fornece endpoints web compatíveis com transporte Stateless HTTP e Server-Sent Events (SSE).
 */
class ControladorMcp
{
    private ServidorMcp $servidorMcp;

    public function __construct(?ServidorMcp $servidor = null)
    {
        $this->servidorMcp = $servidor ?? new ServidorMcp();
    }

    /**
     * Endpoint de descoberta e metadados HTTP: GET /mcp
     */
    public function info(Requisicao $requisicao): Resposta
    {
        $tenantId = $this->resolverTenantId($requisicao);

        return Resposta::json([
            'servidor' => 'ne4x-framework-mcp',
            'versao' => '1.0.0',
            'protocolo' => ProtocoloMcp::VERSAO_MCP,
            'tenant_ativo' => $tenantId,
            'transporte' => ['stdio', 'http_post', 'sse'],
            'endpoints' => [
                'post_rpc' => '/mcp',
                'sse_stream' => '/mcp/sse',
            ],
            'status' => 'online',
        ], 200, $this->obterCabecalhosCors());
    }

    /**
     * Endpoint Stateless HTTP JSON-RPC 2.0: POST /mcp
     */
    public function processar(Requisicao $requisicao): Resposta
    {
        $tenantId = $this->resolverTenantId($requisicao);
        $this->servidorMcp->definirTenantId($tenantId);
        if (ContextoTenant::temTenantAtivo()) {
            $tenant = ContextoTenant::obterAtivo();
            if (($tenant->metadados['integracao'] ?? null) === 'mcp.leitura') {
                $this->servidorMcp->restringirLeitura($tenant->metadados['modulos']);
            }
        }

        $cabecalhosCors = $this->obterCabecalhosCors();

        $corpoBruto = $requisicao->corpoBruto;
        if (trim($corpoBruto) === '') {
            $erro = ProtocoloMcp::criarRespostaErro(
                null,
                ProtocoloMcp::ERRO_REQUISICAO_INVALIDA,
                'Corpo da requisição HTTP POST vazio.'
            );
            return Resposta::json($erro, 400, $cabecalhosCors);
        }

        try {
            $dados = ProtocoloMcp::decodificarMensagem($corpoBruto);
        } catch (Throwable $e) {
            $codigo = $e->getCode() !== 0 ? (int) $e->getCode() : ProtocoloMcp::ERRO_PARSE;
            $erro = ProtocoloMcp::criarRespostaErro(null, $codigo, $e->getMessage());
            return Resposta::json($erro, 400, $cabecalhosCors);
        }

        $resposta = $this->servidorMcp->processarRequisicao($dados);

        // Notificações JSON-RPC não exigem conteúdo de retorno
        if ($resposta === null) {
            return new Resposta('', 204, $cabecalhosCors);
        }

        return Resposta::json($resposta, 200, $cabecalhosCors);
    }

    /**
     * Retorna os cabeçalhos padrão para interoperabilidade CORS com clientes MCP web/Electron.
     *
     * @return array<string, string>
     */
    private function obterCabecalhosCors(): array
    {
        return [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, x-tenant-id, Mcp-Session-Id',
        ];
    }

    /**
     * Endpoint Server-Sent Events (SSE): GET /mcp/sse
     */
    public function sse(Requisicao $requisicao): Resposta
    {
        $sessionId = bin2hex(random_bytes(16));
        $emissor = new EmissorSse();
        $emissor->iniciarStream(60);

        // Emite o evento oficial de handshake SSE do protocolo MCP
        $urlEndpoint = '/mcp?sessionId=' . $sessionId;
        $emissor->enviarEvento($urlEndpoint, 'endpoint');

        // Ping de inicialização da conexão
        $emissor->enviarEvento(json_encode([
            'jsonrpc' => '2.0',
            'method' => 'notifications/message',
            'params' => [
                'type' => 'info',
                'message' => 'Conexão MCP SSE estabelecida com ne4x-framework.',
            ],
        ], JSON_UNESCAPED_SLASHES), 'message');

        $emissor->encerrarStream();

        return new Resposta('', 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * Resolve o identificador do tenant com segurança multi-tenant.
     */
    private function resolverTenantId(Requisicao $requisicao): int
    {
        if (ContextoTenant::temTenantAtivo()) {
            return ContextoTenant::obterAtivo()->id;
        }

        $cabecalhoTenant = $requisicao->cabecalhos['x-tenant-id'] ?? null;
        if ($cabecalhoTenant !== null && is_numeric($cabecalhoTenant)) {
            return max(1, (int) $cabecalhoTenant);
        }

        $paramTenant = $requisicao->parametros['tenant_id'] ?? null;
        if ($paramTenant !== null && is_numeric($paramTenant)) {
            return max(1, (int) $paramTenant);
        }

        return 1;
    }
}
