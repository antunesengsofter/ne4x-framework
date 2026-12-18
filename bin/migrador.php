<?php

declare(strict_types=1);

/**
 * Utilitário CLI de Migrações de Banco de Dados — ne4x-framework.
 * 
 * Executa arquivos de schema em database/ e registra o histórico em `sis_migracoes`.
 * O MySQL aplica commits implícitos em DDL. Migrações por etapas devem permitir retomada.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;

$comando = $argv[1] ?? 'status';
if (!in_array($comando, ['migrar', 'status'], true)) {
    fwrite(STDERR, "Comando inválido. Use: php bin/migrador.php [migrar|status]\n");
    exit(1);
}

$pdo = ConexaoBanco::obterInstancia()->obterPdo();
$diretorioDatabase = CAMINHO_RAIZ_PROJETO . 'database' . DIRECTORY_SEPARATOR;
$arquivosSql = glob($diretorioDatabase . '*.sql');
sort($arquivosSql);

if ($comando === 'migrar') {
    // A sessão não persistente mantém a trava durante o DDL e a libera ao sair.
    $trava = $pdo->query("SELECT GET_LOCK(SHA2(CONCAT('ne4x:migrador:',
        IF(@@lower_case_table_names = 0, DATABASE(), LOWER(DATABASE()))), 256), 0)");
    if ((int) $trava->fetchColumn() !== 1) {
        fwrite(STDERR, "Não foi possível obter a trava de migração para este banco. Verifique se há outra migração em andamento.\n");
        exit(1);
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `sis_migracoes` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `versao` VARCHAR(120) NOT NULL UNIQUE,
            `arquivo` VARCHAR(255) NOT NULL,
            `executado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `hash_arquivo` VARCHAR(64) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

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
            $diagnostico = new \Dados\DiagnosticoIntegridadeSaas();
            $problemas = match ($versao) {
                '014_integridade_vinculos_saas' => $diagnostico->verificar($pdo),
                '017_integridade_relacoes_dominio' => $diagnostico->verificarDominio($pdo),
                default => [],
            };
            if (array_sum($problemas) !== 0) {
                throw new RuntimeException('Vínculos incompatíveis: ' . json_encode($problemas, JSON_THROW_ON_ERROR));
            }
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

    $registros = [];
    $tabelaHistorico = $pdo->query("SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = 'sis_migracoes'");
    if ((int) $tabelaHistorico->fetchColumn() > 0) {
        $stmtJaExecutados = $pdo->query("SELECT versao, executado_em FROM sis_migracoes");
        foreach ($stmtJaExecutados->fetchAll(PDO::FETCH_ASSOC) as $reg) {
            $registros[$reg['versao']] = $reg['executado_em'];
        }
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
