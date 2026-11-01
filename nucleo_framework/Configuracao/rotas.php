<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Aplicacao\Controladores\ControladorApiStatus;
use Nucleo\Aplicacao\Controladores\ControladorWebhookCms;

/**
 * Definição Declarativa de Rotas do ne4x-framework.
 * 
 * Rotas estáticas são resolvidas diretamente via tabela hash em O(1),
 * enquanto rotas dinâmicas utilizam padrões pré-compilados.
 */
return static function (Roteador $roteador): void {
    // 1. Rotas Corporativas de Apresentação (Views Server-Driven)
    $roteador->obter('/', [ControladorDashboard::class, 'inicio']);
    $roteador->obter('/painel', [ControladorDashboard::class, 'inicio']);

    // 2. Endpoints de Telemetria e Monitoramento de API
    $roteador->obter('/api/status', [ControladorApiStatus::class, 'status']);

    // 3. Endpoint de Ingestão Desacoplada e Documentação de Webhooks
    $roteador->obter('/api/webhooks/cms', [ControladorWebhookCms::class, 'documentacao']);
    $roteador->postar('/api/webhooks/cms', [ControladorWebhookCms::class, 'receber']);

    // 4. Rota Dinâmica com Parâmetros Nomeados
    $roteador->obter('/api/usuarios/{id}', static function (Requisicao $req, array $params): array {
        return [
            'usuario_id' => $params['id'] ?? null,
            'sucesso' => true,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    });

    // 5. Rota POST de eco e testes rápidos
    $roteador->postar('/api/eco', static function (Requisicao $req): array {
        return [
            'recebido' => $req->obterJson(),
            'dados_post' => $req->dadosPost,
            'sucesso' => true,
        ];
    });

    // 6. Rotas dos Módulos de Domínio da Fase 8
    // 6.1 Módulo SaaS & Multi-Tenancy
    $roteador->obter('/api/saas/tenant', [\Nucleo\Modulos\Saas\Controladores\ControladorTenant::class, 'info']);

    // 6.2 Módulo CRM (Contatos e Funil)
    $roteador->obter('/api/crm/contatos', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'contatos']);
    $roteador->obter('/api/crm/funil', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'funil']);

    // 6.3 Módulo ERP (Produtos e Inventário)
    $roteador->obter('/api/erp/produtos', [\Nucleo\Modulos\Erp\Controladores\ControladorErp::class, 'produtos']);
    $roteador->obter('/api/erp/inventario', [\Nucleo\Modulos\Erp\Controladores\ControladorErp::class, 'inventario']);

    // 6.4 Módulo CMS (Artigos e Categorias)
    $roteador->obter('/api/cms/artigos', [\Nucleo\Modulos\Cms\Controladores\ControladorCms::class, 'artigos']);
    $roteador->obter('/api/cms/categorias', [\Nucleo\Modulos\Cms\Controladores\ControladorCms::class, 'categorias']);

    // 6.5 Módulo IA (Sessões e Conversação)
    $roteador->obter('/api/ia/sessoes', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'sessoes']);
    $roteador->postar('/api/ia/conversar', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'conversar']);

    // 6.5.1 Ne4x IA Gateway (Compatível com OpenAI / Lovable API & Streaming SSE)
    $roteador->postar('/v1/chat/completions', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'chatCompletions']);
    $roteador->postar('/api/ia/v1/chat/completions', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'chatCompletions']);
    $roteador->obter('/v1/health', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'health']);
    $roteador->obter('/api/ia/health', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'health']);

    // 6.6 Módulo Trader (Ativos e Resumo Técnico)
    $roteador->obter('/api/trader/ativos', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'ativos']);
    $roteador->obter('/api/trader/resumo', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'resumo']);

    // 7. Servidor Model Context Protocol (MCP) — Fase 11
    $roteador->obter('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'info']);
    $roteador->postar('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'processar']);
    $roteador->obter('/mcp/sse', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'sse']);
};


