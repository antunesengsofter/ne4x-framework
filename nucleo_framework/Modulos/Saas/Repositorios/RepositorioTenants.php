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
    public function criarEmpresa(string $slug, string $razaoSocial, string $documento, string $email, int $plano): int
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO saas_tenants (slug, razao_social, documento, email, plano_id)
             SELECT :slug, :nome, :documento, :email, id FROM saas_planos WHERE id = :plano'
        );
        $stmt->execute(['slug' => $slug, 'nome' => $razaoSocial, 'documento' => $documento, 'email' => $email, 'plano' => $plano]);
        if ($stmt->rowCount() !== 1) {
            throw new \DomainException('Plano não encontrado.');
        }
        return (int) $this->pdo()->lastInsertId();
    }

    public function buscarPorSlug(string $slug, bool $bloquear = false): ?Tenant
    {
        $sql = "SELECT * FROM {$this->tabela} WHERE slug = :slug LIMIT 1";
        $stmt = $this->pdo()->prepare($sql . ($bloquear ? ' FOR UPDATE' : ''));
        $stmt->bindValue(':slug', $slug);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Tenant::deArray($dados) : null;
    }

    public function buscarAtivaComPlano(string $slug): ?Tenant
    {
        return $this->buscarAtiva('t.slug = :slug', ['slug' => $slug]);
    }

    public function buscarAtivaComPlanoPorHost(string $host, string $slugPadrao): ?Tenant
    {
        return $this->buscarAtiva(
            't.id = COALESCE(
                (SELECT id_tenant FROM saas_dominios WHERE host = :host),
                (SELECT id FROM saas_tenants WHERE slug = :slug)
            )',
            ['host' => $host, 'slug' => $slugPadrao]
        );
    }

    private function buscarAtiva(string $filtro, array $parametros): ?Tenant
    {
        $consulta = $this->pdo()->prepare("SELECT t.* FROM saas_tenants t JOIN saas_planos p ON p.id = t.plano_id
            WHERE {$filtro} AND t.status = 'ativo'");
        $consulta->execute($parametros);
        $dados = $consulta->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Tenant::deArray($dados) : null;
    }

    public function temPlano(int $empresa): bool
    {
        $consulta = $this->pdo()->prepare('SELECT 1 FROM saas_tenants t JOIN saas_planos p ON p.id = t.plano_id WHERE t.id = :empresa FOR SHARE');
        $consulta->execute(['empresa' => $empresa]);
        return $consulta->fetchColumn() !== false;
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
