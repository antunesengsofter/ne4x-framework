<?php

declare(strict_types=1);

/**
 * Ponto de Entrada Executável Principal para o Model Context Protocol (MCP) do ne4x-framework.
 *
 * Utilizado por AI Harnesses como Claude Code, Gemini CLI, Antigravity CLI, Cursor e IDEs.
 * Garante canal STDOUT estritamente limpo para mensagens JSON-RPC 2.0 (MCP 2024-11-05).
 *
 * Uso:
 *   php bin/mcp.php [--tenant=1] [--modulos=crm,erp,sistema]
 */

// Desativa saída de erros em STDOUT para evitar corrupção dos envelopes JSON-RPC
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Limpa qualquer buffer de saída ativo
while (ob_get_level() > 0) {
    @ob_end_clean();
}

$caminhoRaiz = dirname(__DIR__);
require_once $caminhoRaiz . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Backend\RegistradorHistoricoSistema;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Mcp\Transporte\TransporteStdio;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;

$tenantId = 1;
/** @var array<int, string>|null $modulos */
$modulos = null;

if (isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--tenant=')) {
            $tenantId = max(1, (int) substr($arg, 9));
        } elseif (str_starts_with($arg, '--modulos=')) {
            $modulos = array_map('trim', explode(',', substr($arg, 10)));
        } elseif ($arg === '--ajuda' || $arg === '-h') {
            fwrite(STDERR, "Servidor MCP ne4x-framework\nUso: php bin/mcp.php [--tenant=1] [--modulos=crm,erp,sistema]\n");
            exit(0);
        }
    }
}

// Configura stream unbuffered quando disponível
if (defined('STDIN') && is_resource(STDIN)) {
    @stream_set_read_buffer(STDIN, 0);
}
if (defined('STDOUT') && is_resource(STDOUT)) {
    @stream_set_write_buffer(STDOUT, 0);
}

try {
    $registro = new RegistroFerramentasIa();

    $caminhoCache = defined('CAMINHO_ARMAZENAMENTO')
        ? CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php'
        : $caminhoRaiz . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Armazenamento' . DIRECTORY_SEPARATOR . 'cache_ferramentas_ia.php';

    if (!$registro->carregarDeCacheCompilado($caminhoCache)) {
        // Fallback dinâmico: registra os serviços padrão caso o cache não exista
        $registro->registrarServico(\Nucleo\Modulos\Erp\Servicos\ServicoEstoque::class);
        $registro->registrarServico(\Regras\ServicoAssinaturasRecorrentes::class);
    }

    $servidor = new ServidorMcp($registro, $tenantId, $modulos);
    $transporte = new TransporteStdio($servidor, STDIN, STDOUT);

    $transporte->executarLoop();
} catch (\Throwable $erroFatal) {
    RegistradorHistoricoSistema::registrarExcecao('MCP_CLI_FATAL', $erroFatal);
    fwrite(STDERR, "[ne4x-mcp] Erro fatal: " . $erroFatal->getMessage() . "\n");
    exit(1);
}

