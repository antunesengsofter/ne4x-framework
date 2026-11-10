<?php

declare(strict_types=1);

namespace Nucleo\Filas\Trabalhos;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Filas\ContratoTrabalhoFila;

/**
 * Trabalho exemplar de processamento cognitivo ou vetorização de documentos em segundo plano.
 */
class TrabalhoProcessamentoIa implements ContratoTrabalhoFila
{
    private array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function executar(): bool
    {
        $documentoId = $this->payload['documento_id'] ?? 0;
        $tenantId = $this->payload['tenant_id'] ?? 1;

        RegistradorHistoricoSistema::registrarInfo('FILAS', "Indexação vetorial em segundo plano processada para o documento #{$documentoId} (Tenant #{$tenantId})");

        return true;
    }
}

