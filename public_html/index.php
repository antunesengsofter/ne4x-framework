<?php

declare(strict_types=1);

/**
 * Ponto de Entrada para Ambientes cPanel / LiteSpeed (docroot público: public_html/).
 *
 * Encaminha as requisições para a aplicação corporativa em api_app/index.php.
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR . 'index.php';
