<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Repositorios;

use Nucleo\Modulos\Erp\Modelos\Produto;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Catálogo de Produtos do ERP.
 */
class RepositorioProdutos extends RepositorioTenantBase
{
    protected string $tabela = 'erp_produtos';

    protected array $camposPermitidos = [
        'codigo',
        'nome',
        'preco_venda',
        'custo',
        'estoque_atual',
        'estoque_minimo',
        'unidade',
        'ativo',
    ];

    /**
     * Localiza um produto pelo código SKU dentro do tenant ativo.
     */
    public function buscarPorCodigo(string $codigo): ?Produto
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE codigo = :codigo AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':codigo', $codigo);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Produto::deArray($dados) : null;
    }

    /**
     * Localiza um produto pelo ID primário retornando a entidade de domínio.
     */
    public function buscarEntidadePorId(int $id): ?Produto
    {
        $dados = $this->buscarPorId($id);
        return $dados !== null ? Produto::deArray($dados) : null;
    }

    /**
     * Lista todos os produtos pertencentes ao tenant ativo.
     * 
     * @return list<Produto>
     */
    public function listarProdutos(int $limite = 100, int $deslocamento = 0): array
    {
        $linhas = $this->buscarTodos([], $limite, $deslocamento);
        return array_map(static fn(array $l): Produto => Produto::deArray($l), $linhas);
    }

    /**
     * Atualiza o saldo de estoque atual de um produto.
     */
    public function atualizarSaldoEstoque(int $produtoId, float $novoEstoque): bool
    {
        return $this->atualizar($produtoId, [
            'estoque_atual' => $novoEstoque,
        ]);
    }
}
