<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;

/**
 * Controlador de Verificação de Saúde e Latência da API (Healthcheck).
 */
class ControladorApiStatus
{
    /**
     * Retorna o estado operacional e métricas de infraestrutura da aplicação.
     */
    public function status(Requisicao $requisicao): Resposta
    {
        $memoriaAtualMb = round(memory_get_usage(true) / 1024 / 1024, 2);
        $memoriaPicoMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        return Resposta::json([
            'status' => 'operacional',
            'sistema' => 'Framework Corporativo Ágil (ne4x-framework)',
            'versao' => '1.0.0',
            'ambiente' => [
                'php_versao' => PHP_VERSION,
                'servidor' => $_SERVER['SERVER_SOFTWARE'] ?? 'LiteSpeed/CLI',
                'fuso_horario' => date_default_timezone_get(),
                'opcache_ativo' => function_exists('opcache_get_status') && opcache_get_status() !== false,
            ],
            'metricas' => [
                'memoria_atual_mb' => $memoriaAtualMb,
                'memoria_pico_mb' => $memoriaPicoMb,
                'limite_maximo_mb' => 4.0,
                'dentro_do_limite' => $memoriaPicoMb < 4.0,
            ],
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }
}
