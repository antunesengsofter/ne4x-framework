-- ==============================================================================
-- Schema DDL: Infraestrutura Core — ne4x-framework
-- Módulo: Autenticação, RBAC, Tokens de Acesso e Filas Transacionais InnoDB
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `id_tenant` INT UNSIGNED NOT NULL DEFAULT 1,
    `nome` VARCHAR(150) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `hash_senha` VARCHAR(255) NOT NULL,
    `segredo_2fa` VARCHAR(64) NULL DEFAULT NULL,
    `habilitado_2fa` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('ativo', 'inativo', 'bloqueado') NOT NULL DEFAULT 'ativo',
    `tentativas_login_falhas` INT NOT NULL DEFAULT 0,
    `bloqueado_ate` DATETIME NULL DEFAULT NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_tenant_email` (`id_tenant`, `email`),
    KEY `idx_usuarios_tenant_status` (`id_tenant`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tokens_acesso` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `id_tenant` INT UNSIGNED NOT NULL DEFAULT 1,
    `id_usuario` INT UNSIGNED NOT NULL,
    `nome_token` VARCHAR(100) NOT NULL,
    `hash_token` VARCHAR(64) NOT NULL UNIQUE,
    `escopos` TEXT NULL DEFAULT NULL,
    `expiracao` DATETIME NULL DEFAULT NULL,
    `ultimo_uso` DATETIME NULL DEFAULT NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_tokens_usuario` (`id_usuario`),
    KEY `idx_tokens_tenant` (`id_tenant`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `papeis` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `id_tenant` INT UNSIGNED NOT NULL DEFAULT 1,
    `nome_papel` VARCHAR(50) NOT NULL,
    `descricao` VARCHAR(255) NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_tenant_papel` (`id_tenant`, `nome_papel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissoes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome_permissao` VARCHAR(100) NOT NULL UNIQUE,
    `descricao` VARCHAR(255) NULL,
    `modulo` VARCHAR(50) NOT NULL DEFAULT 'sistema'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `papeis_permissoes` (
    `id_papel` INT UNSIGNED NOT NULL,
    `id_permissao` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_papel`, `id_permissao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuarios_papeis` (
    `id_usuario` INT UNSIGNED NOT NULL,
    `id_papel` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_usuario`, `id_papel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fila_tarefas` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `id_tenant` INT UNSIGNED NOT NULL DEFAULT 1,
    `canal` VARCHAR(50) NOT NULL DEFAULT 'padrao',
    `classe_trabalho` VARCHAR(255) NOT NULL,
    `payload_json` LONGTEXT NOT NULL,
    `tentativas` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `maximo_tentativas` SMALLINT UNSIGNED NOT NULL DEFAULT 3,
    `status` ENUM('pendente', 'processando', 'concluido', 'falhou') NOT NULL DEFAULT 'pendente',
    `erro_mensagem` TEXT NULL DEFAULT NULL,
    `executar_apos` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `iniciado_em` DATETIME NULL DEFAULT NULL,
    `finalizado_em` DATETIME NULL DEFAULT NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_fila_status_canal_tempo` (`status`, `canal`, `executar_apos`),
    KEY `idx_fila_tenant` (`id_tenant`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

