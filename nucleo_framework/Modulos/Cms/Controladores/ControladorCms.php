<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\I18n\Tradutor;
use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;
use Nucleo\Modulos\Cms\Repositorios\RepositorioCategorias;
use Nucleo\Modulos\Cms\Servicos\RenderizadorGutenberg;
use Nucleo\Modulos\Cms\Servicos\ServicoPublicacao;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Visao\GerenciadorVisao;

/**
 * Controlador de Apresentação e Endpoints do Módulo CMS & Blog Gutenberg (POO pt-BR).
 */
class ControladorCms
{
    private RepositorioArtigos $repositorioArtigos;
    private RepositorioCategorias $repositorioCategorias;
    private ServicoPublicacao $servicoPublicacao;
    private RenderizadorGutenberg $renderizadorGutenberg;
    private GerenciadorVisao $gerenciadorVisao;

    public function __construct(
        ?RepositorioArtigos $repArtigos = null,
        ?RepositorioCategorias $repCategorias = null,
        ?RenderizadorGutenberg $renderizador = null,
        ?GerenciadorVisao $gerenciadorVisao = null
    ) {
        $this->repositorioArtigos = $repArtigos ?? new RepositorioArtigos();
        $this->repositorioCategorias = $repCategorias ?? new RepositorioCategorias();
        $this->servicoPublicacao = new ServicoPublicacao($this->repositorioArtigos);
        $this->renderizadorGutenberg = $renderizador ?? new RenderizadorGutenberg();
        $this->gerenciadorVisao = $gerenciadorVisao ?? new GerenciadorVisao();
    }

