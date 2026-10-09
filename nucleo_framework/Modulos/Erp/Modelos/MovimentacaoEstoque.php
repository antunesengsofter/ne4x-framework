<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Modelos;

/**
 * Entidade de Domínio representando uma Movimentação de Estoque (Kardex).
 */
final class MovimentacaoEstoque
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly int $produtoId,
        public readonly string $tipo, // 'entrada' ou 'saida'
        public readonly float $quantidade,
        public readonly string $motivo = '',
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            produtoId: (int) ($dados['produto_id'] ?? 0),
            tipo: (string) ($dados['tipo'] ?? 'entrada'),
            quantidade: (float) ($dados['quantidade'] ?? 0.0),
            motivo: (string) ($dados['motivo'] ?? ''),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }
}
