<?php

declare(strict_types=1);

/**
 * Executor Geral da Suíte de Testes do Framework Corporativo Ágil.
 *
 * Unifica todas as 14 suítes de testes em tests/ mantendo isolamento de processo.
 */

$suitesDeTeste = [
    '1. Bootstrap & Autoloader PSR-4' => 'teste_bootstrap.php',
    '2. Núcleo HTTP & Roteador O(1)' => 'teste_http.php',
    '3. Motor de Templates & Cache' => 'teste_visao.php',
    '4. Camada de Dados PDO & Anti-Mass-Assignment' => 'teste_banco.php',
    '5. Integração CMS & Webhook HMAC SHA-256' => 'teste_integracao.php',
    '6. Teste de Carga & Concorrência (40+ reqs)' => 'teste_concorrencia.php',
    '7. i18n O(1), Temas CSS & Ambiente Herd' => 'teste_i18n_temas.php',
    '8. Módulos de Domínio & Multi-Tenancy' => 'teste_modulos_dominio.php',
    '9. Motor de Templates Unificado (Blade/Latte/Twig/Plates)' => 'teste_motor_templates_unificado.php',
    '10. Ne4x IA Gateway & Streaming SSE' => 'teste_gateway_ia.php',
    '11. Tool Calling O(1) & RAG Híbrido MySQL' => 'teste_tool_calling_rag.php',
    '12. Servidor Nativo Model Context Protocol (MCP)' => 'teste_servidor_mcp.php',
    '13. Auditoria Geral & Upgrades Cirúrgicos' => 'teste_auditoria_geral.php',
    '14. Camadas Físicas na Raiz & Governança Determinística' => 'teste_camadas_raiz_governanca.php',
    '15. Cache Multi-Driver O(1) & Cache-Aside' => 'teste_cache_unificado.php',
    '16. Autenticação Segura, RBAC & 2FA TOTP' => 'teste_autenticacao_2fa_rbac.php',
    '17. Filas Assíncronas Transacionais & Worker' => 'teste_filas_assincronas.php',
    '18. CRM: Gestão de Assinaturas Recorrentes & PIX' => 'teste_crud_assinaturas.php',
    '19. Integração MCP Multi-Harness (Claude, Gemini, Antigravity)' => 'teste_mcp_harness_integration.php',
    '20. Gateway IA Multi-Provedor & Auto-Discovery de Modelos' => 'teste_gateway_modelos_ia.php',
    '22. Autorização central de rotas' => 'teste_autorizacao_rotas.php',
    '21. Frontend Oficial, CMS com Gutenberg & Templates de Desenvolvedor' => 'teste_frontend_cms_gutenberg.php',
];

echo "\n🚀 INICIANDO VALIDAÇÃO COMPLETA DO FRAMEWORK CORPORATIVO ÁGIL (tests/)\n";
echo str_repeat('-', 70) . "\n";

$totalFalhas = 0;
$inicioTotal = microtime(true);
$binarioPhp = defined('PHP_BINARY') && PHP_BINARY !== '' ? escapeshellarg(PHP_BINARY) : 'php';

foreach ($suitesDeTeste as $rotuloSuite => $arquivoSuite) {
    echo "▶ Executando: {$rotuloSuite} ({$arquivoSuite})...\n";
    $comandoExecucao = $binarioPhp . ' -d zend.assertions=1 -d assert.exception=1 ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . $arquivoSuite);

    $linhasSaida = [];
    $codigoRetorno = 0;
    exec($comandoExecucao, $linhasSaida, $codigoRetorno);

    if ($codigoRetorno === 0) {
        foreach ($linhasSaida as $linha) {
            echo "   " . $linha . "\n";
        }
    } else {
        $totalFalhas++;
        echo "   ❌ FALHA NO TESTE!\n";
        foreach ($linhasSaida as $linha) {
            echo "   [ERRO] " . $linha . "\n";
        }
    }
    echo "\n";
}

$tempoTotalMs = (microtime(true) - $inicioTotal) * 1000;
echo str_repeat('=', 70) . "\n";

if ($totalFalhas === 0) {
    echo sprintf("🎉 TODAS AS %d SUÍTES PASSARAM COM 100%% DE SUCESSO! (Tempo Total: %.2f ms)\n", count($suitesDeTeste), $tempoTotalMs);
    echo "Suíte executada no ambiente de teste.\n";
    exit(0);
}

echo "⚠️ {$totalFalhas} suíte(s) de teste falharam. Verifique as mensagens de erro acima.\n";
exit(1);

