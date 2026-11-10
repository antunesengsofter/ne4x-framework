<?php

declare(strict_types=1);

/**
 * Suíte de Testes: Gateway de IA Multi-Provedor com Descoberta Dinâmica de Modelos.
 *
 * Valida a pré-configuração dos 3 provedores principais (Google Gemini, OpenAI, OpenRouter),
 * a busca automática de modelos, o formato canônico OpenAI GET /v1/models,
 * persistência em MySQL e cache O(1), e as ferramentas MCP correspondentes.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Modulos\Ia\Controladores\ControladorIa;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;
use Regras\ServicoSincronizacaoModelosIa;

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
echo " TESTES: GATEWAY IA MULTI-PROVEDOR COM AUTO-DISCOVERY DE MODELOS     \n";
echo " (Google Gemini, OpenAI, OpenRouter — REST /v1/models & MCP Tools)   \n";
echo "====================================================================\n";

// -----------------------------------------------------------------------------
// 1. Pré-Configuração dos 3 Provedores Prioritários
// -----------------------------------------------------------------------------
echo "\n1. Testando Pré-Configuração dos Provedores (ia.php)...\n";

$configIa = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Configuracao' . DIRECTORY_SEPARATOR . 'ia.php';
asserir(isset($configIa['fornecedores']['google']), 'Provedor Google Gemini pré-configurado');
asserir(isset($configIa['fornecedores']['openai']), 'Provedor OpenAI pré-configurado');
asserir(isset($configIa['fornecedores']['openrouter']), 'Provedor OpenRouter pré-configurado');

asserir(!empty($configIa['fornecedores']['google']['endpoint_modelos']), 'Endpoint de descoberta de modelos do Gemini configurado');
asserir(!empty($configIa['fornecedores']['openai']['endpoint_modelos']), 'Endpoint de descoberta de modelos da OpenAI configurado');
asserir(!empty($configIa['fornecedores']['openrouter']['endpoint_modelos']), 'Endpoint de descoberta de modelos do OpenRouter configurado');

asserir(in_array('gemini-2.5-flash', $configIa['fornecedores']['google']['modelos_padrao'], true), 'Modelo gemini-2.5-flash presente nos padrões do Google');
asserir(in_array('gpt-4o', $configIa['fornecedores']['openai']['modelos_padrao'], true), 'Modelo gpt-4o presente nos padrões da OpenAI');
asserir(in_array('deepseek/deepseek-r1', $configIa['fornecedores']['openrouter']['modelos_padrao'], true), 'Modelo deepseek/deepseek-r1 presente nos padrões do OpenRouter');

// -----------------------------------------------------------------------------
// 2. Serviço de Sincronização Dinâmica (ServicoSincronizacaoModelosIa)
// -----------------------------------------------------------------------------
echo "\n2. Testando Serviço de Sincronização Dinâmica e Catálogo O(1)...\n";

$servicoSincronizacao = new ServicoSincronizacaoModelosIa($configIa);
$catalogoConsolidado = $servicoSincronizacao->obterCatalogoConsolidado();

asserir(count($catalogoConsolidado) >= 10, 'Catálogo consolidado carregou ao menos 10 modelos');
asserir(isset($catalogoConsolidado['google/gemini-2.5-flash']), 'Modelo google/gemini-2.5-flash indexado no catálogo');
asserir(isset($catalogoConsolidado['openai/gpt-4o']), 'Modelo openai/gpt-4o indexado no catálogo');
asserir(isset($catalogoConsolidado['openrouter/deepseek/deepseek-r1']), 'Modelo openrouter/deepseek/deepseek-r1 indexado no catálogo');

// Testando sincronização sob demanda
$resultadoSinc = $servicoSincronizacao->sincronizarTodos([], 1);
asserir($resultadoSinc['sucesso'] === true, 'Sincronização dinâmica executada com sucesso');
asserir(($resultadoSinc['total_modelos'] ?? 0) >= 10, 'Total de modelos sincronizados >= 10');
asserir(isset($resultadoSinc['sincronizados']['google']), 'Contagem de modelos Google reportada');
asserir(isset($resultadoSinc['sincronizados']['openai']), 'Contagem de modelos OpenAI reportada');
asserir(isset($resultadoSinc['sincronizados']['openrouter']), 'Contagem de modelos OpenRouter reportada');

// -----------------------------------------------------------------------------
// 3. Formato Canônico OpenAI (GET /v1/models)
// -----------------------------------------------------------------------------
echo "\n3. Testando Formato Canônico OpenAI (GET /v1/models)...\n";

$formatoOpenAi = ServicoSincronizacaoModelosIa::formatarParaOpenAi($catalogoConsolidado);
asserir(($formatoOpenAi['object'] ?? '') === 'list', "Campo 'object' deve ser exatamente 'list'");
asserir(is_array($formatoOpenAi['data']), "Campo 'data' deve ser array de modelos");
asserir(count($formatoOpenAi['data']) >= 10, 'Array data contém ao menos 10 modelos');

$primeiroModelo = $formatoOpenAi['data'][0];
asserir(isset($primeiroModelo['id']), "Modelo possui campo 'id'");
asserir(($primeiroModelo['object'] ?? '') === 'model', "Cada modelo possui object='model'");
asserir(!empty($primeiroModelo['owned_by']), "Cada modelo indica o provedor proprietário em owned_by");

// -----------------------------------------------------------------------------
// 4. Controlador de IA e Endpoints HTTP
// -----------------------------------------------------------------------------
echo "\n4. Testando Endpoints HTTP no ControladorIa...\n";

$controladorIa = new ControladorIa();

// 4.1 GET /v1/models
$reqModels = new Requisicao('GET', '/v1/models');
$respModels = $controladorIa->models($reqModels);
asserir($respModels->status === 200, 'GET /v1/models retornou status 200 OK');
asserir(($respModels->cabecalhos['Access-Control-Allow-Origin'] ?? '') === '*', 'Header CORS presente em /v1/models');
$dadosModels = json_decode($respModels->conteudo, true);
asserir(($dadosModels['object'] ?? '') === 'list', 'Payload de retorno possui object=list');

// 4.2 GET /api/ia/provedores/status
$reqStatus = new Requisicao('GET', '/api/ia/provedores/status');
$respStatus = $controladorIa->statusProvedores($reqStatus);
asserir($respStatus->status === 200, 'GET /api/ia/provedores/status retornou status 200 OK');
$dadosStatus = json_decode($respStatus->conteudo, true);
asserir(isset($dadosStatus['provedores_principais']['google']), 'Status do Google presente');
asserir(isset($dadosStatus['provedores_principais']['openai']), 'Status da OpenAI presente');
asserir(isset($dadosStatus['provedores_principais']['openrouter']), 'Status do OpenRouter presente');

// 4.3 POST /api/ia/provedores/sincronizar
$reqSinc = new Requisicao('POST', '/api/ia/provedores/sincronizar', [], [], ['content-type' => 'application/json'], json_encode([
    'chaves' => [
        'google' => 'mock-key-gemini',
        'openai' => 'mock-key-openai',
        'openrouter' => 'mock-key-openrouter',
    ],
]));
$respSinc = $controladorIa->sincronizarModelos($reqSinc);
asserir($respSinc->status === 200, 'POST /api/ia/provedores/sincronizar retornou status 200 OK');
$dadosSinc = json_decode($respSinc->conteudo, true);
asserir(($dadosSinc['sucesso'] ?? false) === true, 'Resposta da sincronização indicou sucesso');

// -----------------------------------------------------------------------------
// 5. Integração com Servidor MCP (Ferramentas de IA)
// -----------------------------------------------------------------------------
echo "\n5. Testando Ferramentas MCP de Modelos de IA...\n";

$registro = new RegistroFerramentasIa();
$caminhoCacheIa = CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php';
$registro->carregarDeCacheCompilado($caminhoCacheIa);
$servidorMcp = new ServidorMcp($registro, 1);

// 5.1 ne4x_listar_modelos_ia
$reqMcpListar = json_encode([
    'jsonrpc' => '2.0',
    'id' => 881,
    'method' => 'tools/call',
    'params' => [
        'name' => 'ne4x_listar_modelos_ia',
        'arguments' => ['provedor' => 'google'],
    ],
]);
$respMcpListar = json_decode((string) $servidorMcp->processarMensagem($reqMcpListar), true);
asserir(($respMcpListar['result']['isError'] ?? true) === false, 'Ferramenta MCP ne4x_listar_modelos_ia executou com sucesso');
$dadosMcpListar = json_decode($respMcpListar['result']['content'][0]['text'] ?? '', true);
asserir(($dadosMcpListar['filtro_provedor'] ?? '') === 'google', 'Filtro por google respeitado na ferramenta MCP');
asserir(($dadosMcpListar['total_modelos'] ?? 0) >= 3, 'Modelos do Google retornados para o agente');

// 5.2 ne4x_sincronizar_modelos_ia
$reqMcpSinc = json_encode([
    'jsonrpc' => '2.0',
    'id' => 882,
    'method' => 'tools/call',
    'params' => [
        'name' => 'ne4x_sincronizar_modelos_ia',
        'arguments' => [],
    ],
]);
$respMcpSinc = json_decode((string) $servidorMcp->processarMensagem($reqMcpSinc), true);
asserir(($respMcpSinc['result']['isError'] ?? true) === false, 'Ferramenta MCP ne4x_sincronizar_modelos_ia executou com sucesso');

// -----------------------------------------------------------------------------
// 6. Auditoria de Desempenho e Governança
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
