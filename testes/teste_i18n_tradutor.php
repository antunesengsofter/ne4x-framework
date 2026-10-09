<?php

declare(strict_types=1);

/**
 * Teste de Unidade: Motor de Internacionalização (Nucleo\I18n\Tradutor).
 */

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\I18n\Tradutor;

echo "▶ [TESTE] Validando Motor de Internacionalização e Dicionários...\n";

// 1. Instanciação e Idioma Padrão
$tradutor = Tradutor::instancia();
assert($tradutor instanceof Tradutor, "Tradutor deve ser instância de Nucleo\\I18n\\Tradutor");
assert($tradutor->obterIdioma() === 'pt-BR', "Idioma inicial padrão deve ser 'pt-BR'");

// 2. Normalização de Códigos de Idioma
$tradutor->definirIdioma('en_US');
assert($tradutor->obterIdioma() === 'en-US', "en_US deve normalizar para en-US");

$tradutor->definirIdioma('es');
assert($tradutor->obterIdioma() === 'es-ES', "es deve normalizar para es-ES");

$tradutor->definirIdioma('pt');
assert($tradutor->obterIdioma() === 'pt-BR', "pt deve normalizar para pt-BR");

// 3. Tradução em Português do Brasil (pt-BR)
$tradutor->definirIdioma('pt-BR');
$textoPainelPt = $tradutor->traduzir('comum.titulo_painel');
assert($textoPainelPt === 'Painel Corporativo', "Tradução comum.titulo_painel em pt-BR falhou: {$textoPainelPt}");

$menuPt = $tradutor->traduzir('menu.painel');
assert($menuPt === 'Painel Principal', "Tradução menu.painel em pt-BR falhou: {$menuPt}");

// 4. Tradução em Inglês (en-US)
$tradutor->definirIdioma('en-US');
$textoPainelEn = $tradutor->traduzir('comum.titulo_painel');
assert($textoPainelEn === 'Corporate Dashboard', "Tradução comum.titulo_painel em en-US falhou: {$textoPainelEn}");

$menuEn = $tradutor->traduzir('menu.painel');
assert($menuEn === 'Main Dashboard', "Tradução menu.painel em en-US falhou: {$menuEn}");

// 5. Tradução em Espanhol (es-ES)
$tradutor->definirIdioma('es-ES');
$textoPainelEs = $tradutor->traduzir('comum.titulo_painel');
assert($textoPainelEs === 'Panel Corporativo', "Tradução comum.titulo_painel em es-ES falhou: {$textoPainelEs}");

$menuEs = $tradutor->traduzir('menu.painel');
assert($menuEs === 'Panel Principal', "Tradução menu.painel em es-ES falhou: {$menuEs}");

// 6. Interpolação de Parâmetros
$tradutor->definirIdioma('pt-BR');
$msgInterpoladaPt = $tradutor->traduzir('metricas.conexoes_valor', ['total' => '0']);
assert($msgInterpoladaPt === '0 Ativas (Lazy)', "Interpolação em pt-BR falhou: {$msgInterpoladaPt}");

$tradutor->definirIdioma('en-US');
$msgInterpoladaEn = $tradutor->traduzir('metricas.conexoes_valor', ['total' => '5']);
assert($msgInterpoladaEn === '5 Active (Lazy)', "Interpolação em en-US falhou: {$msgInterpoladaEn}");

// 7. Fallback Gracioso: chave inexistente no idioma atual busca pt-BR
$tradutor->definirIdioma('es-ES');
$tradutor->injetarTraducao('pt-BR', 'teste.chave_unica', 'Texto Exclusivo PT');
$fallbackPt = $tradutor->traduzir('teste.chave_unica');
assert($fallbackPt === 'Texto Exclusivo PT', "Fallback para pt-BR falhou: {$fallbackPt}");

// 8. Chave Inexistente em todos retorna a própria chave
$chaveInexistente = $tradutor->traduzir('inexistente.chave_aleatoria');
assert($chaveInexistente === 'inexistente.chave_aleatoria', "Chave ausente deve retornar seu próprio nome: {$chaveInexistente}");

// 9. Benchmark de Velocidade e Eficiência de Memória O(1)
$inicio = microtime(true);
for ($i = 0; $i < 1000; $i++) {
    $tradutor->traduzir('menu.painel');
    $tradutor->traduzir('metricas.concorrencia');
    $tradutor->traduzir('comum.rodape');
}
$duracaoMs = (microtime(true) - $inicio) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($duracaoMs < 50.0, "3000 buscas O(1) devem levar menos de 50ms (levou: {$duracaoMs} ms)");
assert($memoriaMb < 3.0, "Pico de memória deve ser menor que 3.0 MB (foi: {$memoriaMb} MB)");

echo "   [SUCESSO] Tradutor, dicionários (pt-BR, en-US, es-ES) e interpolação validados com perfeição! (3000 buscas em " . round($duracaoMs, 2) . " ms | RAM: " . round($memoriaMb, 2) . " MB)\n";
