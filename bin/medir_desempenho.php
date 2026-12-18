<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    return;
}

$url = $argv[2] ?? 'http://127.0.0.1:8117';
$conexoes = filter_var($argv[3] ?? 4, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
$quantidade = filter_var($argv[4] ?? 100, FILTER_VALIDATE_INT, ['options' => ['min_range' => 20, 'max_range' => 1000]]);
$httpLocal = preg_match('#^http://127\.0\.0\.1:[1-9][0-9]{3,4}$#D', $url) === 1;
$httpsLocal = preg_match('#^https://([a-z0-9.-]+)(?::([1-9][0-9]{0,4}))?$#iD', $url, $tls) === 1
    && filter_var($tls[1], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
    && preg_match('/\.[a-z][a-z0-9-]*$/iD', $tls[1]) === 1;
$porta = $httpLocal || $httpsLocal ? parse_url($url, PHP_URL_PORT) : null;
if ((!$httpLocal && !$httpsLocal) || $porta === false || !$conexoes || !$quantidade) {
    fwrite(STDERR, "Uso: desempenho:medir [http://127.0.0.1:PORTA|https://DOMINIO[:PORTA]] CONCORRENCIA REQUISICOES\n");
    exit(2);
}
$resolucaoLocal = $httpsLocal ? [$tls[1] . ':' . ($porta ?? 443) . ':127.0.0.1'] : [];

$cenarios = [
    'liveness' => ['/v1/health', 200],
    'publico_com_mysql' => ['/api/status', 200],
    'recusa_sem_credencial' => ['/api/admin/usuarios', 401],
];
if (getenv('NE4X_BENCH_CMS') === '1') {
    $cenarios['blog_publico'] = ['/blog', 200];
}
$autorizacao = trim((string) getenv('NE4X_BENCH_BEARER'));
if ($autorizacao !== '' && !preg_match('/^[A-Za-z0-9_.-]+$/D', $autorizacao)) {
    fwrite(STDERR, "Credencial do benchmark inválida.\n");
    exit(2);
}
if ($autorizacao !== '') {
    $cenarios['painel_autenticado'] = ['/painel', 200];
    if (getenv('NE4X_BENCH_ADMIN') === '1') {
        $cenarios['usuarios_autenticado'] = ['/api/admin/usuarios', 200];
    }
}

$selecao = trim((string) getenv('NE4X_BENCH_CENARIOS'));
if ($selecao !== '') {
    $nomes = array_map('trim', explode(',', $selecao));
    if (array_diff($nomes, array_keys($cenarios)) !== []) {
        fwrite(STDERR, 'Cenários disponíveis: ' . implode(', ', array_keys($cenarios)) . PHP_EOL);
        exit(2);
    }
    $cenarios = array_intersect_key($cenarios, array_flip($nomes));
}

function percentil(array $amostras, float $fracao): ?float
{
    if ($amostras === []) {
        return null;
    }
    sort($amostras, SORT_NUMERIC);
    return round($amostras[(int) ceil(count($amostras) * $fracao) - 1], 3);
}

function medir(string $url, int $concorrencia, int $quantidade, int $esperado, string $token, array $resolucaoLocal): array
{
    $tempos = [];
    $memoria = [];
    $ttfb = [];
    $kernel = [];
    $foraDoKernel = [];
    $inicio = hrtime(true);
    $status = [];
    $multi = curl_multi_init();
    for ($origem = 0; $origem < $quantidade; $origem += $concorrencia) {
        $handles = [];
        for ($i = $origem; $i < min($quantidade, $origem + $concorrencia); $i++) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_TIMEOUT_MS => 5000,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROXY => '',
                CURLOPT_RESOLVE => $resolucaoLocal,
                CURLOPT_HTTPHEADER => $token !== '' ? ['Authorization: Bearer ' . $token] : [],
            ]);
            curl_multi_add_handle($multi, $curl);
            $handles[] = $curl;
        }
        do {
            $estado = curl_multi_exec($multi, $ativos);
            if ($ativos && curl_multi_select($multi, 0.2) < 0) {
                usleep(1000);
            }
        } while ($ativos && $estado === CURLM_OK);

        foreach ($handles as $curl) {
            $codigo = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $status[$codigo] = ($status[$codigo] ?? 0) + 1;
            $tempos[] = curl_getinfo($curl, CURLINFO_TOTAL_TIME) * 1000;
            $primeiroByte = curl_getinfo($curl, CURLINFO_STARTTRANSFER_TIME) * 1000;
            $ttfb[] = $primeiroByte;
            $cabecalhos = substr(curl_multi_getcontent($curl) ?: '', 0, (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE));
            if (preg_match('/^X-Memoria-Pico-Mb: ([0-9.]+)\r?$/mi', $cabecalhos, $match) === 1) {
                $memoria[] = (float) $match[1];
            }
            if (preg_match('/^X-Tempo-Execucao-Ms: ([0-9.]+)\r?$/mi', $cabecalhos, $match) === 1) {
                $tempoKernel = (float) $match[1];
                $kernel[] = $tempoKernel;
                if ($primeiroByte > 0) {
                    $foraDoKernel[] = $primeiroByte - $tempoKernel;
                }
            }
            curl_multi_remove_handle($multi, $curl);
            curl_close($curl);
        }
    }
    curl_multi_close($multi);
    $duracao = (hrtime(true) - $inicio) / 1e9;
    return [
        'status' => $status,
        'desvios' => $quantidade - ($status[$esperado] ?? 0),
        'p50_ms' => percentil($tempos, 0.50),
        'p95_ms' => percentil($tempos, 0.95),
        'ttfb_p95_ms' => percentil($ttfb, 0.95),
        'kernel_p95_ms' => percentil($kernel, 0.95),
        'amostras_kernel' => count($kernel),
        'ttfb_menos_kernel_p50_ms' => percentil($foraDoKernel, 0.50),
        'ttfb_menos_kernel_p95_ms' => percentil($foraDoKernel, 0.95),
        'amostras_pareadas_ttfb_kernel' => count($foraDoKernel),
        'requisicoes_por_segundo' => round($quantidade / $duracao, 2),
        'pico_memoria_mb' => $memoria === [] ? null : max($memoria),
    ];
}

