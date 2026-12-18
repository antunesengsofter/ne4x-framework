<?php

declare(strict_types=1);

/**
 * Suíte de Testes 17: Filas Assíncronas Transacionais, Workers e Gatilho Web-Cron.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Backend\GatilhoFilaHttp;
use Dados\RepositorioFilaTarefas;
use Nucleo\Filas\ContratoTrabalhoFila;
use Nucleo\Filas\Trabalhos\TrabalhoEnvioEmailSimulado;
use Nucleo\Filas\Trabalhos\TrabalhoProcessamentoIa;
use Nucleo\Http\Requisicao;
use Regras\ServicoDespachanteFila;
use Regras\ServicoExecutorFila;

$inicioGeral = microtime(true);

echo "--- Iniciando Validação da Infraestrutura Core: Filas Assíncronas & Workers ---\n";

// 1. Validação dos Trabalhos Exemplares
$trabalhoEmail = new TrabalhoEnvioEmailSimulado(['destinatario' => 'cliente@corp.com', 'assunto' => 'Boleto Emitido']);
assert($trabalhoEmail->executar() === true, "TrabalhoEnvioEmailSimulado deve executar com sucesso");

$trabalhoIa = new TrabalhoProcessamentoIa(['documento_id' => 1234, 'tenant_id' => 1]);
assert($trabalhoIa->executar() === true, "TrabalhoProcessamentoIa deve executar com sucesso");

// 2. Repositório em Memória / Mock para Teste Sem Dependência de MySQL Ativo
class RepositorioFilaMock extends RepositorioFilaTarefas
{
    /** @var array<int, array<string, mixed>> */
    public array $tabela = [];
    private int $autoIncremento = 1;

    public function __construct() {}

    public function enfileirar(
        int $idTenant,
        string $canal,
        string $classeTrabalho,
        array $payload,
        int $maxTentativas = 3,
        int $delaySegundos = 0
    ): int {
        $id = $this->autoIncremento++;
        $this->tabela[$id] = [
            'id' => $id,
            'id_tenant' => $idTenant,
            'canal' => $canal,
            'classe_trabalho' => $classeTrabalho,
            'payload_json' => json_encode($payload),
            'tentativas' => 0,
            'maximo_tentativas' => $maxTentativas,
            'status' => 'pendente',
            'erro_mensagem' => null,
            'executar_apos' => date('Y-m-d H:i:s', time() + $delaySegundos),
        ];
        return $id;
    }

    public function reservarProximaTarefa(string $canal = 'padrao', ?int $idTenant = null): ?array
    {
        foreach ($this->tabela as $id => $tarefa) {
            if ($tarefa['status'] === 'pendente' && $tarefa['canal'] === $canal && strtotime($tarefa['executar_apos']) <= time()) {
                $this->tabela[$id]['status'] = 'processando';
                $this->tabela[$id]['tentativas']++;
                return $this->tabela[$id];
            }
        }
        return null;
    }

    public function concluirTarefa(int $idTarefa): bool
    {
        if (isset($this->tabela[$idTarefa])) {
            $this->tabela[$idTarefa]['status'] = 'concluido';
            return true;
        }
        return false;
    }

    public function falharTarefa(int $idTarefa, string $erroMensagem, bool $reagendar = false, int $backoffSegundos = 60): bool
    {
        if (isset($this->tabela[$idTarefa])) {
            $this->tabela[$idTarefa]['status'] = $reagendar ? 'pendente' : 'falhou';
            $this->tabela[$idTarefa]['erro_mensagem'] = $erroMensagem;
            $this->tabela[$idTarefa]['executar_apos'] = date('Y-m-d H:i:s', time() + $backoffSegundos);
            return true;
        }
        return false;
    }
}

$repoMock = new RepositorioFilaMock();
$despachante = new ServicoDespachanteFila($repoMock);

// 3. Validação de Regras do Despachante
$id1 = $despachante->despachar(TrabalhoEnvioEmailSimulado::class, ['destinatario' => 'teste@ne4x.com']);
assert($id1 === 1, "Primeira tarefa deveria ter ID 1");

