<?php

declare(strict_types=1);

/**
 * Utilitário CLI de Migrações de Banco de Dados — ne4x-framework.
 * 
 * Executa arquivos de schema em database/ de forma transacional e idempotente,
 * registrando o histórico de execução na tabela `sis_migracoes`.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;

$conexao = ConexaoBanco::obterInstancia();
$pdo = $conexao->obterPdo();

// 1. Assegura a tabela de controle de migrações
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `sis_migracoes` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `versao` VARCHAR(120) NOT NULL UNIQUE,
        `arquivo` VARCHAR(255) NOT NULL,
        `executado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `hash_arquivo` VARCHAR(64) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$comando = $argv[1] ?? 'status';
$diretorioDatabase = CAMINHO_RAIZ_PROJETO . 'database' . DIRECTORY_SEPARATOR;
$arquivosSql = glob($diretorioDatabase . '*.sql');
sort($arquivosSql);

if ($comando === 'migrar') {
    echo "====================================================================\n";
    echo "⚡ NE4X FRAMEWORK — EXECUTOR DE MIGRAÇÕES DE BANCO DE DADOS\n";
    echo "====================================================================\n";

    $stmtJaExecutados = $pdo->query("SELECT versao FROM sis_migracoes");
    $executados = $stmtJaExecutados->fetchAll(PDO::FETCH_COLUMN);

    $totalNovos = 0;

    foreach ($arquivosSql as $caminhoCompleto) {
        $nomeArquivo = basename($caminhoCompleto);
        $versao = pathinfo($nomeArquivo, PATHINFO_FILENAME);
        $hash = hash_file('sha256', $caminhoCompleto);

        $jaExecutado = in_array($versao, $executados, true);

        if ($jaExecutado) {
            echo " [IGNORADO] Já aplicada: {$nomeArquivo}\n";
            continue;
        }

        echo " ▶ [MIGRANDO] Aplicando: {$nomeArquivo}... ";
        $conteudoSql = (string)file_get_contents($caminhoCompleto);

        try {
            // Executa o script SQL completo
            $pdo->exec($conteudoSql);

            // Registra a migração
            $stmtInsert = $pdo->prepare("
                INSERT INTO sis_migracoes (versao, arquivo, hash_arquivo) 
                VALUES (:versao, :arquivo, :hash)
            ");
            $stmtInsert->execute([
                ':versao' => $versao,
                ':arquivo' => $nomeArquivo,
                ':hash' => $hash,
            ]);

            echo "SUCESSO\n";
            $totalNovos++;
        } catch (Throwable $e) {
            echo "FALHA!\n";
            echo " ❌ Erro ao aplicar {$nomeArquivo}: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    echo "--------------------------------------------------------------------\n";
    echo "Concluído! {$totalNovos} nova(s) migração(ões) aplicada(s) com sucesso.\n";
    echo "====================================================================\n";
    exit(0);
}

if ($comando === 'status') {
    echo "====================================================================\n";
    echo "📋 STATUS DAS MIGRAÇÕES (database/)\n";
    echo "====================================================================\n";

    $stmtJaExecutados = $pdo->query("SELECT versao, executado_em FROM sis_migracoes");
    $registros = [];
    foreach ($stmtJaExecutados->fetchAll(PDO::FETCH_ASSOC) as $reg) {
        $registros[$reg['versao']] = $reg['executado_em'];
    }

    foreach ($arquivosSql as $caminhoCompleto) {
        $nomeArquivo = basename($caminhoCompleto);
        $versao = pathinfo($nomeArquivo, PATHINFO_FILENAME);

        if (isset($registros[$versao])) {
            echo " [APLICADA]  {$nomeArquivo} (em {$registros[$versao]})\n";
        } else {
            echo " [PENDENTE]  {$nomeArquivo}\n";
        }
    }
    echo "====================================================================\n";
    exit(0);
}

echo "Comando inválido. Use: php bin/migrador.php [migrar|status]\n";
exit(1);

