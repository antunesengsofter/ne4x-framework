<?php

declare(strict_types=1);

namespace Nucleo\Integracao;

use Generator;
use Regras\ParserEventosSse;
use RuntimeException;

/**
 * Cliente HTTP cURL para Streaming SSE de LLMs em Hospedagem Compartilhada.
 *
 * Delega a interpretação de linhas SSE e estimativa de tokens para Regras\ParserEventosSse.
 */
final class ClienteStreamIa
{
    private const LIMITE_BUFFER_BYTES = 65536;

    private int $timeoutConexaoSegundos;
    private int $timeoutInatividadeSegundos;

    public function __construct(int $timeoutConexaoSegundos = 10, int $timeoutInatividadeSegundos = 45)
    {
        $this->timeoutConexaoSegundos = $timeoutConexaoSegundos;
        $this->timeoutInatividadeSegundos = $timeoutInatividadeSegundos;
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $cabecalhos
     * @return Generator<int, array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}>
     */
    public function stream(string $url, array $payload, array $cabecalhos = [], string $provedor = 'openai'): Generator
    {
        if (!isset($payload['stream']) && $provedor !== 'gemini') {
            $payload['stream'] = true;
        }

        $corpoJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $filaLinhasSse = [];
        $bufferTcpResidual = '';
        $erroStream = null;

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Falha ao inicializar recurso cURL para streaming de IA.');
        }

        $listaCabecalhos = [
            'Content-Type: application/json',
            'Accept: text/event-stream',
            'Cache-Control: no-cache',
            'Connection: keep-alive',
        ];
        foreach ($cabecalhos as $nome => $valor) {
            $listaCabecalhos[] = "{$nome}: {$valor}";
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $corpoJson,
            CURLOPT_HTTPHEADER => $listaCabecalhos,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutConexaoSegundos,
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => $this->timeoutInatividadeSegundos,
            CURLOPT_TCP_NODELAY => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_WRITEFUNCTION => static function ($recurso, string $pedacoRede) use (&$filaLinhasSse, &$bufferTcpResidual, &$erroStream): int {
                if (connection_aborted() === 1) {
                    return 0;
                }
                $bufferTcpResidual .= $pedacoRede;
                if (strlen($bufferTcpResidual) > self::LIMITE_BUFFER_BYTES) {
                    $erroStream = 'Limite de segurança do buffer SSE excedido (64 KB sem delimitador).';
                    return 0;
                }
                while (($posQuebra = strpos($bufferTcpResidual, "\n")) !== false) {
                    $linha = rtrim(substr($bufferTcpResidual, 0, $posQuebra), "\r");
                    $bufferTcpResidual = substr($bufferTcpResidual, $posQuebra + 1);
                    if ($linha !== '') {
                        $filaLinhasSse[] = $linha;
                    }
                }
                return strlen($pedacoRede);
            },
        ]);

        $mh = curl_multi_init();
        curl_multi_add_handle($mh, $ch);
        $ativos = null;
        $indiceFragmento = 0;
        $aguardarUso = ($payload['stream_options']['include_usage'] ?? false) === true;

        try {
            do {
                $statusMulti = curl_multi_exec($mh, $ativos);
                if ($erroStream !== null) {
                    throw new RuntimeException($erroStream);
                }
                while ($filaLinhasSse !== []) {
                    $evento = ParserEventosSse::interpretarLinhaSse(array_shift($filaLinhasSse), $provedor, $aguardarUso);
                    if ($evento !== null) {
                        yield $indiceFragmento++ => $evento;
                        if ($evento['finalizado']) {
                            return;
                        }
                    }
                }
                if ($ativos > 0 && $statusMulti === CURLM_OK && curl_multi_select($mh, 0.05) === -1) {
                    usleep(5000);
                }
            } while ($ativos > 0 && $statusMulti === CURLM_OK);

            if (trim($bufferTcpResidual) !== '') {
                $eventoFinal = ParserEventosSse::interpretarLinhaSse(trim($bufferTcpResidual), $provedor, $aguardarUso);
                if ($eventoFinal !== null) {
                    yield $indiceFragmento => $eventoFinal;
                }
            }

            $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $erroCurl = curl_error($ch);
            if ($erroCurl !== '' && connection_aborted() === 0) {
                throw new RuntimeException("Erro de transporte cURL no streaming: {$erroCurl}");
            }
            if ($codigoHttp >= 400) {
                throw new RuntimeException("API de IA retornou status HTTP {$codigoHttp} durante o streaming.");
            }
        } finally {
            curl_multi_remove_handle($mh, $ch);
            curl_multi_close($mh);
            curl_close($ch);
        }
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $cabecalhos
     * @return array{status: int, corpo: array<string, mixed>|string, bruto: string}
     */
    public function executarSincrono(string $url, array $payload, array $cabecalhos = [], int $timeoutSegundos = 60): array
    {
        $corpoJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Falha ao inicializar recurso cURL.');
        }

        $listaCabecalhos = ['Content-Type: application/json', 'Accept: application/json'];
        foreach ($cabecalhos as $nome => $valor) {
            $listaCabecalhos[] = "{$nome}: {$valor}";
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $corpoJson,
            CURLOPT_HTTPHEADER => $listaCabecalhos,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeoutConexaoSegundos,
            CURLOPT_TIMEOUT => $timeoutSegundos,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        ]);

        $respostaBruta = curl_exec($ch);
        $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erroCurl = curl_error($ch);
        curl_close($ch);

        if ($respostaBruta === false) {
            throw new RuntimeException("Falha na chamada HTTP síncrona: {$erroCurl}");
        }

        $conteudoTexto = (string) $respostaBruta;
        $decodificado = json_decode($conteudoTexto, true);
        return ['status' => $codigoHttp, 'corpo' => is_array($decodificado) ? $decodificado : $conteudoTexto, 'bruto' => $conteudoTexto];
    }

    /** @return array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}|null */
    public static function interpretarLinhaSse(string $linha, string $provedor = 'openai'): ?array
    {
        return ParserEventosSse::interpretarLinhaSse($linha, $provedor);
    }

    public static function estimarTokensO1(string $fragmento): int
    {
        return ParserEventosSse::estimarTokensO1($fragmento);
    }
}
