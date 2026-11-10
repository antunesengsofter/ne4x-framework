<?php

declare(strict_types=1);

/**
 * Suíte de Homologação E2E: Integração do Servidor MCP com AI Harnesses (Claude Code, Gemini CLI, Antigravity CLI).
 *
 * Valida o ciclo de vida completo de protocolo MCP 2024-11-05, introspecção sistêmica real no MySQL InnoDB,
 * rotas do framework, execução segura read-only e conformidade com limites de RAM (< 4.0 MB).
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Mcp\Controladores\ControladorMcp;
use Nucleo\Mcp\ProtocoloMcp;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Mcp\Transporte\TransporteStdio;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;

$sucessos = 0;
$falhas = 0;
$tempoInicio = microtime(true);

function asserir(bool $condicao, string $descricao): void
{
    global $falhas, $sucessos;
    if ($condicao) {
        $sucessos++;
        echo "  [OK] {$descricao}\n";
    } else {
        $falhas++;
        echo "  [FALHA] {$descricao}\n";
    }
}

echo "====================================================================\n";
echo " TESTES E2E: INTEGRAÇÃO MCP MULTI-HARNESS (CLAUDE, GEMINI, ANTIGRAVITY)\n";
echo "====================================================================\n";

// Instanciação com o cache compilado oficial
$registro = new RegistroFerramentasIa();
$caminhoCache = CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php';
$carregouCache = $registro->carregarDeCacheCompilado($caminhoCache);
asserir($carregouCache, 'Cache compilado de ferramentas carregado em O(1)');

$servidorMcp = new ServidorMcp($registro, 1);

// -----------------------------------------------------------------------------
// 1. Handshake do Ciclo de Vida MCP
// -----------------------------------------------------------------------------
echo "\n1. Testando Handshake do Ciclo de Vida MCP (initialize, initialized, roots, ping)...\n";

$reqInit = json_encode([
    'jsonrpc' => '2.0',
    'id' => 1,
    'method' => 'initialize',
    'params' => [
        'protocolVersion' => '2024-11-05',
        'clientInfo' => ['name' => 'claude-code', 'version' => '1.0.0'],
    ],
]);
$respInit = json_decode((string) $servidorMcp->processarMensagem($reqInit), true);

asserir(($respInit['result']['protocolVersion'] ?? '') === '2024-11-05', 'Protocolo MCP confirmado como 2024-11-05');
asserir(isset($respInit['result']['capabilities']['roots']), 'Declarou capacidade de roots');
asserir(isset($respInit['result']['capabilities']['tools']), 'Declarou capacidade de tools');
asserir(isset($respInit['result']['capabilities']['resources']), 'Declarou capacidade de resources');

// Notificação initialized
$reqInitialized = json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);
$respInitialized = $servidorMcp->processarMensagem($reqInitialized);
asserir($respInitialized === null, 'Notificação initialized consumida sem resposta (204 spec)');

// Roots/list
$reqRoots = json_encode(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'roots/list']);
$respRoots = json_decode((string) $servidorMcp->processarMensagem($reqRoots), true);
asserir(count($respRoots['result']['roots'] ?? []) >= 1, 'roots/list retornou ao menos 1 raiz de workspace');
asserir(str_starts_with($respRoots['result']['roots'][0]['uri'] ?? '', 'file:///'), 'URI de root válida com esquema file:///');

// Ping
$reqPing = json_encode(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'ping']);
$respPing = json_decode((string) $servidorMcp->processarMensagem($reqPing), true);
asserir(isset($respPing['result']), 'Ping respondeu com sucesso');

// -----------------------------------------------------------------------------
// 2. Descoberta de Ferramentas (tools/list)
// -----------------------------------------------------------------------------
echo "\n2. Testando Catálogo de Ferramentas e Introspecção Sistêmica (tools/list)...\n";

$reqTools = json_encode(['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/list']);
$respTools = json_decode((string) $servidorMcp->processarMensagem($reqTools), true);
$tools = $respTools['result']['tools'] ?? [];
$nomesTools = array_column($tools, 'name');

asserir(count($tools) >= 9, 'tools/list retornou todas as ferramentas compiladas (>= 9)');
asserir(in_array('ne4x_obter_info_sistema', $nomesTools, true), 'Ferramenta ne4x_obter_info_sistema presente');
asserir(in_array('ne4x_listar_rotas', $nomesTools, true), 'Ferramenta ne4x_listar_rotas presente');
asserir(in_array('ne4x_obter_schema_banco', $nomesTools, true), 'Ferramenta ne4x_obter_schema_banco presente');
asserir(in_array('ne4x_consultar_banco_leitura', $nomesTools, true), 'Ferramenta ne4x_consultar_banco_leitura presente');
asserir(in_array('ne4x_obter_logs_auditoria', $nomesTools, true), 'Ferramenta ne4x_obter_logs_auditoria presente');

// -----------------------------------------------------------------------------
// 3. Execução Real das Ferramentas de Introspecção (tools/call)
// -----------------------------------------------------------------------------
echo "\n3. Testando Execução Real das Ferramentas Sistêmicas (tools/call)...\n";

// 3.1 ne4x_obter_info_sistema
$reqInfo = json_encode([
    'jsonrpc' => '2.0',
    'id' => 5,
    'method' => 'tools/call',
    'params' => ['name' => 'ne4x_obter_info_sistema', 'arguments' => []],
]);
$respInfo = json_decode((string) $servidorMcp->processarMensagem($reqInfo), true);
asserir(($respInfo['result']['isError'] ?? true) === false, 'ne4x_obter_info_sistema executou sem erro');
$dadosInfo = json_decode($respInfo['result']['content'][0]['text'] ?? '', true);
asserir(!empty($dadosInfo['php_versao']), 'Versão do PHP retornada: ' . ($dadosInfo['php_versao'] ?? ''));
asserir(str_contains(strtolower($dadosInfo['mysql_versao'] ?? ''), 'maria') || !empty($dadosInfo['mysql_versao']), 'Versão do MySQL/MariaDB retornada: ' . ($dadosInfo['mysql_versao'] ?? ''));
asserir(($dadosInfo['status'] ?? '') === 'operacional', 'Status operacional confirmado');

// 3.2 ne4x_listar_rotas
$reqRotas = json_encode([
    'jsonrpc' => '2.0',
    'id' => 6,
    'method' => 'tools/call',
    'params' => ['name' => 'ne4x_listar_rotas', 'arguments' => ['filtroMetodo' => 'GET']],
]);
$respRotas = json_decode((string) $servidorMcp->processarMensagem($reqRotas), true);
asserir(($respRotas['result']['isError'] ?? true) === false, 'ne4x_listar_rotas executou sem erro');
$dadosRotas = json_decode($respRotas['result']['content'][0]['text'] ?? '', true);
asserir(($dadosRotas['total_rotas'] ?? 0) >= 5, 'Roteador retornou rotas GET cadastradas');
$caminhos = array_column($dadosRotas['rotas'] ?? [], 'caminho');
asserir(in_array('/mcp', $caminhos, true), 'Rota /mcp presente na introspecção de rotas');

// 3.3 ne4x_obter_schema_banco (Geral)
$reqSchemaGeral = json_encode([
    'jsonrpc' => '2.0',
    'id' => 7,
    'method' => 'tools/call',
    'params' => ['name' => 'ne4x_obter_schema_banco', 'arguments' => []],
]);
$respSchemaGeral = json_decode((string) $servidorMcp->processarMensagem($reqSchemaGeral), true);
asserir(($respSchemaGeral['result']['isError'] ?? true) === false, 'ne4x_obter_schema_banco (geral) executou com sucesso');
$dadosSchemaGeral = json_decode($respSchemaGeral['result']['content'][0]['text'] ?? '', true);
asserir(in_array('com_assinaturas', $dadosSchemaGeral['tabelas'] ?? [], true), 'Tabela com_assinaturas identificada no MySQL');

// 3.4 ne4x_obter_schema_banco (Específico da tabela com_assinaturas)
$reqSchemaTab = json_encode([
    'jsonrpc' => '2.0',
    'id' => 8,
    'method' => 'tools/call',
    'params' => ['name' => 'ne4x_obter_schema_banco', 'arguments' => ['tabela' => 'com_assinaturas']],
]);
$respSchemaTab = json_decode((string) $servidorMcp->processarMensagem($reqSchemaTab), true);
asserir(($respSchemaTab['result']['isError'] ?? true) === false, 'ne4x_obter_schema_banco para com_assinaturas executou com sucesso');
$dadosTab = json_decode($respSchemaTab['result']['content'][0]['text'] ?? '', true);
$colunasAssinaturas = array_column($dadosTab['colunas'] ?? [], 'COLUMN_NAME');
asserir(in_array('id_cliente', $colunasAssinaturas, true), 'Coluna id_cliente presente em com_assinaturas');
asserir(in_array('valor_mensal', $colunasAssinaturas, true), 'Coluna valor_mensal presente em com_assinaturas');
asserir(in_array('situacao', $colunasAssinaturas, true), 'Coluna situacao presente em com_assinaturas');

// 3.5 ne4x_consultar_banco_leitura (Consulta Segura de Leitura)
$reqQuerySegura = json_encode([
    'jsonrpc' => '2.0',
    'id' => 9,
    'method' => 'tools/call',
    'params' => [
        'name' => 'ne4x_consultar_banco_leitura',
        'arguments' => ['querySql' => 'SELECT id, id_tenant, situacao FROM com_assinaturas ORDER BY id DESC LIMIT 3'],
    ],
]);
$respQuerySegura = json_decode((string) $servidorMcp->processarMensagem($reqQuerySegura), true);
asserir(($respQuerySegura['result']['isError'] ?? true) === false, 'ne4x_consultar_banco_leitura executou SELECT com sucesso');
$dadosConsulta = json_decode($respQuerySegura['result']['content'][0]['text'] ?? '', true);
asserir(($dadosConsulta['sucesso'] ?? false) === true, 'Consulta de leitura retornou sucesso');

// 3.6 ne4x_consultar_banco_leitura (Bloqueio Rigoroso de Escrita/Mutação)
$reqQueryBloqueada = json_encode([
    'jsonrpc' => '2.0',
    'id' => 10,
    'method' => 'tools/call',
    'params' => [
        'name' => 'ne4x_consultar_banco_leitura',
        'arguments' => ['querySql' => 'DROP TABLE com_assinaturas'],
    ],
]);
$respQueryBloqueada = json_decode((string) $servidorMcp->processarMensagem($reqQueryBloqueada), true);
asserir(($respQueryBloqueada['result']['isError'] ?? false) === true, 'ne4x_consultar_banco_leitura BLOQUEOU tentativa de DROP TABLE');
asserir(str_contains($respQueryBloqueada['result']['content'][0]['text'] ?? '', 'Apenas consultas de leitura'), 'Mensagem de segurança correta');

// 3.7 ne4x_obter_logs_auditoria
$reqLogs = json_encode([
    'jsonrpc' => '2.0',
    'id' => 11,
    'method' => 'tools/call',
    'params' => ['name' => 'ne4x_obter_logs_auditoria', 'arguments' => ['limiteLinhas' => 10]],
]);
$respLogs = json_decode((string) $servidorMcp->processarMensagem($reqLogs), true);
asserir(($respLogs['result']['isError'] ?? true) === false, 'ne4x_obter_logs_auditoria executou sem falhas');

// -----------------------------------------------------------------------------
// 4. Testando Transporte HTTP e Headers CORS
// -----------------------------------------------------------------------------
echo "\n4. Testando Controlador HTTP e Headers CORS para Clientes Web/Electron...\n";

$controladorMcp = new ControladorMcp($servidorMcp);
$reqHttpInfo = new Requisicao('GET', '/mcp');
$respHttpInfo = $controladorMcp->info($reqHttpInfo);

asserir($respHttpInfo->status === 200, 'GET /mcp retornou status 200 OK');
asserir(($respHttpInfo->cabecalhos['Access-Control-Allow-Origin'] ?? '') === '*', 'Header CORS Access-Control-Allow-Origin configurado');
asserir(str_contains($respHttpInfo->cabecalhos['Access-Control-Allow-Headers'] ?? '', 'Mcp-Session-Id'), 'Header CORS Mcp-Session-Id aceito');

$reqHttpPost = new Requisicao('POST', '/mcp', ['tenant_id' => '1'], [], ['content-type' => 'application/json'], json_encode([
    'jsonrpc' => '2.0',
    'id' => 99,
    'method' => 'ping',
]));
$respHttpPost = $controladorMcp->processar($reqHttpPost);
asserir($respHttpPost->status === 200, 'POST /mcp retornou status 200 OK');
asserir(($respHttpPost->cabecalhos['Access-Control-Allow-Origin'] ?? '') === '*', 'Header CORS presente em respostas POST');

// -----------------------------------------------------------------------------
// 5. Testando CLI Stdio com Entrada Simulada em Memória
// -----------------------------------------------------------------------------
echo "\n5. Testando Ponto de Entrada Stdio do bin/mcp.php...\n";

$streamEntrada = fopen('php://memory', 'r+');
$streamSaida = fopen('php://memory', 'r+');

if ($streamEntrada !== false && $streamSaida !== false) {
    fwrite($streamEntrada, json_encode(['jsonrpc' => '2.0', 'id' => 101, 'method' => 'ping']) . "\n");
    fwrite($streamEntrada, json_encode(['jsonrpc' => '2.0', 'id' => 102, 'method' => 'roots/list']) . "\n");
    rewind($streamEntrada);

    $transporte = new TransporteStdio($servidorMcp, $streamEntrada, $streamSaida);
    $transporte->executarLoop(2);

    rewind($streamSaida);
    $conteudoSaida = stream_get_contents($streamSaida);
    $linhasSaida = array_filter(explode("\n", trim((string) $conteudoSaida)));

    asserir(count($linhasSaida) === 2, 'Transporte Stdio processou 2 mensagens e devolveu 2 linhas JSON');
    $resposta1 = json_decode($linhasSaida[0] ?? '{}', true);
    $resposta2 = json_decode($linhasSaida[1] ?? '{}', true);

    asserir(($resposta1['id'] ?? null) === 101, 'Primeira linha devolveu ID 101 (ping)');
    asserir(($resposta2['id'] ?? null) === 102, 'Segunda linha devolveu ID 102 (roots/list)');

    fclose($streamEntrada);
    fclose($streamSaida);
}

// -----------------------------------------------------------------------------
// 6. Medições de Desempenho e Governança
// -----------------------------------------------------------------------------
echo "\n6. Auditoria de Performance e Consumo de RAM...\n";

$tempoTotalMs = round((microtime(true) - $tempoInicio) * 1000, 2);
$memoriaPicoMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

echo "  Tempo Total de Execução: {$tempoTotalMs} ms\n";
echo "  Pico de Memória RAM: {$memoriaPicoMb} MB (Teto: 4.0 MB)\n";

asserir($memoriaPicoMb < 4.0, "Consumo de memória ({$memoriaPicoMb} MB) dentro do teto estrito (< 4.0 MB)");

echo "\n====================================================================\n";
echo " RESULTADO: {$sucessos} SUCESSOS, {$falhas} FALHAS\n";
echo "====================================================================\n";

if ($falhas > 0) {
    exit(1);
}

