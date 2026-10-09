<?php

declare(strict_types=1);

/**
 * Teste de Integração: Diretiva @t no Compilador de Visões e Detecção de Idioma na Requisição.
 */

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\I18n\Tradutor;
use Nucleo\Visao\CompiladorVisao;
use Nucleo\Visao\GerenciadorVisao;

echo "▶ [TESTE] Validando Diretiva @t e Detecção de Idioma na Requisição...\n";

// 1. Detecção de Idioma na Requisição
$reqPadrao = Requisicao::criarSimulada('GET', '/');
assert($reqPadrao->obterIdiomaPreferido() === 'pt-BR', "Idioma padrão da requisição deve ser pt-BR");

$reqGetEn = Requisicao::criarSimulada('GET', '/', ['lang' => 'en-US']);
assert($reqGetEn->obterIdiomaPreferido() === 'en-US', "Detecção via GET ?lang=en-US falhou");

$reqGetEs = Requisicao::criarSimulada('GET', '/', ['lang' => 'es']);
assert($reqGetEs->obterIdiomaPreferido() === 'es-ES', "Detecção via GET ?lang=es deve normalizar para es-ES");

$reqHeaderCookie = Requisicao::criarSimulada('GET', '/', [], [], ['cookie' => 'outra_coisa=1; ne4x_lang=en-US; foo=bar']);
assert($reqHeaderCookie->obterIdiomaPreferido() === 'en-US', "Detecção via Header Cookie ne4x_lang falhou");

$reqAcceptLang = Requisicao::criarSimulada('GET', '/', [], [], ['accept-language' => 'es-ES,es;q=0.9,en;q=0.8']);
assert($reqAcceptLang->obterIdiomaPreferido() === 'es-ES', "Detecção via Accept-Language falhou");

// 2. Compilação da Diretiva @t no CompiladorVisao
$compilador = new CompiladorVisao();
$templateFonte = '<h1>@t(\'comum.titulo_painel\')</h1><span>@t(\'metricas.conexoes_valor\', [\'total\' => 4])</span>';
$compilado = $compilador->compilar($templateFonte);

assert(str_contains($compilado, '\Nucleo\I18n\Tradutor::instancia()->traduzir(\'comum.titulo_painel\')'), "Compilação da diretiva @t simples falhou: {$compilado}");
assert(str_contains($compilado, '\Nucleo\I18n\Tradutor::instancia()->traduzir(\'metricas.conexoes_valor\', [\'total\' => 4])'), "Compilação da diretiva @t com parâmetros falhou: {$compilado}");

// 3. Renderização Dinâmica com Tradutor Ativo
Tradutor::instancia()->definirIdioma('pt-BR');
$caminhoTemp = CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'Visoes' . DIRECTORY_SEPARATOR . 'teste_t.php';
file_put_contents($caminhoTemp, $compilado);

ob_start();
include $caminhoTemp;
$saidaPt = ob_get_clean();
assert(str_contains($saidaPt, '<h1>Painel Corporativo</h1>'), "Renderização @t em pt-BR falhou: {$saidaPt}");
assert(str_contains($saidaPt, '<span>4 Ativas (Lazy)</span>'), "Renderização @t com interpolação em pt-BR falhou: {$saidaPt}");

// Troca de idioma para en-US
Tradutor::instancia()->definirIdioma('en-US');
ob_start();
include $caminhoTemp;
$saidaEn = ob_get_clean();
assert(str_contains($saidaEn, '<h1>Corporate Dashboard</h1>'), "Renderização @t em en-US falhou: {$saidaEn}");
assert(str_contains($saidaEn, '<span>4 Active (Lazy)</span>'), "Renderização @t com interpolação em en-US falhou: {$saidaEn}");

// Limpeza
if (file_exists($caminhoTemp)) {
    unlink($caminhoTemp);
}

// Reset para idioma padrão
Tradutor::instancia()->definirIdioma('pt-BR');

echo "   [SUCESSO] Diretiva @t e detecção de idioma na requisição aprovadas com 100% de precisão!\n";
