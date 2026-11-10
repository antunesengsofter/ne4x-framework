<?php

declare(strict_types=1);

/**
 * Suíte de Testes Unitários e de Integração das Camadas na Raiz (Abordagem 3).
 *
 * Valida:
 * 1. Existência física dos diretórios na raiz (dados/, regras/, frontend/, backend/, database/, tests/, backups_seguranca/)
 * 2. Carregamento de variáveis .env e existência de ARCHITECTURE.md
 * 3. Escrita determinística em historico_sistema.log via Backend\RegistradorHistoricoSistema
 * 4. Camada dados/ (RepositorioRecursosMcp e MigradorConhecimentoVetorial)
 * 5. Camada regras/ (CatalogoMcpCorporativo, RoteadorFornecedoresIa, SimuladorCognitivoIa, ParserEventosSse)
 * 6. Camada backend/ (OrquestradorMain em main.php e FormatadorMensagensSse)
 * 7. Camada frontend/ (PainelGovernancaVisao com escape anti-XSS)
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Backend\FormatadorMensagensSse;
use Backend\OrquestradorMain;
use Backend\RegistradorHistoricoSistema;
use Dados\MigradorConhecimentoVetorial;
use Dados\RepositorioRecursosMcp;
use Frontend\PainelGovernancaVisao;
use Nucleo\Http\Requisicao;
use Regras\CatalogoMcpCorporativo;
use Regras\ParserEventosSse;
use Regras\RoteadorFornecedoresIa;
use Regras\SimuladorCognitivoIa;

$inicioTeste = microtime(true);
echo "▶ [TESTE] Validando Camadas Físicas na Raiz (dados/, regras/, frontend/, backend/, database/, tests/)...\n";

// 1. Verificação de Diretórios e Governança na Raiz
$diretoriosObrigatorios = ['dados', 'regras', 'frontend', 'backend', 'database', 'tests', 'backups_seguranca'];
foreach ($diretoriosObrigatorios as $pastaRaiz) {
    assert(is_dir(CAMINHO_RAIZ_PROJETO . $pastaRaiz), "Diretório físico obrigatório ausente na raiz: {$pastaRaiz}/");
}
assert(is_file(CAMINHO_RAIZ_PROJETO . 'ARCHITECTURE.md'), 'Guia ARCHITECTURE.md ausente na raiz.');
assert(is_file(CAMINHO_RAIZ_PROJETO . '.env.example'), 'Arquivo .env.example ausente na raiz.');
assert(in_array(getenv('DB_DATABASE'), ['ne4x-framework', 'ne4x_banco'], true), 'Variável DB_DATABASE do .env não carregada.');

// 2. Registro Central em historico_sistema.log
$gravouLog = RegistradorHistoricoSistema::registrarEvento('TESTS', 'INFO', 'Validação automatizada das camadas na raiz executada.', [
    'abordagem' => 'Abordagem 3 - Raiz',
]);
assert($gravouLog === true, 'Falha ao gravar no historico_sistema.log');
assert(is_file(RegistradorHistoricoSistema::obterCaminhoArquivoLog()), 'Arquivo historico_sistema.log não encontrado.');

// 3. Validação da Camada dados/
$repositorioMcp = new RepositorioRecursosMcp();
$produtosTenant = $repositorioMcp->buscarProdutosErpPorTenant(1, 10);
$artigosTenant = $repositorioMcp->buscarArtigosCmsPorTenant(1, 10);
$negociosTenant = $repositorioMcp->buscarNegociosPipelineCrmPorTenant(1);
assert(is_array($produtosTenant) && is_array($artigosTenant) && is_array($negociosTenant));
assert(str_contains(MigradorConhecimentoVetorial::obterSqlMigracao(), 'ENGINE=InnoDB'));

// 4. Validação da Camada regras/
assert(RoteadorFornecedoresIa::validarCabecalhoAutorizacao('Bearer segredo_123', 'segredo_123') === true);
assert(RoteadorFornecedoresIa::validarCabecalhoAutorizacao('Bearer errado', 'segredo_123') === false);
assert(RoteadorFornecedoresIa::separarFornecedorModelo('google/gemini-2.5-flash') === ['google', 'gemini-2.5-flash']);

$interacaoSimulada = SimuladorCognitivoIa::calcularInteracaoFallback(
    [['role' => 'user', 'content' => 'Verificar orçamento aprovado']],
    'google',
    'gemini-2.5-flash',
    1
);
assert($interacaoSimulada['tokens_total'] > 5);

$eventoSse = ParserEventosSse::interpretarLinhaSse('data: {"choices":[{"delta":{"content":"OK"},"finish_reason":null}]}', 'openai');
assert($eventoSse !== null && $eventoSse['texto'] === 'OK');

// 5. Validação da Camada backend/ (main.php e FormatadorMensagensSse)
$orquestradorMain = new OrquestradorMain();
$respostaStatus = $orquestradorMain->despacharHttp(Requisicao::criarSimulada('GET', '/api/status'));
assert($respostaStatus->status === 200);

$servidorMcpCriado = OrquestradorMain::criarServidorMcp(1);
CatalogoMcpCorporativo::configurarCatalogoPadrao($servidorMcpCriado, $repositorioMcp);
$respostaPipelineMcp = $servidorMcpCriado->processarRequisicao([
    'jsonrpc' => '2.0',
    'id' => 77,
    'method' => 'resources/read',
    'params' => ['uri' => 'ne4x://crm/pipeline'],
]);
assert(isset($respostaPipelineMcp['result']['contents'][0]['text']));

$eventoFormatado = FormatadorMensagensSse::formatarEventoSse('status', ['ativo' => true], 'evt-1');
assert(str_contains($eventoFormatado, 'id: evt-1') && str_contains($eventoFormatado, 'event: status'));

// 6. Validação da Camada frontend/ (Escape Anti-XSS)
$htmlCartao = PainelGovernancaVisao::renderizarCartaoStatus([
    'camadas_ativas' => ['dados/', 'regras/', 'backend/', 'frontend/', '<script>xss</script>'],
    'total_arquivos_auditados' => 115,
    'limite_maximo_linhas' => 300,
    'status_auditoria' => 'APROVADO',
]);
assert(str_contains($htmlCartao, 'ne4x-painel-governanca'));
assert(!str_contains($htmlCartao, '<script>xss</script>'), 'Escape anti-XSS falhou no frontend/');

$duracaoMs = (microtime(true) - $inicioTeste) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1048576;
assert($memoriaMb < 4.0);

echo sprintf("   [SUCESSO] Camadas na raiz e governança validadas com 100%% de aprovação! (Tempo: %.2f ms | RAM: %.2f MB)\n", $duracaoMs, $memoriaMb);

