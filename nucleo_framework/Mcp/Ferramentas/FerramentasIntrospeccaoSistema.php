<?php

declare(strict_types=1);

namespace Nucleo\Mcp\Ferramentas;

use InvalidArgumentException;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\Roteador;
use Nucleo\Modulos\Ia\FerramentaIa;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Ferramentas de Introspecção Sistêmica para o Servidor MCP do ne4x-framework.
 *
 * Fornece aos AI Harnesses (Gemini CLI, Antigravity CLI, Claude Code) visibilidade
 * e diagnóstico em tempo real do ambiente de runtime, rotas, schema MySQL e logs.
 */
class FerramentasIntrospeccaoSistema
{
    /**
     * Retorna metadados completos do ambiente de execução do framework.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_obter_info_sistema',
        descricao: 'Retorna informações do ambiente de execução do ne4x-framework, incluindo versão do PHP, extensões ativas, limites e consumo de memória RAM, versão do MySQL InnoDB e contexto do tenant.',
        modulo: 'sistema',
        descricoesParametros: [
            'tenantId' => 'Identificador numérico do tenant ativo na sessão',
        ],
        somenteLeitura: true
    )]
    public function obterInfoSistema(int $tenantId = 1): array
    {
        $versaoMysql = 'Indisponível';
        try {
            $pdo = ConexaoBanco::obterInstancia()->obterPdo();
            $stmt = $pdo->query('SELECT VERSION()');
            if ($stmt !== false) {
                $versaoMysql = (string) $stmt->fetchColumn();
            }
        } catch (Throwable $e) {
            $versaoMysql = 'Erro ao conectar: ' . $e->getMessage();
        }

        $caminhoRaiz = defined('CAMINHO_RAIZ_PROJETO')
            ? rtrim(CAMINHO_RAIZ_PROJETO, DIRECTORY_SEPARATOR)
            : dirname(__DIR__, 3);

        return [
            'ambiente' => getenv('NE4X_AMBIENTE') ?: 'desenvolvimento',
            'php_versao' => PHP_VERSION,
            'php_sapi' => PHP_SAPI,
            'extensoes' => [
                'pdo' => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring' => extension_loaded('mbstring'),
                'json' => extension_loaded('json'),
                'openssl' => extension_loaded('openssl'),
            ],
            'memoria' => [
                'limite' => ini_get('memory_limit'),
                'uso_atual_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'pico_atual_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'teto_maximo_mb' => 4.0,
            ],
            'mysql_versao' => $versaoMysql,
            'tenant_ativo' => max(1, $tenantId),
            'caminhos' => [
                'raiz' => $caminhoRaiz,
                'nucleo' => $caminhoRaiz . DIRECTORY_SEPARATOR . 'nucleo_framework',
                'armazenamento' => $caminhoRaiz . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Armazenamento',
                'database' => $caminhoRaiz . DIRECTORY_SEPARATOR . 'database',
            ],
            'status' => 'operacional',
        ];
    }

    /**
     * Lista todas as rotas HTTP registradas no framework.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_listar_rotas',
        descricao: 'Lista todas as rotas HTTP registradas no roteador do framework (estáticas e dinâmicas), controladores vinculados e métodos aceitos.',
        modulo: 'sistema',
        descricoesParametros: [
            'filtroMetodo' => 'Filtro opcional por método HTTP (ex: GET, POST, DELETE)',
        ],
        somenteLeitura: true
    )]
    public function listarRotas(string $filtroMetodo = ''): array
    {
        $roteador = new Roteador();
        $arquivoRotas = defined('CAMINHO_NUCLEO')
            ? CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'rotas.php'
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Configuracao' . DIRECTORY_SEPARATOR . 'rotas.php';

        if (is_file($arquivoRotas)) {
            $definidor = require $arquivoRotas;
            if (is_callable($definidor)) {
                $definidor($roteador);
            }
        }

        $rotas = $roteador->obterTodasRotas();

        if (trim($filtroMetodo) !== '') {
            $metodoBuscado = strtoupper(trim($filtroMetodo));
            $rotas = array_values(array_filter($rotas, static fn (array $r) => $r['metodo'] === $metodoBuscado));
        }

        return [
            'total_rotas' => count($rotas),
            'filtro_metodo' => $filtroMetodo !== '' ? strtoupper($filtroMetodo) : 'TODOS',
            'rotas' => $rotas,
        ];
    }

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

    /**
     * Lê as últimas linhas do arquivo de log do sistema.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_obter_logs_auditoria',
        descricao: 'Lê as últimas linhas do arquivo de log de auditoria e erros do framework (historico_sistema.log) para diagnóstico de incidentes.',
        modulo: 'sistema',
        descricoesParametros: [
            'limiteLinhas' => 'Quantidade máxima de linhas recentes a retornar (padrão 50)',
            'filtroNivel' => 'Filtro textual opcional (ex: ERRO, ALERTA, INFO)',
        ],
        somenteLeitura: true
    )]
    public function obterLogsAuditoria(int $limiteLinhas = 50, string $filtroNivel = ''): array
    {
        $caminhoLog = (defined('CAMINHO_RAIZ_PROJETO') ? CAMINHO_RAIZ_PROJETO : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR) . 'historico_sistema.log';
        if (!is_file($caminhoLog)) {
            return [
                'total_linhas' => 0,
                'linhas' => [],
                'mensagem' => 'Arquivo historico_sistema.log ainda não gerado.',
            ];
        }

        $todasLinhas = file($caminhoLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($todasLinhas === false) {
            throw new RuntimeException('Não foi possível ler o arquivo de log.');
        }

        if (trim($filtroNivel) !== '') {
            $filtro = strtoupper(trim($filtroNivel));
            $todasLinhas = array_values(array_filter($todasLinhas, static fn (string $l) => str_contains(strtoupper($l), $filtro)));
        }

        $limiteEfetivo = min(200, max(1, $limiteLinhas));
        $fatiaRecente = array_slice($todasLinhas, -$limiteEfetivo);

        return [
            'total_linhas' => count($fatiaRecente),
            'filtro_nivel' => $filtroNivel !== '' ? strtoupper($filtroNivel) : 'TODOS',
            'linhas' => $fatiaRecente,
        ];
    }

    /**
     * Lista todos os modelos de IA disponíveis no gateway (Gemini, OpenAI, OpenRouter).
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_listar_modelos_ia',
        descricao: 'Lista todos os modelos de IA disponíveis no gateway (Google Gemini, OpenAI, OpenRouter), com limites de contexto e status ativo.',
        modulo: 'ia',
        descricoesParametros: [
            'provedor' => 'Filtro opcional pelo provedor (ex: google, openai, openrouter)',
            'tenantId' => 'Identificador numérico do tenant ativo',
        ],
        somenteLeitura: true
    )]
    public function listarModelosIa(string $provedor = '', int $tenantId = 1): array
    {
        $servico = new \Regras\ServicoSincronizacaoModelosIa();
        $catalogo = $servico->obterCatalogoConsolidado($tenantId);

        if (trim($provedor) !== '') {
            $provFiltro = strtolower(trim($provedor));
            $catalogo = array_filter($catalogo, static fn(array $m) => ($m['provedor'] ?? '') === $provFiltro);
        }

        return [
            'total_modelos' => count($catalogo),
            'filtro_provedor' => $provedor !== '' ? strtolower($provedor) : 'TODOS',
            'modelos' => array_values($catalogo),
        ];
    }

    /**
     * Dispara a sincronização dinâmica do catálogo de modelos de IA com as APIs externas.
     *
     * @return array<string, mixed>
     */
    #[FerramentaIa(
        nome: 'ne4x_sincronizar_modelos_ia',
        descricao: 'Dispara a sincronização dinâmica do catálogo de modelos de IA com as APIs externas (Google, OpenAI, OpenRouter) e atualiza o cache compilado O(1).',
        modulo: 'ia',
        descricoesParametros: [
            'tenantId' => 'Identificador numérico do tenant ativo',
        ],
        somenteLeitura: false
    )]
    public function sincronizarModelosIa(int $tenantId = 1): array
    {
        $servico = new \Regras\ServicoSincronizacaoModelosIa();
        $resultado = $servico->sincronizarTodos([], $tenantId);

        return [
            'sucesso' => true,
            'mensagem' => 'Catálogo de modelos de IA sincronizado dinamicamente com sucesso.',
            'resultado' => $resultado,
        ];
    }
}
