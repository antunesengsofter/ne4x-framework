-- =============================================================================
-- Migration 005: Módulo CMS Corporativo com Editor de Blocos Gutenberg
-- Camada: database/
-- Padrão: 100% em Português do Brasil, Multi-Tenant Estrito e Soft Delete
-- =============================================================================

-- 1. Garante colunas de atualização e soft delete na tabela de categorias
SET @existe_col_cat_del := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_categorias' AND COLUMN_NAME = 'excluido_em');
SET @sql_cat_del := IF(@existe_col_cat_del = 0, 'ALTER TABLE `cms_categorias` ADD COLUMN `excluido_em` DATETIME NULL DEFAULT NULL AFTER `criado_em`', 'SELECT 1');
PREPARE stmt_cat_del FROM @sql_cat_del; EXECUTE stmt_cat_del; DEALLOCATE PREPARE stmt_cat_del;

SET @existe_col_cat_att := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_categorias' AND COLUMN_NAME = 'atualizado_em');
SET @sql_cat_att := IF(@existe_col_cat_att = 0, 'ALTER TABLE `cms_categorias` ADD COLUMN `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `criado_em`', 'SELECT 1');
PREPARE stmt_cat_att FROM @sql_cat_att; EXECUTE stmt_cat_att; DEALLOCATE PREPARE stmt_cat_att;

-- 2. Garante colunas de imagem, autor, tempo de leitura e soft delete na tabela de artigos
SET @existe_col_art_img := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_artigos' AND COLUMN_NAME = 'imagem_destaque');
SET @sql_art_img := IF(@existe_col_art_img = 0, 'ALTER TABLE `cms_artigos` ADD COLUMN `imagem_destaque` VARCHAR(255) NULL DEFAULT NULL AFTER `resumo`', 'SELECT 1');
PREPARE stmt_art_img FROM @sql_art_img; EXECUTE stmt_art_img; DEALLOCATE PREPARE stmt_art_img;

SET @existe_col_art_aut := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_artigos' AND COLUMN_NAME = 'autor');
SET @sql_art_aut := IF(@existe_col_art_aut = 0, 'ALTER TABLE `cms_artigos` ADD COLUMN `autor` VARCHAR(100) NOT NULL DEFAULT \'Equipe Ne4x\' AFTER `imagem_destaque`', 'SELECT 1');
PREPARE stmt_art_aut FROM @sql_art_aut; EXECUTE stmt_art_aut; DEALLOCATE PREPARE stmt_art_aut;

SET @existe_col_art_tmp := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_artigos' AND COLUMN_NAME = 'tempo_leitura_minutos');
SET @sql_art_tmp := IF(@existe_col_art_tmp = 0, 'ALTER TABLE `cms_artigos` ADD COLUMN `tempo_leitura_minutos` INT UNSIGNED NOT NULL DEFAULT 3 AFTER `autor`', 'SELECT 1');
PREPARE stmt_art_tmp FROM @sql_art_tmp; EXECUTE stmt_art_tmp; DEALLOCATE PREPARE stmt_art_tmp;

SET @existe_col_art_del := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_artigos' AND COLUMN_NAME = 'excluido_em');
SET @sql_art_del := IF(@existe_col_art_del = 0, 'ALTER TABLE `cms_artigos` ADD COLUMN `excluido_em` DATETIME NULL DEFAULT NULL AFTER `criado_em`', 'SELECT 1');
PREPARE stmt_art_del FROM @sql_art_del; EXECUTE stmt_art_del; DEALLOCATE PREPARE stmt_art_del;

SET @existe_col_art_att := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cms_artigos' AND COLUMN_NAME = 'atualizado_em');
SET @sql_art_att := IF(@existe_col_art_att = 0, 'ALTER TABLE `cms_artigos` ADD COLUMN `atualizado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `criado_em`', 'SELECT 1');
PREPARE stmt_art_att FROM @sql_art_att; EXECUTE stmt_art_att; DEALLOCATE PREPARE stmt_art_att;

-- 3. Carga Inicial Idempotente de Categorias do CMS
INSERT INTO `cms_categorias` (`id`, `id_tenant`, `nome`, `slug`, `descricao`)
VALUES 
(1, 1, 'Tecnologia & Arquitetura', 'tecnologia-arquitetura', 'Artigos técnicos sobre engenharia de software moderna, PHP 8.3 e MySQL 8.4 InnoDB'),
(2, 1, 'SaaS & Negócios', 'saas-negocios', 'Estratégias de monetização, governança multi-tenant e precificação corporativa B2B'),
(3, 1, 'Inteligência Artificial & MCP', 'inteligencia-artificial-mcp', 'Gateways de IA, streaming de tokens via SSE e servidores Model Context Protocol')
ON DUPLICATE KEY UPDATE 
    `nome` = VALUES(`nome`),
    `slug` = VALUES(`slug`),
    `descricao` = VALUES(`descricao`);

