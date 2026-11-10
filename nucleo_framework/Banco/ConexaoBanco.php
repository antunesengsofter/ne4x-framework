<?php

declare(strict_types=1);

namespace Nucleo\Banco;

use PDO;
use PDOException;
use Nucleo\Comum\ExcecaoBanco;

/**
 * Gerenciador Singleton de Conexão PDO sob Demanda (Lazy Connection).
 * 
 * Abre a conexão física estritamente quando a primeira consulta SQL é executada.
 * Proíbe conexões persistentes para não esgotar o pool do MySQL/CloudLinux.
 */
class ConexaoBanco
{
    private static ?self $instancia = null;
    private ?PDO $pdo = null;
    private array $config;

    private function __construct(?array $config = null)
    {
        if ($config !== null) {
            $this->config = $config;
        } else {
            $caminhoConfig = CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'banco.php';
            $this->config = is_file($caminhoConfig) ? require $caminhoConfig : [];
        }
    }

    /**
     * Obtém a instância Singleton do gerenciador.
     */
    public static function obterInstancia(?array $config = null): self
    {
        if (self::$instancia === null || $config !== null) {
            self::$instancia = new self($config);
        }

        return self::$instancia;
    }

    /**
     * Alias de conveniência para obterInstancia().
     */
    public static function instancia(?array $config = null): self
    {
        return self::obterInstancia($config);
    }

    /**
     * Permite injetar uma conexão PDO pré-existente (para testes com mock ou transação isolada).
     */
    public static function definirInstanciaPdo(PDO $pdo): void
    {
        self::$instancia = new self([]);
        self::$instancia->pdo = $pdo;
    }

    /**
     * Alias canônico de conveniência para obterPdo().
     */
    public function pdo(): PDO
    {
        return $this->obterPdo();
    }

    /**
     * Obtém o objeto PDO ativo, inicializando a conexão sob demanda se necessário.
     * 
     * @throws ExcecaoBanco Em caso de falha de autenticação ou rede com o banco
     */
    public function obterPdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $driver = $this->config['driver'] ?? 'mysql';

        try {
            $host = $this->config['host'] ?? '127.0.0.1';
            $porta = $this->config['porta'] ?? 3306;
            $banco = $this->config['banco'] ?? (getenv('DB_DATABASE') ?: 'ne4x-framework');
            $charset = $this->config['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};port={$porta};dbname={$banco};charset={$charset}";
            $usuario = $this->config['usuario'] ?? 'root';
            $senha = $this->config['senha'] ?? '';

            $opcoesPadrao = [
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT => false, // Fecha a conexão imediatamente ao fim da requisição
            ];

            $opcoesFinais = array_replace($opcoesPadrao, $this->config['opcoes'] ?? []);

            $this->pdo = new PDO($dsn, $usuario, $senha, $opcoesFinais);
            return $this->pdo;
        } catch (PDOException $e) {
            throw new ExcecaoBanco("Falha ao conectar com o banco de dados: " . $e->getMessage(), (int)$e->getCode(), $e);
        }
    }

    /**
     * Encerra a conexão ativamente liberando o descritor de recursos do MySQL.
     */
    public function fechar(): void
    {
        $this->pdo = null;
    }
}
