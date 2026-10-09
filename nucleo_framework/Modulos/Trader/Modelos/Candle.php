<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Trader\Modelos;

/**
 * Entidade de Domínio representando um Candle (OHLCV) de Série Temporal.
 */
final class Candle
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly int $ativoId,
        public readonly int $timestamp,
        public readonly float $abertura,
        public readonly float $maxima,
        public readonly float $minima,
        public readonly float $fechamento,
        public readonly float $volume = 0.0
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            ativoId: (int) ($dados['ativo_id'] ?? 0),
            timestamp: (int) ($dados['timestamp'] ?? time()),
            abertura: (float) ($dados['abertura'] ?? 0.0),
            maxima: (float) ($dados['maxima'] ?? 0.0),
            minima: (float) ($dados['minima'] ?? 0.0),
            fechamento: (float) ($dados['fechamento'] ?? 0.0),
            volume: (float) ($dados['volume'] ?? 0.0)
        );
    }

    public function ehAlta(): bool
    {
        return $this->fechamento >= $this->abertura;
    }

    public function amplitude(): float
    {
        return round($this->maxima - $this->minima, 4);
    }

    public function variacaoPercentual(): float
    {
        if ($this->abertura <= 0.0) {
            return 0.0;
        }
        return round((($this->fechamento - $this->abertura) / $this->abertura) * 100, 2);
    }
}
