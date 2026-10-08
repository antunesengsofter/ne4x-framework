<?php

declare(strict_types=1);

/**
 * Configurações para integração desacoplada com plataformas CMS (WordPress, Drupal, Joomla).
 */
return [
    'timeout_conexao_s' => 2,
    'timeout_total_s' => 3,
    'chave_secreta_webhook' => getenv('CMS_WEBHOOK_SECRET') ?: 'chave_secreta_corporativa_ne4x_2026',
    'cabecalho_assinatura' => 'x-assinatura-webhook',
    'cms_suportados' => [
        'wordpress' => [
            'url_base' => getenv('WP_URL_BASE') ?: 'https://blog.exemplo.com/wp-json/wp/v2/',
            'timeout' => 2.5,
        ],
        'drupal' => [
            'url_base' => getenv('DRUPAL_URL_BASE') ?: 'https://portal.exemplo.com/jsonapi/',
            'timeout' => 2.5,
        ],
        'joomla' => [
            'url_base' => getenv('JOOMLA_URL_BASE') ?: 'https://joomla.exemplo.com/api/index.php/v1/',
            'timeout' => 2.5,
        ],
    ],
];
