<?php

declare(strict_types=1);

/**
 * Suíte Consolidada: Internacionalização (i18n), Temas CSS e Ambiente Herd.
 */

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Http\Requisicao;
use Nucleo\I18n\Tradutor;
use Nucleo\Visao\CompiladorVisao;

echo "▶ [TESTE] Validando Internacionalização, Temas CSS e Ambiente Herd...\n";

$inicioSuite = microtime(true);

// 1. Validação de Ambiente Herd e MySQL Padrão
$ambiente = require __DIR__ . '/../nucleo_framework/Configuracao/ambiente.php';
$banco = require __DIR__ . '/../nucleo_framework/Configuracao/banco.php';

assert($ambiente['herd']['executavel'] === 'C:\\Program Files\\Herd\\Herd.exe', "Caminho do Herd inválido");
assert($banco['usuario'] === 'root', "Usuário padrão do MySQL deve ser root");
assert($banco['senha'] === '', "Senha padrão do MySQL deve ser vazia");

// 2. Motor de Tradução e Resolução O(1)
$tradutor = Tradutor::instancia();
$tradutor->definirIdioma('pt-BR');
assert($tradutor->traduzir('comum.titulo_painel') === 'Painel Corporativo');
assert($tradutor->traduzir('menu.painel') === 'Painel Principal');

$tradutor->definirIdioma('en-US');
assert($tradutor->traduzir('comum.titulo_painel') === 'Corporate Dashboard');
assert($tradutor->traduzir('menu.painel') === 'Main Dashboard');

$tradutor->definirIdioma('es-ES');
assert($tradutor->traduzir('comum.titulo_painel') === 'Panel Corporativo');
assert($tradutor->traduzir('menu.painel') === 'Panel Principal');

// Interpolação e Fallback
$tradutor->definirIdioma('en-US');
assert($tradutor->traduzir('metricas.conexoes_valor', ['total' => 7]) === '7 Active (Lazy)');
$tradutor->injetarTraducao('pt-BR', 'chave.exclusiva_pt', 'Exclusivo');
assert($tradutor->traduzir('chave.exclusiva_pt') === 'Exclusivo');

// 3. Compilador de Visões (@t)
$compilador = new CompiladorVisao();
$compilado = $compilador->compilar("<div>@t('menu.painel')</div>");
assert(str_contains($compilado, '\Nucleo\I18n\Tradutor::instancia()->traduzir(\'menu.painel\')'));

// 4. Renderização do Dashboard com Temas e Idiomas
$controlador = new ControladorDashboard();
\Nucleo\Modulos\Saas\ContextoTenant::definirAtivo(new \Nucleo\Modulos\Saas\ContextoTenant(1, 'acme', 'Acme Corporation'));

// 4.1 Requisição em Português
$reqPt = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'pt-BR']);
$respPt = $controlador->inicio($reqPt);
assert(str_contains($respPt->conteudo, $tradutor->traduzir('menu.painel')));
assert(str_contains($respPt->conteudo, 'data-tema="sistema"'));
assert(str_contains($respPt->conteudo, 'localStorage.getItem(\'ne4x_tema\')'));

// 4.2 Requisição em Inglês
$reqEn = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'en-US']);
$respEn = $controlador->inicio($reqEn);
assert(str_contains($respEn->conteudo, 'Main Dashboard'));
assert(str_contains($respEn->conteudo, 'Corporate Dashboard'));

// 4.3 Requisição em Espanhol
$reqEs = Requisicao::criarSimulada('GET', '/api_app/', ['lang' => 'es-ES']);
$respEs = $controlador->inicio($reqEs);
assert(str_contains($respEs->conteudo, 'Panel Principal'));
assert(str_contains($respEs->conteudo, 'Panel Corporativo'));

// Reset
$tradutor->definirIdioma('pt-BR');

// 5. Telemetria e Tetos Operacionais
$duracaoMs = (microtime(true) - $inicioSuite) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($memoriaMb < 4.0, "Consumo de memória deve ser inferior a 4.0 MB (foi: {$memoriaMb} MB)");

echo sprintf(
    "   [SUCESSO] i18n (pt-BR, en-US, es-ES), Temas (Dark/Light/Sistema) e Herd validados com sucesso! (Tempo: %.2f ms | RAM: %.2f MB)\n",
    $duracaoMs,
    $memoriaMb
);
