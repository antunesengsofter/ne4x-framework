<?php

declare(strict_types=1);

/**
 * Suíte de Testes Automatizados da Fase 8: Módulos de Domínio e Multi-Tenancy.
 *
 * Valida SaaS, Isolamento Cross-Tenant, CRM e ERP, e inclui a Parte 2
 * (tests/teste_modulos_cms_ia_trader_http.php) para validar CMS, IA, Trader e Rotas HTTP.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\Requisicao;
use Nucleo\Modulos\Crm\Repositorios\RepositorioContatos;
use Nucleo\Modulos\Crm\Repositorios\RepositorioNegocios;
use Nucleo\Modulos\Crm\Servicos\ServicoPipelineVendas;
use Nucleo\Modulos\Erp\Repositorios\RepositorioEstoque;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Nucleo\Modulos\Saas\Repositorios\RepositorioPlanos;
use Nucleo\Modulos\Saas\ResolvedorTenant;
use Nucleo\Modulos\Saas\Servicos\VerificadorLimitesSaas;

echo "▶ [TESTE] Validando Módulos de Domínio (SaaS, CRM, ERP, CMS, IA, Trader) e Multi-Tenancy...\n";

$inicioSuite = microtime(true);

$conexao = ConexaoBanco::obterInstancia([
    'driver' => 'mysql',
    'host' => '127.0.0.1',
    'porta' => 3306,
    'banco' => getenv('DB_DATABASE') ?: 'ne4x-framework',
    'usuario' => 'root',
    'senha' => '',
    'charset' => 'utf8mb4',
]);

$pdo = $conexao->obterPdo();

$tabelasLimpar = [
    'trader_candles', 'trader_ativos', 'ia_mensagens_chat', 'ia_sessoes_chat',
    'cms_artigos', 'cms_categorias', 'erp_movimentacoes_estoque', 'erp_produtos',
    'crm_negocios', 'crm_contatos', 'saas_tenants', 'saas_planos',
];

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
foreach ($tabelasLimpar as $tabela) {
    $pdo->exec("TRUNCATE TABLE `{$tabela}`;");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');

$pdo->exec("
    INSERT INTO saas_planos (id, nome, slug, limite_usuarios, limite_produtos, modulos_liberados)
    VALUES 
    (1, 'Plano Starter', 'starter', 2, 5, '[\"crm\", \"cms\"]'),
    (2, 'Plano Enterprise', 'enterprise', -1, -1, '[\"saas\", \"crm\", \"erp\", \"cms\", \"ia\", \"trader\"]');

    INSERT INTO saas_tenants (id, slug, razao_social, documento, email, status, plano_id)
    VALUES 
    (1, 'acme', 'Acme Corporation', '11.222.333/0001-44', 'contato@acme.com', 'ativo', 1),
    (2, 'globex', 'Globex International', '99.888.777/0001-66', 'admin@globex.com', 'ativo', 2);
");

// 1. Resolução de Tenant e Contexto
$resolvedor = new ResolvedorTenant();
assert($resolvedor->resolverIdentificador(Requisicao::criarSimulada('GET', '/api/test', [], [], ['x-tenant-id' => 'acme'])) === 'acme');
assert($resolvedor->resolverIdentificador(Requisicao::criarSimulada('GET', '/api/test', ['tenant' => 'globex'])) === 'globex');
assert($resolvedor->resolverIdentificador(Requisicao::criarSimulada('GET', '/api/test', [], [], ['host' => 'empresa1.ne4x-framework.test'])) === 'empresa1');

$tenantAcme = new ContextoTenant(id: 1, slug: 'acme', razaoSocial: 'Acme Corporation', status: 'ativo', planoId: 1);
$tenantGlobex = new ContextoTenant(id: 2, slug: 'globex', razaoSocial: 'Globex International', status: 'ativo', planoId: 2);
ContextoTenant::definirAtivo($tenantAcme);
assert(ContextoTenant::temTenantAtivo() && ContextoTenant::obterAtivo()->id === 1);

// 2. Isolamento Rígido de Locatário (Cross-Tenant Leakage)
$repContatos = new RepositorioContatos();
$idContatoAcme = (int) $repContatos->inserir([
    'nome' => 'Alice Acme',
    'email' => 'alice@acme.com',
    'telefone' => '11999990001',
    'cargo' => 'Diretora de Operações',
    'status' => 'cliente',
]);
assert($idContatoAcme === 1 && count($repContatos->listarContatos()) === 1);

ContextoTenant::definirAtivo($tenantGlobex);
assert(count($repContatos->listarContatos()) === 0, 'Tenant 2 não pode ver contatos do Tenant 1');
assert($repContatos->buscarPorId(1) === null, 'Tenant 2 não pode buscar ID do Tenant 1');
assert($repContatos->atualizar(1, ['nome' => 'Alice Hackeada']) === false);
assert($repContatos->remover(1) === false);

$idContatoGlobex = (int) $repContatos->inserir([
    'nome' => 'Bob Globex',
    'email' => 'bob@globex.com',
    'telefone' => '21988880002',
    'cargo' => 'Head de Vendas',
    'status' => 'cliente',
]);
assert($idContatoGlobex === 2);

ContextoTenant::definirAtivo($tenantAcme);
assert(count($repContatos->listarContatos()) === 1);

// 3. Governança de Planos e Limites (SaaS Guard)
$verificadorLimites = new VerificadorLimitesSaas(new RepositorioPlanos());
assert($verificadorLimites->obterPlanoTenant()->nome === 'Plano Starter');
$verificadorLimites->validarAcessoModulo('crm');
$verificadorLimites->validarAcessoModulo('cms');

$moduloBloqueado = false;
try {
    $verificadorLimites->validarAcessoModulo('trader');
} catch (ExcecaoLimiteTenant $e) {
    $moduloBloqueado = str_contains($e->getMessage(), 'TRADER');
}
assert($moduloBloqueado === true);

$verificadorLimites->validarLimiteProdutos(4);
$limiteAtingido = false;
try {
    $verificadorLimites->validarLimiteProdutos(5);
} catch (ExcecaoLimiteTenant) {
    $limiteAtingido = true;
}
assert($limiteAtingido === true);

ContextoTenant::definirAtivo($tenantGlobex);
$verificadorLimites->validarAcessoModulo('trader');
$verificadorLimites->validarLimiteProdutos(1000);

// 4. Módulo CRM (Pipeline de Vendas)
ContextoTenant::definirAtivo($tenantAcme);
$repNegocios = new RepositorioNegocios();
$servicoPipeline = new ServicoPipelineVendas($repNegocios);
$idNegocio = (int) $repNegocios->inserir([
    'contato_id' => $idContatoAcme,
    'titulo' => 'Contrato Anual SaaS',
    'valor' => 12000.00,
    'estagio' => 'prospeccao',
    'probabilidade' => 20,
]);

$servicoPipeline->moverEstagio($idNegocio, 'proposta');
$metricasCrm = $servicoPipeline->consolidarMetricas();
assert($metricasCrm['total_negocios'] === 1 && $metricasCrm['total_bruto'] === 12000.00 && $metricasCrm['total_ponderado'] === 7200.00);

$servicoPipeline->moverEstagio($idNegocio, 'ganho');
assert($servicoPipeline->consolidarMetricas()['taxa_conversao_pct'] === 100.0);

// 5. Módulo ERP (Estoque & Kardex)
$repProdutos = new RepositorioProdutos();
$servicoEstoque = new ServicoEstoque($repProdutos, new RepositorioEstoque());
$idProd = (int) $repProdutos->inserir([
    'codigo' => 'SKU-001',
    'nome' => 'Servidor Edge Ne4x',
    'preco_venda' => 2500.00,
    'custo' => 1500.00,
    'estoque_atual' => 0.0,
    'estoque_minimo' => 2.0,
    'unidade' => 'UN',
    'ativo' => 1,
]);

$servicoEstoque->registrarEntrada($idProd, 10.0, 'Compra Fornecedor Alfa');
$servicoEstoque->registrarSaida($idProd, 3.0, 'Venda Balcão');
assert($repProdutos->buscarEntidadePorId($idProd)->estoqueAtual === 7.0);

$resumoEstoque = $servicoEstoque->calcularResumoFinanceiroEstoque();
assert($resumoEstoque['total_pecas_estoque'] === 7.0 && $resumoEstoque['valor_custo_total'] === 10500.00 && $resumoEstoque['valor_venda_total'] === 17500.00);

// 6. Executa Parte 2 (CMS, IA, Trader e Rotas HTTP)
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'teste_modulos_cms_ia_trader_http.php';

$duracaoMs = (microtime(true) - $inicioSuite) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória excedeu o teto de 4.0 MB (foi: {$memoriaMb} MB)");

echo sprintf("   [SUCESSO] Todos os 6 módulos de domínio validados com 100%% de aprovação! (Tempo: %.2f ms | RAM: %.2f MB)\n", $duracaoMs, $memoriaMb);
