<?php

declare(strict_types=1);

/**
 * Suíte de Testes da Fase 10: Tool Calling Declarativo em O(1) & RAG Híbrido no MySQL.
 *
 * Valida #[FerramentaIa], omissão de tenantId no JSON Schema, cache OPcache O(1),
 * exportação multi-provedor, VetorBinario IEEE 754 e busca híbrida no MySQL InnoDB.
 */

require_once dirname(__DIR__) . '/nucleo_framework/inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Erp\Modelos\Produto;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;
use Nucleo\Modulos\Ia\Repositorios\RepositorioRagTenant;
use Nucleo\Modulos\Ia\VetorBinario;
use Nucleo\Modulos\Saas\ContextoTenant;

$inicioSuite = microtime(true);

echo "========================================================\n";
echo " TESTES: FASE 10 — TOOL CALLING O(1) & RAG HÍBRIDO MYSQL\n";
echo "========================================================\n";

ContextoTenant::definirAtivo(new ContextoTenant(id: 1, slug: 'acme', razaoSocial: 'Acme Corp', planoId: 2));

$registro = new RegistroFerramentasIa();
$servicoEstoque = new ServicoEstoque(
    repositorioProdutos: new class extends RepositorioProdutos {
        public function __construct() {}
        public function buscarPorCodigo(string $codigo): ?Produto
        {
            if ($codigo === 'PRD-100') {
                return new Produto(id: 10, idTenant: 1, codigo: 'PRD-100', nome: 'Widget Industrial', precoVenda: 89.9, custo: 50.0, estoqueAtual: 120.0);
            }
            return null;
        }
        public function listarProdutos(int $limite = 50, int $offset = 0): array
        {
            return [
                new Produto(id: 10, idTenant: 1, codigo: 'PRD-100', nome: 'Widget Industrial', precoVenda: 89.9, custo: 50.0, estoqueAtual: 120.0),
                new Produto(id: 11, idTenant: 1, codigo: 'PRD-200', nome: 'Parafuso Aço Inox', precoVenda: 25.0, custo: 10.0, estoqueAtual: 50.0),
            ];
        }
    }
);

$registro->registrarServico(ServicoEstoque::class, fn() => $servicoEstoque);
$mapa = $registro->obterMapaFerramentas();

assert(isset($mapa['erp_resumo_financeiro_estoque'], $mapa['erp_consultar_produto_sku']));
$metaConsulta = $mapa['erp_consultar_produto_sku'];
assert($metaConsulta['requer_tenant_id'] === true);
assert(!isset($metaConsulta['schema_json']['properties']['tenantId'], $metaConsulta['schema_json']['properties']['tenant_id']));
assert(isset($metaConsulta['schema_json']['properties']['sku']));
echo " [OK] 1. Métodos #[FerramentaIa] inspecionados com tenant_id ocultado do JSON Schema.\n";

$caminhoCache = dirname(__DIR__) . '/nucleo_framework/Armazenamento/cache_ferramentas_ia.php';
$registro->salvarCacheCompilado($caminhoCache);
assert(file_exists($caminhoCache));

$novoRegistro = new RegistroFerramentasIa();
assert($novoRegistro->carregarDeCacheCompilado($caminhoCache) === true);
$novoRegistro->registrarServico(ServicoEstoque::class, fn() => $servicoEstoque, compilarAgora: false);
assert(isset($novoRegistro->obterMapaFerramentas()['erp_consultar_produto_sku']));
echo " [OK] 2. Compilação e leitura O(1) de ferramentas via cache estático em OPcache validadas.\n";

$resultadoConsulta = $novoRegistro->executar('erp_consultar_produto_sku', ['sku' => 'PRD-100', 'tenantId' => 999, 'tenant_id' => 888], 1);
assert($resultadoConsulta['sucesso'] === true && $resultadoConsulta['codigo'] === 'PRD-100' && $resultadoConsulta['estoque_atual'] === 120.0);

$resultadoResumo = $novoRegistro->executar('erp_resumo_financeiro_estoque', [], 1);
assert($resultadoResumo['total_produtos_distintos'] === 2 && $resultadoResumo['valor_venda_total'] > 0);
echo " [OK] 3. Despacho seguro executado com injeção de tenantId do servidor e coerção de tipos.\n";

