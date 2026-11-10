<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Modelos;

/**
 * Entidade de Domínio representando uma Categoria de Conteúdo no CMS (POO pt-BR).
 */
final class Categoria
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly int $idTenant = 1,
        public readonly string $nome = '',
        public readonly string $slug = '',
        public readonly string $descricao = '',
        public readonly ?string $criadoEm = null,
        public readonly ?string $atualizadoEm = null,
        public readonly ?string $excluidoEm = null
    ) {
    }

    /**
     * @param array<string, mixed> $dados
     */
    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            nome: (string) ($dados['nome'] ?? ''),
            slug: (string) ($dados['slug'] ?? ''),
            descricao: (string) ($dados['descricao'] ?? ''),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null,
            atualizadoEm: isset($dados['atualizado_em']) ? (string) $dados['atualizado_em'] : null,
            excluidoEm: isset($dados['excluido_em']) ? (string) $dados['excluido_em'] : null
        );
    }
}
