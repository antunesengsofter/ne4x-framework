<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Aplicacao\Controladores\ControladorSite;
use Nucleo\Modulos\Cms\Controladores\ControladorCms;

/**
 * Definição Declarativa de Rotas do ne4x-framework.
 * 
 * Rotas estáticas são resolvidas diretamente via tabela hash em O(1),
 * enquanto rotas dinâmicas utilizam padrões pré-compilados.
 */
return static function (Roteador $roteador): void {
    // 1. Rotas Corporativas de Apresentação (Site Oficial & Templates)
    $roteador->obter('/', [ControladorSite::class, 'inicio'], 'publico');
    $roteador->obter('/documentacao', [ControladorSite::class, 'documentacao'], 'publico');
    $roteador->obter('/painel', [ControladorDashboard::class, 'inicio'], 'autenticado');
    $roteador->obter('/templates', [ControladorSite::class, 'galeriaTemplates'], 'publico');
    $roteador->obter('/templates/modelo-01', [ControladorSite::class, 'modelo01'], 'publico');
    $roteador->obter('/templates/modelo-02', [ControladorSite::class, 'modelo02'], 'publico');

    // 1.1 CMS Público: Site Corporativo e Blog com Gutenberg
    $roteador->obter('/site', [ControladorCms::class, 'site'], 'cms_publico');
    $roteador->obter('/blog', [ControladorCms::class, 'blogIndice'], 'cms_publico');
    $roteador->obter('/blog/{slug}', [ControladorCms::class, 'blogArtigo'], 'cms_publico');

    // 1.2 CMS Administrativo: Gestão Editorial de Posts & Editor Gutenberg
    $roteador->obter('/admin/blog', [ControladorCms::class, 'adminListar'], 'cms.artigos.visualizar');
    $roteador->obter('/admin/blog/criar', [ControladorCms::class, 'adminCriar'], 'cms.artigos.criar');
    $roteador->obter('/admin/blog/{id}/editar', [ControladorCms::class, 'adminEditar'], 'cms.artigos.editar');
    $roteador->postar('/admin/blog/salvar', [ControladorCms::class, 'adminSalvar'], 'cms.artigos.salvar');
    $roteador->postar('/admin/blog/{id}/excluir', [ControladorCms::class, 'adminExcluir'], 'cms.artigos.excluir');

    // 2. Endpoints de Telemetria e Monitoramento de API
    $roteador->obter('/api/status', [\Nucleo\Aplicacao\Controladores\ControladorApiStatus::class, 'status'], 'publico');

    // 3. Endpoint de Ingestão Desacoplada e Documentação de Webhooks
    $roteador->obter('/api/webhooks/cms', [\Backend\Controladores\ControladorWebhookEmpresa::class, 'listar'], 'cms.eventos.visualizar');
    $roteador->postar('/api/webhooks/cms', [\Backend\Controladores\ControladorWebhookEmpresa::class, 'receber'], 'webhook_cms');

    // 4. Rota Dinâmica com Parâmetros Nomeados
    $roteador->obter('/api/usuarios/{id}', static function (Requisicao $req, array $params): array {
        return [
            'usuario_id' => $params['id'] ?? null,
            'sucesso' => true,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }, 'desenvolvimento');

    // 5. Rota POST de eco e testes rápidos
    $roteador->postar('/api/eco', static function (Requisicao $req): array {
        return [
            'recebido' => $req->obterJson(),
            'dados_post' => $req->dadosPost,
            'sucesso' => true,
        ];
    }, 'desenvolvimento');

    // 6. Rotas dos Módulos de Domínio da Fase 8
    // 6.1 Módulo SaaS & Multi-Tenancy
    $roteador->obter('/api/saas/tenant', [\Nucleo\Modulos\Saas\Controladores\ControladorTenant::class, 'info'], 'autenticado');

    // 6.2 Módulo CRM (Contatos, Funil e Assinaturas Recorrentes)
    $roteador->obter('/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'tela'], 'crm.assinaturas.visualizar');
    $roteador->obter('/api/crm/contatos', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'contatos'], 'crm.contatos.visualizar');
    $roteador->obter('/api/crm/funil', [\Nucleo\Modulos\Crm\Controladores\ControladorCrm::class, 'funil'], 'crm.negocios.visualizar');
    $roteador->obter('/api/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiListar'], 'crm.assinaturas.visualizar');
    $roteador->postar('/api/crm/assinaturas', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiSalvar'], 'crm.assinaturas.salvar');
    $roteador->postar('/api/crm/assinaturas/{id}/excluir', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiExcluir'], 'crm.assinaturas.excluir');
    $roteador->delete('/api/crm/assinaturas/{id}', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiExcluir'], 'crm.assinaturas.excluir');
    $roteador->postar('/api/crm/assinaturas/{id}/pix', [\Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas::class, 'apiGerarPix'], 'crm.assinaturas.gerar_pix');

    // 6.3 Módulo ERP (Produtos e Inventário)
    $roteador->obter('/api/erp/produtos', [\Nucleo\Modulos\Erp\Controladores\ControladorErp::class, 'produtos'], 'erp.produtos.visualizar');
    $roteador->obter('/api/erp/inventario', [\Nucleo\Modulos\Erp\Controladores\ControladorErp::class, 'inventario'], 'erp.estoque.visualizar');

    // 6.4 Módulo CMS (Artigos e Categorias)
    $roteador->obter('/api/cms/artigos', [\Nucleo\Modulos\Cms\Controladores\ControladorCms::class, 'artigos'], 'cms.artigos.visualizar');
    $roteador->obter('/api/cms/categorias', [\Nucleo\Modulos\Cms\Controladores\ControladorCms::class, 'categorias'], 'cms.categorias.visualizar');

    // 6.5 Módulo IA (Sessões e Conversação)
    $roteador->obter('/api/ia/sessoes', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'sessoes'], 'ia.conversas.visualizar');
    $roteador->postar('/api/ia/sessoes', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'criarConversa'], 'ia.conversas.criar');
    $roteador->postar('/api/ia/conversar', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'conversar'], 'ia.conversas.interagir');

    // 6.5.1 Ne4x IA Gateway (Compatível com OpenAI / Lovable API & Streaming SSE)
    $roteador->postar('/v1/chat/completions', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'chatCompletions'], 'integracao.ia.chat');
    $roteador->postar('/api/ia/v1/chat/completions', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'chatCompletions'], 'integracao.ia.chat');
    $roteador->obter('/v1/models', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'models'], 'integracao.ia.modelos');
    $roteador->obter('/api/ia/v1/models', [\Nucleo\Modulos\Ia\Controladores\ControladorIa::class, 'models'], 'integracao.ia.modelos');
    $roteador->postar('/api/ia/provedores/sincronizar', [\Nucleo\Modulos\Ia\Controladores\ControladorProvedoresIa::class, 'sincronizar'], 'ia.provedores.gerenciar');
    $roteador->obter('/api/ia/provedores/status', [\Nucleo\Modulos\Ia\Controladores\ControladorProvedoresIa::class, 'status'], 'ia.provedores.gerenciar');
    $roteador->obter('/v1/health', static fn (): Resposta => Resposta::json(['status' => 'operacional']), 'publico');
    $roteador->obter('/api/ia/health', static fn (): Resposta => Resposta::json(['status' => 'operacional']), 'publico');

    // 6.6 Módulo Trader (Ativos e Resumo Técnico)
    $roteador->obter('/api/trader/ativos', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'ativos'], 'trader.ativos.visualizar');
    $roteador->obter('/api/trader/resumo', [\Nucleo\Modulos\Trader\Controladores\ControladorTrader::class, 'resumo'], 'trader.resumo.visualizar');

    // 7. Servidor Model Context Protocol (MCP) — Fase 11
    $roteador->obter('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'info'], 'integracao.mcp');
    $roteador->postar('/mcp', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'processar'], 'integracao.mcp');
    $roteador->obter('/mcp/sse', [\Nucleo\Mcp\Controladores\ControladorMcp::class, 'sse'], 'integracao.mcp');

    // 8. Infraestrutura Core: Autenticação Segura & RBAC
    $roteador->obter('/login', [\Backend\Controladores\ControladorLogin::class, 'exibir'], 'publico');
    $roteador->postar('/login', [\Backend\Controladores\ControladorLogin::class, 'entrarWeb'], 'publico');
    $roteador->postar('/logout', [\Backend\Controladores\ControladorLogin::class, 'sair'], 'autenticado');
    $roteador->postar('/api/auth/login', [\Backend\Controladores\ControladorLogin::class, 'entrarApi'], 'publico');
    $roteador->postar('/api/auth/logout', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'logout'], 'sistema.sessao.encerrar');
    $roteador->obter('/api/auth/tokens', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'listarTokens'], 'sistema.tokens.gerenciar');
    $roteador->delete('/api/auth/tokens/{id}', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'revogarToken'], 'sistema.tokens.gerenciar');
    $roteador->postar('/api/auth/tokens', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'criarTokenAcesso'], 'sistema.tokens.gerenciar');
    $roteador->obter('/api/auth/permissoes', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'permissoes'], 'autenticado');
    $roteador->obter('/api/auth/perfil', [\Nucleo\Aplicacao\Controladores\ControladorAutenticacao::class, 'perfil'], 'autenticado');

    $roteador->obter('/admin/acesso', [\Backend\Controladores\ControladorAdministracao::class, 'tela'], 'sistema.acesso.tela');
    $roteador->obter('/api/admin/usuarios', [\Backend\Controladores\ControladorAdministracao::class, 'usuarios'], 'sistema.usuarios.visualizar');
    $roteador->postar('/api/admin/usuarios', [\Backend\Controladores\ControladorAdministracao::class, 'criarUsuario'], 'sistema.usuarios.criar');
    $roteador->obter('/api/admin/papeis', [\Backend\Controladores\ControladorAdministracao::class, 'papeis'], 'sistema.papeis.visualizar');
    $roteador->postar('/api/admin/papeis', [\Backend\Controladores\ControladorAdministracao::class, 'criarPapel'], 'sistema.papeis.criar');
    $roteador->obter('/api/admin/permissoes', [\Backend\Controladores\ControladorAdministracao::class, 'permissoes'], 'sistema.papeis.visualizar');
    $roteador->patch('/api/admin/papeis/{id}', [\Backend\Controladores\ControladorAdministracao::class, 'renomearPapel'], 'sistema.papeis.editar');
    $roteador->obter('/api/admin/papeis/{id}/permissoes', [\Backend\Controladores\ControladorAdministracao::class, 'permissoesDoPapel'], 'sistema.papeis.editar');
    $roteador->put('/api/admin/papeis/{id}/permissoes', [\Backend\Controladores\ControladorAdministracao::class, 'definirPermissoes'], 'sistema.papeis.editar');
    $roteador->patch('/api/admin/usuarios/{id}', [\Backend\Controladores\ControladorAdministracao::class, 'atualizarUsuario'], 'sistema.usuarios.editar');
    $roteador->obter('/api/admin/usuarios/{id}/papeis', [\Backend\Controladores\ControladorAdministracao::class, 'papeisDoUsuario'], 'sistema.papeis.atribuir');
    $roteador->put('/api/admin/usuarios/{id}/papeis', [\Backend\Controladores\ControladorAdministracao::class, 'definirPapeis'], 'sistema.papeis.atribuir');

    // 9. Infraestrutura Core: Gatilho HTTP de Filas para Web-Cron
    $roteador->postar('/api/filas/processar', [\Backend\GatilhoFilaHttp::class, 'processar'], 'integracao.filas');
};


