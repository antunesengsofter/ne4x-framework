<?php

declare(strict_types=1);

namespace Dados;

use PDO;

/**
 * Migrador DDL e Auxiliar de Indexação da Tabela Vetorial RAG no MySQL InnoDB (Camada dados/).
 *
 * Isola o schema SQL InnoDB (VARBINARY IEEE 754 + FULLTEXT) e as consultas de verificação
 * de deduplicação SHA-256 por locatário.
 */
final class MigradorConhecimentoVetorial
{
    /**
     * Retorna o DDL SQL otimizado para MySQL 8.0+ / MariaDB (InnoDB) com índice FULLTEXT e VARBINARY.
     */
    public static function obterSqlMigracao(): string
    {
        return <<<'SQL'
        CREATE TABLE IF NOT EXISTS ia_conhecimento_vetorial (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT UNSIGNED NOT NULL,
            modulo_origem VARCHAR(32) NOT NULL COMMENT 'crm, erp, cms, saas, trader, ia',
            referencia_id VARCHAR(64) NOT NULL COMMENT 'ID do registro ou slug no modulo de origem',
            titulo VARCHAR(190) NOT NULL,
            conteudo TEXT NOT NULL,
            hash_sha256 CHAR(64) NOT NULL,
            dimensoes SMALLINT UNSIGNED NOT NULL DEFAULT 1536,
            vetor_binario VARBINARY(6144) NOT NULL COMMENT 'Float32 IEEE 754 normalizado L2 via pack(f*)',
            tokens_estimados SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_tenant_hash (id_tenant, modulo_origem, referencia_id, hash_sha256),
            INDEX idx_tenant_modulo (id_tenant, modulo_origem),
            FULLTEXT KEY ft_busca_hibrida (titulo, conteudo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL;
    }

    /**
     * Busca o identificador primário de um trecho já indexado pelo hash SHA-256 no escopo do Tenant.
     */
    public static function buscarIdPorHashTenant(
        PDO $instanciaPdo,
        string $nomeTabela,
        string $colunaTenant,
        int $identificadorTenant,
        string $moduloOrigem,
        string $referenciaId,
        string $hashSha256
    ): ?int {
        $comandoSql = "SELECT id FROM {$nomeTabela}
                       WHERE {$colunaTenant} = :tenant_id
                         AND modulo_origem = :modulo
                         AND referencia_id = :ref
                         AND hash_sha256 = :hash
                       LIMIT 1";

        $declaracao = $instanciaPdo->prepare($comandoSql);
        $declaracao->bindValue(':tenant_id', $identificadorTenant, PDO::PARAM_INT);
        $declaracao->bindValue(':modulo', $moduloOrigem);
        $declaracao->bindValue(':ref', $referenciaId);
        $declaracao->bindValue(':hash', $hashSha256);
        $declaracao->execute();

        $registroEncontrado = $declaracao->fetch(PDO::FETCH_ASSOC);
        if ($registroEncontrado === false || !isset($registroEncontrado['id'])) {
            return null;
        }

        return (int) $registroEncontrado['id'];
    }
}

