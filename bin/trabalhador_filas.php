<?php

declare(strict_types=1);

/**
 * Worker CLI de Filas em Segundo Plano — ne4x-framework.
 * 
 * Uso:
 *   php bin/trabalhador_filas.php --limite=50 --canal=padrao --uma-vez
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Regras\ServicoExecutorFila;

$opcoes = getopt('', ['limite::', 'canal::', 'uma-vez', 'dormir::']);
$limiteMaximo = isset($opcoes['limite']) ? (int) $opcoes['limite'] : 50;
$canal = isset($opcoes['canal']) ? (string) $opcoes['canal'] : 'padrao';
$modoUmaVez = isset($opcoes['uma-vez']);
$segundosRepouso = isset($opcoes['dormir']) ? (int) $opcoes['dormir'] : 2;

echo "======================================================================\n";
echo "⚡ NE4X WORKER DE FILAS INICIADO (Canal: {$canal} | Limite: {$limiteMaximo})\n";
echo "======================================================================\n";

$executor = new ServicoExecutorFila();
$totalProcessadas = 0;
$inicioGeral = microtime(true);

while (true) {
    $resultado = $executor->processarProxima($canal);

    if ($resultado !== null) {
        $totalProcessadas++;
        $memoriaAtualMb = memory_get_usage(true) / 1024 / 1024;
        echo sprintf(
            "[%s] Tarefa processada com %s (RAM: %.2f MB)\n",
            date('H:i:s'),
            $resultado ? 'SUCESSO' : 'FALHA',
            $memoriaAtualMb
        );

        if ($totalProcessadas >= $limiteMaximo) {
            echo "🏁 Limite máximo de {$limiteMaximo} tarefas atingido neste ciclo.\n";
            break;
        }
    } else {
        if ($modoUmaVez) {
            echo "ℹ️ Nenhuma tarefa pendente no canal [{$canal}]. Encerrando ciclo.\n";
            break;
        }
        sleep(max(1, $segundosRepouso));
    }
}

$tempoTotal = (microtime(true) - $inicioGeral) * 1000;
echo sprintf("Concluído: %d tarefa(s) em %.2f ms.\n", $totalProcessadas, $tempoTotal);