$id2 = $despachante->despachar(TrabalhoProcessamentoIa::class, ['documento_id' => 999], canal: 'ia');
assert($id2 === 2, "Segunda tarefa deveria ter ID 2");

// Rejeição de classe que não é trabalho
try {
    $despachante->despachar(\stdClass::class);
    assert(false, "Deveria recusar classe que não implementa ContratoTrabalhoFila");
} catch (\InvalidArgumentException $e) {
    assert(true);
}

// 4. Validação do Executor de Filas
$executor = new ServicoExecutorFila($repoMock);

// Processa canal padrão
$resultadoPadrao = $executor->processarProxima('padrao');
assert($resultadoPadrao === true, "Tarefa do canal padrão deve concluir com sucesso");
assert($repoMock->tabela[1]['status'] === 'concluido', "Tarefa 1 deve estar com status concluído");

// Processa canal de IA
$resultadoIa = $executor->processarProxima('ia');
assert($resultadoIa === true, "Tarefa do canal ia deve concluir com sucesso");
assert($repoMock->tabela[2]['status'] === 'concluido', "Tarefa 2 deve estar com status concluído");

// Nenhuma tarefa restante
assert($executor->processarProxima('padrao') === null, "Fila vazia deve retornar null");

// 5. Teste de Falha e Reagendamento (Backoff)
class TrabalhoComFalhaControlada implements ContratoTrabalhoFila
{
    public function __construct(private array $payload) {}
    public function executar(): bool {
        throw new \RuntimeException("Erro intencional de rede simulado.");
    }
}

$idFalha = $despachante->despachar(TrabalhoComFalhaControlada::class, [], maxTentativas: 2);
// 1ª execução: falha, mas deve ser reagendada (tentativas = 1 < maxTentativas 2)
$executor->processarProxima('padrao');
assert($repoMock->tabela[$idFalha]['status'] === 'pendente', "Primeira falha deve reagendar (status pendente)");

// Simula passagem do tempo do backoff
$repoMock->tabela[$idFalha]['executar_apos'] = date('Y-m-d H:i:s', time() - 10);
// 2ª execução: atinge maxTentativas -> status deve ser 'falhou'
$executor->processarProxima('padrao');
assert($repoMock->tabela[$idFalha]['status'] === 'falhou', "Segunda falha deve marcar como 'falhou'");

// 6. Validação do Gatilho HTTP (Web-Cron para cPanel)
$gatilhoHttp = new GatilhoFilaHttp($executor);

// 6.1 Acesso negado sem token
$reqSemToken = Requisicao::criarSimulada('GET', '/api/filas/processar');
$resSemToken = $gatilhoHttp->processar($reqSemToken);
assert($resSemToken->status === 403, "Sem token deve retornar 403 Proibido");

// 6.2 Acesso autorizado com token
\Nucleo\Modulos\Saas\ContextoTenant::definirAtivo(new \Nucleo\Modulos\Saas\ContextoTenant(
    1, 'acme', 'Acme', metadados: ['integracao' => 'filas.processar']
));
$reqComToken = Requisicao::criarSimulada('POST', '/api/filas/processar');
$resComToken = $gatilhoHttp->processar($reqComToken);
assert($resComToken->status === 200, "Com token válido deve retornar 200 OK");
\Nucleo\Modulos\Saas\ContextoTenant::limpar();
$jsonRetorno = json_decode($resComToken->conteudo, true);
assert($jsonRetorno['status'] === 'sucesso', "Corpo JSON deve indicar status de sucesso");

$tempoTotalMs = (microtime(true) - $inicioGeral) * 1000;
$memoriaRamMb = memory_get_usage(true) / 1024 / 1024;
assert($memoriaRamMb < 4.0, "Consumo de memória excedeu teto de 4 MB");

echo sprintf(
    "[SUCESSO] Filas Assíncronas, Worker e Gatilho Web-Cron validados com louvor! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaRamMb,
    $tempoTotalMs
);
