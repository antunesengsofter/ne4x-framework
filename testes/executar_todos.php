<?php

declare(strict_types=1);

/**
 * Executor Geral da Suíte de Testes do Framework Corporativo Ágil.
 */

$testes = [
    '1. Bootstrap & Autoloader PSR-4' => 'teste_bootstrap.php',
    '2. Núcleo HTTP & Roteador O(1)' => 'teste_http.php',
    '3. Motor de Templates & Cache' => 'teste_visao.php',
    '4. Camada de Dados PDO & Anti-Mass-Assignment' => 'teste_banco.php',
    '5. Integração CMS & Webhook HMAC SHA-256' => 'teste_integracao.php',
    '6. Teste de Carga & Concorrência (40+ reqs)' => 'teste_concorrencia.php',
    '7. i18n O(1), Temas CSS & Ambiente Herd' => 'teste_i18n_temas.php',
    '8. Módulos de Domínio & Multi-Tenancy' => 'teste_modulos_dominio.php',
    '9. Motor de Templates Unificado (Blade/Latte/Twig/Plates)' => 'teste_motor_templates_unificado.php',
];

echo "\n🚀 INICIANDO VALIDAÇÃO COMPLETA DO FRAMEWORK CORPORATIVO ÁGIL\n";
echo str_repeat('-', 70) . "\n";

$falhas = 0;
$inicioTotal = microtime(true);

foreach ($testes as $rotulo => $arquivo) {
    echo "▶ Executando: {$rotulo} ({$arquivo})...\n";
    $comando = 'php ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . $arquivo);
    
    $saida = [];
    $codigoRetorno = 0;
    exec($comando, $saida, $codigoRetorno);

    if ($codigoRetorno === 0) {
        foreach ($saida as $linha) {
            echo "   " . $linha . "\n";
        }
    } else {
        $falhas++;
        echo "   ❌ FALHA NO TESTE!\n";
        foreach ($saida as $linha) {
            echo "   [ERRO] " . $linha . "\n";
        }
    }
    echo "\n";
}

$tempoTotalMs = (microtime(true) - $inicioTotal) * 1000;
echo str_repeat('=', 70) . "\n";

if ($falhas === 0) {
    echo sprintf("🎉 TODAS AS SUÍTES PASSARAM COM 100%% DE SUCESSO! (Tempo Total: %.2f ms)\n", $tempoTotalMs);
    echo "Ambiente pronto para produção em cPanel / LiteSpeed / CloudLinux.\n";
    exit(0);
} else {
    echo "⚠️ {$falhas} suíte(s) de teste falharam. Verifique as mensagens de erro acima.\n";
    exit(1);
}
