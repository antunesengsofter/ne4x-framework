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

-- Carga Inicial Idempotente de Planos e Locatários Padrão
INSERT INTO saas_planos (id, nome, slug, limite_usuarios, limite_produtos, limite_tokens_ia, modulos_liberados)
VALUES 
(1, 'Plano Starter', 'starter', 2, 5, 50000, '["crm", "cms"]'),
(2, 'Plano Enterprise', 'enterprise', -1, -1, 1000000, '["saas", "crm", "erp", "cms", "ia", "trader"]')
ON DUPLICATE KEY UPDATE 
    nome = VALUES(nome),
    limite_usuarios = VALUES(limite_usuarios),
    limite_produtos = VALUES(limite_produtos),
    limite_tokens_ia = VALUES(limite_tokens_ia),
    modulos_liberados = VALUES(modulos_liberados);

INSERT INTO saas_tenants (id, slug, razao_social, documento, email, status, plano_id)
VALUES 
(1, 'acme', 'Acme Corporation', '11.222.333/0001-44', 'contato@acme.com', 'ativo', 1),
(2, 'globex', 'Globex International', '99.888.777/0001-66', 'admin@globex.com', 'ativo', 2)
ON DUPLICATE KEY UPDATE 
    razao_social = VALUES(razao_social),
    status = VALUES(status),
    plano_id = VALUES(plano_id);
