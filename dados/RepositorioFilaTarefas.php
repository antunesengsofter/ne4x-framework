<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use PDO;
use Throwable;

/**
 * Repositório PDO para Filas Assíncronas Transacionais InnoDB.
 */
class RepositorioFilaTarefas
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

    public function enfileirar(
        int $idTenant,
        string $canal,
        string $classeTrabalho,
        array $payload,
        int $maxTentativas = 3,
        int $delaySegundos = 0
    ): int {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $executarApos = date('Y-m-d H:i:s', time() + $delaySegundos);

            $sql = 'INSERT INTO fila_tarefas 
                    (id_tenant, canal, classe_trabalho, payload_json, maximo_tentativas, status, executar_apos)
                    VALUES (:id_tenant, :canal, :classe, :payload, :max_tentativas, :status, :executar_apos)';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->bindValue(':canal', $canal, PDO::PARAM_STR);
            $stmt->bindValue(':classe', $classeTrabalho, PDO::PARAM_STR);
            $stmt->bindValue(':payload', json_encode($payload, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
            $stmt->bindValue(':max_tentativas', $maxTentativas, PDO::PARAM_INT);
            $stmt->bindValue(':status', 'pendente', PDO::PARAM_STR);
            $stmt->bindValue(':executar_apos', $executarApos, PDO::PARAM_STR);
            $stmt->execute();

            return (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'enfileirar']);
            return 0;
        }
    }

    /**
     * Reserva a próxima tarefa pendente com lock transacional atômico.
     */
    public function reservarProximaTarefa(string $canal = 'padrao', ?int $idTenant = null): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $filtroTenant = $idTenant !== null ? ' AND f.id_tenant = :id_tenant' : '';

            $sqlBusca = "SELECT f.id FROM fila_tarefas f
                         JOIN saas_tenants t ON t.id = f.id_tenant AND t.status = 'ativo'
                         JOIN saas_planos p ON p.id = t.plano_id
                         WHERE f.status = 'pendente' AND f.canal = :canal AND f.executar_apos <= NOW() {$filtroTenant}
                         ORDER BY f.id ASC LIMIT 1";

            $stmtBusca = $pdo->prepare($sqlBusca);
            $stmtBusca->bindValue(':canal', $canal, PDO::PARAM_STR);
            if ($idTenant !== null) {
                $stmtBusca->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            }
            $stmtBusca->execute();
            $idCandidato = $stmtBusca->fetchColumn();

            if (!$idCandidato) {
                return null;
            }

            // Atualização atômica para garantir posse única da tarefa
            $sqlReserva = "UPDATE fila_tarefas f
                           JOIN saas_tenants t ON t.id = f.id_tenant AND t.status = 'ativo'
                           JOIN saas_planos p ON p.id = t.plano_id
                           SET f.status = 'processando', f.iniciado_em = NOW(), f.tentativas = f.tentativas + 1
                           WHERE f.id = :id AND f.status = 'pendente'";
            $stmtReserva = $pdo->prepare($sqlReserva);
            $stmtReserva->bindValue(':id', (int) $idCandidato, PDO::PARAM_INT);
            $stmtReserva->execute();

            if ($stmtReserva->rowCount() === 0) {
                return null; // Outro worker capturou a tarefa concorrentemente
            }

            // Busca os dados completos da tarefa já reservada
            $sqlDados = 'SELECT * FROM fila_tarefas WHERE id = :id LIMIT 1';
            $stmtDados = $pdo->prepare($sqlDados);
            $stmtDados->bindValue(':id', (int) $idCandidato, PDO::PARAM_INT);
            $stmtDados->execute();

            $tarefa = $stmtDados->fetch(PDO::FETCH_ASSOC);
            return is_array($tarefa) ? $tarefa : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'reservarProximaTarefa']);
            return null;
        }
    }

    public function devolverReserva(int $idTarefa): void
    {
        $stmt = $this->conexaoBanco->obterPdo()->prepare("UPDATE fila_tarefas
            SET status = 'pendente', iniciado_em = NULL, tentativas = tentativas - 1
            WHERE id = :id AND status = 'processando' AND tentativas > 0");
        $stmt->execute(['id' => $idTarefa]);
    }

    public function concluirTarefa(int $idTarefa): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = "UPDATE fila_tarefas 
                    SET status = 'concluido', finalizado_em = NOW(), erro_mensagem = NULL 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $idTarefa, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'concluirTarefa']);
            return false;
        }
    }

    public function falharTarefa(int $idTarefa, string $erroMensagem, bool $reagendar = false, int $backoffSegundos = 60): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $statusFinal = $reagendar ? 'pendente' : 'falhou';
            $executarApos = date('Y-m-d H:i:s', time() + $backoffSegundos);

            $sql = "UPDATE fila_tarefas 
                    SET status = :status, erro_mensagem = :erro, executar_apos = :executar_apos, finalizado_em = NOW() 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':status', $statusFinal, PDO::PARAM_STR);
            $stmt->bindValue(':erro', mb_substr($erroMensagem, 0, 1000), PDO::PARAM_STR);
            $stmt->bindValue(':executar_apos', $executarApos, PDO::PARAM_STR);
            $stmt->bindValue(':id', $idTarefa, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'falharTarefa']);
            return false;
        }
    }

    public function contarPorStatus(?string $canal = null): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $filtroCanal = $canal !== null ? ' WHERE canal = :canal' : '';
            $sql = "SELECT status, COUNT(*) as total FROM fila_tarefas {$filtroCanal} GROUP BY status";

            $stmt = $pdo->prepare($sql);
            if ($canal !== null) {
                $stmt->bindValue(':canal', $canal, PDO::PARAM_STR);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'contarPorStatus']);
            return [];
        }
    }
}

