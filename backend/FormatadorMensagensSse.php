<?php

declare(strict_types=1);

namespace Backend;

/**
 * Formatador de Mensagens e Envelopes Server-Sent Events (SSE) (Camada backend/).
 *
 * Monta strings de eventos SSE nativos e pacotes compatíveis com a especificação
 * OpenAI (`chat.completion.chunk`) sem efeitos colaterais de saída (echo/headers).
 */
final class FormatadorMensagensSse
{
    /**
     * Formata um evento SSE genérico com id opcional, nome de evento e linhas data:.
     *
     * @param array<string, mixed>|string $dadosEvento
     */
    public static function formatarEventoSse(
        string $nomeEvento,
        array|string $dadosEvento,
        ?string $identificadorEvento = null
    ): string {
        $blocoSaida = '';
        if ($identificadorEvento !== null) {
            $blocoSaida .= "id: {$identificadorEvento}\n";
        }

        $blocoSaida .= "event: {$nomeEvento}\n";

        $cargaTexto = is_array($dadosEvento)
            ? (string) json_encode($dadosEvento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : $dadosEvento;

        foreach (explode("\n", $cargaTexto) as $linhaIndividual) {
            $blocoSaida .= "data: {$linhaIndividual}\n";
        }

        return $blocoSaida . "\n";
    }

    /**
     * Formata um chunk SSE compatível com `chat.completion.chunk` da OpenAI.
     */
    public static function formatarChunkOpenAi(
        string $deltaTexto,
        string $nomeModelo,
        string $identificadorRequisicao,
        ?string $motivoParada = null
    ): string {
        $payloadChunk = [
            'id' => $identificadorRequisicao,
            'object' => 'chat.completion.chunk',
            'created' => time(),
            'model' => $nomeModelo,
            'choices' => [
                [
                    'index' => 0,
                    'delta' => $deltaTexto !== '' ? ['content' => $deltaTexto] : new \stdClass(),
                    'finish_reason' => $motivoParada,
                ],
            ],
        ];

        $jsonSerializado = json_encode($payloadChunk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return "data: {$jsonSerializado}\n\n";
    }
}

