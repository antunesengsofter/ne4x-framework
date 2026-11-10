<?php

declare(strict_types=1);

/**
 * Runner Especializado: Suíte Completa de Módulos CRM do ne4x-framework.
 * 
 * Executa todas as baterias de testes relacionadas ao CRM comercial,
 * contatos, pipeline de vendas, assinaturas recorrentes e ferramentas MCP de IA.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

$inicioGeral = microtime(true);

echo "======================================================================\n";
echo "🚀 EXECUTANDO SUÍTE INTEGRADA DO CRM & ASSINATURAS RECORRENTES\n";
echo "======================================================================\n\n";

$testes = [
    '1. Módulo CRM Básico & Domínio' => 'teste_modulos_dominio.php',
    '2. Fatia Vertical: Gestão de Assinaturas & PIX' => 'teste_crud_assinaturas.php',
    '3. Servidor Nativo MCP & IA Tool Calling' => 'teste_servidor_mcp.php',
    '4. Internacionalização Trilíngue & 3 Temas' => 'teste_i18n_temas.php',
];

$totalSucessos = 0;
$totalFalhas = 0;
$phpBin = PHP_BINARY ?: 'php';

foreach ($testes as $rotulo => $arquivo) {
    echo "▶ Executando: {$rotulo} ({$arquivo})...\n";
    $caminhoArquivo = __DIR__ . DIRECTORY_SEPARATOR . $arquivo;

    if (!is_file($caminhoArquivo)) {
        echo "   ❌ Arquivo de teste não encontrado: {$arquivo}\n";
        $totalFalhas++;
        continue;
    }

    $comando = escapeshellarg($phpBin) . ' ' . escapeshellarg($caminhoArquivo);
    $saida = [];
    $codigoRetorno = 0;
    exec($comando, $saida, $codigoRetorno);

    if ($codigoRetorno === 0) {
        echo "   [SUCESSO] 100% de aprovação no teste!\n\n";
        $totalSucessos++;
    } else {
        echo "   ❌ [FALHA] Código de retorno: {$codigoRetorno}\n";
        echo implode("\n", array_slice($saida, -10)) . "\n\n";
        $totalFalhas++;
    }
}

$tempoTotal = round((microtime(true) - $inicioGeral) * 1000, 2);
$memoriaPico = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

echo "======================================================================\n";
echo "📊 RELATÓRIO FINAL CRM: {$totalSucessos} SUÍTES APROVADAS, {$totalFalhas} FALHAS\n";
echo "⏱️ Tempo Total: {$tempoTotal} ms | 🧠 RAM: {$memoriaPico} MB\n";
echo "======================================================================\n";

if ($totalFalhas > 0) {
    exit(1);
}

exit(0);

