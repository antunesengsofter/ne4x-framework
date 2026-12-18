SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'auditoria_acesso' AND COLUMN_NAME = 'detalhes');
SET @ddl := IF(@existe = 0, 'ALTER TABLE auditoria_acesso ADD COLUMN detalhes JSON NULL', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;
