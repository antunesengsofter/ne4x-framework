<?php

declare(strict_types=1);

/**
 * Ponto de Entrada Executável Stdio para o Model Context Protocol (MCP).
 *
 * Utilizado por Claude Desktop, Cursor, Antigravity e agentes autônomos locais.
 *
 * Exemplo de configuração no claude_desktop_config.json:
 * {
 *   "mcpServers": {
 *     "ne4x": {
 *       "command": "php",
 *       "args": [
 *         "C:\\Users\\Antunes\\Herd\\ne4x-framework\\nucleo_framework\\Mcp\\cli.php",
 *         "--tenant=1"
 *       ]
 *     }
 *   }
 * }
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Mcp\ServidorMcp;
use Nucleo\Mcp\Transporte\TransporteStdio;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;

// Inicia no modo unbuffered para respostas imediatas sem represamento
while (ob_get_level() > 0) {
    @ob_end_clean();
}

$tenantId = 1;
$modulos = null;

if (isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--tenant=')) {
            $tenantId = max(1, (int) substr($arg, 9));
        } elseif (str_starts_with($arg, '--modulos=')) {
            $modulos = array_map('trim', explode(',', substr($arg, 10)));
        }
    }
}

$registro = new RegistroFerramentasIa();

// Carrega ferramentas do cache compilado O(1) com fallback para reflexão dinâmica
$caminhoCache = defined('CAMINHO_ARMAZENAMENTO')
    ? CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php'
    : __DIR__ . '/../Armazenamento/cache_ferramentas_ia.php';

if (!$registro->carregarDeCacheCompilado($caminhoCache)) {
    $registro->registrarServico(ServicoEstoque::class);
}

$servidor = new ServidorMcp($registro, $tenantId, $modulos);
$transporte = new TransporteStdio($servidor, STDIN, STDOUT);

$transporte->executarLoop();
