<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia;

use Closure;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionMethod;
use Regras\CompiladorReflexaoFerramenta;
use Regras\FormatadorProvedoresIa;
use RuntimeException;

/**
 * Registro, Compilador de Cache O(1) e Despachante Seguro de Tool Calling Multi-Tenant.
 *
 * Delega a compilação por Reflection para Regras\CompiladorReflexaoFerramenta e a
 * formatação multi-provedor para Regras\FormatadorProvedoresIa.
 */
final class RegistroFerramentasIa
{
    /** @var array<string, array<string, mixed>> */
    private array $mapaFerramentas = [];

    /** @var array<string, Closure(): object|object> */
    private array $fabricasServicos = [];

    /**
     * @param class-string $classe
     */
    public function registrarServico(string $classe, ?object $fabricaLazy = null, bool $compilarAgora = true): void
    {
        if ($fabricaLazy !== null) {
            $this->fabricasServicos[$classe] = $fabricaLazy;
        }

        if (!$compilarAgora) {
            return;
        }

        $reflexaoClasse = new ReflectionClass($classe);

        foreach ($reflexaoClasse->getMethods(ReflectionMethod::IS_PUBLIC) as $metodo) {
            $atributos = $metodo->getAttributes(FerramentaIa::class);
            if ($atributos === []) {
                continue;
            }

            /** @var FerramentaIa $meta */
            $meta = $atributos[0]->newInstance();
            $this->mapaFerramentas[$meta->nome] = CompiladorReflexaoFerramenta::compilarAssinaturaMetodo($classe, $metodo, $meta);
        }
    }

    public function salvarCacheCompilado(string $caminhoArquivoCache): void
    {
        $diretorio = dirname($caminhoArquivoCache);
        if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
            throw new RuntimeException("Não foi possível criar diretório de cache: {$diretorio}");
        }

        $exportado = var_export($this->mapaFerramentas, true);
        $codigoPhp = "<?php\n\ndeclare(strict_types=1);\n\nreturn {$exportado};\n";
        file_put_contents($caminhoArquivoCache, $codigoPhp, LOCK_EX);
    }

    public function carregarDeCacheCompilado(string $caminhoArquivoCache): bool
    {
        if (!is_file($caminhoArquivoCache)) {
            return false;
        }

        $dados = require $caminhoArquivoCache;
        if (!is_array($dados)) {
            return false;
        }

        $this->mapaFerramentas = $dados;
        return true;
    }

    /**
     * @param array<int, string>|null $modulosPermitidos
     * @return array<int, array<string, mixed>>
     */
    public function exportarDeclaracoesParaProvedor(
        string $provedor = 'openai',
        ?array $modulosPermitidos = null,
        bool $apenasLeitura = false
    ): array {
        return FormatadorProvedoresIa::exportarParaProvedor(
            $this->mapaFerramentas,
            $provedor,
            $modulosPermitidos,
            $apenasLeitura
        );
    }

    /**
     * @param array<int, string>|null $modulosPermitidos
     * @return array<int, array{name: string, description: string, inputSchema: array<string, mixed>}>
     */
    public function exportarSchemaMcp(?array $modulosPermitidos = null, bool $apenasLeitura = false): array
    {
        return FormatadorProvedoresIa::exportarParaMcp(
            $this->mapaFerramentas,
            $modulosPermitidos,
            $apenasLeitura
        );
    }

    /**
     * @param array<string, mixed>    $argumentosLlm
     * @param array<int, string>|null $modulosPermitidos
     */
    public function executar(
        string $nomeFerramenta,
        array $argumentosLlm,
        int $tenantId,
        ?array $modulosPermitidos = null
    ): mixed {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('Execução de ferramenta bloqueada: tenant_id inválido.');
        }

        if (!isset($this->mapaFerramentas[$nomeFerramenta])) {
            throw new InvalidArgumentException("Ferramenta de IA não registrada: '{$nomeFerramenta}'.");
        }

        $meta = $this->mapaFerramentas[$nomeFerramenta];

        if ($modulosPermitidos !== null && !in_array($meta['modulo'], $modulosPermitidos, true)) {
            throw new RuntimeException(
                "O plano atual do Tenant #{$tenantId} não possui permissão para acionar o módulo '{$meta['modulo']}'."
            );
        }

        $instancia = $this->resolverInstanciaServico((string) $meta['classe']);
        $argumentosPosicionais = [];

        foreach ((array) $meta['parametros_ordem'] as $param) {
            $nomeParam = (string) $param['nome'];

            if ($nomeParam === 'tenantId' || $nomeParam === 'tenant_id') {
                $argumentosPosicionais[] = $tenantId;
                continue;
            }

            if (array_key_exists($nomeParam, $argumentosLlm)) {
                $argumentosPosicionais[] = CompiladorReflexaoFerramenta::coagirTipoParametro($argumentosLlm[$nomeParam], (string) $param['tipo_php']);
            } elseif (!$param['obrigatorio']) {
                $argumentosPosicionais[] = $param['padrao'];
            } else {
                throw new InvalidArgumentException(
                    "Parâmetro obrigatório '{$nomeParam}' ausente na chamada da ferramenta '{$nomeFerramenta}'."
                );
            }
        }

        return $instancia->{$meta['metodo']}(...$argumentosPosicionais);
    }

    /** @return array<string, mixed> */
    public function obterMapaFerramentas(): array
    {
        return $this->mapaFerramentas;
    }

    private function resolverInstanciaServico(string $classe): object
    {
        if (isset($this->fabricasServicos[$classe])) {
            $fabrica = $this->fabricasServicos[$classe];
            if ($fabrica instanceof Closure) {
                return $fabrica();
            }
            if (is_object($fabrica)) {
                return $fabrica;
            }
        }

        return new $classe();
    }
}