$schemaOpenAi = $novoRegistro->exportarDeclaracoesParaProvedor('openai', ['erp']);
$schemaGemini = $novoRegistro->exportarDeclaracoesParaProvedor('gemini', ['erp']);
$schemaAnthropic = $novoRegistro->exportarDeclaracoesParaProvedor('anthropic', ['erp']);
$schemaMcp = $novoRegistro->exportarSchemaMcp(['erp']);
assert(($schemaOpenAi[0]['type'] ?? '') === 'function' && isset($schemaGemini[0]['parameters'], $schemaAnthropic[0]['input_schema'], $schemaMcp[0]['inputSchema']));
echo " [OK] 4. Exportação de esquemas para OpenAI, Gemini, Anthropic e MCP validada com sucesso.\n";

$vetorExemplo = [0.1, 0.5, -0.3, 0.8, -0.2];
$normalizado = VetorBinario::normalizarL2($vetorExemplo);
$somaQ = 0.0;
foreach ($normalizado as $val) {
    $somaQ += $val * $val;
}
assert(abs(sqrt($somaQ) - 1.0) < 1e-6);

$blob = VetorBinario::compactarNormalizado($vetorExemplo);
$descompactado = VetorBinario::descompactar($blob);
assert(strlen($blob) === count($vetorExemplo) * 4 && count($descompactado) === count($vetorExemplo) && abs($descompactado[0] - $normalizado[0]) < 1e-6);

$vetorB = [0.1, 0.45, -0.28, 0.79, -0.19];
$simRapida = VetorBinario::similaridadeRapidaBlob($normalizado, VetorBinario::compactarNormalizado($vetorB));
$simTradicional = VetorBinario::similaridadeCosseno($vetorExemplo, $vetorB);
assert(abs($simRapida - $simTradicional) < 1e-4);
assert(count(VetorBinario::reduzirMatryoshka(array_fill(0, 10, 0.5), 5)) === 5);
echo " [OK] 5. Motor Vetorial Binário IEEE 754, normalização L2 e Matryoshka validados.\n";

$nomeBancoAtivo = getenv('DB_DATABASE') ?: 'ne4x-framework';
$conexao = ConexaoBanco::obterInstancia(['driver' => 'mysql', 'host' => '127.0.0.1', 'porta' => 3306, 'banco' => $nomeBancoAtivo, 'usuario' => 'root', 'senha' => '', 'charset' => 'utf8mb4']);
$repoRag = new RepositorioRagTenant($conexao);
$repoRag->migrarTabela();
$conexao->obterPdo()->exec('DELETE FROM ia_conhecimento_vetorial WHERE id_tenant = 1;');

$vetorEstoque = array_fill(0, 64, 0.1);
$vetorEstoque[0] = 0.9;
$vetorFinanceiro = array_fill(0, 64, 0.1);
$vetorFinanceiro[1] = 0.9;

$id1 = $repoRag->indexarTrecho('erp', 'manual-kardex', 'Guia de Operações Kardex e Estoque no ERP', 'As movimentações de entrada e saída no Kardex calculam automaticamente o valor médio ponderado dos produtos.', $vetorEstoque);
$id1Duplicado = $repoRag->indexarTrecho('erp', 'manual-kardex', 'Guia de Operações Kardex e Estoque no ERP', 'As movimentações de entrada e saída no Kardex calculam automaticamente o valor médio ponderado dos produtos.', $vetorEstoque);
$id2 = $repoRag->indexarTrecho('saas', 'politica-cobranca', 'Políticas de Faturamento e Cobrança de Assinaturas', 'O faturamento mensal dos planos SaaS ocorre a cada dia primeiro com geração automática de faturas PIX e cartão.', $vetorFinanceiro);
assert($id1 > 0 && $id1Duplicado === $id1 && $id2 > $id1);

$resultados = $repoRag->buscarContextoHibrido('Kardex estoque', $vetorEstoque, 2, 0.5);
assert($resultados !== [] && $resultados[0]['referencia_id'] === 'manual-kardex' && $resultados[0]['similaridade'] >= 0.85);
echo " [OK] 6. Tabela MySQL InnoDB ia_conhecimento_vetorial, deduplicação SHA-256 e RAG híbrido aprovados.\n";

$memoriaPicoMb = memory_get_peak_usage(true) / 1048576;
$tempoTotalMs = (microtime(true) - $inicioSuite) * 1000;
assert($memoriaPicoMb < 4.0);
echo sprintf(" [SUCESSO] Tool Calling O(1) & RAG Híbrido no MySQL validados! (RAM: %.2f MB | Tempo: %.2f ms)\n", $memoriaPicoMb, $tempoTotalMs);
