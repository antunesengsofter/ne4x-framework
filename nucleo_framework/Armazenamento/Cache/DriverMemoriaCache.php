<?php

declare(strict_types=1);

namespace Nucleo\Armazenamento\Cache;

/**
 * Driver de Cache em Memória Volátil (Array PHP).
 *
 * Ideal para testes, ciclo de vida único da requisição e workers de alta frequência.
 */
class DriverMemoriaCache implements ContratoArmazenamentoCache
{
    /**
     * @var array<string, array{valor: mixed, expira_em: int}>
     */
    private array $armazenamento = [];

    public function obter(string $chave, mixed $padrao = null): mixed
    {
        if (!$this->tem($chave)) {
            return $padrao;
        }

        return $this->armazenamento[$chave]['valor'];
    }

    public function definir(string $chave, mixed $valor, int $ttlSegundos = 3600): bool
    {
        $expiraEm = $ttlSegundos !== 0 ? time() + $ttlSegundos : 0;
        $this->armazenamento[$chave] = [
            'valor' => $valor,
            'expira_em' => $expiraEm,
        ];

        return true;
    }

    public function tem(string $chave): bool
    {
        if (!isset($this->armazenamento[$chave])) {
            return false;
        }

        $registro = $this->armazenamento[$chave];
        if ($registro['expira_em'] > 0 && time() > $registro['expira_em']) {
            unset($this->armazenamento[$chave]);
            return false;
        }

        return true;
    }

    public function excluir(string $chave): bool
    {
        unset($this->armazenamento[$chave]);
        return true;
    }

    public function limpar(): bool
    {
        $this->armazenamento = [];
        return true;
    }
}
