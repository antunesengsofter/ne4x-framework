<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

/**
 * Emissor e Validador Nativo de JSON Web Tokens (JWT - HS256).
 * 
 * Executa em PHP puro com tempo constante O(1) e zero dependências externas.
 */
class GeradorJwtNativo
{
    private string $chaveSecreta;

    public function __construct(?string $chaveSecreta = null)
    {
        $this->chaveSecreta = $chaveSecreta ?? (getenv('JWT_SECRET') ?: '');
    }

    /**
     * Emite um token JWT HS256 assinado.
     * 
     * @param array<string, mixed> $payload
     */
    public function emitir(array $payload, int $ttlSegundos = 3600): string
    {
        if (strlen($this->chaveSecreta) < 32) {
            throw new \RuntimeException('JWT_SECRET deve ter ao menos 32 bytes.');
        }

        $cabecalho = [
            'typ' => 'JWT',
            'alg' => 'HS256',
        ];

        $momentoAtual = time();
        $payload['jti'] = $payload['jti'] ?? bin2hex(random_bytes(16));
        $payload['iat'] = $payload['iat'] ?? $momentoAtual;
        $payload['exp'] = $payload['exp'] ?? ($momentoAtual + $ttlSegundos);

        $cabecalhoCodificado = $this->base64UrlCodificar((string) json_encode($cabecalho));
        $payloadCodificado = $this->base64UrlCodificar((string) json_encode($payload));

        $conteudoAssinatura = $cabecalhoCodificado . '.' . $payloadCodificado;
        $assinaturaBruta = hash_hmac('sha256', $conteudoAssinatura, $this->chaveSecreta, true);
        $assinaturaCodificada = $this->base64UrlCodificar($assinaturaBruta);

        return $conteudoAssinatura . '.' . $assinaturaCodificada;
    }

    /**
     * Valida um token JWT e retorna o payload se legítimo e não-expirado.
     * 
     * @return array<string, mixed>|null
     */
    public function validar(string $token): ?array
    {
        if (strlen($this->chaveSecreta) < 32 || strlen($token) > 8192) {
            return null;
        }
        if (strlen($this->chaveSecreta) < 32 || strlen($token) > 8192) {
            return null;
        }
        $partes = explode('.', trim($token));
        if (count($partes) !== 3) {
            return null;
        }

        [$cabecalhoCodificado, $payloadCodificado, $assinaturaCodificada] = $partes;

        $cabecalho = json_decode($this->base64UrlDecodificar($cabecalhoCodificado), true);
        if (($cabecalho['alg'] ?? null) !== 'HS256') {
            return null;
        }

        // 1. Valida a integridade da assinatura em tempo constante
        $conteudoAssinatura = $cabecalhoCodificado . '.' . $payloadCodificado;
        $assinaturaEsperada = $this->base64UrlCodificar(
            hash_hmac('sha256', $conteudoAssinatura, $this->chaveSecreta, true)
        );

        if (!hash_equals($assinaturaEsperada, $assinaturaCodificada)) {
            return null;
        }

        // 2. Decodifica o payload
        $jsonPayload = $this->base64UrlDecodificar($payloadCodificado);
        if ($jsonPayload === '') {
            return null;
        }

        $dadosPayload = json_decode($jsonPayload, true);
        if (!is_array($dadosPayload)) {
            return null;
        }

        // 3. Valida expiração e janelas temporais
        $agora = time();
        if (!is_int($dadosPayload['exp'] ?? null) || $agora >= $dadosPayload['exp']) {
            return null;
        }

        if (isset($dadosPayload['nbf']) && $agora < (int) $dadosPayload['nbf']) {
            return null;
        }

        return $dadosPayload;
    }

    public function base64UrlCodificar(string $dados): string
    {
        return rtrim(strtr(base64_encode($dados), '+/', '-_'), '=');
    }

    public function base64UrlDecodificar(string $dados): string
    {
        $resto = strlen($dados) % 4;
        if ($resto > 0) {
            $dados .= str_repeat('=', 4 - $resto);
        }

        $resultado = base64_decode(strtr($dados, '-_', '+/'), true);
        return $resultado !== false ? $resultado : '';
    }
}

