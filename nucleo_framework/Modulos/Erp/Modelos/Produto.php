<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Modelos;

/**
 * Entidade de Domínio representando um Produto no ERP.
 */
final class Produto
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $codigo,
        public readonly string $nome,
        public readonly float $precoVenda,
        public readonly float $custo = 0.0,
        public readonly float $estoqueAtual = 0.0,
        public readonly float $estoqueMinimo = 0.0,
        public readonly string $unidade = 'UN',
        public readonly bool $ativo = true,
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            codigo: (string) ($dados['codigo'] ?? ''),
            nome: (string) ($dados['nome'] ?? ''),
            precoVenda: (float) ($dados['preco_venda'] ?? 0.0),
            custo: (float) ($dados['custo'] ?? 0.0),
            estoqueAtual: (float) ($dados['estoque_atual'] ?? 0.0),
            estoqueMinimo: (float) ($dados['estoque_minimo'] ?? 0.0),
            unidade: (string) ($dados['unidade'] ?? 'UN'),
            ativo: (bool) ($dados['ativo'] ?? true),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }

    /**
     * Informa se o estoque atual está em nível de alerta (abaixo ou igual ao mínimo).
     */
    public function estaAbaixoDoMinimo(): bool
    {
        return $this->estoqueMinimo > 0 && $this->estoqueAtual <= $this->estoqueMinimo;
    }

    /**
     * Margem de lucro bruta unitária (preço de venda - custo).
     */
    public function margemBruta(): float
    {
        return round($this->precoVenda - $this->custo, 2);
    }
}
