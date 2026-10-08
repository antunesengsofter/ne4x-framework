<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Integracao\ReceptorGancho;

/**
 * Controlador de Ingestão de Webhooks Desacoplados de CMSs.
 */
class ControladorWebhookCms
{
    private ReceptorGancho $receptor;

    public function __construct(?ReceptorGancho $receptor = null)
    {
        $this->receptor = $receptor ?? new ReceptorGancho();
    }

    /**
     * Endpoint para recebimento e validação criptográfica de eventos.
     */
    public function receber(Requisicao $requisicao): Resposta
    {
        $eventoProcessado = $this->receptor->processar($requisicao);

        return Resposta::json([
            'sucesso' => true,
            'mensagem' => 'Evento de CMS autenticado e ingerido com sucesso.',
            'dados_evento' => $eventoProcessado,
        ], 200);
    }
}
