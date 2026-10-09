<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Repositorios;

use Nucleo\Banco\RepositorioBase;
use Nucleo\Modulos\Saas\Modelos\Tenant;
use PDO;

/**
 * Repositório Global de Empresas Locatárias (Tenants).
 */
class RepositorioTenants extends RepositorioBase
{
    protected string $tabela = 'saas_tenants';

    protected array $camposPermitidos = [
        'slug',
        'razao_social',
        'documento',
        'email',
        'status',
        'plano_id',
    ];

    /**
     * Localiza um tenant pelo seu slug identificador único.
     */
    public function buscarPorSlug(string $slug): ?Tenant
    {
        $sql = "SELECT * FROM {$this->tabela} WHERE slug = :slug LIMIT 1";
        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':slug', $slug);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Tenant::deArray($dados) : null;
    }

    /**
     * Localiza um tenant pelo ID primário retornando a entidade tipada.
     */
    public function buscarEntidadePorId(int $id): ?Tenant
    {
        $dados = $this->buscarPorId($id);
        return $dados !== null ? Tenant::deArray($dados) : null;
    }
}
