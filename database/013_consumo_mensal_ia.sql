CREATE TABLE IF NOT EXISTS ia_consumo_mensal (
    id_tenant INT UNSIGNED NOT NULL,
    mes DATE NOT NULL,
    tokens_reservados BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_tenant, mes),
    FOREIGN KEY (id_tenant) REFERENCES saas_tenants (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
