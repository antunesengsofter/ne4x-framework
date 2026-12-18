<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use Throwable;

final class RepositorioCatalogoModelos
{
    public function atualizar(array $catalogo, int $tenantId): void
    {
        try {
            $pdo = ConexaoBanco::obterInstancia()->obterPdo();

            // Criação idempotente da tabela caso não exista
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS ia_modelos_catalogo (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    id_tenant INT UNSIGNED NOT NULL DEFAULT 1,
                    provedor VARCHAR(32) NOT NULL,
                    modelo_id VARCHAR(128) NOT NULL,
                    nome_exibicao VARCHAR(191) NOT NULL,
                    limite_contexto INT UNSIGNED NULL,
                    metadados_json JSON NULL,
                    ativo TINYINT(1) NOT NULL DEFAULT 1,
                    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_tenant_modelo (id_tenant, provedor, modelo_id),
                    INDEX idx_tenant_ativo (id_tenant, ativo)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
            );

            $stmt = $pdo->prepare(
                "INSERT INTO ia_modelos_catalogo
                    (id_tenant, provedor, modelo_id, nome_exibicao, limite_contexto, metadados_json, ativo)
                 VALUES
                    (:id_tenant, :provedor, :modelo_id, :nome_exibicao, :limite_contexto, :metadados_json, 1)
                 ON DUPLICATE KEY UPDATE
                    nome_exibicao = VALUES(nome_exibicao),
                    limite_contexto = VALUES(limite_contexto),
                    metadados_json = VALUES(metadados_json),
                    ativo = 1,
                    atualizado_em = NOW();"
            );

            foreach ($catalogo as $item) {
                $stmt->execute([
                    'id_tenant' => $tenantId,
                    'provedor' => $item['provedor'] ?? 'desconhecido',
                    'modelo_id' => $item['id_puro'] ?? $item['id'],
                    'nome_exibicao' => $item['nome'] ?? $item['id'],
                    'limite_contexto' => $item['limite_contexto'] ?? $item['limite_entrada_tokens'] ?? null,
                    'metadados_json' => json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('IA_CATALOGO_DB', $e, ['tenant_id' => $tenantId]);
        }
    }
}
