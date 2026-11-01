<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Repositorios;

use Nucleo\Banco\RepositorioBase;
use Nucleo\Modulos\Saas\Modelos\Plano;
use PDO;

/**
 * Repositório Global de Planos de Assinatura.
 */
class RepositorioPlanos extends RepositorioBase
{
    protected string $tabela = 'saas_planos';

    protected array $camposPermitidos = [
        'nome',
        'slug',
        'limite_usuarios',
        'limite_produtos',
        'modulos_liberados',
        'limite_tokens_ia',
    ];


    /**
     * Localiza um plano pelo seu identificador primário.
     */
    public function buscarEntidadePorId(int $id): ?Plano
    {
        $dados = $this->buscarPorId($id);
        return $dados !== null ? Plano::deArray($dados) : null;
    }

    /**
     * Localiza um plano pelo slug (ex: 'starter', 'pro', 'enterprise').
     */
    public function buscarPorSlug(string $slug): ?Plano
    {
        $sql = "SELECT * FROM {$this->tabela} WHERE slug = :slug LIMIT 1";
        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':slug', $slug);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Plano::deArray($dados) : null;
    }

    /**
     * Retorna todos os planos cadastrados como instâncias de Plano.
     * @return list<Plano>
     */
    public function listarPlanos(): array
    {
        $linhas = $this->buscarTodos([], 100);
        return array_map(static fn(array $d): Plano => Plano::deArray($d), $linhas);
    }
}
