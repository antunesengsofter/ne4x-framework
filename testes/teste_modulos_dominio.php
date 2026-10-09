<?php

declare(strict_types=1);

/**
 * Suíte de Testes Automatizados da Fase 8: Módulos de Domínio e Multi-Tenancy.
 * 
 * Valida os 6 módulos de negócio mapeados em origem/ (SaaS, CRM, ERP, CMS, IA e Trader),
 * a governança de isolamento estrito de locatário (Cross-Tenant Data Leakage Prevention),
 * a verificação de limites de recursos por plano e a integração com o Kernel HTTP.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;
use Nucleo\Modulos\Cms\Modelos\Artigo;
use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;
use Nucleo\Modulos\Cms\Repositorios\RepositorioCategorias;
use Nucleo\Modulos\Cms\Servicos\ServicoPublicacao;
use Nucleo\Modulos\Crm\Modelos\Contato;
use Nucleo\Modulos\Crm\Repositorios\RepositorioContatos;
use Nucleo\Modulos\Crm\Repositorios\RepositorioNegocios;
use Nucleo\Modulos\Crm\Servicos\ServicoPipelineVendas;
use Nucleo\Modulos\Erp\Modelos\Produto;
use Nucleo\Modulos\Erp\Repositorios\RepositorioEstoque;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Nucleo\Modulos\Ia\Servicos\ServicoAgenteCognitivo;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Nucleo\Modulos\Saas\Modelos\Plano;
use Nucleo\Modulos\Saas\Modelos\Tenant;
use Nucleo\Modulos\Saas\Repositorios\RepositorioPlanos;
use Nucleo\Modulos\Saas\Repositorios\RepositorioTenants;
use Nucleo\Modulos\Saas\ResolvedorTenant;
use Nucleo\Modulos\Saas\Servicos\VerificadorLimitesSaas;
use Nucleo\Modulos\Trader\Repositorios\RepositorioTrader;
use Nucleo\Modulos\Trader\Servicos\ServicoAnaliseGrafica;

echo "▶ [TESTE] Validando Módulos de Domínio (SaaS, CRM, ERP, CMS, IA, Trader) e Multi-Tenancy...\n";

$inicioSuite = microtime(true);

// ---------------------------------------------------------------------
// 1. Configuração do Banco de Dados SQLite em Memória
// ---------------------------------------------------------------------
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Criação do Schema Unificado dos 6 Módulos
$pdo->exec("
    -- SaaS
    CREATE TABLE saas_planos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT NOT NULL,
        slug TEXT NOT NULL,
        limite_usuarios INTEGER NOT NULL,
        limite_produtos INTEGER NOT NULL,
        modulos_liberados TEXT NOT NULL
    );

    CREATE TABLE saas_tenants (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL,
        razao_social TEXT NOT NULL,
        documento TEXT,
        email TEXT,
        status TEXT NOT NULL,
        plano_id INTEGER NOT NULL
    );

    -- CRM
    CREATE TABLE crm_contatos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        nome TEXT NOT NULL,
        email TEXT NOT NULL,
        telefone TEXT,
        cargo TEXT,
        empresa_nome TEXT,
        status TEXT NOT NULL
    );

    CREATE TABLE crm_negocios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        contato_id INTEGER NOT NULL,
        titulo TEXT NOT NULL,
        valor REAL NOT NULL,
        estagio TEXT NOT NULL,
        probabilidade INTEGER NOT NULL
    );

    -- ERP
    CREATE TABLE erp_produtos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        codigo TEXT NOT NULL,
        nome TEXT NOT NULL,
        preco_venda REAL NOT NULL,
        custo REAL NOT NULL,
        estoque_atual REAL NOT NULL,
        estoque_minimo REAL NOT NULL,
        unidade TEXT NOT NULL,
        ativo INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE erp_movimentacoes_estoque (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        produto_id INTEGER NOT NULL,
        tipo TEXT NOT NULL,
        quantidade REAL NOT NULL,
        motivo TEXT
    );

    -- CMS
    CREATE TABLE cms_categorias (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        nome TEXT NOT NULL,
        slug TEXT NOT NULL,
        descricao TEXT
    );

    CREATE TABLE cms_artigos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        categoria_id INTEGER NOT NULL,
        titulo TEXT NOT NULL,
        slug TEXT NOT NULL,
        resumo TEXT,
        conteudo TEXT,
        status TEXT NOT NULL,
        publicado_em TEXT
    );

    -- IA
    CREATE TABLE ia_sessoes_chat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        titulo TEXT NOT NULL,
        modelo TEXT NOT NULL,
        temperatura REAL NOT NULL,
        ativo INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE ia_mensagens_chat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        sessao_id INTEGER NOT NULL,
        papel TEXT NOT NULL,
        conteudo TEXT NOT NULL,
        tokens_estimados INTEGER NOT NULL DEFAULT 0
    );

    -- TRADER
    CREATE TABLE trader_ativos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        simbolo TEXT NOT NULL,
        nome TEXT NOT NULL,
        tipo TEXT NOT NULL,
        ativo INTEGER NOT NULL DEFAULT 1
    );

    CREATE TABLE trader_candles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_tenant INTEGER NOT NULL,
        ativo_id INTEGER NOT NULL,
        timestamp INTEGER NOT NULL,
        abertura REAL NOT NULL,
        maxima REAL NOT NULL,
        minima REAL NOT NULL,
        fechamento REAL NOT NULL,
        volume REAL NOT NULL DEFAULT 0
    );
");

ConexaoBanco::definirInstanciaPdo($pdo);

// Carga Inicial de Planos e Locatários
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

// ---------------------------------------------------------------------
// 2. Teste de Resolução de Tenant e Contexto
// ---------------------------------------------------------------------
$resolvedor = new ResolvedorTenant();

// 2.1 Resolução via Header HTTP
$reqHeader = Requisicao::criarSimulada('GET', '/api/test', [], [], ['x-tenant-id' => 'acme']);
assert($resolvedor->resolverIdentificador($reqHeader) === 'acme', 'Resolução de tenant por Header X-Tenant-ID falhou');

// 2.2 Resolução via Query String
$reqQuery = Requisicao::criarSimulada('GET', '/api/test', ['tenant' => 'globex']);
assert($resolvedor->resolverIdentificador($reqQuery) === 'globex', 'Resolução de tenant por parâmetro de rota falhou');

// 2.3 Resolução via Subdomínio Herd
$reqSub = Requisicao::criarSimulada('GET', '/api/test', [], [], ['host' => 'empresa1.ne4x-framework.test']);
assert($resolvedor->resolverIdentificador($reqSub) === 'empresa1', 'Resolução de subdomínio Herd falhou');

// Define Contexto do Tenant 1 (Acme)
$tenantAcme = new ContextoTenant(id: 1, slug: 'acme', razaoSocial: 'Acme Corporation', status: 'ativo', planoId: 1);
ContextoTenant::definirAtivo($tenantAcme);
assert(ContextoTenant::temTenantAtivo() === true, 'ContextoTenant ativo não configurado');
assert(ContextoTenant::obterAtivo()->id === 1, 'ID do tenant ativo deve ser 1');

// ---------------------------------------------------------------------
// 3. Teste de Isolamento Rígido de Locatário (Cross-Tenant Leakage)
// ---------------------------------------------------------------------
$repContatos = new RepositorioContatos();

// Inserção no Tenant 1 (Acme)
$idContatoAcme = (int) $repContatos->inserir([
    'nome' => 'Alice Acme',
    'email' => 'alice@acme.com',
    'telefone' => '11999990001',
    'cargo' => 'Diretora de Operações',
    'status' => 'cliente',
]);
assert($idContatoAcme === 1, 'ID do contato Acme deve ser 1');

// Verifica que Tenant 1 enxerga Alice
$contatosAcme = $repContatos->listarContatos();
assert(count($contatosAcme) === 1, 'Tenant 1 deve ter exatamente 1 contato');
assert($contatosAcme[0]->nome === 'Alice Acme');

// Troca o Contexto para Tenant 2 (Globex)
$tenantGlobex = new ContextoTenant(id: 2, slug: 'globex', razaoSocial: 'Globex International', status: 'ativo', planoId: 2);
ContextoTenant::definirAtivo($tenantGlobex);

// Tenant 2 NÃO DEVE enxergar o contato do Tenant 1
$contatosGlobex = $repContatos->listarContatos();
assert(count($contatosGlobex) === 0, 'Isolamento Falhou: Tenant 2 conseguiu listar dados do Tenant 1!');

// Tenant 2 tenta buscar Alice pelo ID 1
$buscaCrossTenant = $repContatos->buscarPorId(1);
assert($buscaCrossTenant === null, 'Isolamento Falhou: Tenant 2 conseguiu buscar contato do Tenant 1 pelo ID!');

// Tenant 2 tenta alterar o contato de Alice
$updateCrossTenant = $repContatos->atualizar(1, ['nome' => 'Alice Hackeada']);
assert($updateCrossTenant === false, 'Isolamento Falhou: Tenant 2 conseguiu alterar registro do Tenant 1!');

// Tenant 2 tenta excluir o contato de Alice
$deleteCrossTenant = $repContatos->remover(1);
assert($deleteCrossTenant === false, 'Isolamento Falhou: Tenant 2 conseguiu remover registro do Tenant 1!');

// Tenant 2 insere seu próprio contato
$idContatoGlobex = (int) $repContatos->inserir([
    'nome' => 'Bob Globex',
    'email' => 'bob@globex.com',
    'telefone' => '21988880002',
    'cargo' => 'Head de Vendas',
    'status' => 'cliente',
]);
assert($idContatoGlobex === 2, 'ID do contato Globex deve ser 2');

// Volta para Tenant 1 e valida que ele não vê Bob
ContextoTenant::definirAtivo($tenantAcme);
$contatosAcmeFinal = $repContatos->listarContatos();
assert(count($contatosAcmeFinal) === 1, 'Tenant 1 não deve enxergar dados do Tenant 2');
assert($contatosAcmeFinal[0]->email === 'alice@acme.com');

// ---------------------------------------------------------------------
// 4. Teste de Governança de Planos e Limites (SaaS Guard)
// ---------------------------------------------------------------------
$repPlanos = new RepositorioPlanos();
$verificadorLimites = new VerificadorLimitesSaas($repPlanos);

// Tenant 1 (Acme - Plano Starter)
ContextoTenant::definirAtivo($tenantAcme);
assert($verificadorLimites->obterPlanoTenant()->nome === 'Plano Starter');

// 4.1 Acesso a módulos autorizados vs negados
$verificadorLimites->validarAcessoModulo('crm'); // Autorizado
$verificadorLimites->validarAcessoModulo('cms'); // Autorizado

$moduloBloqueado = false;
try {
    $verificadorLimites->validarAcessoModulo('trader');
} catch (ExcecaoLimiteTenant $e) {
    $moduloBloqueado = true;
    assert(str_contains($e->getMessage(), 'TRADER'));
}
assert($moduloBloqueado === true, 'Módulo não contratado deveria ter sido bloqueado pelo SaaS Guard');

// 4.2 Limite de produtos no Starter (máx: 5)
$verificadorLimites->validarLimiteProdutos(4); // OK
$limiteAtingido = false;
try {
    $verificadorLimites->validarLimiteProdutos(5);
} catch (ExcecaoLimiteTenant $e) {
    $limiteAtingido = true;
}
assert($limiteAtingido === true, 'Limite de 5 produtos deveria ter bloqueado inserção');

// Tenant 2 (Globex - Plano Enterprise com ilimitado)
ContextoTenant::definirAtivo($tenantGlobex);
$verificadorLimites->validarAcessoModulo('trader'); // Permitido
$verificadorLimites->validarLimiteProdutos(1000);   // Permitido ilimitado

// ---------------------------------------------------------------------
// 5. Teste do Módulo CRM (Pipeline de Vendas)
// ---------------------------------------------------------------------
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

assert($metricasCrm['total_negocios'] === 1);
assert($metricasCrm['total_bruto'] === 12000.00);
assert($metricasCrm['total_ponderado'] === 7200.00, 'Valor ponderado a 60% deve ser 7200.00');

// Conclui como ganho
$servicoPipeline->moverEstagio($idNegocio, 'ganho');
$metricasGanho = $servicoPipeline->consolidarMetricas();
assert($metricasGanho['taxa_conversao_pct'] === 100.0, 'Taxa de conversão deve ser 100%');

// ---------------------------------------------------------------------
// 6. Teste do Módulo ERP (Estoque & Kardex)
// ---------------------------------------------------------------------
$repProdutos = new RepositorioProdutos();
$repEstoque = new RepositorioEstoque();
$servicoEstoque = new ServicoEstoque($repProdutos, $repEstoque);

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

// Entrada de 10 unidades
$servicoEstoque->registrarEntrada($idProd, 10.0, 'Compra Fornecedor Alfa');
$prodAtualizado = $repProdutos->buscarEntidadePorId($idProd);
assert($prodAtualizado !== null && $prodAtualizado->estoqueAtual === 10.0, 'Estoque deve ser 10 após entrada');

// Saída de 3 unidades
$servicoEstoque->registrarSaida($idProd, 3.0, 'Venda Balcão');
$prodAposSaida = $repProdutos->buscarEntidadePorId($idProd);
assert($prodAposSaida->estoqueAtual === 7.0, 'Estoque deve ser 7 após saída');

// Tentativa de saída maior que saldo
$falhouSemEstoque = false;
try {
    $servicoEstoque->registrarSaida($idProd, 10.0, 'Tentativa excessiva');
} catch (DomainException) {
    $falhouSemEstoque = true;
}
assert($falhouSemEstoque === true, 'Saída sem saldo deve lançar DomainException');

// Resumo financeiro do estoque
$resumoEstoque = $servicoEstoque->calcularResumoFinanceiroEstoque();
assert($resumoEstoque['total_pecas_estoque'] === 7.0);
assert($resumoEstoque['valor_custo_total'] === 10500.00); // 7 * 1500
assert($resumoEstoque['valor_venda_total'] === 17500.00); // 7 * 2500

// ---------------------------------------------------------------------
// 7. Teste do Módulo CMS (Publicação & Anti-XSS)
// ---------------------------------------------------------------------
$repCategorias = new RepositorioCategorias();
$repArtigos = new RepositorioArtigos();
$servicoCms = new ServicoPublicacao($repArtigos);

$idCat = (int) $repCategorias->inserir([
    'nome' => 'Tecnologia & Inovação',
    'slug' => 'tecnologia-inovacao',
    'descricao' => 'Novidades do framework',
]);

$idArtigo = (int) $repArtigos->inserir([
    'categoria_id' => $idCat,
    'titulo' => 'Lançamento do Framework Ne4x 2026!',
    'slug' => $servicoCms->gerarSlug('Lançamento do Framework Ne4x 2026!'),
    'resumo' => 'Resumo do lançamento',
    'conteudo' => '<p>Bem-vindo ao novo framework.</p><script>alert("hack");</script>',
    'status' => 'rascunho',
]);

assert($servicoCms->gerarSlug('Lançamento do Framework Ne4x 2026!') === 'lancamento-do-framework-ne4x-2026');

// Higienização Anti-XSS
$artigoDb = $repArtigos->buscarPorId($idArtigo);
$htmlHigienizado = $servicoCms->sanitizarHtml((string) $artigoDb['conteudo']);
assert(!str_contains($htmlHigienizado, '<script>'), 'Tag script maliciosa deve ser removida');
assert(str_contains($htmlHigienizado, '<p>Bem-vindo ao novo framework.</p>'), 'Tag p segura deve ser mantida');

// Publicação
$servicoCms->publicar($idArtigo);
$publicados = $repArtigos->listarPublicados();
assert(count($publicados) === 1);
assert($publicados[0]->estaPublicado() === true);

// ---------------------------------------------------------------------
// 8. Teste do Módulo IA (Sessões & Estimativa de Tokens)
// ---------------------------------------------------------------------
$repChat = new RepositorioChat();
$servicoIa = new ServicoAgenteCognitivo($repChat);

$idSessao = $repChat->criarSessao('Dúvidas de Engenharia', 'gemini-2.5-pro');
assert($idSessao === 1);

$interacao = $servicoIa->interagir($idSessao, 'Como funciona o isolamento no ne4x-framework?');
assert($interacao['usuario_msg_id'] > 0);
assert($interacao['resposta_msg_id'] > 0);
assert($interacao['tokens_totais'] > 5);
assert(str_contains($interacao['resposta'], '[Agente ne4x]'));

$mensagens = $repChat->listarMensagens($idSessao);
assert(count($mensagens) === 2, 'Histórico deve conter a mensagem do usuário e a resposta do agente');

// ---------------------------------------------------------------------
// 9. Teste do Módulo Trader (Candles & Indicador SMA)
// ---------------------------------------------------------------------
$repTrader = new RepositorioTrader();
$servicoTrader = new ServicoAnaliseGrafica($repTrader);

$idAtivo = (int) $repTrader->inserir([
    'simbolo' => 'PETR4',
    'nome' => 'Petróleo Brasileiro S.A.',
    'tipo' => 'acao',
    'ativo' => 1,
]);

$precos = [30.0, 31.0, 31.5, 30.8, 32.0, 32.5, 31.8, 33.0, 34.0, 35.0];
$baseTs = time() - 1000;

foreach ($precos as $i => $preco) {
    $repTrader->registrarCandle(
        ativoId: $idAtivo,
        timestamp: $baseTs + ($i * 60),
        abertura: $preco - 0.5,
        maxima: $preco + 1.0,
        minima: $preco - 1.0,
        fechamento: $preco,
        volume: 50000.0
    );
}

$candles = $repTrader->listarCandles($idAtivo, 50);
assert(count($candles) === 10, 'Devem existir 10 candles registrados');

$sma9 = $servicoTrader->calcularMediaMovelSimples($candles, 9);
assert(count($sma9) === 2, 'Com 10 candles e período 9, devem existir 2 pontos de SMA');

$resumoMercado = $servicoTrader->consolidarResumoAtivo($idAtivo);
assert($resumoMercado['ultimo_preco'] === 35.0);
assert($resumoMercado['total_candles'] === 10);
assert($resumoMercado['alta'] === true);

// ---------------------------------------------------------------------
// 10. Teste de Integração com o Kernel HTTP (NucleoHttp & Rotas O(1))
// ---------------------------------------------------------------------
$nucleo = new NucleoHttp();

// Simula requisição HTTP GET para /api/saas/tenant com identificador de Tenant
$reqApiSaas = Requisicao::criarSimulada('GET', '/api/saas/tenant', [], [], ['HTTP_X_TENANT_ID' => 'acme']);
$respApiSaas = $nucleo->lidar($reqApiSaas);
assert($respApiSaas->status === 200, 'Endpoint /api/saas/tenant deve responder 200');
assert(str_contains($respApiSaas->conteudo, 'Acme Corporation'));
assert(str_contains($respApiSaas->conteudo, 'Plano Starter'));

// Simula requisição HTTP GET para /api/crm/contatos
$reqApiCrm = Requisicao::criarSimulada('GET', '/api/crm/contatos');
$respApiCrm = $nucleo->lidar($reqApiCrm);
assert($respApiCrm->status === 200);
assert(str_contains($respApiCrm->conteudo, 'Alice Acme'));

// Simula requisição HTTP GET para /api/erp/produtos
$reqApiErp = Requisicao::criarSimulada('GET', '/api/erp/produtos');
$respApiErp = $nucleo->lidar($reqApiErp);
assert($respApiErp->status === 200);
assert(str_contains($respApiErp->conteudo, 'SKU-001'));

// Simula requisição HTTP GET para /api/cms/artigos
$reqApiCms = Requisicao::criarSimulada('GET', '/api/cms/artigos');
$respApiCms = $nucleo->lidar($reqApiCms);
assert($respApiCms->status === 200);
assert(str_contains($respApiCms->conteudo, 'lancamento-do-framework-ne4x-2026'));

// Simula requisição HTTP GET para /api/ia/sessoes
$reqApiIa = Requisicao::criarSimulada('GET', '/api/ia/sessoes');
$respApiIa = $nucleo->lidar($reqApiIa);
assert($respApiIa->status === 200);
assert(str_contains($respApiIa->conteudo, 'Dúvidas de Engenharia'));

// Simula requisição HTTP GET para /api/trader/ativos
$reqApiTrader = Requisicao::criarSimulada('GET', '/api/trader/ativos');
$respApiTrader = $nucleo->lidar($reqApiTrader);
assert($respApiTrader->status === 200);
assert(str_contains($respApiTrader->conteudo, 'PETR4'));

// ---------------------------------------------------------------------
// 11. Validação de Telemetria e Tetos de Memória
// ---------------------------------------------------------------------
$duracaoMs = (microtime(true) - $inicioSuite) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($memoriaMb < 4.0, "Consumo de memória excedeu o teto de 4.0 MB (foi: {$memoriaMb} MB)");

echo sprintf(
    "   [SUCESSO] Todos os 6 módulos de domínio validados com 100%% de aprovação! (Tempo: %.2f ms | RAM: %.2f MB)\n",
    $duracaoMs,
    $memoriaMb
);
