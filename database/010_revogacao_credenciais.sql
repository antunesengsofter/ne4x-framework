SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tokens_acesso' AND COLUMN_NAME = 'revogado_em');
SET @comando := IF(@existe = 0, 'ALTER TABLE tokens_acesso ADD COLUMN revogado_em DATETIME NULL', 'SELECT 1');
PREPARE migracao FROM @comando;
EXECUTE migracao;
DEALLOCATE PREPARE migracao;

CREATE TABLE IF NOT EXISTS jwt_revogados (
    hash_token BINARY(32) PRIMARY KEY,
    expira_epoch BIGINT NOT NULL,
    INDEX idx_expiracao (expira_epoch)
) ENGINE=InnoDB;
