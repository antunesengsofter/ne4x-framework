<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Repositorios;

use Nucleo\Modulos\Crm\Modelos\Negocio;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Negócios / Oportunidades do CRM.
 */
class RepositorioNegocios extends RepositorioTenantBase
{
    protected string $tabela = 'crm_negocios';

    protected array $camposPermitidos = [
        'contato_id',
        'titulo',
        'valor',
        'estagio',
        'probabilidade',
    ];

    /**
     * Retorna a lista de negócios filtrados por estágio no funil.
     * 
     * @return list<Negocio>
     */
    public function listarPorEstagio(string $estagio): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE estagio = :estagio AND {$this->colunaTenant} = :tenant_id ORDER BY valor DESC";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':estagio', $estagio);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $l): Negocio => Negocio::deArray($l), $linhas);
    }

    /**
     * Retorna todos os negócios do tenant ativo.
     * 
     * @return list<Negocio>
     */
    public function listarTodosNegocios(): array
    {
        $linhas = $this->buscarTodos([], 200, 0);
        return array_map(static fn(array $l): Negocio => Negocio::deArray($l), $linhas);
    }

    /**
     * Atualiza o estágio e probabilidade de um negócio pertencente ao tenant ativo.
     */
    public function mudarEstagio(int $negocioId, string $novoEstagio, int $novaProbabilidade): bool
    {
        return $this->atualizar($negocioId, [
            'estagio' => $novoEstagio,
            'probabilidade' => $novaProbabilidade,
        ]);
    }
}
