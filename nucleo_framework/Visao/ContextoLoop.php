<?php

declare(strict_types=1);

namespace Nucleo\Visao;

use Countable;

/**
 * Objeto de Controle de Iteração para Estruturas de Repetição do Template.
 * 
 * Inspirado nas melhores práticas do Laravel Blade e Symfony Twig.
 * Fornece metadados ricos e seguros sobre o ciclo atual de repetição.
 */
class ContextoLoop
{
    public int $indice = 0;
    public int $iteracao = 1;
    public int $total = 0;
    public bool $primeiro = true;
    public bool $ultimo = false;
    public bool $par = false;
    public bool $impar = true;
    public int $restante = 0;
    public ?ContextoLoop $pai = null;

    /**
     * @param iterable|int $itens Coleção ou contagem de itens
     * @param ContextoLoop|null $pai Loop pai para estruturas aninhadas
     */
    public function __construct(iterable|int $itens, ?ContextoLoop $pai = null)
    {
        $this->pai = $pai;

        if (is_int($itens)) {
            $this->total = max(0, $itens);
        } elseif (is_array($itens)) {
            $this->total = count($itens);
        } elseif ($itens instanceof Countable) {
            $this->total = count($itens);
        } elseif (is_iterable($itens)) {
            $this->total = iterator_count($itens);
        }

        $this->restante = $this->total > 0 ? $this->total - 1 : 0;
        $this->ultimo = $this->total <= 1;
    }

    /**
     * Avança para a próxima iteração do laço.
     */
    public function avancar(): void
    {
        $this->indice++;
        $this->iteracao++;
        $this->primeiro = false;
        $this->ultimo = ($this->iteracao >= $this->total);
        $this->par = ($this->iteracao % 2 === 0);
        $this->impar = !$this->par;
        $this->restante = max(0, $this->total - $this->iteracao);
    }

    /**
     * Suporte bilíngue e aliases fluentes para compatibilidade total.
     */
    public function __get(string $propriedade): mixed
    {
        return match (strtolower($propriedade)) {
            'index' => $this->indice,
            'iteration' => $this->iteracao,
            'first' => $this->primeiro,
            'last' => $this->ultimo,
            'count', 'length' => $this->total,
            'even' => $this->par,
            'odd' => $this->impar,
            'remaining' => $this->restante,
            'parent' => $this->pai,
            default => null,
        };
    }

    public function __isset(string $propriedade): bool
    {
        return in_array(strtolower($propriedade), [
            'index', 'iteration', 'first', 'last', 'count', 'length',
            'even', 'odd', 'remaining', 'parent'
        ], true);
    }
}
