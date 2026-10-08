<?php

declare(strict_types=1);

/**
 * Configurações gerais da aplicação e restrições de ambiente corporativo.
 */
return [
    'nome' => 'Framework Corporativo Ágil',
    'versao' => '1.0.0',
    'ambiente' => getenv('APP_ENV') ?: 'producao',
    'debug' => (bool) (getenv('APP_DEBUG') ?: false),
    'fuso_horario' => 'America/Sao_Paulo',
    'limite_memoria_mb' => 4.0,
    'tempo_limite_requisicao_s' => 5,
];
