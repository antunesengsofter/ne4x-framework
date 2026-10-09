<?php

declare(strict_types=1);

/**
 * Teste de Integração: Renderização do Dashboard com Temas CSS e Internacionalização.
 */

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Http\Requisicao;
use Nucleo\I18n\Tradutor;

echo "▶ [TESTE] Validando Renderização do Dashboard com Temas e i18n...\n";

$controlador = new ControladorDashboard();

// 1. Renderização em Português (pt-BR)
$reqPt = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'pt-BR']);
$respPt = $controlador->inicio($reqPt);
$htmlPt = $respPt->conteudo;

assert(str_contains($htmlPt, 'Painel Principal'), "Menu pt-BR deve conter 'Painel Principal'");
assert(str_contains($htmlPt, 'Concorrência Projetada'), "Card métrica pt-BR deve conter 'Concorrência Projetada'");
assert(str_contains($htmlPt, '0 Ativas (Lazy)'), "Valor interpolado pt-BR deve conter '0 Ativas (Lazy)'");
assert(str_contains($htmlPt, 'data-tema='), "Layout deve incluir suporte ao atributo data-tema");
assert(str_contains($htmlPt, 'localStorage.getItem(\'ne4x_tema\')'), "Layout deve incluir script anti-FOUC");

// 2. Renderização em Inglês (en-US)
$reqEn = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'en-US']);
$respEn = $controlador->inicio($reqEn);
$htmlEn = $respEn->conteudo;

assert(str_contains($htmlEn, 'Main Dashboard'), "Menu en-US deve conter 'Main Dashboard'");
assert(str_contains($htmlEn, 'Projected Concurrency'), "Card métrica en-US deve conter 'Projected Concurrency'");
assert(str_contains($htmlEn, '0 Active (Lazy)'), "Valor interpolado en-US deve conter '0 Active (Lazy)'");
assert(str_contains($htmlEn, 'Corporate Dashboard'), "Título en-US deve conter 'Corporate Dashboard'");

// 3. Renderização em Espanhol (es-ES)
$reqEs = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'es-ES']);
$respEs = $controlador->inicio($reqEs);
$htmlEs = $respEs->conteudo;

assert(str_contains($htmlEs, 'Panel Principal'), "Menu es-ES deve conter 'Panel Principal'");
assert(str_contains($htmlEs, 'Concurrencia Proyectada'), "Card métrica es-ES deve conter 'Concurrencia Proyectada'");
assert(str_contains($htmlEs, 'Panel Corporativo'), "Título es-ES deve conter 'Panel Corporativo'");

// Reset
Tradutor::instancia()->definirIdioma('pt-BR');

echo "   [SUCESSO] Renderização localizada do Dashboard em pt-BR, en-US e es-ES com CSS de Temas aprovada!\n";
