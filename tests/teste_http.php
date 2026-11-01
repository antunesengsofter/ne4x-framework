<?php

declare(strict_types=1);

/**
 * Teste Automatizado do Núcleo HTTP (Requisicao, Resposta, Roteador O(1) e NucleoHttp).
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Http\Roteador;
use Nucleo\Http\NucleoHttp;

$inicio = microtime(true);

// 1. Teste de Requisicao
$reqSimulada = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/teste',
    parametros: ['filtro' => 'ativo'],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json', 'X-Token' => 'segredo123'],
    corpoBruto: '{"acao":"cadastrar","valor":100}'
);

assert($reqSimulada->metodo === 'POST');
assert($reqSimulada->caminho === '/api/teste');
assert($reqSimulada->obterParametro('filtro') === 'ativo');
assert($reqSimulada->obterCabecalho('x-token') === 'segredo123');
assert($reqSimulada->obterJson()['acao'] === 'cadastrar');
assert($reqSimulada->obterDado('valor') === 100);

// 2. Teste de Resposta
$respJson = Resposta::json(['ok' => true], 201);
assert($respJson->status === 201);
assert(str_contains($respJson->conteudo, '"ok":true'));
assert($respJson->cabecalhos['Content-Type'] === 'application/json; charset=utf-8');

// 3. Teste do Roteador Isolado
$roteador = new Roteador();
$roteador->obter('/estatica', static fn() => ['tipo' => 'estatica_o1']);
$roteador->obter('/produtos/{slug}', static fn(Requisicao $r, array $p) => ['produto' => $p['slug']]);

$req1 = Requisicao::criarSimulada('GET', '/estatica');
$res1 = $roteador->despachar($req1);
assert(str_contains($res1->conteudo, 'estatica_o1'), 'Falha ao resolver rota estática');

$req2 = Requisicao::criarSimulada('GET', '/produtos/computador-gamer');
$res2 = $roteador->despachar($req2);
assert(str_contains($res2->conteudo, 'computador-gamer'), 'Falha ao resolver rota dinâmica');

// 4. Teste do NucleoHttp Integrado
$nucleo = new NucleoHttp();

// Teste de Rota 200 GET
$reqStatus = Requisicao::criarSimulada('GET', '/api/status');
$resStatus = $nucleo->lidar($reqStatus);
assert($resStatus->status === 200, 'Status deve ser 200');
$jsonStatus = json_decode($resStatus->conteudo, true);
assert($jsonStatus['status'] === 'operacional', 'Status operacional incorreto');

// Teste de Rota Dinâmica
$reqUser = Requisicao::criarSimulada('GET', '/api/usuarios/99');
$resUser = $nucleo->lidar($reqUser);
assert($resUser->status === 200);
$jsonUser = json_decode($resUser->conteudo, true);
assert((string)$jsonUser['usuario_id'] === '99', 'Falha ao extrair parâmetro dinâmico da rota');

// Teste de Rota POST com payload JSON
$reqEco = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/eco',
    parametros: [],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json'],
    corpoBruto: '{"origem":"teste_automatizado"}'
);
$resEco = $nucleo->lidar($reqEco);
assert($resEco->status === 200);
assert(str_contains($resEco->conteudo, 'teste_automatizado'));

// Teste de Rota Inexistente (404)
$req404 = Requisicao::criarSimulada('GET', '/caminho/desconhecido');
$res404 = $nucleo->lidar($req404);
assert($res404->status === 404, 'Rota inexistente deve retornar 404');
assert(str_contains($res404->conteudo, 'Recurso não encontrado'));

// 5. Verificação de Restrição de Memória
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou 4 MB");

$tempoMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Núcleo HTTP, Roteador O(1) e Respostas validados com perfeição! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaMb,
    $tempoMs
);
