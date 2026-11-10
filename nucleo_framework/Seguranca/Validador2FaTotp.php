<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

/**
 * Validador e Gerador Nativo de Autenticação em Dois Fatores (2FA TOTP RFC 6238 / RFC 4226).
 * 
 * Implementação matemática em PHP puro sem dependências externas.
 */
class Validador2FaTotp
{
    private const ALFABETO_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Gera um novo segredo Base32 aleatório e criptograficamente seguro.
     */
    public function gerarSegredo(int $tamanhoBytes = 20): string
    {
        $bytesAleatorios = random_bytes($tamanhoBytes);
        return $this->codificarBase32($bytesAleatorios);
    }

    /**
     * Calcula o código TOTP de 6 dígitos para um segredo e timestamp.
     */
    public function calcularCodigo(string $segredoBase32, ?int $timestamp = null): string
    {
        $momento = $timestamp ?? time();
        $passoTempo = (int) floor($momento / 30);
        $segredoBinario = $this->decodificarBase32($segredoBase32);

        // Contador empacotado em 64 bits big-endian (RFC 4226)
        $contadorBinario = pack('N*', 0, $passoTempo);
        $hashHmac = hash_hmac('sha1', $contadorBinario, $segredoBinario, true);

        // Truncamento dinâmico
        $deslocamento = ord($hashHmac[19]) & 0x0F;
        $binarioTruncado = (
            ((ord($hashHmac[$deslocamento]) & 0x7F) << 24) |
            ((ord($hashHmac[$deslocamento + 1]) & 0xFF) << 16) |
            ((ord($hashHmac[$deslocamento + 2]) & 0xFF) << 8) |
            (ord($hashHmac[$deslocamento + 3]) & 0xFF)
        );

        $codigo = $binarioTruncado % 1000000;
        return str_pad((string) $codigo, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Valida um código informado com janela de tolerância de deriva temporal.
     */
    public function validarCodigo(string $segredoBase32, string $codigoInformado, int $janelaDeriva = 1): bool
    {
        $codigoLimpo = trim($codigoInformado);
        if (strlen($codigoLimpo) !== 6 || !ctype_digit($codigoLimpo)) {
            return false;
        }

        $momentoAtual = time();
        for ($variacao = -$janelaDeriva; $variacao <= $janelaDeriva; $variacao++) {
            $momentoAjustado = $momentoAtual + ($variacao * 30);
            $codigoEsperado = $this->calcularCodigo($segredoBase32, $momentoAjustado);

            if (hash_equals($codigoEsperado, $codigoLimpo)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gera a URI otpauth:// padrão para aplicativos (Google Authenticator, 2FAPass).
     */
    public function gerarUriQrCode(string $emissor, string $contaUsuario, string $segredoBase32): string
    {
        $emissorCodificado = rawurlencode($emissor);
        $contaCodificada = rawurlencode($contaUsuario);

        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $emissorCodificado,
            $contaCodificada,
            $segredoBase32,
            $emissorCodificado
        );
    }

    public function codificarBase32(string $dados): string
    {
        if ($dados === '') {
            return '';
        }

        $binario = '';
        $tamanho = strlen($dados);
        for ($i = 0; $i < $tamanho; $i++) {
            $binario .= str_pad(decbin(ord($dados[$i])), 8, '0', STR_PAD_LEFT);
        }

        $blocos5Bits = str_split($binario, 5);
        $saida = '';
        foreach ($blocos5Bits as $bloco) {
            $blocoPreenchido = str_pad($bloco, 5, '0', STR_PAD_RIGHT);
            $saida .= self::ALFABETO_BASE32[bindec($blocoPreenchido)];
        }

        return $saida;
    }

    public function decodificarBase32(string $base32): string
    {
        $limpo = strtoupper(rtrim(trim($base32), '='));
        if ($limpo === '') {
            return '';
        }

        $binario = '';
        $tamanho = strlen($limpo);
        for ($i = 0; $i < $tamanho; $i++) {
            $posicao = strpos(self::ALFABETO_BASE32, $limpo[$i]);
            if ($posicao === false) {
                continue;
            }
            $binario .= str_pad(decbin($posicao), 5, '0', STR_PAD_LEFT);
        }

        $blocos8Bits = str_split($binario, 8);
        $saida = '';
        foreach ($blocos8Bits as $bloco) {
            if (strlen($bloco) === 8) {
                $saida .= chr((int) bindec($bloco));
            }
        }

        return $saida;
    }
}

