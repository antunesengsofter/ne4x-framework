<?php

declare(strict_types=1);

/**
 * Suíte de Testes Modulares (Parte 2): CMS, IA, Trader e Rotas HTTP dos Módulos.
 *
 * Complementa testes/teste_modulos_dominio.php mantendo ambos <= 190 linhas.
 */

use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;
use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;
use Nucleo\Modulos\Cms\Repositorios\RepositorioCategorias;
use Nucleo\Modulos\Cms\Servicos\ServicoPublicacao;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Nucleo\Modulos\Ia\Servicos\ServicoAgenteCognitivo;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Trader\Repositorios\RepositorioTrader;
use Nucleo\Modulos\Trader\Servicos\ServicoAnaliseGrafica;

$tenantAcmeAtivo = new ContextoTenant(id: 1, slug: 'acme', razaoSocial: 'Acme Corporation', status: 'ativo', planoId: 1);
ContextoTenant::definirAtivo($tenantAcmeAtivo);

// 1. Módulo CMS (Publicação & Anti-XSS)
$repCategorias = new RepositorioCategorias();
$repArtigos = new RepositorioArtigos();
$servicoCms = new ServicoPublicacao($repArtigos);

$idCategoriaCriada = (int) $repCategorias->inserir([
    'nome' => 'Tecnologia & Inovação',
    'slug' => 'tecnologia-inovacao',
    'descricao' => 'Novidades do framework',
]);

$idArtigoCriado = (int) $repArtigos->inserir([
    'categoria_id' => $idCategoriaCriada,
    'titulo' => 'Lançamento do Framework Ne4x 2026!',
    'slug' => $servicoCms->gerarSlug('Lançamento do Framework Ne4x 2026!'),
    'resumo' => 'Resumo do lançamento',
    'conteudo' => '<p>Bem-vindo ao novo framework.</p><script>alert("hack");</script>',
    'status' => 'rascunho',
]);

assert($servicoCms->gerarSlug('Lançamento do Framework Ne4x 2026!') === 'lancamento-do-framework-ne4x-2026');

$artigoArmazenado = $repArtigos->buscarPorId($idArtigoCriado);
$htmlHigienizado = $servicoCms->sanitizarHtml((string) $artigoArmazenado['conteudo']);
assert(!str_contains($htmlHigienizado, '<script>'), 'Tag script maliciosa deve ser removida');
assert(str_contains($htmlHigienizado, '<p>Bem-vindo ao novo framework.</p>'), 'Tag p segura deve ser mantida');

$servicoCms->publicar($idArtigoCriado);
$listaPublicados = $repArtigos->listarPublicados();
assert(count($listaPublicados) === 1);
assert($listaPublicados[0]->estaPublicado() === true);

// 2. Módulo IA (Sessões & Estimativa de Tokens)
$repChat = new RepositorioChat();
$servicoIa = new ServicoAgenteCognitivo($repChat);

$idSessaoChat = $repChat->criarSessao('Dúvidas de Engenharia', 'gemini-2.5-pro');
assert($idSessaoChat === 1);

$interacaoIa = $servicoIa->interagir($idSessaoChat, 'Como funciona o isolamento no ne4x-framework?');
assert($interacaoIa['usuario_msg_id'] > 0);
assert($interacaoIa['resposta_msg_id'] > 0);
assert($interacaoIa['tokens_totais'] > 5);
assert(str_contains($interacaoIa['resposta'], '[Agente ne4x]'));
assert(count($repChat->listarMensagens($idSessaoChat)) === 2);

// 3. Módulo Trader (Candles & Indicador SMA)
$repTrader = new RepositorioTrader();
$servicoTrader = new ServicoAnaliseGrafica($repTrader);

$idAtivoFinanceiro = (int) $repTrader->inserir([
    'simbolo' => 'PETR4',
    'nome' => 'Petróleo Brasileiro S.A.',
    'tipo' => 'acao',
    'ativo' => 1,
]);

$seriePrecos = [30.0, 31.0, 31.5, 30.8, 32.0, 32.5, 31.8, 33.0, 34.0, 35.0];
$timestampBase = time() - 1000;

foreach ($seriePrecos as $indiceCandle => $precoFechamento) {
    $repTrader->registrarCandle(
        ativoId: $idAtivoFinanceiro,
        timestamp: $timestampBase + ($indiceCandle * 60),
        abertura: $precoFechamento - 0.5,
        maxima: $precoFechamento + 1.0,
        minima: $precoFechamento - 1.0,
        fechamento: $precoFechamento,
        volume: 50000.0
    );
}

$listaCandles = $repTrader->listarCandles($idAtivoFinanceiro, 50);
assert(count($listaCandles) === 10);
assert(count($servicoTrader->calcularMediaMovelSimples($listaCandles, 9)) === 2);

$resumoMercado = $servicoTrader->consolidarResumoAtivo($idAtivoFinanceiro);
assert($resumoMercado['ultimo_preco'] === 35.0);
assert($resumoMercado['total_candles'] === 10);
assert($resumoMercado['alta'] === true);

// 4. Integração com o Kernel HTTP (Rotas O(1))
$nucleoHttp = new NucleoHttp();

$respSaas = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/saas/tenant', [], [], ['HTTP_X_TENANT_ID' => 'acme']));
assert($respSaas->status === 200 && str_contains($respSaas->conteudo, 'Acme Corporation'));

$respCrm = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/crm/contatos'));
assert($respCrm->status === 200 && str_contains($respCrm->conteudo, 'Alice Acme'));

$respErp = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/erp/produtos'));
assert($respErp->status === 200 && str_contains($respErp->conteudo, 'SKU-001'));

$respCms = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/cms/artigos'));
assert($respCms->status === 200 && str_contains($respCms->conteudo, 'lancamento-do-framework-ne4x-2026'));

$respIa = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/ia/sessoes'));
assert($respIa->status === 200 && str_contains($respIa->conteudo, 'Dúvidas de Engenharia'));

$respTrader = $nucleoHttp->lidar(Requisicao::criarSimulada('GET', '/api/trader/ativos'));
assert($respTrader->status === 200 && str_contains($respTrader->conteudo, 'PETR4'));

