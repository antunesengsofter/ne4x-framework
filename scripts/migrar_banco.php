<?php

declare(strict_types=1);

/**
 * Script de Provisionamento e Migração do Banco de Dados MySQL / MariaDB.
 * 
 * Cria o banco 'ne4x_banco' e todas as tabelas corporativas com engine InnoDB
 * e charset utf8mb4_unicode_ci no ambiente de desenvolvimento local (MySQL 8.4 em C:\database\mysql).
 */

$host = '127.0.0.1';
$porta = 3306;
$usuario = 'root';
$senha = '';
$nomeBanco = 'ne4x_banco';

echo "🚀 Iniciando provisionamento do banco de dados MySQL...\n";

try {
    // 1. Conexão administrativa inicial (sem especificar database)
    $dsnInicial = "mysql:host={$host};port={$porta};charset=utf8mb4";
    $pdoAdmin = new PDO($dsnInicial, $usuario, $senha, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 2. Criação do Banco de Dados se não existir
    $pdoAdmin->exec("
        CREATE DATABASE IF NOT EXISTS `{$nomeBanco}` 
        CHARACTER SET utf8mb4 
        COLLATE utf8mb4_unicode_ci;
    ");
    echo "   [OK] Banco de dados '{$nomeBanco}' criado/verificado com sucesso.\n";

    // 3. Conexão direta ao banco criado
    $dsnBanco = "mysql:host={$host};port={$porta};dbname={$nomeBanco};charset=utf8mb4";
    $pdo = new PDO($dsnBanco, $usuario, $senha, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // 4. Criação das Tabelas do Framework com Engine InnoDB
    $ddl = "
        -- Eventos de Integração e Webhooks
        CREATE TABLE IF NOT EXISTS eventos_cms (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            origem VARCHAR(100) NOT NULL,
            tipo_evento VARCHAR(100) NOT NULL,
            payload LONGTEXT NULL,
            status VARCHAR(50) NOT NULL,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- Planos SaaS
        CREATE TABLE IF NOT EXISTS saas_planos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            limite_usuarios INT NOT NULL,
            limite_produtos INT NOT NULL,
            modulos_liberados JSON NOT NULL,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- Tenants / Empresas Locatárias
        CREATE TABLE IF NOT EXISTS saas_tenants (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(100) NOT NULL UNIQUE,
            razao_social VARCHAR(255) NOT NULL,
            documento VARCHAR(30) NULL,
            email VARCHAR(255) NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'ativo',
            plano_id INT UNSIGNED NOT NULL,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tenants_slug (slug),
            INDEX idx_tenants_plano (plano_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- CRM: Contatos
        CREATE TABLE IF NOT EXISTS crm_contatos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT UNSIGNED NOT NULL,
            nome VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            telefone VARCHAR(50) NULL,
            cargo VARCHAR(100) NULL,
            empresa_nome VARCHAR(255) NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'prospect',
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_crm_contatos_tenant (id_tenant, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- CRM: Negócios (Pipeline de Vendas)
        CREATE TABLE IF NOT EXISTS crm_negocios (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT UNSIGNED NOT NULL,
            contato_id BIGINT UNSIGNED NOT NULL,
            titulo VARCHAR(255) NOT NULL,
            valor DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
            estagio VARCHAR(50) NOT NULL DEFAULT 'prospeccao',
            probabilidade INT NOT NULL DEFAULT 20,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_crm_negocios_tenant (id_tenant, estagio)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- ERP: Catálogo de Produtos
        CREATE TABLE IF NOT EXISTS erp_produtos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT UNSIGNED NOT NULL,
            codigo VARCHAR(100) NOT NULL,
            nome VARCHAR(255) NOT NULL,
            preco_venda DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
            custo DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
            estoque_atual DECIMAL(12, 4) NOT NULL DEFAULT 0.0000,
            estoque_minimo DECIMAL(12, 4) NOT NULL DEFAULT 0.0000,
            unidade VARCHAR(20) NOT NULL DEFAULT 'UN',
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_erp_produtos_tenant (id_tenant, codigo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- ERP: Kardex / Movimentações de Estoque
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

        -- CMS: Categorias
        CREATE TABLE IF NOT EXISTS cms_categorias (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT UNSIGNED NOT NULL,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            descricao TEXT NULL,
            criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cms_cat_tenant (id_tenant, slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- CMS: Artigos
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

        -- IA: Sessões de Chat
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

        -- IA: Mensagens de Chat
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

        -- Trader: Ativos Financeiros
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

        -- Trader: Candles de Séries Temporais (OHLCV)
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
    ";

    $pdo->exec($ddl);
    echo "   [OK] Todas as 13 tabelas relacionais em InnoDB foram provisionadas.\n";

    // 5. Carga de Planos Padrão (Idempotente)
    $pdo->exec("
        INSERT INTO saas_planos (id, nome, slug, limite_usuarios, limite_produtos, modulos_liberados)
        VALUES 
        (1, 'Plano Starter', 'starter', 2, 5, '[\"crm\", \"cms\"]'),
        (2, 'Plano Enterprise', 'enterprise', -1, -1, '[\"saas\", \"crm\", \"erp\", \"cms\", \"ia\", \"trader\"]')
        ON DUPLICATE KEY UPDATE 
            nome = VALUES(nome),
            limite_usuarios = VALUES(limite_usuarios),
            limite_produtos = VALUES(limite_produtos),
            modulos_liberados = VALUES(modulos_liberados);
    ");

    // 6. Carga de Locatários Padrão (Idempotente)
    $pdo->exec("
        INSERT INTO saas_tenants (id, slug, razao_social, documento, email, status, plano_id)
        VALUES 
        (1, 'acme', 'Acme Corporation', '11.222.333/0001-44', 'contato@acme.com', 'ativo', 1),
        (2, 'globex', 'Globex International', '99.888.777/0001-66', 'admin@globex.com', 'ativo', 2)
        ON DUPLICATE KEY UPDATE 
            razao_social = VALUES(razao_social),
            status = VALUES(status),
            plano_id = VALUES(plano_id);
    ");
    echo "   [OK] Locatários e Planos padrão carregados no MySQL.\n";

    echo "🎉 PROVISIONAMENTO DO MYSQL CONCLUÍDO COM 100% DE SUCESSO!\n";
} catch (Throwable $e) {
    echo "❌ ERRO NO PROVISIONAMENTO: " . $e->getMessage() . "\n";
    exit(1);
}
