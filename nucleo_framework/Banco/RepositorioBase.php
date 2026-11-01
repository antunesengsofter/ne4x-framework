<?php

declare(strict_types=1);

namespace Nucleo\Banco;

use PDO;
use Throwable;
use Nucleo\Comum\ExcecaoBanco;

/**
 * Repositório Abstrato Base para Persistência Segura com PDO.
 *
 * Implementa Prepared Statements estritos, proteção contra Mass Assignment
 * e transações ACID seguras.
 */
abstract class RepositorioBase
{
    protected string $tabela;

    /** @var array<int, string> */
    protected array $camposPermitidos = [];

    protected ConexaoBanco $conexao;

    public function __construct(?ConexaoBanco $conexao = null)
    {
        $this->conexao = $conexao ?? ConexaoBanco::obterInstancia();

        if (method_exists($this, 'obterNomeTabela') && (!isset($this->tabela) || $this->tabela === '')) {
            $this->tabela = (string) $this->obterNomeTabela();
        }
        if (method_exists($this, 'obterCamposPermitidos') && empty($this->camposPermitidos)) {
            $this->camposPermitidos = (array) $this->obterCamposPermitidos();
        }
    }

    protected function pdo(): PDO
    {
        return $this->conexao->obterPdo();
    }

    public function buscarPorId(int|string $id): ?array
    {
        $stmt = $this->pdo()->prepare("SELECT * FROM {$this->tabela} WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado !== false ? $resultado : null;
    }

    public function buscarTodos(array $criterios = [], int $limite = 50, int $deslocamento = 0): array
    {
        $sql = "SELECT * FROM {$this->tabela}";
        $parametros = [];

        if (!empty($criterios)) {
            $clausulas = [];
            foreach ($criterios as $campo => $valor) {
                if (in_array($campo, $this->camposPermitidos, true) || $campo === 'id') {
                    $clausulas[] = "{$campo} = :filtro_{$campo}";
                    $parametros[":filtro_{$campo}"] = $valor;
                }
            }
            if (!empty($clausulas)) {
                $sql .= ' WHERE ' . implode(' AND ', $clausulas);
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

    public function inserir(array $dados): int|string
    {
        $dadosFiltrados = $this->filtrarCampos($dados);
        if (empty($dadosFiltrados)) {
            throw new ExcecaoBanco("Mass Assignment Rejeitado: Nenhum campo permitido para inserção na tabela [{$this->tabela}].");
        }

        $colunas = array_keys($dadosFiltrados);
        $placeholders = array_map(static fn(string $col): string => ":{$col}", $colunas);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->tabela,
            implode(', ', $colunas),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo()->prepare($sql);
        foreach ($dadosFiltrados as $campo => $valor) {
            $stmt->bindValue(":{$campo}", $valor);
        }

        $stmt->execute();
        return $this->pdo()->lastInsertId();
    }

    public function atualizar(int|string $id, array $dados): bool
    {
        $dadosFiltrados = $this->filtrarCampos($dados);
        if (empty($dadosFiltrados)) {
            throw new ExcecaoBanco("Mass Assignment Rejeitado: Nenhum campo permitido para atualização na tabela [{$this->tabela}].");
        }

        $definicoes = [];
        foreach (array_keys($dadosFiltrados) as $campo) {
            $definicoes[] = "{$campo} = :{$campo}";
        }

        $sql = sprintf('UPDATE %s SET %s WHERE id = :id', $this->tabela, implode(', ', $definicoes));
        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':id', $id);
        foreach ($dadosFiltrados as $campo => $valor) {
            $stmt->bindValue(":{$campo}", $valor);
        }

        return $stmt->execute();
    }

    public function remover(int|string $id): bool
    {
        $stmt = $this->pdo()->prepare("DELETE FROM {$this->tabela} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function executarTransacional(callable $operacao): mixed
    {
        $this->pdo()->beginTransaction();

        try {
            $resultado = $operacao($this);
            $this->pdo()->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($this->pdo()->inTransaction()) {
                $this->pdo()->rollBack();
            }
            throw $e;
        }
    }

    protected function filtrarCampos(array $dados): array
    {
        $filtrados = [];
        foreach ($this->camposPermitidos as $campo) {
            if (array_key_exists($campo, $dados)) {
                $filtrados[$campo] = $dados[$campo];
            }
        }
        return $filtrados;
    }
}
