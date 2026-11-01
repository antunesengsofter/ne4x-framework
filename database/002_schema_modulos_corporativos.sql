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
    UNIQUE KEY uk_erp_sku_tenant (id_tenant, codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

