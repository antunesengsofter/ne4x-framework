<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;

final class RepositorioDominios
{
    public static function normalizar(?string $cabecalho): ?string
    {
        $host = strtolower(trim($cabecalho ?? ''));
        $host = preg_replace('/:\d{1,5}$/D', '', $host);
        $host = rtrim((string) $host, '.');
        if (strlen($host) > 253 || !str_contains($host, '.')
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }
        return $host;
    }

    public function empresaPorHost(string $host): ?string
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'SELECT t.slug FROM saas_dominios d JOIN saas_tenants t ON t.id = d.id_tenant WHERE d.host = :host'
        );
        $stmt->execute(['host' => $host]);
        $slug = $stmt->fetchColumn();
        return is_string($slug) ? $slug : null;
    }

    public function cadastrar(int $empresa, string $host): void
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare('INSERT INTO saas_dominios (id_tenant, host) VALUES (:empresa, :host)');
        $stmt->execute(['empresa' => $empresa, 'host' => $host]);
    }
}
