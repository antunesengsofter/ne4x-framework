-- Atende a contagem de artigos ativos e a listagem pública por data.
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cms_artigos' AND INDEX_NAME = 'idx_cms_artigos_empresa_publicacao');
SET @ddl := IF(@existe = 0, 'ALTER TABLE cms_artigos
    ADD INDEX idx_cms_artigos_empresa_publicacao (id_tenant, excluido_em, status, publicado_em)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;
