<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;
use Nucleo\Modulos\Cms\Repositorios\RepositorioCategorias;
use Nucleo\Modulos\Cms\Servicos\ServicoPublicacao;
use Nucleo\Modulos\Saas\ContextoTenant;

/**
 * Controlador de Endpoints do Módulo CMS.
 */
class ControladorCms
{
    private RepositorioArtigos $repositorioArtigos;
    private RepositorioCategorias $repositorioCategorias;
    private ServicoPublicacao $servicoPublicacao;

    public function __construct(
        ?RepositorioArtigos $repArtigos = null,
        ?RepositorioCategorias $repCategorias = null
    ) {
        $this->repositorioArtigos = $repArtigos ?? new RepositorioArtigos();
        $this->repositorioCategorias = $repCategorias ?? new RepositorioCategorias();
        $this->servicoPublicacao = new ServicoPublicacao($this->repositorioArtigos);
    }

    /**
     * Retorna os artigos publicados do tenant ativo.
     */
    public function artigos(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $artigos = $this->repositorioArtigos->listarPublicados();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($artigos),
            'artigos' => array_map(static fn($a): array => [
                'id' => $a->id,
                'titulo' => $a->titulo,
                'slug' => $a->slug,
                'resumo' => $a->resumo,
                'publicado_em' => $a->publicadoEm,
            ], $artigos),
        ]);
    }

    /**
     * Retorna as categorias de conteúdo cadastradas pelo tenant.
     */
    public function categorias(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $categorias = $this->repositorioCategorias->listarCategorias();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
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
