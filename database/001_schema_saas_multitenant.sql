-- =============================================================================
-- Migration 001: Fundação Multi-Tenant SaaS (Engine InnoDB Estrita / utf8mb4)
-- Camada: database/
-- =============================================================================

CREATE TABLE IF NOT EXISTS saas_planos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    slug VARCHAR(64) NOT NULL UNIQUE,
    limite_usuarios INT NOT NULL DEFAULT 5,
    limite_produtos INT NOT NULL DEFAULT 100,
    limite_tokens_ia INT NOT NULL DEFAULT 50000,
    modulos_liberados JSON NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saas_tenants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(64) NOT NULL UNIQUE,
    razao_social VARCHAR(180) NOT NULL,
    documento VARCHAR(32) NOT NULL,
    email VARCHAR(150) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'ativo',
    plano_id INT UNSIGNED NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenant_plano (plano_id),
    INDEX idx_tenant_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

