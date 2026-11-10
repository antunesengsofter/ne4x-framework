<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Dados\RepositorioFilaTarefas;
use InvalidArgumentException;
use Nucleo\Filas\ContratoTrabalhoFila;

/**
 * Serviço de Regras de Domínio para Despacho e Enfileiramento de Tarefas.
 */
class ServicoDespachanteFila
{
    private RepositorioFilaTarefas $repositorioFila;

    public function __construct(?RepositorioFilaTarefas $repositorioFila = null)
    {
        $this->repositorioFila = $repositorioFila ?? new RepositorioFilaTarefas();
    }

    /**
     * Enfileira um trabalho com validação estrita de contrato e canal.
     * 
     * @param class-string<ContratoTrabalhoFila> $classeTrabalho
     * @param array<string, mixed> $payload
     */
    public function despachar(
        string $classeTrabalho,
        array $payload = [],
        string $canal = 'padrao',
        int $delaySegundos = 0,
        int $idTenant = 1,
        int $maxTentativas = 3
    ): int {
        if (!class_exists($classeTrabalho)) {
            throw new InvalidArgumentException("A classe de trabalho [{$classeTrabalho}] não foi encontrada.");
        }

        if (!is_subclass_of($classeTrabalho, ContratoTrabalhoFila::class)) {
            throw new InvalidArgumentException("A classe [{$classeTrabalho}] deve implementar " . ContratoTrabalhoFila::class);
        }

        $idTarefa = $this->repositorioFila->enfileirar(
            idTenant: $idTenant,
            canal: strtolower(trim($canal)),
            classeTrabalho: $classeTrabalho,
            payload: $payload,
            maxTentativas: max(1, $maxTentativas),
            delaySegundos: max(0, $delaySegundos)
        );

        if ($idTarefa > 0) {
            RegistradorHistoricoSistema::registrarInfo(
                'FILAS',
                "Tarefa #{$idTarefa} ({$classeTrabalho}) enfileirada no canal [{$canal}] para o tenant #{$idTenant}"
            );
        }

        return $idTarefa;
    }
}

