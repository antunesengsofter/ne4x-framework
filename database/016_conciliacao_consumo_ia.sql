CREATE TABLE IF NOT EXISTS ia_reservas_consumo (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    mes DATE NOT NULL,
    tokens_previstos INT UNSIGNED NOT NULL,
    tokens_confirmados INT UNSIGNED NULL,
    CONSTRAINT fk_reserva_consumo_mes FOREIGN KEY (id_tenant, mes)
        REFERENCES ia_consumo_mensal (id_tenant, mes) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
