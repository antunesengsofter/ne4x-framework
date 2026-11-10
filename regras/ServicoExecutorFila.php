<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Dados\RepositorioFilaTarefas;
use Nucleo\Filas\ContratoTrabalhoFila;
use Throwable;

/**
 * Orquestrador de Execução de Tarefas em Segundo Plano com Tolerância a Falhas.
 */
class ServicoExecutorFila
{
    private RepositorioFilaTarefas $repositorioFila;

    public function __construct(?RepositorioFilaTarefas $repositorioFila = null)
    {
        $this->repositorioFila = $repositorioFila ?? new RepositorioFilaTarefas();
    }

    /**
     * Processa a próxima tarefa elegível do canal informado.
     * Retorna null se nenhuma tarefa estiver disponível, true em sucesso e false em falha.
     */
    public function processarProxima(string $canal = 'padrao', ?int $idTenant = null): ?bool
    {
        $tarefa = $this->repositorioFila->reservarProximaTarefa($canal, $idTenant);
        if ($tarefa === null) {
            return null;
        }

        $idTarefa = (int) $tarefa['id'];
        $classeTrabalho = (string) $tarefa['classe_trabalho'];
        $payload = json_decode((string) ($tarefa['payload_json'] ?? '{}'), true) ?: [];
        $tentativas = (int) ($tarefa['tentativas'] ?? 1);
        $maxTentativas = (int) ($tarefa['maximo_tentativas'] ?? 3);

        $inicioExecucao = microtime(true);

        try {
            if (!class_exists($classeTrabalho)) {
                throw new \RuntimeException("Classe de trabalho [{$classeTrabalho}] não encontrada em tempo de execução.");
            }

            /** @var ContratoTrabalhoFila $instanciaTrabalho */
            $instanciaTrabalho = new $classeTrabalho($payload);
            $sucesso = $instanciaTrabalho->executar();

            if ($sucesso) {
                $this->repositorioFila->concluirTarefa($idTarefa);
                $tempoMs = (microtime(true) - $inicioExecucao) * 1000;
                RegistradorHistoricoSistema::registrarInfo(
                    'FILAS',
                    sprintf("Tarefa #%d (%s) concluída em %.2f ms", $idTarefa, $classeTrabalho, $tempoMs)
                );
                return true;
            }

            throw new \RuntimeException("Trabalho retornou false durante a execução.");
        } catch (Throwable $erroExecucao) {
            $mensagemErro = $erroExecucao->getMessage();
            $reagendar = $tentativas < $maxTentativas;
            $backoffSegundos = $tentativas * 60; // Backoff linear progressivo: 60s, 120s...

            $this->repositorioFila->falharTarefa($idTarefa, $mensagemErro, $reagendar, $backoffSegundos);

            RegistradorHistoricoSistema::registrarExcecao('FILAS', $erroExecucao, [
                'tarefa_id' => $idTarefa,
                'classe' => $classeTrabalho,
                'tentativa' => $tentativas,
                'reagendado' => $reagendar,
            ]);

            return false;
        }
    }

    /**
     * Processa um lote de tarefas até atingir o limite ou esgotar a fila.
     * 
     * @return array{processadas: int, sucessos: int, falhas: int}
     */
    public function processarLote(int $limite = 10, string $canal = 'padrao', ?int $idTenant = null): array
    {
        $metricas = ['processadas' => 0, 'sucessos' => 0, 'falhas' => 0];

        for ($i = 0; $i < $limite; $i++) {
            $resultado = $this->processarProxima($canal, $idTenant);
            if ($resultado === null) {
                break; // Fila vazia
            }

            $metricas['processadas']++;
            if ($resultado === true) {
                $metricas['sucessos']++;
            } else {
                $metricas['falhas']++;
            }
        }

        return $metricas;
    }
}

