<?php

declare(strict_types=1);

namespace Nucleo\Mcp\Transporte;

use InvalidArgumentException;
use Nucleo\Mcp\ServidorMcp;
use Throwable;

/**
 * Transporte Stdio para o Model Context Protocol (MCP).
 *
 * Conecta o ServidorMcp aos canais de entrada e saída padrão (STDIN e STDOUT),
 * permitindo integração nativa com Claude Desktop, Cursor, Antigravity e IDEs modernas.
 */
class TransporteStdio
{
    /** @var resource */
    private $streamEntrada;
    /** @var resource */
    private $streamSaida;

    /**
     * @param ServidorMcp    $servidor
     * @param resource|null  $streamEntrada
     * @param resource|null  $streamSaida
     */
    public function __construct(
        private readonly ServidorMcp $servidor,
        $streamEntrada = null,
        $streamSaida = null
    ) {
        $this->streamEntrada = $streamEntrada ?? STDIN;
        $this->streamSaida = $streamSaida ?? STDOUT;
    }

    /**
     * Processa uma única linha de entrada e devolve a resposta serializada (ou null).
     */
    public function processarLinha(string $linha): ?string
    {
        $linhaLimpa = trim($linha);
        if ($linhaLimpa === '') {
            return null;
        }

        return $this->servidor->processarMensagem($linhaLimpa);
    }

    /**
     * Executa o loop de escuta contínua no fluxo STDIN.
     *
     * Suporta delimitação padrão por quebra de linha (\n) e cabeçalhos Content-Length (LSP-style).
     *
     * @param int|null $maxIteracoes Limite opcional para testes ou processamento em lote.
     */
    public function executarLoop(?int $maxIteracoes = null): void
    {
        $iteracoes = 0;

        while (!feof($this->streamEntrada)) {
            if ($maxIteracoes !== null && $iteracoes >= $maxIteracoes) {
                break;
            }

            $linha = fgets($this->streamEntrada);
            if ($linha === false) {
                break;
            }

            $linhaTrim = trim($linha);
            if ($linhaTrim === '') {
                continue;
            }

            // Suporte a cabeçalho Content-Length: <n> (estilo LSP / MCP estendido)
            if (stripos($linhaTrim, 'content-length:') === 0) {
                $tamanhoBytes = (int) trim(substr($linhaTrim, 15));
                // Descarta linhas de cabeçalho vazias até o corpo
                while (!feof($this->streamEntrada)) {
                    $cabecalhoExtra = fgets($this->streamEntrada);
                    if ($cabecalhoExtra === false || trim($cabecalhoExtra) === '') {
                        break;
                    }
                }

                if ($tamanhoBytes > 0) {
                    $corpo = fread($this->streamEntrada, $tamanhoBytes);
                    if ($corpo !== false && trim($corpo) !== '') {
                        $resposta = $this->servidor->processarMensagem($corpo);
                        if ($resposta !== null) {
                            $this->enviarResposta($resposta);
                        }
                    }
                }
                $iteracoes++;
                continue;
            }

            // Padrão canônico MCP: JSON delimitado por nova linha (\n)
            $resposta = $this->servidor->processarMensagem($linhaTrim);
            if ($resposta !== null) {
                $this->enviarResposta($resposta);
            }

            $iteracoes++;
        }
    }

    /**
     * Escreve a resposta JSON-RPC no canal de saída STDOUT e força o descarregamento imediato.
     */
    public function enviarResposta(string $respostaJson): void
    {
        fwrite($this->streamSaida, $respostaJson . "\n");
        fflush($this->streamSaida);
    }
}
