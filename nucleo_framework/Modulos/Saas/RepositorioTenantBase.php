<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas;

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Banco\RepositorioBase;
use Nucleo\Comum\ExcecaoBanco;
use PDO;

/**
 * Repositório Base com Isolamento Rígido de Locatário (Multi-Tenancy).
 * 
 * Estende o RepositorioBase injetando automaticamente o filtro de 'id_tenant'
 * em todas as consultas, inserções, atualizações e exclusões, prevenindo 100%
 * de qualquer vazamento de dados entre empresas (Cross-Tenant Data Leakage).
 */
abstract class RepositorioTenantBase extends RepositorioBase
{
    /**
     * Nome da coluna discriminadora no banco de dados.
     */
    protected string $colunaTenant = 'id_tenant';

    public function __construct(?ConexaoBanco $conexao = null)
    {
        parent::__construct($conexao);

        // Garante que a coluna de tenant seja permitida no mass assignment interno
        if (!in_array($this->colunaTenant, $this->camposPermitidos, true)) {
            $this->camposPermitidos[] = $this->colunaTenant;
        }
    }

    /**
     * Retorna o ID do tenant ativo a partir do ContextoTenant.
     */
    protected function obterIdTenantAtivo(): int
    {
        return ContextoTenant::obterAtivo()->id;
    }

    /**
     * Busca um registro pelo ID garantindo que pertença estritamente ao tenant ativo.
     */
    public function buscarPorId(int|string $id): ?array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE id = :id AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado !== false ? $resultado : null;
    }

    /**
     * Lista registros aplicando automaticamente o escopo do tenant ativo.
     */
    public function buscarTodos(array $criterios = [], int $limite = 50, int $deslocamento = 0): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE {$this->colunaTenant} = :tenant_escopo";
        $parametros = [':tenant_escopo' => $idTenant];

        if (!empty($criterios)) {
            foreach ($criterios as $campo => $valor) {
                if (in_array($campo, $this->camposPermitidos, true) || $campo === 'id') {
                    if ($campo === $this->colunaTenant) {
                        continue; // Não permite sobrescrever o tenant da sessão
                    }
                    $sql .= " AND {$campo} = :filtro_{$campo}";
                    $parametros[":filtro_{$campo}"] = $valor;
                }
            }
        }

        $sql .= " LIMIT {$limite} OFFSET {$deslocamento}";

        $stmt = $this->pdo()->prepare($sql);
        foreach ($parametros as $param => $val) {
            $stmt->bindValue($param, $val);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Conta a quantidade total de registros pertencentes ao tenant ativo.
     */
    public function contar(array $criterios = []): int
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT COUNT(*) as total FROM {$this->tabela} WHERE {$this->colunaTenant} = :tenant_escopo";
        $parametros = [':tenant_escopo' => $idTenant];

        if (!empty($criterios)) {
            foreach ($criterios as $campo => $valor) {
                if (in_array($campo, $this->camposPermitidos, true) || $campo === 'id') {
                    if ($campo === $this->colunaTenant) {
                        continue;
                    }
                    $sql .= " AND {$campo} = :filtro_{$campo}";
                    $parametros[":filtro_{$campo}"] = $valor;
                }
            }
        }

        $stmt = $this->pdo()->prepare($sql);
        foreach ($parametros as $param => $val) {
            $stmt->bindValue($param, $val);
        }
        $stmt->execute();

        $linha = $stmt->fetch();
        return (int) ($linha['total'] ?? 0);
    }

    /**
     * Insere um registro vinculando-o compulsoriamente ao tenant ativo.
     */
    public function inserir(array $dados): int|string
    {
        // Força o ID do tenant ativo
        $dados[$this->colunaTenant] = $this->obterIdTenantAtivo();

        return parent::inserir($dados);
    }

    /**
     * Atualiza um registro protegendo contra mutações cross-tenant.
     */
    public function atualizar(int|string $id, array $dados): bool
    {
        $idTenant = $this->obterIdTenantAtivo();
        unset($dados[$this->colunaTenant]); // Impede alteração do locatário proprietário

        $dadosFiltrados = $this->filtrarCampos($dados);
        if (empty($dadosFiltrados)) {
            throw new ExcecaoBanco("Mass Assignment Rejeitado: Nenhum campo permitido para atualização na tabela [{$this->tabela}].");
        }

        $definicoes = [];
        foreach (array_keys($dadosFiltrados) as $campo) {
            $definicoes[] = "{$campo} = :{$campo}";
        }

        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = :id AND %s = :tenant_id",
            $this->tabela,
            implode(', ', $definicoes),
            $this->colunaTenant
        );

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        foreach ($dadosFiltrados as $campo => $valor) {
            $stmt->bindValue(":{$campo}", $valor);
        }

        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    /**
     * Remove um registro apenas se pertencer ao tenant ativo.
     */
    public function remover(int|string $id): bool
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "DELETE FROM {$this->tabela} WHERE id = :id AND {$this->colunaTenant} = :tenant_id";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }
}
