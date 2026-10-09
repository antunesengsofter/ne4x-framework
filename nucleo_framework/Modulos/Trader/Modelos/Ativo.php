<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Trader\Modelos;

/**
 * Entidade de Domínio representando um Ativo Financeiro (Ações, Cripto, Forex).
 */
final class Ativo
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $simbolo,
        public readonly string $nome,
        public readonly string $tipo = 'acao', // 'acao', 'cripto', 'forex', 'indice'
        public readonly bool $ativo = true
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            simbolo: (string) ($dados['simbolo'] ?? ''),
            nome: (string) ($dados['nome'] ?? ''),
            tipo: (string) ($dados['tipo'] ?? 'acao'),
            ativo: (bool) ($dados['ativo'] ?? true)
        );
    }
}
