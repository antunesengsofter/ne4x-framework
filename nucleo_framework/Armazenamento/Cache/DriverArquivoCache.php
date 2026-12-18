<?php

declare(strict_types=1);

namespace Nucleo\Armazenamento\Cache;

/**
 * Driver de Cache em Arquivo de Alto Desempenho com Validação O(1).
 *
 * Gravação atômica via rename e leitura do TTL no cabeçalho antes da desserialização.
 */
class DriverArquivoCache implements ContratoArmazenamentoCache
{
    private string $diretorioCache;

    public function __construct(?string $diretorioCache = null)
    {
        $this->diretorioCache = $diretorioCache ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Cache' . DIRECTORY_SEPARATOR . 'Dados';
        if (!is_dir($this->diretorioCache)) {
            mkdir($this->diretorioCache, 0755, true);
        }
    }

    public function obter(string $chave, mixed $padrao = null): mixed
    {
        $caminhoArquivo = $this->gerarCaminhoArquivo($chave);
        if (!file_exists($caminhoArquivo)) {
            return $padrao;
        }

        $ponteiro = @fopen($caminhoArquivo, 'r');
        if ($ponteiro === false) {
            return $padrao;
        }

        $linhaCabecalho = trim((string) fgets($ponteiro));
        $expiraEm = (int) $linhaCabecalho;

        if ($expiraEm > 0 && time() > $expiraEm) {
            fclose($ponteiro);
            @unlink($caminhoArquivo);
            return $padrao;
        }

        $conteudoSerializado = '';
        while (!feof($ponteiro)) {
            $conteudoSerializado .= fread($ponteiro, 8192);
        }
        fclose($ponteiro);

        $resultado = @unserialize($conteudoSerializado);
        return $resultado !== false || $conteudoSerializado === serialize(false) ? $resultado : $padrao;
    }

    public function definir(string $chave, mixed $valor, int $ttlSegundos = 3600): bool
    {
        $caminhoArquivo = $this->gerarCaminhoArquivo($chave);
        $expiraEm = $ttlSegundos !== 0 ? time() + $ttlSegundos : 0;
        $dadosGravacao = $expiraEm . "\n" . serialize($valor);

        $arquivoTemporario = $caminhoArquivo . '.' . uniqid('temp_', true);
        if (@file_put_contents($arquivoTemporario, $dadosGravacao, LOCK_EX) !== strlen($dadosGravacao)) {
            @unlink($arquivoTemporario);
            return false;
        }

        $tentativas = PHP_OS_FAMILY === 'Windows' ? 4 : 1;
        for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
            if (@rename($arquivoTemporario, $caminhoArquivo)) {
                return true;
            }
            // No Windows, um bloqueio breve pode impedir a substituição.
            if ($tentativa < $tentativas) {
                usleep(10_000);
            }
        }
        @unlink($arquivoTemporario);
        return false;
    }

    public function tem(string $chave): bool
    {
        $caminhoArquivo = $this->gerarCaminhoArquivo($chave);
        if (!file_exists($caminhoArquivo)) {
            return false;
        }

        $ponteiro = @fopen($caminhoArquivo, 'r');
        if ($ponteiro === false) {
            return false;
        }

        $linhaCabecalho = trim((string) fgets($ponteiro));
        fclose($ponteiro);

        $expiraEm = (int) $linhaCabecalho;
        if ($expiraEm > 0 && time() > $expiraEm) {
            @unlink($caminhoArquivo);
            return false;
        }

        return true;
    }

    public function excluir(string $chave): bool
    {
        $caminhoArquivo = $this->gerarCaminhoArquivo($chave);
        if (file_exists($caminhoArquivo)) {
            return @unlink($caminhoArquivo);
        }

        return true;
    }

    public function limpar(): bool
    {
        if (!is_dir($this->diretorioCache)) {
            return true;
        }

        $arquivos = glob($this->diretorioCache . DIRECTORY_SEPARATOR . 'ne4x_cache_*.dat');
        if ($arquivos !== false) {
            foreach ($arquivos as $arquivo) {
                if (is_file($arquivo)) {
                    @unlink($arquivo);
                }
            }
        }

        return true;
    }

    private function gerarCaminhoArquivo(string $chave): string
    {
        $hashChave = hash('sha256', $chave);
        return $this->diretorioCache . DIRECTORY_SEPARATOR . 'ne4x_cache_' . $hashChave . '.dat';
    }
}
