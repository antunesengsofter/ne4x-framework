<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

/**
 * Gerenciador Seguro de Sessões Web com Proteção Anti-Fixation e Anti-Hijacking.
 */
class GerenciadorSessao
{
    public function iniciar(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }

        if (!headers_sent()) {
            $eHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || !in_array(getenv('APP_ENV'), ['local', 'desenvolvimento', 'testing'], true);
            session_set_cookie_params([
                'lifetime' => 86400,
                'path' => '/',
                'domain' => '',
                'secure' => $eHttps,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
        }

        $sucesso = @session_start();

        if ($sucesso) {
            $this->validarIntegridadeSessao();
        }

        return $sucesso;
    }

    public static function tokenCsrf(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function validarCsrf(mixed $token): bool
    {
        $esperado = $_SESSION['_csrf'] ?? null;
        return is_string($esperado) && is_string($token) && hash_equals($esperado, $token);
    }

    public function regenerar(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return session_regenerate_id(true);
        }

        return false;
    }

    public function obter(string $chave, mixed $padrao = null): mixed
    {
        return $_SESSION[$chave] ?? $padrao;
    }

    public function definir(string $chave, mixed $valor): void
    {
        $_SESSION[$chave] = $valor;
    }

    public function tem(string $chave): bool
    {
        return isset($_SESSION[$chave]);
    }

    public function excluir(string $chave): void
    {
        unset($_SESSION[$chave]);
    }

    public function destruir(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'],
                    ]
                );
            }
            return session_destroy();
        }

        return true;
    }

    private function validarIntegridadeSessao(): void
    {
        $fingerprintAtual = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));

        if (!isset($_SESSION['_seguranca_fingerprint'])) {
            $_SESSION['_seguranca_fingerprint'] = $fingerprintAtual;
            return;
        }

        if (!hash_equals($_SESSION['_seguranca_fingerprint'], $fingerprintAtual)) {
            // Possível sequestro de sessão detectado: invalida imediatamente
            $this->destruir();
            $this->iniciar();
            $_SESSION['_seguranca_fingerprint'] = $fingerprintAtual;
        }
    }
}

