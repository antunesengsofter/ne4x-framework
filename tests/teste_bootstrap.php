<?php

declare(strict_types=1);

/**
 * Teste Automatizado do Bootstrap e Autoloader Nativo.
 */

$inicio = microtime(true);

// 1. Carregamento do inicializador
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Comum\ExcecaoFramework;
use Nucleo\Comum\ExcecaoRotaNaoEncontrada;
use Nucleo\Comum\ExcecaoSeguranca;
use Nucleo\Comum\ExcecaoBanco;

// 2. Validação das Constantes
assert(defined('CAMINHO_NUCLEO'), 'Constante CAMINHO_NUCLEO não foi definida');
assert(defined('CAMINHO_PUBLICO'), 'Constante CAMINHO_PUBLICO não foi definida');
assert(defined('CAMINHO_ARMAZENAMENTO'), 'Constante CAMINHO_ARMAZENAMENTO não foi definida');

// 3. Validação do Autoloader com as Exceções
assert(class_exists(ExcecaoFramework::class), 'Autoloader falhou ao carregar ExcecaoFramework');
assert(class_exists(ExcecaoRotaNaoEncontrada::class), 'Autoloader falhou ao carregar ExcecaoRotaNaoEncontrada');
assert(class_exists(ExcecaoSeguranca::class), 'Autoloader falhou ao carregar ExcecaoSeguranca');
assert(class_exists(ExcecaoBanco::class), 'Autoloader falhou ao carregar ExcecaoBanco');

$excecao = new ExcecaoRotaNaoEncontrada('Rota de teste não encontrada', 404);
assert($excecao->getMessage() === 'Rota de teste não encontrada');
assert($excecao->getCode() === 404);

// 4. Validação da Configuração
$configApp = require CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'app.php';
assert(is_array($configApp), 'Arquivo app.php deve retornar um array');
assert(isset($configApp['nome']) && $configApp['nome'] === 'Framework Corporativo Ágil');
assert(isset($configApp['limite_memoria_mb']) && $configApp['limite_memoria_mb'] <= 4.0);

// 5. Teste do Ponto de Entrada (index.php) via buffer
ob_start();
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR . 'index.php';
$saidaIndex = (string)ob_get_clean();

assert(strlen($saidaIndex) > 0, 'Saída do index.php não deve ser vazia');
assert(str_contains($saidaIndex, 'ne4x-framework') && str_contains($saidaIndex, 'href="/documentacao"'),
    'index.php deve renderizar a página inicial com acesso à documentação');

// 6. Validação de Consumo de Memória
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou o teto de 4 MB");

$tempoMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Bootstrap, Autoloader PSR-4 e Ponto de Entrada testados com perfeição! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaMb,
    $tempoMs
);
