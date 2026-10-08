<?php

declare(strict_types=1);

/**
 * Teste Automatizado da Camada de Persistência PDO e RepositorioBase.
 * 
 * Utiliza conexão PDO SQLite em memória para garantir portabilidade
 * sem abrir conexões externas no ambiente de testes.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Banco\RepositorioBase;
use Nucleo\Comum\ExcecaoBanco;

$inicio = microtime(true);

// 1. Configuração de Banco SQLite em Memória para Testes
$pdoTeste = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Criação de tabela de teste de eventos de CMS
$pdoTeste->exec("
    CREATE TABLE eventos_cms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        origem TEXT NOT NULL,
        tipo_evento TEXT NOT NULL,
        payload TEXT,
        status TEXT NOT NULL
    );
");

// Injeção da Conexão Mock no ConexaoBanco
ConexaoBanco::definirInstanciaPdo($pdoTeste);

// 2. Implementação de Repositório Concreto de Teste
class RepositorioEventosTeste extends RepositorioBase
{
    protected string $tabela = 'eventos_cms';
    protected array $camposPermitidos = ['origem', 'tipo_evento', 'payload', 'status'];
}

$repositorio = new RepositorioEventosTeste();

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
assert($idGerado === 1, 'ID gerado deve ser 1');

// 4. Validação de Leitura e Anti-Mass Assignment
$registro = $repositorio->buscarPorId(1);
assert($registro !== null, 'Registro inserido não foi encontrado');
assert($registro['origem'] === 'WordPress Blog');
assert(!isset($registro['campo_malicioso_hack']), 'Vulnerabilidade de Mass Assignment: coluna não autorizada foi aceita');
assert(!isset($registro['is_admin']), 'Vulnerabilidade de Mass Assignment: coluna protegida vazou');

// 5. Teste de Atualização
$sucessoAtualizacao = $repositorio->atualizar(1, ['status' => 'concluido']);
assert($sucessoAtualizacao === true, 'Falha ao atualizar registro');

$registroAtualizado = $repositorio->buscarPorId(1);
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

// 7. Teste de Transações ACID com Rollback Automático
$excecaoTransacao = false;
try {
    $repositorio->executarTransacional(static function (RepositorioBase $repo) {
        $repo->inserir([
            'origem' => 'Drupal Portal',
            'tipo_evento' => 'evento_temporario',
            'status' => 'em_processamento',
        ]);
        throw new Exception('Erro forçado para acionar rollback');
    });
} catch (Exception $e) {
    $excecaoTransacao = true;
}

assert($excecaoTransacao, 'Exceção da transação deveria ter sido propagada');

// O registro inserido no bloco com erro DEVE ter sofrido rollback
$todosRegistros = $repositorio->buscarTodos();
assert(count($todosRegistros) === 1, 'Rollback da transação falhou: registro temporário persistiu');

// 8. Teste de Remoção
$sucessoRemocao = $repositorio->remover(1);
assert($sucessoRemocao === true, 'Falha ao remover registro');
assert($repositorio->buscarPorId(1) === null, 'Registro ainda existe após remoção');

// 9. Verificação de Memória
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou 4 MB");

$tempoMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Camada PDO, Conexão Lazy, Repositório Seguro e Anti-Mass Assignment validados! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaMb,
    $tempoMs
);
