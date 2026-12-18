<?php

declare(strict_types=1);

namespace Nucleo\Armazenamento\Cache;

/**
 * Gerenciador Unificado de Cache com Suporte a Multi-Tenant, Tags e Cache-Aside.
 */
class GerenciadorCache
{
    private static ?self $instancia = null;
    private ContratoArmazenamentoCache $driver;

    public function __construct(?ContratoArmazenamentoCache $driver = null)
    {
        $this->driver = $driver ?? new DriverArquivoCache();
    }

    public static function instancia(): self
    {
        if (self::$instancia === null) {
            $tipoDriver = strtolower($_ENV['CACHE_DRIVER'] ?? 'arquivo');
            $driver = match ($tipoDriver) {
                'memoria', 'array' => new DriverMemoriaCache(),
                default => new DriverArquivoCache(),
            };
            self::$instancia = new self($driver);
        }

        return self::$instancia;
    }

    public static function redefinirInstancia(?self $novaInstancia = null): void
    {
        self::$instancia = $novaInstancia;
    }

    public function obterDriver(): ContratoArmazenamentoCache
    {
        return $this->driver;
    }

    public function obter(string $chave, mixed $padrao = null, ?int $idTenant = null): mixed
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        return $this->driver->obter($chaveCompleta, $padrao);
    }

    public function definir(string $chave, mixed $valor, int $ttlSegundos = 3600, ?int $idTenant = null): bool
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        return $this->driver->definir($chaveCompleta, $valor, $ttlSegundos);
    }

    public function tem(string $chave, ?int $idTenant = null): bool
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        return $this->driver->tem($chaveCompleta);
    }

    public function excluir(string $chave, ?int $idTenant = null): bool
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        return $this->driver->excluir($chaveCompleta);
    }

    /**
     * Cache-Aside Pattern O(1): Retorna do cache ou calcula e persiste atômico.
     */
    public function lembrar(string $chave, int $ttlSegundos, callable $gerador, ?int $idTenant = null): mixed
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        $valor = $this->driver->obter($chaveCompleta);

        if ($valor !== null) {
            return $valor;
        }

        $novoValor = $gerador();
        $this->driver->definir($chaveCompleta, $novoValor, $ttlSegundos);

        return $novoValor;
    }

    /**
     * Associa uma chave a uma ou mais tags para invalidação em lote.
     *
     * @param array<string> $tags
     */
    public function salvarComTags(string $chave, mixed $valor, array $tags, int $ttlSegundos = 3600, ?int $idTenant = null): bool
    {
        $chaveCompleta = $this->formatarChave($chave, $idTenant);
        $sucesso = $this->driver->definir($chaveCompleta, $valor, $ttlSegundos);

        if ($sucesso) {
            foreach ($tags as $tag) {
                $chaveTag = "tag_conjunto:{$tag}";
                $chavesAtuais = (array) ($this->driver->obter($chaveTag) ?? []);
                if (!in_array($chaveCompleta, $chavesAtuais, true)) {
                    $chavesAtuais[] = $chaveCompleta;
                    $this->driver->definir($chaveTag, $chavesAtuais, 86400 * 30);
                }
            }
        }

        return $sucesso;
    }

    /**
     * Invalida todas as chaves associadas a uma tag específica.
     */
    public function invalidarTag(string $tag): bool
    {
        $chaveTag = "tag_conjunto:{$tag}";
        $chaves = (array) ($this->driver->obter($chaveTag) ?? []);

        foreach ($chaves as $chave) {
            $this->driver->excluir($chave);
        }

        $this->driver->excluir($chaveTag);
        return true;
    }

    public function formatarChave(string $chave, ?int $idTenant = null): string
    {
        $tenantId = $idTenant ?? 1;
        return "tenant_{$tenantId}:" . trim($chave);
    }
}
