<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Modelos;

/**
 * Entidade de Domínio representando um Contato / Cliente no CRM.
 */
final class Contato
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $nome,
        public readonly string $email,
        public readonly string $telefone = '',
        public readonly string $cargo = '',
        public readonly string $empresaNome = '',
        public readonly string $status = 'prospect',
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            nome: (string) ($dados['nome'] ?? ''),
            email: (string) ($dados['email'] ?? ''),
            telefone: (string) ($dados['telefone'] ?? ''),
            cargo: (string) ($dados['cargo'] ?? ''),
            empresaNome: (string) ($dados['empresa_nome'] ?? ''),
            status: (string) ($dados['status'] ?? 'prospect'),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }
}