-- 4. Carga Inicial Idempotente de Artigos com Marcação Oficial de Blocos Gutenberg
INSERT INTO `cms_artigos` (
    `id`, `id_tenant`, `categoria_id`, `titulo`, `slug`, `resumo`, `imagem_destaque`, `autor`, `tempo_leitura_minutos`, `conteudo`, `status`, `publicado_em`
) VALUES 
(
    1, 1, 1,
    'Como Construir SaaS Multi-Tenant com Alta Performance em PHP 8.3',
    'como-construir-saas-multi-tenant-php-83',
    'Descubra a arquitetura que permite atingir TTFB < 250ms e consumo de RAM < 4.0 MB em ambientes compartilhados e servidores dedicados.',
    'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=1200&q=80',
    'Equipe de Engenharia Ne4x',
    4,
    '<!-- wp:heading {"level":2} -->\n<h2 class="wp-block-heading">A Nova Era da Engenharia de Software em PHP</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Com o lançamento do <strong>PHP 8.3</strong>, a linguagem consolidou-se como uma das plataformas mais eficientes do mercado moderno. O <code>ne4x-framework</code> foi arquitetado desde o primeiro dia para extrair a máxima performance da máquina, mantendo a tipagem estrita e o isolamento multi-tenant intransponível.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:quote -->\n<blockquote class="wp-block-quote"><p>"Performance não é um detalhe de otimização tardia; é um requisito fundacional de arquitetura."</p><cite>Diretor de Engenharia Ne4x</cite></blockquote>\n<!-- /wp:quote -->\n\n<!-- wp:heading {"level":3} -->\n<h3 class="wp-block-heading">Três Pilares do Isolamento Multi-Tenant</h3>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li><strong>Segregação por Coluna com Prepared Statements:</strong> Toda consulta SQL valida <code>id_tenant</code> em tempo de execução.</li><li><strong>Zero-Mock e Persistência Real:</strong> Nenhuma camada finge persistência; o MySQL 8.4 InnoDB é o coração transacional.</li><li><strong>Soft Delete Auditável:</strong> Registros nunca são destruídos fisicamente sem rastro através de <code>excluido_em IS NULL</code>.</li></ul>\n<!-- /wp:list -->\n\n<!-- wp:code -->\n<pre class="wp-block-code"><code class="language-php">// Consulta determinística com isolamento estrito por tenant\n$sql = "SELECT * FROM cms_artigos WHERE slug = :slug AND id_tenant = :id_tenant AND excluido_em IS NULL";</code></pre>\n<!-- /wp:code -->\n\n<!-- wp:paragraph -->\n<p>Esses princípios garantem que a sua empresa opere com previsibilidade técnica e custos de infraestrutura controlados.</p>\n<!-- /wp:paragraph -->',
    'publicado',
    NOW()
),
(
    2, 1, 3,
    'Model Context Protocol (MCP) e Gateways de IA: Conectando Agentes ao Core da Aplicação',
    'mcp-gateways-ia-conectando-agentes',
    'Entenda como o ne4x-framework expõe ferramentas seguras para Claude Code, Gemini CLI e Cursor através de JSON-RPC 2.0.',
    'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=1200&q=80',
    'Arquiteto de Soluções Líder',
    5,
    '<!-- wp:heading {"level":2} -->\n<h2 class="wp-block-heading">O Surgimento do Model Context Protocol (MCP)</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>O <strong>Model Context Protocol (MCP)</strong> estabeleceu-se como a especificação de comunicação padrão entre agentes autônomos (como Claude Code, Cursor e Gemini CLI) e os ecossistemas corporativos. No <code>ne4x-framework</code>, implementamos um servidor nativo JSON-RPC 2.0 operando em <code>/mcp</code> e transporte Stdio em <code>bin/mcp.php</code>.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:quote -->\n<blockquote class="wp-block-quote"><p>"Agentes não precisam de acesso root desordenado; eles precisam de ferramentas tipadas, auditadas e isoladas por tenant."</p><cite>Antigravity AI Architecture Team</cite></blockquote>\n<!-- /wp:quote -->\n\n<!-- wp:heading {"level":3} -->\n<h3 class="wp-block-heading">Auto-Discovery de Modelos com OpenAI Spec</h3>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Além do MCP, o gateway oferece suporte a <strong>Google Gemini</strong>, <strong>OpenAI</strong> e <strong>OpenRouter</strong>, expondo automaticamente a rota canônica <code>GET /v1/models</code> com cache compilado em tempo $O(1)$.</p>\n<!-- /wp:paragraph -->',
    'publicado',
    NOW()
),
(
    3, 1, 2,
    'Monetização B2B: Faturamento Recorrente e Integração PIX Automática',
    'monetizacao-b2b-faturamento-recorrente-pix',
    'Como gerenciar contratos de assinaturas com emissão instantânea de QR Code e Copia-e-Cola no padrão Banco Central.',
    'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?auto=format&fit=crop&w=1200&q=80',
    'Especialista em Finanças SaaS',
    3,
    '<!-- wp:heading {"level":2} -->\n<h2 class="wp-block-heading">Cobranças Instantâneas com PIX no B2B</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>O módulo de gestão comercial e assinaturas do <code>ne4x-framework</code> integra emissão automatizada de faturas PIX diretamente no checkout do cliente, eliminando intermediários e reduzindo o ciclo de liquidação para segundos.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:list -->\n<ul><li>Automação de ciclo de faturamento no dia fixo do mês.</li><li>Geração de payload EMV QRCPS-MPM compatível com qualquer aplicativo bancário.</li><li>Notificação em tempo real via Webhooks com assinatura criptográfica HMAC SHA-256.</li></ul>\n<!-- /wp:list -->',
    'publicado',
    NOW()
)
ON DUPLICATE KEY UPDATE 
    `categoria_id` = VALUES(`categoria_id`),
    `titulo` = VALUES(`titulo`),
    `slug` = VALUES(`slug`),
    `resumo` = VALUES(`resumo`),
    `imagem_destaque` = VALUES(`imagem_destaque`),
    `autor` = VALUES(`autor`),
    `tempo_leitura_minutos` = VALUES(`tempo_leitura_minutos`),
    `conteudo` = VALUES(`conteudo`),
    `status` = VALUES(`status`),
    `excluido_em` = NULL;
