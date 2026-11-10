<?php

declare(strict_types=1);

/**
 * Configuração de conexão com o banco de dados (MySQL / MariaDB).
 * 
 * Localizado estritamente fora do diretório público para proteção de credenciais.
 */
return [
    'driver' => getenv('DB_DRIVER') ?: 'mysql',
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'porta' => (int)(getenv('DB_PORT') ?: 3306),
    'banco' => getenv('DB_DATABASE') ?: 'ne4x-framework',
    'usuario' => getenv('DB_USERNAME') ?: 'root',
    'senha' => getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : '',
    'charset' => 'utf8mb4',
    'opcoes' => [
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_PERSISTENT => false, // OBRIGATÓRIO: Desativa conexões persistentes para proteger max_user_connections
    ],
];
