CREATE TABLE IF NOT EXISTS ia_conversas_proprietarios (
    id_tenant INT UNSIGNED NOT NULL,
    id_conversa BIGINT UNSIGNED NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_tenant, id_conversa),
    KEY idx_conversa_usuario (id_tenant, id_usuario, id_conversa),
    FOREIGN KEY (id_conversa) REFERENCES ia_sessoes_chat (id) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
