CREATE TABLE IF NOT EXISTS auditoria_acesso (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    correlacao CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    evento VARCHAR(32) NOT NULL,
    status_http SMALLINT UNSIGNED NOT NULL,
    id_tenant INT UNSIGNED NULL,
    id_usuario INT UNSIGNED NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_empresa_evento (id_tenant, criado_em),
    KEY idx_correlacao (correlacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
