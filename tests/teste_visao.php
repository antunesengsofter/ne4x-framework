<?php

declare(strict_types=1);

/**
 * Teste Automatizado do Motor de Templates Nativo e Gerenciador de Cache.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Visao\CompiladorVisao;
use Nucleo\Visao\GerenciadorVisao;

$inicio = microtime(true);

// 1. Teste Unitário do Compilador de Sintaxe
$compilador = new CompiladorVisao();

$codigoTeste = '
<h1>{{ $titulo }}</h1>
<div>{!! $htmlBruto !!}</div>
@se($ativo)
    <span>Ativo</span>
@senao
    <span>Inativo</span>
@fimse
@paracada($itens as $item)
    <p>{{ $item }}</p>
@fimparacada
';

$codigoCompilado = $compilador->compilar($codigoTeste);

assert(str_contains($codigoCompilado, 'htmlspecialchars'), 'Falha ao compilar escape automático XSS');
assert(str_contains($codigoCompilado, '<?= $htmlBruto ?>'), 'Falha ao compilar tag de saída bruta {!! !!}');
assert(str_contains($codigoCompilado, '<?php if ($ativo): ?>'), 'Falha ao compilar diretiva @se');
assert(str_contains($codigoCompilado, '<?php foreach ($itens as $item): ?>'), 'Falha ao compilar diretiva @paracada');

// 2. Teste do Gerenciador de Visão com Herança de Layout e Cache
$gerenciador = new GerenciadorVisao();

$dadosDashboard = [
    'titulo' => 'Painel de Teste Automatizado',
    'memoria_atual' => '2.10',
    'latencia_ms' => '0.85',
    'eventos' => [
        [
            'origem' => 'WordPress Blog',
            'evento' => 'post_publicado',
            'status' => 'Processado',
            'metodo_cripto' => 'HMAC-SHA256',
            'data_hora' => date('Y-m-d H:i:s'),
        ],
        [
            'origem' => 'Drupal Portal',
            'evento' => 'usuario_atualizado',
            'status' => 'Concluído',
            'metodo_cripto' => 'HMAC-SHA256',
            'data_hora' => date('Y-m-d H:i:s'),
        ],
    ],
];

// Primeira renderização (gera cache)
$htmlGerado1 = $gerenciador->renderizar('dashboard.inicio', $dadosDashboard);

assert(str_contains($htmlGerado1, 'Painel de Teste Automatizado'), 'Falha na renderização de variável no layout pai');
assert(str_contains($htmlGerado1, 'WordPress Blog'), 'Falha na iteração da tabela do dashboard');
assert(str_contains($htmlGerado1, 'HMAC-SHA256'), 'Falha na renderização de tags em loop');

// Validação de Existência do Cache Físico
$arquivosCache = glob(CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'Visoes' . DIRECTORY_SEPARATOR . '*.php');
assert(!empty($arquivosCache), 'Arquivo de cache de visão não foi gerado no disco');

// Segunda renderização (deve aproveitar o cache sem recriar)
$tempoAntesCache = microtime(true);
$htmlGerado2 = $gerenciador->renderizar('dashboard.inicio', $dadosDashboard);
$tempoExecucaoCacheMs = (microtime(true) - $tempoAntesCache) * 1000;

assert($htmlGerado1 === $htmlGerado2, 'Saída do cache compilado diverge da original');

// 3. Teste de Proteção Ativa contra XSS
$dadosXss = [
    'titulo' => '<script>alert("xss")</script>',
    'eventos' => [],
];
$htmlXss = $gerenciador->renderizar('dashboard.inicio', $dadosXss);
assert(!str_contains($htmlXss, '<script>alert("xss")</script>'), 'Vulnerabilidade de XSS detectada: tag de script não foi escapada');
assert(str_contains($htmlXss, '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;'), 'Escape HTML incorreto');

// 4. Verificação de Memória
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou 4 MB");

$tempoTotalMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Motor de Templates Nativo, Herança, Proteção XSS e Cache validados! (RAM: %.2f MB | Tempo Total: %.2f ms | Cache Hit: %.3f ms)\n",
    $memoriaMb,
    $tempoTotalMs,
    $tempoExecucaoCacheMs
);
