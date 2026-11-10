<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Aplicacao\Controladores\ControladorSite;
use Nucleo\Aplicacao\Controladores\ControladorApiStatus;
use Nucleo\Aplicacao\Controladores\ControladorWebhookCms;
use Nucleo\Modulos\Cms\Controladores\ControladorCms;

/**
 * Definição Declarativa de Rotas do ne4x-framework.
 * 
 * Rotas estáticas são resolvidas diretamente via tabela hash em O(1),
 * enquanto rotas dinâmicas utilizam padrões pré-compilados.
 */
return static function (Roteador $roteador): void {
    // 1. Rotas Corporativas de Apresentação (Site Oficial & Templates)
    $roteador->obter('/', [ControladorSite::class, 'inicio']);
    $roteador->obter('/painel', [ControladorDashboard::class, 'inicio']);
    $roteador->obter('/templates', [ControladorSite::class, 'galeriaTemplates']);
    $roteador->obter('/templates/modelo-01', [ControladorSite::class, 'modelo01']);
    $roteador->obter('/templates/modelo-02', [ControladorSite::class, 'modelo02']);

    // 1.1 CMS Público: Site Corporativo e Blog com Gutenberg
    $roteador->obter('/site', [ControladorCms::class, 'site']);
    $roteador->obter('/blog', [ControladorCms::class, 'blogIndice']);
    $roteador->obter('/blog/{slug}', [ControladorCms::class, 'blogArtigo']);

    // 1.2 CMS Administrativo: Gestão Editorial de Posts & Editor Gutenberg
    $roteador->obter('/admin/blog', [ControladorCms::class, 'adminListar']);
    $roteador->obter('/admin/blog/criar', [ControladorCms::class, 'adminCriar']);
    $roteador->obter('/admin/blog/{id}/editar', [ControladorCms::class, 'adminEditar']);
    $roteador->postar('/admin/blog/salvar', [ControladorCms::class, 'adminSalvar']);
    $roteador->postar('/admin/blog/{id}/excluir', [ControladorCms::class, 'adminExcluir']);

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

    // 6.2 Módulo CRM (Contatos, Funil e Assinaturas Recorrentes)
    $roteador->obter('/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'tela']);
    $roteador->obter('/api/crm/contatos', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'contatos']);
    $roteador->obter('/api/crm/funil', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'funil']);
    $roteador->obter('/api/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiListar']);
    $roteador->postar('/api/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiSalvar']);
    $roteador->postar('/api/crm/assinaturas/{id}/excluir', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiExcluir']);
    $roteador->delete('/api/crm/assinaturas/{id}', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiExcluir']);
    $roteador->postar('/api/crm/assinaturas/{id}/pix', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiGerarPix']);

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
    $roteador->obter('/v1/models', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'models']);
    $roteador->obter('/api/ia/v1/models', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'models']);
    $roteador->postar('/api/ia/provedores/sincronizar', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'sincronizarModelos']);
    $roteador->obter('/api/ia/provedores/status', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'statusProvedores']);
    $roteador->obter('/v1/health', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'health']);
    $roteador->obter('/api/ia/health', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'health']);

    // 6.6 Módulo Trader (Ativos e Resumo Técnico)
    $roteador->obter('/api/trader/ativos', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'ativos']);
    $roteador->obter('/api/trader/resumo', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'resumo']);

    // 7. Servidor Model Context Protocol (MCP) — Fase 11
    $roteador->obter('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'info']);
    $roteador->postar('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'processar']);
    $roteador->obter('/mcp/sse', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'sse']);

    // 8. Infraestrutura Core: Autenticação Segura & RBAC
    $roteador->postar('/api/auth/login', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'login']);
    $roteador->postar('/api/auth/tokens', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'criarTokenAcesso']);
    $roteador->obter('/api/auth/perfil', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'perfil']);

    // 9. Infraestrutura Core: Gatilho HTTP de Filas para Web-Cron
    $roteador->obter('/api/filas/processar', [\Backend\GatilhoFilaHttp::class, 'processar']);
    $roteador->postar('/api/filas/processar', [\Backend\GatilhoFilaHttp::class, 'processar']);
};


