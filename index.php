<?php

declare(strict_types=1);

/**
 * Ponto de Entrada Raiz do ne4x-framework (Compatibilidade Nativa com Laravel Herd e CLI Server).
 *
 * Encaminha as requisições web com segurança para o ponto de entrada público canônico em public_html/api_app/index.php.
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR . 'index.php';
