CREATE TABLE IF NOT EXISTS cms_eventos_empresa (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    origem VARCHAR(100) NOT NULL,
    evento VARCHAR(100) NOT NULL,
    dados JSON NOT NULL,
    recebido_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_empresa_evento (id_tenant, digest),
    digest BINARY(32) NOT NULL,
    FOREIGN KEY (id_tenant) REFERENCES saas_tenants (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (nome_permissao, modulo) VALUES ('cms.eventos.visualizar', 'cms')
ON DUPLICATE KEY UPDATE modulo = VALUES(modulo);
