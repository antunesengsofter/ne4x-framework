CREATE TABLE IF NOT EXISTS credenciais_integracao (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    escopo VARCHAR(80) NOT NULL,
    hash_token BINARY(32) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    revogado_em DATETIME NULL,
    FOREIGN KEY (id_tenant) REFERENCES saas_tenants (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
