<?php

declare(strict_types=1);

namespace Nucleo\Filas\Trabalhos;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Filas\ContratoTrabalhoFila;

/**
 * Trabalho exemplar de envio de e-mail / notificação assíncrona.
 */
class TrabalhoEnvioEmailSimulado implements ContratoTrabalhoFila
{
    private array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function executar(): bool
    {
        $destinatario = $this->payload['destinatario'] ?? 'desconhecido@empresa.com';
        $assunto = $this->payload['assunto'] ?? 'Notificação de Sistema';

        // Simula disparo assíncrono e registra no log central
        RegistradorHistoricoSistema::registrarInfo('FILAS', "E-mail enviado com sucesso para [{$destinatario}] - Assunto: {$assunto}");

        return true;
    }
}

