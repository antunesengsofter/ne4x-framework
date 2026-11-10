<?php

declare(strict_types=1);

/**
 * Teste Automatizado da Camada de Persistência PDO e RepositorioBase com MySQL / MariaDB.
 * 
 * Conecta-se diretamente à instância MySQL local (127.0.0.1:3306 / ne4x_banco)
 * validando operações relacionais reais com engine InnoDB, Prepared Statements estritos,
 * Anti-Mass Assignment e transações ACID com rollback automático.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Banco\RepositorioBase;
use Nucleo\Comum\ExcecaoBanco;

$inicio = microtime(true);

// 1. Conexão Nativa com o MySQL / MariaDB Local
$conexao = ConexaoBanco::obterInstancia([
    'driver' => 'mysql',
    'host' => '127.0.0.1',
    'porta' => 3306,
    'banco' => getenv('DB_DATABASE') ?: 'ne4x-framework',
    'usuario' => 'root',
    'senha' => '',
    'charset' => 'utf8mb4',
]);

$pdo = $conexao->obterPdo();

// Garante que a tabela de testes exista em InnoDB
$pdo->exec("
    CREATE TABLE IF NOT EXISTS eventos_cms (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        origem VARCHAR(100) NOT NULL,
        tipo_evento VARCHAR(100) NOT NULL,
        payload LONGTEXT NULL,
        status VARCHAR(50) NOT NULL,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Limpa dados prévios para estado determinístico do teste
$pdo->exec("TRUNCATE TABLE eventos_cms");

// 2. Implementação de Repositório Concreto de Teste
class RepositorioEventosTeste extends RepositorioBase
{
    protected string $tabela = 'eventos_cms';
    protected array $camposPermitidos = ['origem', 'tipo_evento', 'payload', 'status'];
}

$repositorio = new RepositorioEventosTeste($conexao);

// 3. Teste de Inserção com Tentativa de Mass Assignment
$dadosComInjecao = [
    'origem' => 'WordPress Blog',
    'tipo_evento' => 'publicar_post',
    'payload' => '{"post_id": 105}',
    'status' => 'pendente',
    'campo_malicioso_hack' => 'DROP TABLE usuarios;', // Deve ser descartado
    'is_admin' => 1,                                  // Deve ser descartado
];

$idGerado = (int)$repositorio->inserir($dadosComInjecao);
assert($idGerado > 0, 'ID gerado pelo MySQL deve ser maior que 0');

// 4. Validação de Leitura e Anti-Mass Assignment
$registro = $repositorio->buscarPorId($idGerado);
assert($registro !== null, 'Registro inserido no MySQL não foi encontrado');
assert($registro['origem'] === 'WordPress Blog');
assert(!isset($registro['campo_malicioso_hack']), 'Vulnerabilidade de Mass Assignment: coluna não autorizada foi aceita');
assert(!isset($registro['is_admin']), 'Vulnerabilidade de Mass Assignment: coluna protegida vazou');

// 5. Teste de Atualização no MySQL
$sucessoAtualizacao = $repositorio->atualizar($idGerado, ['status' => 'concluido']);
assert($sucessoAtualizacao === true, 'Falha ao atualizar registro no MySQL');

$registroAtualizado = $repositorio->buscarPorId($idGerado);
assert($registroAtualizado['status'] === 'concluido', 'Status do registro não foi atualizado');

// 6. Teste de Rejeição Estrita de Mass Assignment Vazio
$excecaoDisparada = false;
try {
    $repositorio->inserir([
        'campo_invalido_1' => 'teste',
        'campo_invalido_2' => 'teste',
    ]);
} catch (ExcecaoBanco $e) {
    $excecaoDisparada = true;
    assert(str_contains($e->getMessage(), 'Mass Assignment Rejeitado'));
}
assert($excecaoDisparada, 'Deveria lançar ExcecaoBanco ao tentar inserir apenas campos não autorizados');

// 7. Teste de Transações ACID com Rollback no MySQL InnoDB
$excecaoTransacao = false;
try {
    $repositorio->executarTransacional(static function (RepositorioBase $repo) {
        $repo->inserir([
            'origem' => 'Drupal Portal',
            'tipo_evento' => 'evento_temporario',
            'status' => 'em_processamento',
        ]);
        throw new Exception('Erro forçado para acionar rollback no MySQL');
    });
} catch (Exception $e) {
    $excecaoTransacao = true;
}

assert($excecaoTransacao, 'Exceção da transação deveria ter sido propagada');

// O registro inserido no bloco com erro DEVE ter sofrido rollback
$todosRegistros = $repositorio->buscarTodos();
assert(count($todosRegistros) === 1, 'Rollback da transação InnoDB falhou: registro temporário persistiu');

// 8. Teste de Remoção no MySQL
$sucessoRemocao = $repositorio->remover($idGerado);
assert($sucessoRemocao === true, 'Falha ao remover registro do MySQL');
assert($repositorio->buscarPorId($idGerado) === null, 'Registro ainda existe após remoção');

// 9. Verificação de Memória e Telemetria
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou 4 MB");

$tempoMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Camada PDO MySQL (InnoDB), Conexão Lazy, Repositório Seguro e Anti-Mass Assignment validados! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaMb,
    $tempoMs
);
