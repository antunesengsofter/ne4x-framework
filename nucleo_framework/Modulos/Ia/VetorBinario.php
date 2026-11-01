<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia;

use InvalidArgumentException;

/**
 * Motor Vetorial Binário IEEE 754 (Float32) e Fragmentador RAG para Hospedagem Compartilhada.
 *
 * Projetado para o ne4x-framework (PHP 8.2+):
 * - Reduz o tamanho do embedding em ~68% comparado a JSON (1536 floats = exatos 6.144 bytes).
 * - Pré-normalização L2 na gravação: transforma Similaridade de Cosseno em simples Produto Escalar,
 *   eliminando raízes quadradas (sqrt) e metade das multiplicações durante a busca.
 * - Suporte a truncamento Matryoshka (ex: 1536 -> 512 ou 256 dimensões) para planos SaaS de entrada.
 */
final class VetorBinario
{
    /**
     * Normaliza o vetor pela norma L2 (comprimento unitário = 1.0) e compacta em binário float32.
     *
     * @param array<int, float|int> $vetor
     */
    public static function compactarNormalizado(array $vetor): string
    {
        $normalizado = self::normalizarL2($vetor);
        return pack('f*', ...$normalizado);
    }

    /**
     * Compacta um vetor numérico diretamente em string binária IEEE 754 (4 bytes por dimensão).
     *
     * @param array<int, float|int> $vetor
     */
    public static function compactar(array $vetor): string
    {
        if ($vetor === []) {
            throw new InvalidArgumentException('O vetor de embedding não pode estar vazio.');
        }

        return pack('f*', ...array_map('floatval', $vetor));
    }

    /**
     * Descompacta um BLOB binário IEEE 754 em um array indexado de floats.
     *
     * @return array<int, float>
     */
    public static function descompactar(string $blobBinario): array
    {
        if ($blobBinario === '' || (strlen($blobBinario) % 4) !== 0) {
            throw new InvalidArgumentException('BLOB vetorial inválido ou corrompido (tamanho não é múltiplo de 4 bytes).');
        }

        /** @var array<int, float>|false $descompactado */
        $descompactado = unpack('f*', $blobBinario);
        if ($descompactado === false) {
            throw new InvalidArgumentException('Falha ao descompactar vetor binário.');
        }

        return array_values($descompactado);
    }

    /**
     * Normaliza um vetor para norma unitária L2 (||v|| = 1.0).
     *
     * @param array<int, float|int> $vetor
     * @return array<int, float>
     */
    public static function normalizarL2(array $vetor): array
    {
        if ($vetor === []) {
            throw new InvalidArgumentException('Não é possível normalizar um vetor vazio.');
        }

        $somaQuadrados = 0.0;
        foreach ($vetor as $valor) {
            $f = (float) $valor;
            $somaQuadrados += $f * $f;
        }

        $norma = sqrt($somaQuadrados);
        if ($norma <= 1e-12) {
            return array_fill(0, count($vetor), 0.0);
        }

        $inversoNorma = 1.0 / $norma;
        $resultado = [];
        foreach ($vetor as $valor) {
            $resultado[] = ((float) $valor) * $inversoNorma;
        }

        return $resultado;
    }

    /**
     * Calcula o Produto Escalar rápido entre um vetor em memória (já normalizado)
     * e um BLOB binário salvo no MySQL (também normalizado na gravação).
     *
     * @param array<int, float> $vetorConsultaNormalizado
     */
    public static function similaridadeRapidaBlob(array $vetorConsultaNormalizado, string $blobBancoNormalizado): float
    {
        /** @var array<int, float>|false $vetorBanco */
        $vetorBanco = unpack('f*', $blobBancoNormalizado);
        if ($vetorBanco === false) {
            return 0.0;
        }

        $produtoEscalar = 0.0;
        $tamanho = count($vetorConsultaNormalizado);

        // unpack() retorna índices baseados em 1 (1-based)
        for ($i = 0; $i < $tamanho; $i++) {
            $produtoEscalar += $vetorConsultaNormalizado[$i] * ($vetorBanco[$i + 1] ?? 0.0);
        }

        return $produtoEscalar;
    }

    /**
     * Calcula a Similaridade de Cosseno tradicional entre dois vetores arbitrários.
     *
     * @param array<int, float|int> $a
     * @param array<int, float|int> $b
     */
    public static function similaridadeCosseno(array $a, array $b): float
    {
        $tamanhoA = count($a);
        if ($tamanhoA === 0 || $tamanhoA !== count($b)) {
            throw new InvalidArgumentException('Os vetores devem ter o mesmo número não-nulo de dimensões.');
        }

        $dot = 0.0;
        $normaA = 0.0;
        $normaB = 0.0;

        for ($i = 0; $i < $tamanhoA; $i++) {
            $valA = (float) $a[$i];
            $valB = (float) $b[$i];

            $dot += $valA * $valB;
            $normaA += $valA * $valA;
            $normaB += $valB * $valB;
        }

        $denominador = sqrt($normaA) * sqrt($normaB);
        if ($denominador <= 1e-12) {
            return 0.0;
        }

        return $dot / $denominador;
    }

    /**
     * Trunca um vetor Matryoshka para um subespaço menor e re-normaliza para norma unitária.
     *
     * @param array<int, float|int> $vetorOriginal
     * @return array<int, float>
     */
    public static function reduzirMatryoshka(array $vetorOriginal, int $novasDimensoes): array
    {
        if ($novasDimensoes <= 0 || $novasDimensoes > count($vetorOriginal)) {
            throw new InvalidArgumentException('Novas dimensões inválidas para truncamento Matryoshka.');
        }

        $subVetor = array_slice($vetorOriginal, 0, $novasDimensoes);
        return self::normalizarL2($subVetor);
    }
}
