<?php

declare(strict_types=1);

/**
 * Suíte de Testes da Auditoria Geral e Upgrades Cirúrgicos — ne4x-framework.
 * 
 * Valida de ponta a ponta:
 * 1. Entrypoints de Hospedagem (raiz index.php e public_html/index.php)
 * 2. Camada de Dados: ConexaoBanco::pdo() e integridade MySQL ne4x_banco
 * 3. SaaS Multi-Tenant: persistência do campo limite_tokens_ia em saas_planos
 * 4. Servidor MCP: leitura funcional de ne4x://cms/artigos e ne4x://crm/pipeline
 * 5. Resolução Multi-Tenant: headers, query params (tenant_id) e fallback local
 * 6. Healthcheck Ativo: /api/status com liveness real de MySQL e latência
 * 7. Teto de memória rigoroso < 4.0 MB
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\Repositorios\RepositorioPlanos;
use Nucleo\Modulos\Saas\ResolvedorTenant;

echo "▶ [TESTE] Validando Auditoria Geral e Upgrades Cirúrgicos (Fases 1 a 12)...\n";

$inicioSuite = microtime(true);

// ---------------------------------------------------------------------
// 1. Validação dos Entrypoints de Hospedagem (Herd e cPanel)
// ---------------------------------------------------------------------
$raizIndex = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'index.php';
$publicHtmlIndex = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'index.php';
$appEntrypoint = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR . 'index.php';

assert(is_file($raizIndex), 'Entrypoint raiz index.php deve existir');
assert(is_file($publicHtmlIndex), 'Entrypoint public_html/index.php deve existir');
assert(is_file($appEntrypoint), 'Entrypoint principal api_app/index.php deve existir');

// ---------------------------------------------------------------------
// 2. Camada de Dados: ConexaoBanco::pdo() e Liveness MySQL
// ---------------------------------------------------------------------
$conexao = ConexaoBanco::obterInstancia();
$pdo = $conexao->pdo();

assert($pdo instanceof PDO, 'ConexaoBanco::pdo() deve retornar instância de PDO nativo');
$stmtPing = $pdo->query('SELECT 1 AS alive');
$rowPing = $stmtPing->fetch(PDO::FETCH_ASSOC);
assert((int)$rowPing['alive'] === 1, 'MySQL ne4x_banco deve responder positivamente a SELECT 1');

// ---------------------------------------------------------------------
// 3. SaaS Multi-Tenant: Persistência de limite_tokens_ia em saas_planos
// ---------------------------------------------------------------------
$repoPlanos = new RepositorioPlanos();
$planos = $repoPlanos->listarPlanos();
assert(count($planos) >= 2, 'Devem existir pelo menos 2 planos cadastrados');

$starter = null;
foreach ($planos as $p) {
    if ($p->slug === 'starter') {
        $starter = $p;
        break;
    }
}

assert($starter !== null, 'Plano starter deve existir');
assert(isset($starter->limiteTokensIa), 'Propriedade limiteTokensIa deve estar definida no Plano');
assert($starter->limiteTokensIa > 0, 'Plano starter deve ter limite de tokens de IA configurado');

// Testa persistência da coluna no MySQL
$stmtCol = $pdo->query("SHOW COLUMNS FROM saas_planos LIKE 'limite_tokens_ia'");
$colunaExiste = $stmtCol->fetch(PDO::FETCH_ASSOC);
assert($colunaExiste !== false, "Coluna 'limite_tokens_ia' deve existir na tabela 'saas_planos'");

// ---------------------------------------------------------------------
// 4. Servidor MCP: ne4x://cms/artigos e ne4x://crm/pipeline
// ---------------------------------------------------------------------
$servidorMcp = new ServidorMcp();

// Inicialização
$respInit = $servidorMcp->processarRequisicao([
    'jsonrpc' => '2.0',
    'id' => 1,
    'method' => 'initialize',
    'params' => [],
]);
assert(($respInit['result']['serverInfo']['name'] ?? '') === 'ne4x-framework-mcp', 'MCP Server deve inicializar com nome ne4x-framework-mcp');

// Notificação initialized para concluir o handshake oficial MCP
$servidorMcp->processarRequisicao([
    'jsonrpc' => '2.0',
    'method' => 'notifications/initialized',
]);

// Catálogo de Recursos
$respResources = $servidorMcp->processarRequisicao([
    'jsonrpc' => '2.0',
    'id' => 2,
    'method' => 'resources/list',
    'params' => [],
]);
$recursos = $respResources['result']['resources'] ?? [];
$uris = array_column($recursos, 'uri');
assert(in_array('ne4x://cms/artigos', $uris, true), 'Recurso ne4x://cms/artigos deve estar no catálogo');
assert(in_array('ne4x://crm/pipeline', $uris, true), 'Recurso ne4x://crm/pipeline deve estar no catálogo');

// Leitura de ne4x://cms/artigos (antigo bug de data_publicacao -> publicado_em)
$respLeituraCms = $servidorMcp->processarRequisicao([
    'jsonrpc' => '2.0',
    'id' => 3,
    'method' => 'resources/read',
    'params' => ['uri' => 'ne4x://cms/artigos'],
]);
assert(isset($respLeituraCms['result']['contents'][0]['text']), 'Leitura de ne4x://cms/artigos deve retornar conteúdo');
$dadosArtigos = json_decode($respLeituraCms['result']['contents'][0]['text'], true);
assert(is_array($dadosArtigos), 'Conteúdo de ne4x://cms/artigos deve ser JSON decodificável');
assert(isset($dadosArtigos['artigos']) && is_array($dadosArtigos['artigos']), 'Resposta deve conter lista de artigos');
assert(count($dadosArtigos['artigos']) > 0, 'Deve retornar os artigos reais persistidos no MySQL');
assert(isset($dadosArtigos['artigos'][0]['publicado_em']) || isset($dadosArtigos['artigos'][0]['titulo']), 'Artigo retornado deve ter campos válidos');

// Leitura de ne4x://crm/pipeline
$respLeituraCrm = $servidorMcp->processarRequisicao([
    'jsonrpc' => '2.0',
    'id' => 4,
    'method' => 'resources/read',
    'params' => ['uri' => 'ne4x://crm/pipeline'],
]);
assert(isset($respLeituraCrm['result']['contents'][0]['text']), 'Leitura de ne4x://crm/pipeline deve retornar conteúdo');
$dadosPipeline = json_decode($respLeituraCrm['result']['contents'][0]['text'], true);
assert(is_array($dadosPipeline), 'Conteúdo de ne4x://crm/pipeline deve ser JSON decodificável');
assert(isset($dadosPipeline['total_negocios']), 'Pipeline deve conter chave total_negocios');
assert(isset($dadosPipeline['negocios']), 'Pipeline deve conter chave negocios');

// ---------------------------------------------------------------------
// 5. Resolução Multi-Tenant e Suporte a Query Params e Fallback Local
// ---------------------------------------------------------------------
$resolvedor = new ResolvedorTenant();

// Resolução via query param tenant_id
$reqTenantId = Requisicao::criarSimulada('GET', '/api/erp/produtos', ['tenant_id' => '1']);
assert($resolvedor->resolverIdentificador($reqTenantId) === '1', 'Deve resolver tenant através de ?tenant_id=1');

// Resolução via query param id_tenant
$reqIdTenant = Requisicao::criarSimulada('GET', '/api/erp/produtos', ['id_tenant' => '2']);
assert($resolvedor->resolverIdentificador($reqIdTenant) === '2', 'Deve resolver tenant através de ?id_tenant=2');

// Resolução via fallback local Herd (.test)
$reqHerd = Requisicao::criarSimulada('GET', '/api/erp/produtos', [], [], ['HTTP_HOST' => 'ne4x-framework.test']);
$tenantHerd = $resolvedor->resolverIdentificador($reqHerd, true);
assert($tenantHerd === '1', 'Deve resolver para tenant padrão 1 em host local .test');

// ---------------------------------------------------------------------
// 6. Healthcheck Ativo: /api/status com liveness real de MySQL
// ---------------------------------------------------------------------
$nucleo = new NucleoHttp();
$reqStatus = Requisicao::criarSimulada('GET', '/api/status');
$respStatus = $nucleo->lidar($reqStatus);

assert($respStatus->status === 200, 'Endpoint /api/status deve responder HTTP 200 quando MySQL está operacional');
$jsonStatus = json_decode($respStatus->conteudo, true);
assert(is_array($jsonStatus), 'Resposta de /api/status deve ser JSON válido');
assert($jsonStatus['status'] === 'operacional', "Status geral deve ser 'operacional'");
assert(isset($jsonStatus['banco_dados']), 'Resposta deve conter nó banco_dados');
assert($jsonStatus['banco_dados']['status'] === 'conectado', "Status do banco deve ser 'conectado'");
assert($jsonStatus['banco_dados']['driver'] === 'mysql', "Driver deve ser 'mysql'");
$bancoEsperado = getenv('DB_DATABASE') ?: 'ne4x-framework';
assert($jsonStatus['banco_dados']['banco'] === $bancoEsperado, "Banco deve ser '{$bancoEsperado}'");
assert(is_numeric($jsonStatus['banco_dados']['latencia_ms']), 'Latência do banco deve ser numérica');

// ---------------------------------------------------------------------
// 7. Navegação no Módulo ERP com Tenant Resolvido
// ---------------------------------------------------------------------
$reqErp = Requisicao::criarSimulada('GET', '/api/erp/produtos', ['tenant' => '1']);
$respErp = $nucleo->lidar($reqErp);
assert($respErp->status === 200, 'Endpoint /api/erp/produtos?tenant=1 deve responder HTTP 200');
$jsonErp = json_decode($respErp->conteudo, true);
assert($jsonErp['sucesso'] === true, 'Módulo ERP deve retornar sucesso: true');
assert($jsonErp['tenant_id'] === 1, 'Módulo ERP deve operar no tenant_id 1');

// ---------------------------------------------------------------------
// 8. Validação de Telemetria e Teto de Memória (< 4.0 MB)
// ---------------------------------------------------------------------
$duracaoMs = (microtime(true) - $inicioSuite) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($memoriaMb < 4.0, "Consumo de memória excedeu o teto de 4.0 MB (foi: {$memoriaMb} MB)");

echo sprintf(
    "   [SUCESSO] Auditoria Geral e Upgrades Cirúrgicos validados com 100%% de aprovação! (Tempo: %.2f ms | RAM: %.2f MB)\n",
    $duracaoMs,
    $memoriaMb
);
