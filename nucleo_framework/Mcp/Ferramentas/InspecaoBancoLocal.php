<?php

declare(strict_types=1);

namespace Nucleo\Mcp\Ferramentas;

use InvalidArgumentException;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Ia\FerramentaIa;
use PDO;
use RuntimeException;

trait InspecaoBancoLocal
{
    /**
     * Inspeciona metadados de tabelas e colunas do MySQL InnoDB em tempo real.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_obter_schema_banco',
        descricao: 'Inspeciona o banco MySQL InnoDB em tempo real retornando tabelas existentes ou colunas, tipos de dados, chaves primárias e constraints de uma tabela específica.',
        modulo: 'sistema',
        descricoesParametros: [
            'tabela' => 'Nome da tabela para detalhamento (deixe vazio para listar todas as tabelas)',
        ],
        somenteLeitura: true
    )]
    public function obterSchemaBanco(string $tabela = ''): array
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $tabelaLimpa = trim($tabela);

        if ($tabelaLimpa === '') {
            $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tabelas = [];
            if ($stmt !== false) {
                while ($linha = $stmt->fetch(PDO::FETCH_NUM)) {
                    $nomeTab = (string) $linha[0];
                    $tabelas[] = $nomeTab;
                }
            }

            return [
                'total_tabelas' => count($tabelas),
                'tabelas' => $tabelas,
            ];
        }

        // Sanitização rigorosa do identificador de tabela contra injeção SQL
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabelaLimpa)) {
            throw new InvalidArgumentException("Nome de tabela inválido: '{$tabelaLimpa}'.");
        }

        // 1. Inspeciona Colunas
        $stmtColunas = $pdo->prepare(
            'SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela
             ORDER BY ORDINAL_POSITION'
        );
        $stmtColunas->execute(['tabela' => $tabelaLimpa]);
        $colunas = $stmtColunas->fetchAll(PDO::FETCH_ASSOC);

        if ($colunas === []) {
            throw new InvalidArgumentException("Tabela '{$tabelaLimpa}' não encontrada no banco ativo.");
        }

        // 2. Inspeciona Índices
        $stmtIndices = $pdo->query("SHOW INDEX FROM `{$tabelaLimpa}`");
        $indices = [];
        if ($stmtIndices !== false) {
            while ($idx = $stmtIndices->fetch(PDO::FETCH_ASSOC)) {
                $nomeIndice = (string) ($idx['Key_name'] ?? '');
                $indices[$nomeIndice][] = [
                    'coluna' => (string) ($idx['Column_name'] ?? ''),
                    'unico' => ((int) ($idx['Non_unique'] ?? 1)) === 0,
                ];
            }
        }

        // 3. Inspeciona Chaves Estrangeiras
        $stmtFk = $pdo->prepare(
            'SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND REFERENCED_TABLE_NAME IS NOT NULL'
        );
        $stmtFk->execute(['tabela' => $tabelaLimpa]);
        $chavesEstrangeiras = $stmtFk->fetchAll(PDO::FETCH_ASSOC);

        return [
            'tabela' => $tabelaLimpa,
            'total_colunas' => count($colunas),
            'colunas' => $colunas,
            'indices' => $indices,
            'chaves_estrangeiras' => $chavesEstrangeiras,
        ];
    }

    /**
     * Executa consulta somente-leitura segura no MySQL com mascaramento de dados sensíveis.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_consultar_banco_leitura',
        descricao: 'Executa consulta somente-leitura (SELECT, SHOW, EXPLAIN, DESCRIBE) no MySQL com mascaramento automático de credenciais e proteção transacional contra escrita.',
        modulo: 'sistema',
        descricoesParametros: [
            'querySql' => 'Instrução SQL de leitura a ser executada',
            'limite' => 'Limite máximo de linhas a retornar (padrão 50, máx 100)',
        ],
        somenteLeitura: true
    )]
    public function consultarBancoLeitura(string $querySql, int $limite = 50): array
    {
        $queryLimpa = trim($querySql);
        if ($queryLimpa === '') {
            throw new InvalidArgumentException('Query SQL não pode ser vazia.');
        }

        // Remove ponto e vírgula final e quebras de linha para análise
        $querySemPontoVirgula = rtrim($queryLimpa, "; \t\n\r\0\x0B");

        // Bloqueia múltiplos comandos concatenados
        if (str_contains($querySemPontoVirgula, ';')) {
            throw new InvalidArgumentException('Execução de múltiplas instruções SQL em lote é proibida.');
        }

        // Validação estrita do comando inicial
        if (!preg_match('/^(SELECT|SHOW|EXPLAIN|DESCRIBE|DESC)\b/i', $querySemPontoVirgula)) {
            throw new InvalidArgumentException('Apenas consultas de leitura (SELECT, SHOW, EXPLAIN, DESCRIBE) são permitidas.');
        }

        // Bloqueio de comandos de mutação ou evasão de privilégios
        if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|REPLACE|CREATE|GRANT|REVOKE|INTO\s+OUTFILE|INTO\s+DUMPFILE)\b/i', $querySemPontoVirgula)) {
            throw new InvalidArgumentException('Instruções contendo palavras-chave de escrita/modificação são estritamente proibidas.');
        }

        $limiteEfetivo = min(100, max(1, $limite));

        // Se for um SELECT e não contiver LIMIT, anexa o limite de segurança
        if (preg_match('/^SELECT\b/i', $querySemPontoVirgula) && !preg_match('/\bLIMIT\b/i', $querySemPontoVirgula)) {
            $querySemPontoVirgula .= " LIMIT {$limiteEfetivo}";
        }

        $pdo = ConexaoBanco::obterInstancia()->obterPdo();

        // Inicia transação READ ONLY para segurança no motor InnoDB
        $pdo->exec('START TRANSACTION READ ONLY');

        try {
            $stmt = $pdo->query($querySemPontoVirgula);
            if ($stmt === false) {
                throw new RuntimeException('Falha na execução da consulta SQL.');
            }

            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Mascaramento de dados confidenciais
            $chavesSensiveis = ['senha', 'password', 'token', 'hash', 'secret', 'segredo', 'chave_privada'];
            foreach ($linhas as &$linha) {
                foreach ($linha as $coluna => &$valor) {
                    $colunaMin = strtolower((string) $coluna);
                    foreach ($chavesSensiveis as $sensivel) {
                        if (str_contains($colunaMin, $sensivel) && is_string($valor) && $valor !== '') {
                            $valor = '***[MASCARADO_POR_SEGURANCA]***';
                            break;
                        }
                    }
                }
            }
            unset($linha, $valor);

            return [
                'sucesso' => true,
                'total_linhas' => count($linhas),
                'linhas' => $linhas,
            ];
        } finally {
            // Garante encerramento limpo da transação
            $pdo->exec('COMMIT');
        }
    }

}
