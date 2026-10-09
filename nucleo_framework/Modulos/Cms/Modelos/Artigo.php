<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Modelos;

/**
 * Entidade de Domínio representando um Artigo / Post no CMS.
 */
final class Artigo
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly int $categoriaId,
        public readonly string $titulo,
        public readonly string $slug,
        public readonly string $resumo = '',
        public readonly string $conteudo = '',
        public readonly string $status = 'rascunho', // 'rascunho' ou 'publicado'
        public readonly ?string $publicadoEm = null,
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            categoriaId: (int) ($dados['categoria_id'] ?? 0),
            titulo: (string) ($dados['titulo'] ?? ''),
            slug: (string) ($dados['slug'] ?? ''),
            resumo: (string) ($dados['resumo'] ?? ''),
            conteudo: (string) ($dados['conteudo'] ?? ''),
            status: (string) ($dados['status'] ?? 'rascunho'),
            publicadoEm: isset($dados['publicado_em']) ? (string) $dados['publicado_em'] : null,
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }

    public function estaPublicado(): bool
    {
        return $this->status === 'publicado';
    }
}
