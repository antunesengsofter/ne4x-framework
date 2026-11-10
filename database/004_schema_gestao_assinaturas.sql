-- =============================================================================
-- Migration 004: Gestão de Contratos e Assinaturas Recorrentes (CRM / Comercial)
-- Camada: database/
-- Padrão: 100% em Português do Brasil, Multi-Tenant Estrito e Soft Delete
-- =============================================================================

CREATE TABLE IF NOT EXISTS `com_assinaturas` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `id_tenant` INT UNSIGNED NOT NULL,
    `id_cliente` BIGINT UNSIGNED NOT NULL,
    `titulo_plano` VARCHAR(150) NOT NULL,
    `valor_mensal` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `dia_vencimento` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `situacao` ENUM('ativa', 'suspensa', 'cancelada') NOT NULL DEFAULT 'ativa',
    `chave_pix` VARCHAR(255) NULL DEFAULT NULL,
    `codigo_fatura_pix` VARCHAR(255) NULL DEFAULT NULL,
    `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `excluido_em` DATETIME NULL DEFAULT NULL,
    INDEX `idx_assinaturas_tenant_exclusao` (`id_tenant`, `excluido_em`),
    INDEX `idx_assinaturas_tenant_situacao` (`id_tenant`, `situacao`, `excluido_em`),
    INDEX `idx_assinaturas_cliente` (`id_tenant`, `id_cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assegura contatos essenciais para testes determinísticos caso a tabela esteja vazia
INSERT INTO `crm_contatos` (`id`, `id_tenant`, `nome`, `email`, `telefone`, `cargo`, `status`)
VALUES 
(1, 1, 'Carlos Silva', 'carlos.silva@alpha.com.br', '(11) 98765-4321', 'Diretor Financeiro', 'cliente'),
(2, 1, 'Mariana Costa', 'mariana.costa@beta.com.br', '(21) 99887-1122', 'Gerente de TI', 'cliente'),
(3, 2, 'Fernando Dias', 'fernando@globex.com', '(31) 97766-5544', 'COO', 'cliente')
ON DUPLICATE KEY UPDATE 
    `nome` = VALUES(`nome`),
    `email` = VALUES(`email`),
    `status` = VALUES(`status`);

-- Carga inicial idempotente de assinaturas para demonstração e testes
INSERT INTO `com_assinaturas` (`id`, `id_tenant`, `id_cliente`, `titulo_plano`, `valor_mensal`, `dia_vencimento`, `situacao`, `chave_pix`, `codigo_fatura_pix`)
VALUES 
(1, 1, 1, 'Plano Enterprise Cloud Ne4x', 1490.00, 10, 'ativa', 'financeiro@acme.com', '00020126580014BR.GOV.BCB.PIX0119financeiro@acme.com52040000530398654071490.005802BR5916ACME CORPORATION6009SAO PAULO62070503***6304ABCD'),
(2, 1, 2, 'Assinatura Suporte Premium 24/7', 499.90, 5, 'ativa', 'financeiro@acme.com', '00020126580014BR.GOV.BCB.PIX0119financeiro@acme.com5204000053039865406499.905802BR5916ACME CORPORATION6009SAO PAULO62070503***6304WXYZ'),
(3, 2, 3, 'Plano Corporativo Globex', 2850.00, 15, 'ativa', 'cobranca@globex.com', '00020126580014BR.GOV.BCB.PIX0119cobranca@globex.com52040000530398654072850.005802BR5920GLOBEX INTERNATIONAL6009SAO PAULO62070503***63041234')
ON DUPLICATE KEY UPDATE 
    `titulo_plano` = VALUES(`titulo_plano`),
    `valor_mensal` = VALUES(`valor_mensal`),
    `dia_vencimento` = VALUES(`dia_vencimento`),
    `situacao` = VALUES(`situacao`);

