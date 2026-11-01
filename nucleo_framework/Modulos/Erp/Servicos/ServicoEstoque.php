<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Erp\Servicos;

use DomainException;
use InvalidArgumentException;
use Nucleo\Modulos\Erp\Repositorios\RepositorioEstoque;
use Nucleo\Modulos\Erp\Repositorios\RepositorioProdutos;
use Nucleo\Modulos\Ia\FerramentaIa;

/**
 * Serviço de Negócio para Controle de Movimentações de Estoque e Valoração Kardex.
 */
class ServicoEstoque
{
    public function __construct(
        private ?RepositorioProdutos $repositorioProdutos = null,
        private ?RepositorioEstoque $repositorioEstoque = null
    ) {
        $this->repositorioProdutos = $repositorioProdutos ?? new RepositorioProdutos();
        $this->repositorioEstoque = $repositorioEstoque ?? new RepositorioEstoque();
    }

    /**
     * Registra a entrada de mercadorias no estoque e atualiza o saldo do produto.
     * 
     * @throws InvalidArgumentException Se quantidade for menor ou igual a zero.
     */
    public function registrarEntrada(int $produtoId, float $quantidade, string $motivo = 'Entrada manual'): bool
    {
        if ($quantidade <= 0) {
            throw new InvalidArgumentException("A quantidade de entrada deve ser maior que zero.");
        }

        $produto = $this->repositorioProdutos->buscarEntidadePorId($produtoId);
        if ($produto === null) {
            throw new DomainException("Produto [ID {$produtoId}] não encontrado no catálogo do tenant.");
        }

        return $this->repositorioProdutos->executarTransacional(function () use ($produto, $quantidade, $motivo): bool {
            $this->repositorioEstoque->inserir([
                'produto_id' => $produto->id,
                'tipo' => 'entrada',
                'quantidade' => $quantidade,
                'motivo' => $motivo,
            ]);

            $novoSaldo = $produto->estoqueAtual + $quantidade;
            return $this->repositorioProdutos->atualizarSaldoEstoque($produto->id, $novoSaldo);
        });
    }

    /**
     * Registra a saída de mercadorias com validação de saldo disponível.
     * 
     * @throws DomainException Se o saldo for insuficiente e não for permitido estoque negativo.
     */
    public function registrarSaida(
        int $produtoId,
        float $quantidade,
        string $motivo = 'Saída manual',
        bool $permitirNegativo = false
    ): bool {
        if ($quantidade <= 0) {
            throw new InvalidArgumentException("A quantidade de saída deve ser maior que zero.");
        }

        $produto = $this->repositorioProdutos->buscarEntidadePorId($produtoId);
        if ($produto === null) {
            throw new DomainException("Produto [ID {$produtoId}] não encontrado no catálogo do tenant.");
        }

        if (!$permitirNegativo && ($produto->estoqueAtual < $quantidade)) {
            throw new DomainException(sprintf(
                "Saldo de Estoque Insuficiente: Produto [%s] possui saldo %.2f %s, tentativa de saída: %.2f %s.",
                $produto->nome,
                $produto->estoqueAtual,
                $produto->unidade,
                $quantidade,
                $produto->unidade
            ));
        }

        return $this->repositorioProdutos->executarTransacional(function () use ($produto, $quantidade, $motivo): bool {
            $this->repositorioEstoque->inserir([
                'produto_id' => $produto->id,
                'tipo' => 'saida',
                'quantidade' => $quantidade,
                'motivo' => $motivo,
            ]);

            $novoSaldo = $produto->estoqueAtual - $quantidade;
            return $this->repositorioProdutos->atualizarSaldoEstoque($produto->id, $novoSaldo);
        });
    }

    /**
     * Calcula os totais financeiros e quantidades do inventário em estoque.
     * 
     * @return array<string, float|int>
     */
    #[FerramentaIa(
        nome: 'erp_resumo_financeiro_estoque',
        descricao: 'Calcula o resumo financeiro, total de peças e valoração do estoque de produtos no ERP.',
        modulo: 'erp',
        somenteLeitura: true
    )]
    public function calcularResumoFinanceiroEstoque(): array
    {
        $produtos = $this->repositorioProdutos->listarProdutos();

        $totalItens = count($produtos);
        $totalPecas = 0.0;
        $valorCustoTotal = 0.0;
        $valorVendaTotal = 0.0;

        foreach ($produtos as $p) {
            $totalPecas += $p->estoqueAtual;
            $valorCustoTotal += ($p->custo * $p->estoqueAtual);
            $valorVendaTotal += ($p->precoVenda * $p->estoqueAtual);
        }

        return [
            'total_produtos_distintos' => $totalItens,
            'total_pecas_estoque' => round($totalPecas, 2),
            'valor_custo_total' => round($valorCustoTotal, 2),
            'valor_venda_total' => round($valorVendaTotal, 2),
            'lucro_bruto_projetado' => round($valorVendaTotal - $valorCustoTotal, 2),
        ];
    }

    /**
     * Consulta detalhes e saldo em estoque de um produto pelo seu SKU.
     */
    #[FerramentaIa(
        nome: 'erp_consultar_produto_sku',
        descricao: 'Consulta detalhes, saldo de estoque atual e preço de venda de um produto através do seu código SKU.',
        modulo: 'erp',
        descricoesParametros: ['sku' => 'Código SKU do produto (ex: PRD-100)'],
        somenteLeitura: true
    )]
    public function consultarProdutoPorSku(int $tenantId, string $sku): array
    {
        $produto = $this->repositorioProdutos->buscarPorCodigo($sku);
        if ($produto === null) {
            return [
                'sucesso' => false,
                'mensagem' => "Produto com SKU '{$sku}' não encontrado para o locatário #{$tenantId}.",
            ];
        }

        return [
            'sucesso' => true,
            'id' => $produto->id,
            'codigo' => $produto->codigo,
            'nome' => $produto->nome,
            'estoque_atual' => $produto->estoqueAtual,
            'preco_venda' => $produto->precoVenda,
            'unidade' => $produto->unidade,
        ];
    }
}

