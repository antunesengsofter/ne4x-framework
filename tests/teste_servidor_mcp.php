<?php

declare(strict_types=1);

/**
 * Suíte de Testes da Fase 11: Servidor Nativo Model Context Protocol (MCP).
 *
 * Valida JSON-RPC 2.0, Handshake MCP 2024-11-05, tools/list, tools/call e inclui
 * a Parte 2 (tests/teste_mcp_recursos_prompts_transporte.php) mantendo <= 190 linhas.
 */

require_once dirname(__DIR__) . '/nucleo_framework/inicializador.php';

use Nucleo\Mcp\ProtocoloMcp;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Modulos\Erp\Modelos\Produto;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;

$inicioSuite = microtime(true);

echo "========================================================\n";
echo " TESTES: FASE 11 — SERVIDOR NATIVO MCP (MODEL CONTEXT)  \n";
echo "========================================================\n";

$falhas = 0;
$sucessos = 0;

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

echo "\n1. Testando Parser e Envelopes JSON-RPC 2.0...\n";

try {
    ProtocoloMcp::decodificarMensagem('{ invalid json');
    asserir(false, 'Deveria lançar exceção para JSON corrompido');
} catch (InvalidArgumentException $e) {
    asserir($e->getCode() === ProtocoloMcp::ERRO_PARSE, 'Capturou ERRO_PARSE (-32700) para JSON corrompido');
}

try {
    ProtocoloMcp::validarRequisicao(['method' => 'ping', 'id' => 1]);
    asserir(false, 'Deveria rejeitar ausência de jsonrpc 2.0');
} catch (InvalidArgumentException $e) {
    asserir($e->getCode() === ProtocoloMcp::ERRO_REQUISICAO_INVALIDA, 'Capturou ERRO_REQUISICAO_INVALIDA (-32600)');
}

asserir(ProtocoloMcp::isNotificacao(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']) === true, 'Identificou mensagem sem id como notificação');
asserir(ProtocoloMcp::isNotificacao(['jsonrpc' => '2.0', 'id' => 'req-1', 'method' => 'ping']) === false, 'Identificou mensagem com id como requisição');

echo "\n2. Testando Inicialização do ServidorMcp e Handshake...\n";

$registro = new RegistroFerramentasIa();
$servicoEstoque = new ServicoEstoque(
    repositorioProdutos: new class extends RepositorioProdutos {
        public function __construct() {}
        public function buscarPorCodigo(string $codigo): ?Produto
        {
            if ($codigo === 'SKU-MCP-01') {
                return new Produto(99, 1, 'SKU-MCP-01', 'Sensor IoT Industrial', 149.90, 80.00, 42.0, 10.0, 'UN');
            }
            return null;
        }
        public function listarProdutos(int $limite = 100, int $deslocamento = 0): array
        {
            return [new Produto(99, 1, 'SKU-MCP-01', 'Sensor IoT Industrial', 149.90, 80.00, 42.0, 10.0, 'UN')];
        }
    }
);

$registro->registrarServico(ServicoEstoque::class, $servicoEstoque);
$servidorMcp = new ServidorMcp(registro: $registro, tenantId: 1);

$respInitJson = $servidorMcp->processarMensagem((string) json_encode([
    'jsonrpc' => '2.0',
    'id' => 1,
    'method' => 'initialize',
    'params' => [
        'protocolVersion' => '2024-11-05',
        'capabilities' => [],
        'clientInfo' => ['name' => 'Antigravity / Claude Desktop', 'version' => '1.0.0'],
    ],
]));
asserir($respInitJson !== null, 'Servidor MCP respondeu ao initialize');

$respInit = json_decode((string) $respInitJson, true);
asserir(($respInit['jsonrpc'] ?? '') === '2.0', 'Resposta initialize possui jsonrpc = 2.0');
asserir(($respInit['id'] ?? null) === 1, 'Resposta initialize preservou id = 1');
asserir(($respInit['result']['protocolVersion'] ?? '') === '2024-11-05', 'Versão do protocolo MCP é 2024-11-05');
asserir(isset($respInit['result']['capabilities']['tools']), 'Declarou capacidade de tools');
asserir(isset($respInit['result']['capabilities']['resources']), 'Declarou capacidade de resources');
asserir(isset($respInit['result']['capabilities']['prompts']), 'Declarou capacidade de prompts');

$respInitialized = $servidorMcp->processarMensagem((string) json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']));
asserir($respInitialized === null, 'Notificação initialized retorna null');

$respPing = json_decode((string) $servidorMcp->processarMensagem((string) json_encode(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'ping'])), true);
asserir(isset($respPing['result']), 'Ping respondeu com sucesso');

echo "\n3. Testando tools/list e tools/call do MCP...\n";

$respToolsList = json_decode((string) $servidorMcp->processarMensagem((string) json_encode(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/list'])), true);
$tools = $respToolsList['result']['tools'] ?? [];
asserir(count($tools) >= 2, 'tools/list retornou ao menos 2 ferramentas do ERP');
$nomesTools = array_column($tools, 'name');
asserir(in_array('erp_consultar_produto_sku', $nomesTools, true), 'Ferramenta erp_consultar_produto_sku presente');
asserir(in_array('erp_resumo_financeiro_estoque', $nomesTools, true), 'Ferramenta erp_resumo_financeiro_estoque presente');

$respToolsCall = json_decode((string) $servidorMcp->processarMensagem((string) json_encode([
    'jsonrpc' => '2.0',
    'id' => 4,
    'method' => 'tools/call',
    'params' => ['name' => 'erp_consultar_produto_sku', 'arguments' => ['sku' => 'SKU-MCP-01']],
])), true);
asserir(!isset($respToolsCall['error']), 'tools/call não retornou erro JSON-RPC');
asserir(($respToolsCall['result']['isError'] ?? true) === false, 'tools/call retornou isError = false');
$dadosTool = json_decode($respToolsCall['result']['content'][0]['text'] ?? '', true);
asserir(($dadosTool['codigo'] ?? '') === 'SKU-MCP-01', 'Ferramenta localizou produto SKU-MCP-01 com sucesso');
asserir((float) ($dadosTool['estoque_atual'] ?? 0) === 42.0, 'Saldo de estoque retornado corretamente (42.0)');

$respToolInexistente = json_decode((string) $servidorMcp->processarMensagem((string) json_encode([
    'jsonrpc' => '2.0',
    'id' => 5,
    'method' => 'tools/call',
    'params' => ['name' => 'ferramenta_que_nao_existe', 'arguments' => []],
])), true);
asserir(($respToolInexistente['result']['isError'] ?? false) === true, 'Ferramenta inexistente retornou isError = true');
asserir(str_contains($respToolInexistente['result']['content'][0]['text'] ?? '', 'não registrada'), 'Mensagem explicativa retornada');

require dirname(__DIR__) . '/tests/teste_mcp_recursos_prompts_transporte.php';

echo "\n8. Medição de Memória e Performance...\n";
$picoMemoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
$tempoDecorridoMs = (microtime(true) - $inicioSuite) * 1000;
echo sprintf("  Pico de Memória RAM: %.2f MB (Teto: 4.0 MB)\n", $picoMemoriaMb);
asserir($picoMemoriaMb < 4.0, sprintf('Consumo de memória (%.2f MB) dentro do teto estrito (< 4.0 MB)', $picoMemoriaMb));

echo "\n========================================================\n";
echo sprintf(" RESULTADO FINAL: %d SUCESSOS, %d FALHAS\n", $sucessos, $falhas);
echo "========================================================\n";

exit($falhas === 0 ? 0 : 1);
