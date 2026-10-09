<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Trader\Servicos;

use Nucleo\Modulos\Trader\Modelos\Candle;
use Nucleo\Modulos\Trader\Repositorios\RepositorioTrader;

/**
 * Serviço de Cálculo de Indicadores Gráficos (Médias Móveis, Volatilidade) e Resumo de Mercado.
 */
class ServicoAnaliseGrafica
{
    public function __construct(
        private readonly RepositorioTrader $repositorioTrader
    ) {
    }

    /**
     * Calcula a Média Móvel Simples (SMA - Simple Moving Average) para a série temporal.
     * 
     * @param list<Candle> $candles
     * @return list<array{timestamp: int, sma: float}>
     */
    public function calcularMediaMovelSimples(array $candles, int $periodo = 9): array
    {
        $total = count($candles);
        if ($total < $periodo || $periodo <= 0) {
            return [];
        }

        $resultado = [];
        for ($i = $periodo - 1; $i < $total; $i++) {
            $soma = 0.0;
            for ($j = $i - $periodo + 1; $j <= $i; $j++) {
                $soma += $candles[$j]->fechamento;
            }
            $resultado[] = [
                'timestamp' => $candles[$i]->timestamp,
                'sma' => round($soma / $periodo, 4),
            ];
        }

        return $resultado;
    }

    /**
     * Retorna a visão consolidada do ativo com o último candle e indicadores rápidos.
     * 
     * @return array<string, mixed>
     */
    public function consolidarResumoAtivo(int $ativoId): array
    {
        $candles = $this->repositorioTrader->listarCandles($ativoId, 50);
        if (empty($candles)) {
            return [
                'ativo_id' => $ativoId,
                'total_candles' => 0,
                'ultimo_preco' => 0.0,
                'variacao_pct' => 0.0,
            ];
        }

        $ultimoCandle = end($candles);
        $sma9 = $this->calcularMediaMovelSimples($candles, 9);
        $ultimaSma = !empty($sma9) ? end($sma9)['sma'] : $ultimoCandle->fechamento;

        return [
            'ativo_id' => $ativoId,
            'total_candles' => count($candles),
            'ultimo_preco' => $ultimoCandle->fechamento,
            'maxima' => $ultimoCandle->maxima,
            'minima' => $ultimoCandle->minima,
            'amplitude' => $ultimoCandle->amplitude(),
            'variacao_pct' => $ultimoCandle->variacaoPercentual(),
            'alta' => $ultimoCandle->ehAlta(),
            'sma_9' => $ultimaSma,
        ];
    }
}
