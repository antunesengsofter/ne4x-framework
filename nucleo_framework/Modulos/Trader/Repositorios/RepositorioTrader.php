<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Trader\Repositorios;

use Nucleo\Modulos\Saas\RepositorioTenantBase;
use Nucleo\Modulos\Trader\Modelos\Ativo;
use Nucleo\Modulos\Trader\Modelos\Candle;
use PDO;

/**
 * Repositório Multi-Tenant de Ativos e Séries Históricas de Candles.
 */
class RepositorioTrader extends RepositorioTenantBase
{
    protected string $tabela = 'trader_ativos';

    protected array $camposPermitidos = [
        'simbolo',
        'nome',
        'tipo',
        'ativo',
    ];

    /**
     * Localiza um ativo pelo símbolo negociado (ex: PETR4, BTCUSD).
     */
    public function buscarPorSimbolo(string $simbolo): ?Ativo
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE simbolo = :simbolo AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':simbolo', strtoupper(trim($simbolo)));
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Ativo::deArray($dados) : null;
    }

    /**
     * Lista todos os ativos cadastrados pelo tenant.
     * 
     * @return list<Ativo>
     */
    public function listarAtivos(): array
    {
        $linhas = $this->buscarTodos([], 100, 0);
        return array_map(static fn(array $l): Ativo => Ativo::deArray($l), $linhas);
    }

    /**
     * Registra um novo candle na série temporal do ativo.
     */
    public function registrarCandle(
        int $ativoId,
        int $timestamp,
        float $abertura,
        float $maxima,
        float $minima,
        float $fechamento,
        float $volume = 0.0
    ): int {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "INSERT INTO trader_candles (id_tenant, ativo_id, timestamp, abertura, maxima, minima, fechamento, volume)
                VALUES (:tenant_id, :ativo_id, :ts, :abertura, :maxima, :minima, :fechamento, :volume)";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':ativo_id', $ativoId, PDO::PARAM_INT);
        $stmt->bindValue(':ts', $timestamp, PDO::PARAM_INT);
        $stmt->bindValue(':abertura', $abertura);
        $stmt->bindValue(':maxima', $maxima);
        $stmt->bindValue(':minima', $minima);
        $stmt->bindValue(':fechamento', $fechamento);
        $stmt->bindValue(':volume', $volume);
        $stmt->execute();

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * Retorna a série histórica de candles do ativo ordenada cronologicamente.
     * 
     * @return list<Candle>
     */
    public function listarCandles(int $ativoId, int $limite = 100): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM (
                    SELECT * FROM trader_candles 
                    WHERE ativo_id = :ativo_id AND id_tenant = :tenant_id 
                    ORDER BY timestamp DESC 
                    LIMIT :limite
                ) AS ultimos ORDER BY timestamp ASC";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':ativo_id', $ativoId, PDO::PARAM_INT);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $l): Candle => Candle::deArray($l), $linhas);
    }
}
