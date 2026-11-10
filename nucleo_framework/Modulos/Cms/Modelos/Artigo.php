<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Modelos;

/**
 * Entidade de Domínio representando um Artigo / Post no CMS (POO pt-BR).
 */
final class Artigo
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly int $idTenant = 1,
        public readonly int $categoriaId = 1,
        public readonly string $titulo = '',
        public readonly string $slug = '',
        public readonly string $resumo = '',
        public readonly ?string $imagemDestaque = null,
        public readonly string $autor = 'Equipe Ne4x',
        public readonly int $tempoLeituraMinutos = 3,
        public readonly string $conteudo = '',
        public readonly string $status = 'rascunho', // 'rascunho' ou 'publicado'
        public readonly ?string $publicadoEm = null,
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
            categoriaId: (int) ($dados['categoria_id'] ?? 0),
            titulo: (string) ($dados['titulo'] ?? ''),
            slug: (string) ($dados['slug'] ?? ''),
            resumo: (string) ($dados['resumo'] ?? ''),
            imagemDestaque: isset($dados['imagem_destaque']) && trim((string)$dados['imagem_destaque']) !== '' ? (string)$dados['imagem_destaque'] : null,
            autor: (string) ($dados['autor'] ?? 'Equipe Ne4x'),
            tempoLeituraMinutos: (int) ($dados['tempo_leitura_minutos'] ?? 3),
            conteudo: (string) ($dados['conteudo'] ?? ''),
            status: (string) ($dados['status'] ?? 'rascunho'),
            publicadoEm: isset($dados['publicado_em']) ? (string) $dados['publicado_em'] : null,
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null,
            atualizadoEm: isset($dados['atualizado_em']) ? (string) $dados['atualizado_em'] : null,
            excluidoEm: isset($dados['excluido_em']) ? (string) $dados['excluido_em'] : null
        );
    }

    public function estaPublicado(): bool
    {
        return $this->status === 'publicado' && $this->excluidoEm === null;
    }
}
