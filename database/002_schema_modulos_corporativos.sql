-- =============================================================================
-- Migration 002: Módulos Corporativos Multi-Tenant (CRM, ERP, CMS, IA, Trader)
-- Camada: database/
-- =============================================================================

CREATE TABLE IF NOT EXISTS crm_contatos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(40) DEFAULT NULL,
    cargo VARCHAR(100) DEFAULT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'lead',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_crm_contatos_tenant (id_tenant, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crm_negocios (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    contato_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    valor DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    estagio VARCHAR(40) NOT NULL DEFAULT 'prospeccao',
    probabilidade TINYINT UNSIGNED NOT NULL DEFAULT 20,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_crm_negocios_tenant (id_tenant, estagio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS erp_produtos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    codigo VARCHAR(64) NOT NULL,
    nome VARCHAR(180) NOT NULL,
    preco_venda DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    custo DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    estoque_atual DECIMAL(14, 3) NOT NULL DEFAULT 0.000,
    estoque_minimo DECIMAL(14, 3) NOT NULL DEFAULT 0.000,
    unidade VARCHAR(16) NOT NULL DEFAULT 'UN',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_erp_sku_tenant (id_tenant, codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS erp_movimentacoes_estoque (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    produto_id BIGINT UNSIGNED NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    quantidade DECIMAL(12, 4) NOT NULL,
    motivo VARCHAR(255) NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_erp_mov_tenant (id_tenant, produto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    descricao TEXT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cms_cat_tenant (id_tenant, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_artigos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    categoria_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    resumo TEXT NULL,
    conteudo LONGTEXT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'rascunho',
    publicado_em DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cms_art_tenant (id_tenant, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_sessoes_chat (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    modelo VARCHAR(100) NOT NULL DEFAULT 'gemini-2.5-pro',
    temperatura DECIMAL(3, 2) NOT NULL DEFAULT 0.70,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ia_sessoes_tenant (id_tenant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_mensagens_chat (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    sessao_id BIGINT UNSIGNED NOT NULL,
    papel VARCHAR(30) NOT NULL,
    conteudo LONGTEXT NOT NULL,
    tokens_estimados INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ia_msg_tenant (id_tenant, sessao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trader_ativos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    simbolo VARCHAR(30) NOT NULL,
    nome VARCHAR(150) NOT NULL,
    tipo VARCHAR(50) NOT NULL DEFAULT 'acao',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trader_ativos_tenant (id_tenant, simbolo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trader_candles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    ativo_id INT UNSIGNED NOT NULL,
    timestamp BIGINT NOT NULL,
    abertura DECIMAL(16, 4) NOT NULL,
    maxima DECIMAL(16, 4) NOT NULL,
    minima DECIMAL(16, 4) NOT NULL,
    fechamento DECIMAL(16, 4) NOT NULL,
    volume DECIMAL(20, 4) NOT NULL DEFAULT 0.0000,
    INDEX idx_trader_candles_tenant (id_tenant, ativo_id, timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS eventos_cms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    origem VARCHAR(100) NOT NULL,
    tipo_evento VARCHAR(100) NOT NULL,
    payload LONGTEXT NULL,
    status VARCHAR(50) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ia_conhecimento_vetorial (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tenant INT UNSIGNED NOT NULL,
    modulo_origem VARCHAR(32) NOT NULL,
    referencia_id VARCHAR(64) NOT NULL,
    titulo VARCHAR(190) NOT NULL,
    conteudo TEXT NOT NULL,
    hash_sha256 CHAR(64) NOT NULL,
    dimensoes SMALLINT UNSIGNED NOT NULL DEFAULT 1536,
    vetor_binario VARBINARY(6144) NOT NULL,
    tokens_estimados SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_tenant_hash (id_tenant, modulo_origem, referencia_id, hash_sha256),
    INDEX idx_tenant_modulo (id_tenant, modulo_origem),
    FULLTEXT KEY ft_busca_hibrida (titulo, conteudo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
