<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Repositorios;

use Nucleo\Modulos\Erp\Modelos\MovimentacaoEstoque;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Movimentações de Estoque (Kardex).
 */
class RepositorioEstoque extends RepositorioTenantBase
{
    protected string $tabela = 'erp_movimentacoes_estoque';

    protected array $camposPermitidos = [
        'produto_id',
        'tipo',
        'quantidade',
        'motivo',
    ];

    /**
     * Retorna o histórico de movimentações de um determinado produto.
     * 
     * @return list<MovimentacaoEstoque>
     */
    public function listarPorProduto(int $produtoId, int $limite = 50): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE produto_id = :prod_id AND {$this->colunaTenant} = :tenant_id ORDER BY id DESC LIMIT :limite";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':prod_id', $produtoId, PDO::PARAM_INT);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $l): MovimentacaoEstoque => MovimentacaoEstoque::deArray($l), $linhas);
    }
}
