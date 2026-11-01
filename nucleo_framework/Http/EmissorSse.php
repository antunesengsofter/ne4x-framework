<?php

declare(strict_types=1);

namespace Nucleo\Http;

use Backend\FormatadorMensagensSse;
use Throwable;

/**
 * Emissor Server-Sent Events (SSE) Otimizado para Hospedagem Compartilhada.
 *
 * Delega a formatação de envelopes para Backend\FormatadorMensagensSse e gerencia
 * cabeçalhos HTTP anti-buffer (LiteSpeed / Apache / CloudLinux) e transmissão via Generators.
 */
final class EmissorSse
{
    private bool $inicializado = false;
    private int $tokensAcumulados = 0;
    private bool $modoCaptura = false;
    private string $bufferCaptura = '';

    public function __construct(bool $modoCaptura = false)
    {
        $this->modoCaptura = $modoCaptura;
    }

    public function iniciarStream(int $limiteTempoSegundos = 120): void
    {
        if ($this->inicializado) {
            return;
        }

        if ($this->modoCaptura) {
            $this->inicializado = true;
            return;
        }

        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(false);
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit($limiteTempoSegundos);
        }

        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', '0');
        @ini_set('implicit_flush', '1');

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }

        ob_implicit_flush(true);

        if (!headers_sent()) {
            header('Content-Type: text/event-stream; charset=utf-8');
            header('Cache-Control: no-cache, no-store, no-transform, must-revalidate');
            header('Pragma: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no');
            header('Content-Encoding: none');
        }

        echo ':' . str_repeat(' ', 2048) . "\n\n";
        $this->descarregar();
        $this->inicializado = true;
    }

    /** @param array<string, mixed>|string $dados */
    public function emitirEvento(string $evento, array|string $dados, ?string $id = null): bool
    {
        if (!$this->inicializado) {
            $this->iniciarStream();
        }
        if (!$this->modoCaptura && connection_aborted() === 1) {
            return false;
        }

        $this->escrever(FormatadorMensagensSse::formatarEventoSse($evento, $dados, $id));
        return $this->modoCaptura || connection_aborted() === 0;
    }

    public function emitirChunkOpenAi(string $delta, string $modelo, string $id, ?string $motivoParada = null): bool
    {
        if (!$this->inicializado) {
            $this->iniciarStream();
        }
        if (!$this->modoCaptura && connection_aborted() === 1) {
            return false;
        }

        $this->escrever(FormatadorMensagensSse::formatarChunkOpenAi($delta, $modelo, $id, $motivoParada));
        return $this->modoCaptura || connection_aborted() === 0;
    }

    public function emitirDone(): void
    {
        $this->escrever("data: [DONE]\n\n");
    }

    /**
     * @param iterable<int, array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}> $fluxo
     */
    public function transmitirGeneratorOpenAi(iterable $fluxo, string $modelo, string $idRequisicao = '', ?callable $aoFinalizar = null): void
    {
        $this->iniciarStream();
        $idReq = $idRequisicao !== '' ? $idRequisicao : 'chatcmpl-' . bin2hex(random_bytes(12));
        $textoCompleto = '';
        $this->tokensAcumulados = 0;

        try {
            foreach ($fluxo as $pacote) {
                if ($pacote['texto'] !== '') {
                    $textoCompleto .= $pacote['texto'];
                    $this->tokensAcumulados += $pacote['tokens_estimados'];
                    if (!$this->emitirChunkOpenAi($pacote['texto'], $modelo, $idReq, null)) {
                        break;
                    }
                }
                if ($pacote['finalizado']) {
                    $this->emitirChunkOpenAi('', $modelo, $idReq, 'stop');
                    break;
                }
            }
            $this->emitirDone();
        } catch (Throwable $excecao) {
            $this->emitirEvento('error', ['error' => ['message' => $excecao->getMessage(), 'type' => 'gateway_streaming_error']]);
        } finally {
            if ($aoFinalizar !== null) {
                $aoFinalizar($textoCompleto, $this->tokensAcumulados);
            }
        }
    }

    /**
     * @param iterable<int, array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}> $fluxo
     */
    public function transmitirGenerator(iterable $fluxo, ?callable $aoFinalizar = null): void
    {
        $this->iniciarStream();
        $textoCompleto = '';
        $this->tokensAcumulados = 0;

        try {
            foreach ($fluxo as $indice => $pacote) {
                if ($pacote['texto'] !== '') {
                    $textoCompleto .= $pacote['texto'];
                    $this->tokensAcumulados += $pacote['tokens_estimados'];
                    if (!$this->emitirEvento('token', ['delta' => $pacote['texto'], 'tokens' => $this->tokensAcumulados], (string) $indice)) {
                        break;
                    }
                }
                if ($pacote['finalizado']) {
                    break;
                }
            }
            $this->emitirEvento('concluido', ['tokens_totais' => $this->tokensAcumulados, 'memoria_mb' => round(memory_get_usage(true) / 1048576, 2)]);
        } catch (Throwable $excecao) {
            $this->emitirEvento('erro', ['mensagem' => $excecao->getMessage()]);
        } finally {
            if ($aoFinalizar !== null) {
                $aoFinalizar($textoCompleto, $this->tokensAcumulados);
            }
        }
    }

    public function obterTokensAcumulados(): int
    {
        return $this->tokensAcumulados;
    }

    public function obterBufferCaptura(): string
    {
        return $this->bufferCaptura;
    }

    private function escrever(string $conteudo): void
    {
        if ($this->modoCaptura) {
            $this->bufferCaptura .= $conteudo;
        } else {
            echo $conteudo;
            $this->descarregar();
        }
    }

    private function descarregar(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }
}
