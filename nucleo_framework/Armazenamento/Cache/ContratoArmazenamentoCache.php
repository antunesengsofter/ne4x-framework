<?php

declare(strict_types=1);

namespace Nucleo\Armazenamento\Cache;

/**
 * Contrato canônico para drivers de armazenamento em cache O(1).
 */
interface ContratoArmazenamentoCache
{
    /**
     * Recupera um item do cache pela chave.
     */
    public function obter(string $chave, mixed $padrao = null): mixed;

    /**
     * Persiste um item no cache com tempo de vida em segundos (TTL).
     */
    public function definir(string $chave, mixed $valor, int $ttlSegundos = 3600): bool;

    /**
     * Verifica se uma chave existe e ainda é válida.
     */
    public function tem(string $chave): bool;

    /**
     * Remove uma chave do cache.
     */
    public function excluir(string $chave): bool;

    /**
     * Limpa todo o repositório de cache do driver.
     */
    public function limpar(): bool;
}
