<?php

declare(strict_types=1);

/**
 * Suíte de Testes Modulares MCP (Parte 2): Recursos, Prompts, Transporte Stdio e Controlador HTTP.
 *
 * Complementa testes/teste_servidor_mcp.php mantendo ambos <= 190 linhas.
 */

use Nucleo\Http\Requisicao;
use Nucleo\Mcp\Controladores\ControladorMcp;
use Nucleo\Mcp\ProtocoloMcp;
use Nucleo\Mcp\Transporte\TransporteStdio;

// 4. Catálogo e Leitura de Recursos Corporativos (resources/list e resources/read)
echo "\n4. Testando resources/list e resources/read (ne4x://)...\n";

$respResList = json_decode((string) $servidorMcp->processarMensagem(json_encode(['jsonrpc' => '2.0', 'id' => 6, 'method' => 'resources/list'])), true);
$resources = $respResList['result']['resources'] ?? [];
asserir(count($resources) >= 3, 'resources/list retornou catálogo corporativo (3+ recursos)');

$uris = array_column($resources, 'uri');
asserir(in_array('ne4x://saas/info', $uris, true), 'Recurso ne4x://saas/info presente');
asserir(in_array('ne4x://erp/produtos', $uris, true), 'Recurso ne4x://erp/produtos presente');

$respResRead = json_decode((string) $servidorMcp->processarMensagem(json_encode([
    'jsonrpc' => '2.0',
    'id' => 7,
    'method' => 'resources/read',
    'params' => ['uri' => 'ne4x://saas/info'],
])), true);
asserir(isset($respResRead['result']['contents'][0]['text']), 'Conteúdo do recurso lido com sucesso');
$dadosSaas = json_decode($respResRead['result']['contents'][0]['text'], true);
asserir(($dadosSaas['plano'] ?? '') === 'Pro Enterprise', 'Dados do plano SaaS retornados no recurso');

$respResInvalida = json_decode((string) $servidorMcp->processarMensagem(json_encode([
    'jsonrpc' => '2.0',
    'id' => 8,
    'method' => 'resources/read',
    'params' => ['uri' => 'ne4x://inexistente'],
])), true);
asserir(isset($respResInvalida['error']), 'URI inexistente retornou erro JSON-RPC');
asserir(($respResInvalida['error']['code'] ?? 0) === ProtocoloMcp::ERRO_PARAMETROS_INVALIDOS, 'Código de erro -32602 retornado');

// 5. Catálogo e Interpolação de Prompts (prompts/list e prompts/get)
echo "\n5. Testando prompts/list e prompts/get corporativos...\n";

$respPromptList = json_decode((string) $servidorMcp->processarMensagem(json_encode(['jsonrpc' => '2.0', 'id' => 9, 'method' => 'prompts/list'])), true);
$prompts = $respPromptList['result']['prompts'] ?? [];
asserir(count($prompts) >= 2, 'prompts/list retornou templates corporativos');

$respPromptGet = json_decode((string) $servidorMcp->processarMensagem(json_encode([
    'jsonrpc' => '2.0',
    'id' => 10,
    'method' => 'prompts/get',
    'params' => ['name' => 'analise_estoque_critico', 'arguments' => ['diasPrevisao' => '45']],
])), true);
asserir(isset($respPromptGet['result']['messages'][0]['content']['text']), 'Prompt gerado com sucesso');
$textoPrompt = $respPromptGet['result']['messages'][0]['content']['text'];
asserir(str_contains($textoPrompt, '45 dias'), 'Argumento diasPrevisao interpolado no texto do prompt');
asserir(str_contains($textoPrompt, 'erp_consultar_produto_sku'), 'Recomendações de ferramentas inclusas no prompt');

// 6. Transporte Stdio (Entrada e Saída Padrão)
echo "\n6. Testando Transporte Stdio em canais em memória...\n";

$streamEntrada = fopen('php://memory', 'r+');
$streamSaida = fopen('php://memory', 'r+');

if ($streamEntrada !== false && $streamSaida !== false) {
    fwrite($streamEntrada, json_encode(['jsonrpc' => '2.0', 'id' => 101, 'method' => 'ping']) . "\n");
    fwrite($streamEntrada, json_encode(['jsonrpc' => '2.0', 'id' => 102, 'method' => 'tools/list']) . "\n");
    rewind($streamEntrada);

    $transporte = new TransporteStdio($servidorMcp, $streamEntrada, $streamSaida);
    $transporte->executarLoop(maxIteracoes: 2);

    rewind($streamSaida);
    $linhas = array_values(array_filter(explode("\n", (string) stream_get_contents($streamSaida))));
    asserir(count($linhas) === 2, 'Transporte Stdio processou exatamente 2 linhas e devolveu 2 respostas');
    asserir((json_decode($linhas[0], true)['id'] ?? null) === 101, 'Primeira linha devolveu resposta do ping (id 101)');
    asserir((json_decode($linhas[1], true)['id'] ?? null) === 102, 'Segunda linha devolveu tools/list (id 102)');

    fclose($streamEntrada);
    fclose($streamSaida);
} else {
    asserir(false, 'Falha ao abrir streams em memória para TransporteStdio');
}

// 7. Controlador HTTP (GET /mcp e POST /mcp)
echo "\n7. Testando Controlador HTTP e Descoberta...\n";

$controladorMcp = new ControladorMcp($servidorMcp);
$respInfo = $controladorMcp->info(Requisicao::criarSimulada('GET', '/mcp'));
asserir($respInfo->status === 200, 'GET /mcp retornou status 200 OK');
asserir((json_decode($respInfo->conteudo, true)['servidor'] ?? '') === 'ne4x-framework-mcp', 'Metadados de descoberta do servidor corretos');

$reqPost = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/mcp',
    cabecalhos: ['X-Tenant-Id' => '1', 'Content-Type' => 'application/json'],
    corpoBruto: (string) json_encode([
        'jsonrpc' => '2.0',
        'id' => 201,
        'method' => 'tools/call',
        'params' => ['name' => 'erp_consultar_produto_sku', 'arguments' => ['sku' => 'SKU-MCP-01']],
    ])
);

$respPost = $controladorMcp->processar($reqPost);
asserir($respPost->status === 200, 'POST /mcp retornou status 200 OK');
$dadosPost = json_decode($respPost->conteudo, true);
asserir(($dadosPost['id'] ?? null) === 201, 'POST /mcp preservou o id 201 da requisição');
asserir(($dadosPost['result']['isError'] ?? true) === false, 'Execução da ferramenta via HTTP retornou isError = false');

