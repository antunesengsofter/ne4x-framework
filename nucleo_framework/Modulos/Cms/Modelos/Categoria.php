<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Modelos;

/**
 * Entidade de Domínio representando uma Categoria de Conteúdo no CMS.
 */
final class Categoria
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $nome,
        public readonly string $slug,
        public readonly string $descricao = ''
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            nome: (string) ($dados['nome'] ?? ''),
            slug: (string) ($dados['slug'] ?? ''),
            descricao: (string) ($dados['descricao'] ?? '')
        );
    }
}
