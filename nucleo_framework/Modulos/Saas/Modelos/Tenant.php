<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Modelos;

/**
 * Entidade de Domínio representando um Locatário / Empresa no SaaS.
 */
final class Tenant
{
    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $razaoSocial,
        public readonly string $documento = '',
        public readonly string $email = '',
        public readonly string $status = 'ativo',
        public readonly int $planoId = 1,
        public readonly ?string $criadoEm = null
    ) {
    }

    /**
     * Cria uma instância a partir de array associativo do banco.
     */
    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            slug: (string) ($dados['slug'] ?? ''),
            razaoSocial: (string) ($dados['razao_social'] ?? ''),
            documento: (string) ($dados['documento'] ?? ''),
            email: (string) ($dados['email'] ?? ''),
            status: (string) ($dados['status'] ?? 'ativo'),
            planoId: (int) ($dados['plano_id'] ?? 1),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }

    public function estaAtivo(): bool
    {
        return $this->status === 'ativo';
    }
}