    /**
     * Renderiza o Site Institucional Público do CMS (GET /site).
     */
    public function site(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $artigosPublicados = $this->repositorioArtigos->listarPublicados($tenantId, null, null, 6);
        $categorias = $this->repositorioCategorias->listar($tenantId);

        $html = $this->gerenciadorVisao->renderizar('site/cms_site', [
            'titulo' => 'Portal Institucional CMS — ne4x-framework',
            'artigos' => $artigosPublicados,
            'categorias' => $categorias,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * Renderiza o Catálogo de Artigos do Blog (GET /blog).
     */
    public function blogIndice(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $termoBusca = $requisicao->obterDado('busca');
        $termoBusca = is_string($termoBusca) && trim($termoBusca) !== '' ? trim($termoBusca) : null;

        $categoriaId = $requisicao->obterDado('categoria');
        $categoriaId = is_numeric($categoriaId) && (int)$categoriaId > 0 ? (int)$categoriaId : null;

        $artigos = $this->repositorioArtigos->listarPublicados($tenantId, $categoriaId, $termoBusca, 30);
        $categorias = $this->repositorioCategorias->listar($tenantId);

        $html = $this->gerenciadorVisao->renderizar('blog/indice', [
            'titulo' => 'Blog Oficial & Artigos de Engenharia — ne4x-framework',
            'artigos' => $artigos,
            'categorias' => $categorias,
            'buscaAtiva' => $termoBusca,
            'categoriaAtiva' => $categoriaId,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * Renderiza um Artigo Individual com blocos Gutenberg (GET /blog/{slug}).
     *
     * @param array<string, string> $params
     */
    public function blogArtigo(Requisicao $requisicao, array $params = []): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $slug = $params['slug'] ?? '';
        if (trim($slug) === '') {
            return Resposta::redirecionar('/blog');
        }

        $artigo = $this->repositorioArtigos->obterPorSlug($slug, $tenantId);
        if ($artigo === null || !$artigo->estaPublicado()) {
            return Resposta::html('<h1>Artigo não encontrado</h1><p><a href="/blog">&larr; Voltar ao Blog</a></p>', 404);
        }

        // Renderiza os blocos Gutenberg para HTML
        $conteudoHtmlFormatado = $this->renderizadorGutenberg->renderizarBlocos($artigo->conteudo);

        $html = $this->gerenciadorVisao->renderizar('blog/artigo', [
            'titulo' => $artigo->titulo,
            'artigo' => $artigo,
            'conteudoHtmlFormatado' => $conteudoHtmlFormatado,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    public function adminListar(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $artigos = $this->repositorioArtigos->listarTodosAdmin($tenantId);
        $totalArtigos = $this->repositorioArtigos->contarArtigos($tenantId);
        $totalPublicados = $this->repositorioArtigos->contarArtigos($tenantId, 'publicado');
        $totalRascunhos = $this->repositorioArtigos->contarArtigos($tenantId, 'rascunho');
        $categorias = $this->repositorioCategorias->listar($tenantId);

        $html = $this->gerenciadorVisao->renderizar('cms/admin_artigos', [
            'titulo' => 'Admin do Blog (Gutenberg) — ne4x-framework',
            'artigos' => $artigos,
            'categorias' => $categorias,
            'estatisticas' => [
                'total' => $totalArtigos,
                'publicados' => $totalPublicados,
                'rascunhos' => $totalRascunhos,
                'total_categorias' => count($categorias),
            ],
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * Tela de Criação de Novo Artigo com Editor Gutenberg (GET /admin/blog/criar).
     */
    public function adminCriar(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $categorias = $this->repositorioCategorias->listar($tenantId);

        $html = $this->gerenciadorVisao->renderizar('cms/editor_gutenberg', [
            'titulo' => 'Novo Artigo com Gutenberg — ne4x-framework',
            'artigo' => null,
            'categorias' => $categorias,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * Tela de Edição de Artigo Existente com Gutenberg (GET /admin/blog/{id}/editar).
     *
     * @param array<string, string> $params
     */
    public function adminEditar(Requisicao $requisicao, array $params = []): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $id = (int) ($params['id'] ?? 0);
        $artigo = $this->repositorioArtigos->obterPorId($id, $tenantId);

        if ($artigo === null) {
            return Resposta::redirecionar('/admin/blog');
        }

        $categorias = $this->repositorioCategorias->listar($tenantId);

        $html = $this->gerenciadorVisao->renderizar('cms/editor_gutenberg', [
            'titulo' => 'Editar Artigo #' . $artigo->id . ' — ne4x-framework',
            'artigo' => $artigo,
            'categorias' => $categorias,
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    public function adminSalvar(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;

        $dadosPost = $requisicao->dadosPost ?? [];
        $conteudo = (string) ($dadosPost['conteudo'] ?? '');
        $tempoLeitura = $this->renderizadorGutenberg->calcularTempoLeitura($conteudo);

        $dadosParaSalvar = [
            'id' => filter_var($dadosPost['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'categoria_id' => (int) ($dadosPost['categoria_id'] ?? 1),
            'titulo' => (string) ($dadosPost['titulo'] ?? ''),
            'slug' => (string) ($dadosPost['slug'] ?? ''),
            'resumo' => (string) ($dadosPost['resumo'] ?? ''),
            'imagem_destaque' => (string) ($dadosPost['imagem_destaque'] ?? ''),
            'autor' => (string) ($dadosPost['autor'] ?? 'Equipe Ne4x'),
            'tempo_leitura_minutos' => $tempoLeitura,
            'conteudo' => $conteudo,
            'status' => (string) ($dadosPost['status'] ?? 'rascunho'),
        ];

        if (ContextoTenant::temTenantAtivo()) {
            $permissoes = ContextoTenant::obterAtivo()->metadados['permissoes'] ?? [];
            $somenteRascunho = !in_array('cms.artigos.publicar', $permissoes, true);
            if ($this->repositorioArtigos->salvar($dadosParaSalvar, $tenantId, $somenteRascunho) === 0) {
                return Resposta::html('Artigo indisponível para esta operação.', 404);
            }
        } else {
            $this->repositorioArtigos->salvar($dadosParaSalvar, $tenantId);
        }

        return Resposta::redirecionar('/admin/blog');
    }

    public function adminExcluir(Requisicao $requisicao, array $params = []): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $id = (int) ($params['id'] ?? 0);

        if ($id > 0) {
            $this->repositorioArtigos->excluirLogicamente($id, $tenantId);
        }

        return Resposta::redirecionar('/admin/blog');
    }

    /**
     * Retorna os artigos publicados do tenant ativo em JSON (API REST).
     */
    public function artigos(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $artigos = $this->repositorioArtigos->listarPublicados($tenantId);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => $tenantId,
            'total' => count($artigos),
            'artigos' => array_map(static fn($a): array => [
                'id' => $a->id,
                'titulo' => $a->titulo,
                'slug' => $a->slug,
                'resumo' => $a->resumo,
                'autor' => $a->autor,
                'imagem_destaque' => $a->imagemDestaque,
                'tempo_leitura_minutos' => $a->tempoLeituraMinutos,
                'publicado_em' => $a->publicadoEm,
            ], $artigos),
        ]);
    }

    /**
     * Retorna as categorias de conteúdo cadastradas pelo tenant em JSON (API REST).
     */
    public function categorias(Requisicao $requisicao): Resposta
    {
        $tenantId = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : 1;
        $categorias = $this->repositorioCategorias->listar($tenantId);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => $tenantId,
            'total' => count($categorias),
            'categorias' => array_map(static fn($c): array => [
                'id' => $c->id,
                'nome' => $c->nome,
                'slug' => $c->slug,
                'descricao' => $c->descricao,
            ], $categorias),
        ]);
    }
}
