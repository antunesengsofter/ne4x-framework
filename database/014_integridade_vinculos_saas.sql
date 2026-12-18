-- O migrador verifica vínculos legados antes de executar qualquer etapa desta migração.
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'usuarios_papeis' AND COLUMN_NAME = 'id_tenant');
SET @ddl := IF(@existe = 0, 'ALTER TABLE usuarios_papeis ADD COLUMN id_tenant INT UNSIGNED NULL', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

UPDATE usuarios_papeis up JOIN usuarios u ON u.id = up.id_usuario
SET up.id_tenant = u.id_tenant WHERE up.id_tenant IS NULL;
ALTER TABLE usuarios_papeis MODIFY id_tenant INT UNSIGNED NOT NULL;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'usuarios' AND INDEX_NAME = 'uk_usuario_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE usuarios ADD UNIQUE KEY uk_usuario_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'papeis' AND INDEX_NAME = 'uk_papel_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE papeis ADD UNIQUE KEY uk_papel_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ia_sessoes_chat' AND INDEX_NAME = 'uk_conversa_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE ia_sessoes_chat ADD UNIQUE KEY uk_conversa_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'usuarios_papeis' AND CONSTRAINT_NAME = 'fk_up_empresa_usuario');
SET @ddl := IF(@existe = 0, 'ALTER TABLE usuarios_papeis ADD CONSTRAINT fk_up_empresa_usuario FOREIGN KEY (id_tenant, id_usuario) REFERENCES usuarios (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'usuarios_papeis' AND CONSTRAINT_NAME = 'fk_up_empresa_papel');
SET @ddl := IF(@existe = 0, 'ALTER TABLE usuarios_papeis ADD CONSTRAINT fk_up_empresa_papel FOREIGN KEY (id_tenant, id_papel) REFERENCES papeis (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'papeis_permissoes' AND CONSTRAINT_NAME = 'fk_pp_papel');
SET @ddl := IF(@existe = 0, 'ALTER TABLE papeis_permissoes ADD CONSTRAINT fk_pp_papel FOREIGN KEY (id_papel) REFERENCES papeis (id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'papeis_permissoes' AND CONSTRAINT_NAME = 'fk_pp_permissao');
SET @ddl := IF(@existe = 0, 'ALTER TABLE papeis_permissoes ADD CONSTRAINT fk_pp_permissao FOREIGN KEY (id_permissao) REFERENCES permissoes (id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tokens_acesso' AND CONSTRAINT_NAME = 'fk_tokens_empresa_usuario');
SET @ddl := IF(@existe = 0, 'ALTER TABLE tokens_acesso ADD CONSTRAINT fk_tokens_empresa_usuario FOREIGN KEY (id_tenant, id_usuario) REFERENCES usuarios (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ia_conversas_proprietarios' AND CONSTRAINT_NAME = 'fk_conversa_empresa_usuario');
SET @ddl := IF(@existe = 0, 'ALTER TABLE ia_conversas_proprietarios ADD CONSTRAINT fk_conversa_empresa_usuario FOREIGN KEY (id_tenant, id_usuario) REFERENCES usuarios (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ia_conversas_proprietarios' AND CONSTRAINT_NAME = 'fk_proprietario_empresa_conversa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE ia_conversas_proprietarios ADD CONSTRAINT fk_proprietario_empresa_conversa FOREIGN KEY (id_tenant, id_conversa) REFERENCES ia_sessoes_chat (id_tenant, id) ON DELETE CASCADE', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;
