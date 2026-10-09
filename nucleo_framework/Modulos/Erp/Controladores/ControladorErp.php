<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Erp\Repositorios\RepositorioEstoque;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Saas\ContextoTenant;

/**
 * Controlador de Endpoints do Módulo ERP.
 */
class ControladorErp
{
    private RepositorioProdutos $repositorioProdutos;
    private RepositorioEstoque $repositorioEstoque;
    private ServicoEstoque $servicoEstoque;

    public function __construct(
        ?RepositorioProdutos $repProdutos = null,
        ?RepositorioEstoque $repEstoque = null
    ) {
        $this->repositorioProdutos = $repProdutos ?? new RepositorioProdutos();
        $this->repositorioEstoque = $repEstoque ?? new RepositorioEstoque();
        $this->servicoEstoque = new ServicoEstoque($this->repositorioProdutos, $this->repositorioEstoque);
    }

    /**
     * Retorna a lista de produtos em catálogo do tenant.
     */
    public function produtos(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $produtos = $this->repositorioProdutos->listarProdutos();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($produtos),
            'produtos' => array_map(static fn($p): array => [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nome' => $p->nome,
                'preco_venda' => $p->precoVenda,
                'custo' => $p->custo,
                'estoque_atual' => $p->estoqueAtual,
                'unidade' => $p->unidade,
                'alerta_minimo' => $p->estaAbaixoDoMinimo(),
            ], $produtos),
        ]);
    }

    /**
     * Retorna o resumo consolidado de valor e estoque do inventário.
     */
    public function inventario(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $resumo = $this->servicoEstoque->calcularResumoFinanceiroEstoque();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'inventario' => $resumo,
        ]);
    }
}
