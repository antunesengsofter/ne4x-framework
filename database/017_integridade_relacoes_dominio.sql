-- O migrador valida as referências existentes antes de executar o DDL.

-- Cada etapa pode ser retomada após falha. A chave de conversas vem da migração 014.


SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'crm_contatos' AND INDEX_NAME = 'uk_contato_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE crm_contatos ADD UNIQUE KEY uk_contato_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'erp_produtos' AND INDEX_NAME = 'uk_produto_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE erp_produtos ADD UNIQUE KEY uk_produto_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cms_categorias' AND INDEX_NAME = 'uk_categoria_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE cms_categorias ADD UNIQUE KEY uk_categoria_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'trader_ativos' AND INDEX_NAME = 'uk_ativo_empresa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE trader_ativos ADD UNIQUE KEY uk_ativo_empresa (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'com_assinaturas' AND CONSTRAINT_NAME = 'fk_assinatura_empresa_cliente');
SET @ddl := IF(@existe = 0, 'ALTER TABLE com_assinaturas ADD CONSTRAINT fk_assinatura_empresa_cliente FOREIGN KEY (id_tenant, id_cliente)
    REFERENCES crm_contatos (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'crm_negocios' AND CONSTRAINT_NAME = 'fk_negocio_empresa_contato');
SET @ddl := IF(@existe = 0, 'ALTER TABLE crm_negocios ADD CONSTRAINT fk_negocio_empresa_contato FOREIGN KEY (id_tenant, contato_id)
    REFERENCES crm_contatos (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'erp_movimentacoes_estoque' AND CONSTRAINT_NAME = 'fk_movimentacao_empresa_produto');
SET @ddl := IF(@existe = 0, 'ALTER TABLE erp_movimentacoes_estoque ADD CONSTRAINT fk_movimentacao_empresa_produto FOREIGN KEY (id_tenant, produto_id)
    REFERENCES erp_produtos (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cms_artigos' AND CONSTRAINT_NAME = 'fk_artigo_empresa_categoria');
SET @ddl := IF(@existe = 0, 'ALTER TABLE cms_artigos ADD CONSTRAINT fk_artigo_empresa_categoria FOREIGN KEY (id_tenant, categoria_id)
    REFERENCES cms_categorias (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ia_mensagens_chat' AND CONSTRAINT_NAME = 'fk_mensagem_empresa_conversa');
SET @ddl := IF(@existe = 0, 'ALTER TABLE ia_mensagens_chat ADD CONSTRAINT fk_mensagem_empresa_conversa FOREIGN KEY (id_tenant, sessao_id)
    REFERENCES ia_sessoes_chat (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'trader_candles' AND CONSTRAINT_NAME = 'fk_candle_empresa_ativo');
SET @ddl := IF(@existe = 0, 'ALTER TABLE trader_candles ADD CONSTRAINT fk_candle_empresa_ativo FOREIGN KEY (id_tenant, ativo_id)
    REFERENCES trader_ativos (id_tenant, id)', 'SELECT 1');
PREPARE etapa FROM @ddl;
EXECUTE etapa;
DEALLOCATE PREPARE etapa;
