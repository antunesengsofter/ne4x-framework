<?php

declare(strict_types=1);

/**
 * Ponto de Entrada Público Restrito (Webroot).
 * 
 * Localizado em: /home/usuario/public_html/api_app/index.php
 * Conecta-se com segurança ao núcleo protegido fora do docroot público.
 */

// Medição precisa de início da execução e uso de memória
$inicioExecucao = microtime(true);
$memoriaInicial = memory_get_usage(true);

// Carregamento do inicializador do núcleo (fora da raiz pública)
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;

// Se o núcleo HTTP estiver disponível, despacha a requisição
if (class_exists(NucleoHttp::class)) {
    $requisicao = Requisicao::capturar();
    $nucleo = new NucleoHttp();
    $resposta = $nucleo->lidar($requisicao);
    $resposta->enviar();
} else {
    // Modo de inicialização temporário (durante Task 1 de testes)
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'sucesso' => true,
        'mensagem' => 'Bootstrap do Framework Corporativo Ágil inicializado com sucesso!',
        'ambiente' => [
            'versao_php' => PHP_VERSION,
            'fuso_horario' => date_default_timezone_get(),
            'memoria_inicial_kb' => round($memoriaInicial / 1024, 2),
            'tempo_inicializacao_ms' => round((microtime(true) - $inicioExecucao) * 1000, 3),
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
