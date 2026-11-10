<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Throwable;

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

        // Verificação ativa de conectividade e latência com o banco MySQL
        $inicioDb = microtime(true);
        $bancoOperacional = false;
        $bancoInfo = [
            'status' => 'desconectado',
            'driver' => 'mysql',
            'latencia_ms' => null,
            'erro' => null,
        ];

        try {
            $pdo = ConexaoBanco::obterInstancia()->obterPdo();
            $stmt = $pdo->query('SELECT 1');
            if ($stmt !== false) {
                $bancoOperacional = true;
                $latenciaDb = round((microtime(true) - $inicioDb) * 1000, 3);
                $bancoInfo = [
                    'status' => 'conectado',
                    'driver' => 'mysql',
                    'banco' => getenv('DB_DATABASE') ?: 'ne4x-framework',
                    'latencia_ms' => $latenciaDb,
                ];
            }
        } catch (Throwable $e) {
            $bancoInfo['erro'] = $e->getMessage();
        }

        $statusGeral = $bancoOperacional ? 'operacional' : 'degradado';
        $codigoHttp = $bancoOperacional ? 200 : 503;

        return Resposta::json([
            'status' => $statusGeral,
            'sistema' => 'Framework Corporativo Ágil (ne4x-framework)',
            'versao' => '1.0.0',
            'banco_dados' => $bancoInfo,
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
        ], $codigoHttp);
    }
}
