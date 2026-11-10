<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

/**
 * Gerenciador Seguro de Sessões Web com Proteção Anti-Fixation e Anti-Hijacking.
 */
class GerenciadorSessao
{
    private static bool $iniciada = false;

    public function __construct()
    {
        $this->iniciar();
    }

    public function iniciar(): bool
    {
        if (self::$iniciada || session_status() === PHP_SESSION_ACTIVE) {
            self::$iniciada = true;
            return true;
        }

        if (!headers_sent()) {
            $eHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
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
        self::$iniciada = $sucesso;

        if ($sucesso) {
            $this->validarIntegridadeSessao();
        }

        return $sucesso;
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
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            self::$iniciada = false;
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