$amostrarSql = null;
if (getenv('NE4X_BENCH_SQL') === '1') {
    require_once dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    $banco = getenv('DB_DATABASE');
    if (getenv('APP_ENV') !== 'testing' || !is_string($banco) || !str_starts_with($banco, 'ne4x_saas_verificacao_')) {
        fwrite(STDERR, "Contadores SQL exigem APP_ENV=testing e banco dedicado ne4x_saas_verificacao_*.\n");
        exit(2);
    }
    $usuarioApp = getenv('NE4X_BENCH_SQL_USER');
    $usuarioMonitor = getenv('DB_USERNAME') ?: 'root';
    if (!is_string($usuarioApp) || $usuarioApp === '' || $usuarioApp === $usuarioMonitor) {
        fwrite(STDERR, "Informe NE4X_BENCH_SQL_USER com a conta MySQL exclusiva do servidor HTTP.\n");
        exit(2);
    }
    $pdo = \Nucleo\Banco\ConexaoBanco::obterInstancia()->obterPdo();
    $consumidores = $pdo->query("SELECT COUNT(*) FROM performance_schema.setup_consumers
        WHERE NAME IN ('global_instrumentation', 'thread_instrumentation') AND ENABLED = 'YES'")->fetchColumn();
    $instrumentos = $pdo->query("SELECT COUNT(*) FROM performance_schema.setup_instruments
        WHERE NAME IN ('statement/sql/select', 'statement/com/Execute') AND ENABLED = 'YES' AND TIMED = 'YES'")->fetchColumn();
    if ((int) $consumidores !== 2 || (int) $instrumentos !== 2) {
        fwrite(STDERR, "Contadores de instruções desativados no MySQL.\n");
        exit(2);
    }
    $consulta = $pdo->prepare("SELECT COALESCE(SUM(COUNT_STAR), 0) AS instrucoes,
        COALESCE(SUM(SUM_ROWS_EXAMINED), 0) AS linhas_examinadas, COALESCE(SUM(SUM_TIMER_WAIT), 0) AS picossegundos
        FROM performance_schema.events_statements_summary_by_account_by_event_name WHERE USER = :usuario
        AND (EVENT_NAME LIKE 'statement/sql/%' OR EVENT_NAME = 'statement/com/Execute')");
    $amostrarSql = static function () use ($consulta, $usuarioApp): array {
        $consulta->execute(['usuario' => $usuarioApp]);
        return $consulta->fetch(PDO::FETCH_ASSOC);
    };
}

$resultados = [];
foreach ($cenarios as $cenario => [$rota, $status]) {
    $token = str_ends_with($cenario, '_autenticado') ? $autorizacao : '';
    medir($url . $rota, 1, 5, $status, $token, $resolucaoLocal);
    $antes = $amostrarSql !== null ? $amostrarSql() : null;
    $resultado = medir($url . $rota, $conexoes, $quantidade, $status, $token, $resolucaoLocal);
    if ($amostrarSql !== null && $antes !== null) {
        $depois = $amostrarSql();
        $delta = array_map(static fn ($fim, $inicio) => $fim - $inicio, $depois, $antes);
        if (min($delta) < 0) {
            fwrite(STDERR, "Contadores MySQL foram reiniciados durante a medição.\n");
            exit(1);
        }
        [$instrucoes, $linhas, $picossegundos] = $delta;
        if (in_array($cenario, ['publico_com_mysql', 'blog_publico'], true)
            && $resultado['desvios'] === 0 && $instrucoes === 0) {
            fwrite(STDERR, "Nenhuma instrução observada na rota com MySQL. Confira a conta do servidor HTTP.\n");
            exit(2);
        }
        $resultado['mysql'] = [
            'instrucoes_por_requisicao' => round($instrucoes / $quantidade, 3),
            'linhas_examinadas_por_requisicao' => round($linhas / $quantidade, 3),
            'tempo_total_ms' => round($picossegundos / 1e9, 3),
        ];
    }
    $resultados[$cenario] = $resultado;
}
echo json_encode([
    'php' => PHP_VERSION, 'concorrencia' => $conexoes, 'requisicoes_por_cenario' => $quantidade,
    'resultados' => $resultados,
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
exit(array_sum(array_column($resultados, 'desvios')) === 0 ? 0 : 1);
