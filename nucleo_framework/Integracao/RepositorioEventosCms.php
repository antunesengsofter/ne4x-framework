<?php

declare(strict_types=1);

namespace Nucleo\Integracao;

use Nucleo\Banco\RepositorioBase;
use PDO;

/**
 * Repositório para Persistência e Auditoria de Eventos de CMSs e Webhooks.
 */
class RepositorioEventosCms extends RepositorioBase
{
    protected string $tabela = 'eventos_cms';

    protected array $camposPermitidos = [
        'origem',
        'tipo_evento',
        'payload',
        'status',
    ];

    /**
     * Registra um novo evento recebido via Webhook.
     * 
     * @param array<string, mixed> $dados
     */
    public function registrarEvento(
        string $origem,
        string $tipoEvento,
        array $dados = [],
        string $status = 'concluido'
    ): int {
        return (int) $this->inserir([
            'origem' => mb_substr($origem, 0, 100),
            'tipo_evento' => mb_substr($tipoEvento, 0, 100),
            'payload' => json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status' => mb_substr($status, 0, 50),
        ]);
    }

    /**
     * Retorna os últimos eventos registrados em ordem decrescente.
     * 
     * @return list<array<string, mixed>>
     */
    public function listarUltimosEventos(int $limite = 10): array
    {
        $limiteSeguro = max(1, min(100, $limite));
        $sql = "SELECT id, origem, tipo_evento, status, payload, criado_em 
                FROM {$this->tabela} 
                ORDER BY id DESC 
                LIMIT {$limiteSeguro}";

        $stmt = $this->pdo()->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retorna a contagem total de eventos já processados.
     */
    public function contarEventos(): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->tabela}";
        return (int) $this->pdo()->query($sql)->fetchColumn();
    }
}
