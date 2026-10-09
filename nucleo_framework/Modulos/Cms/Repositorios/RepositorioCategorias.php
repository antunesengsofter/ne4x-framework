<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Repositorios;

use Nucleo\Modulos\Cms\Modelos\Categoria;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Categorias do CMS.
 */
class RepositorioCategorias extends RepositorioTenantBase
{
    protected string $tabela = 'cms_categorias';

    protected array $camposPermitidos = [
        'nome',
        'slug',
        'descricao',
    ];

    /**
     * Localiza uma categoria pelo slug dentro do tenant ativo.
     */
    public function buscarPorSlug(string $slug): ?Categoria
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE slug = :slug AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':slug', $slug);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Categoria::deArray($dados) : null;
    }

    /**
     * Lista todas as categorias pertencentes ao tenant ativo.
     * 
     * @return list<Categoria>
     */
    public function listarCategorias(): array
    {
        $linhas = $this->buscarTodos([], 100, 0);
        return array_map(static fn(array $l): Categoria => Categoria::deArray($l), $linhas);
    }
}
