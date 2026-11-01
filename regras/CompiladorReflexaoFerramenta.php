<?php

declare(strict_types=1);

namespace Regras;

use Nucleo\Modulos\Ia\FerramentaIa;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Compilador de Assinaturas PHP e Blindagem Anti-Prompt-Injection para Tool Calling (Camada regras/).
 *
 * Inspeciona métodos anotados com #[FerramentaIa], oculta o parâmetro $tenantId / $tenant_id
 * do JSON Schema público enviado aos LLMs e realiza coerção segura de tipos escalares.
 */
final class CompiladorReflexaoFerramenta
{
    /**
     * Compila os metadados e o JSON Schema de um método público anotado com #[FerramentaIa].
     *
     * @param class-string $nomeClasseServico
     * @return array{
     *   nome: string,
     *   descricao: string,
     *   modulo: string,
     *   somente_leitura: bool,
     *   classe: string,
     *   metodo: string,
     *   requer_tenant_id: bool,
     *   parametros_ordem: array<int, array{nome: string, tipo_php: string, obrigatorio: bool, padrao: mixed}>,
     *   schema_json: array<string, mixed>
     * }
     */
    public static function compilarAssinaturaMetodo(
        string $nomeClasseServico,
        ReflectionMethod $metodoReflexao,
        FerramentaIa $metadadosAtributo
    ): array {
        $parametrosOrdem = [];
        $propriedadesJson = [];
        $obrigatoriosJson = [];
        $requerTenantId = false;

        foreach ($metodoReflexao->getParameters() as $parametroMetodo) {
            $nomeParametro = $parametroMetodo->getName();
            $tipoReflexao = $parametroMetodo->getType();

            $tipoPhp = 'string';
            if ($tipoReflexao instanceof ReflectionNamedType) {
                $tipoPhp = $tipoReflexao->getName();
            }

            $ehObrigatorio = !$parametroMetodo->isOptional();
            $valorPadrao = $parametroMetodo->isDefaultValueAvailable()
                ? $parametroMetodo->getDefaultValue()
                : null;

            if ($nomeParametro === 'tenantId' || $nomeParametro === 'tenant_id') {
                $requerTenantId = true;
                $parametrosOrdem[] = [
                    'nome' => $nomeParametro,
                    'tipo_php' => 'int',
                    'obrigatorio' => true,
                    'padrao' => null,
                ];
                continue;
            }

            $parametrosOrdem[] = [
                'nome' => $nomeParametro,
                'tipo_php' => $tipoPhp,
                'obrigatorio' => $ehObrigatorio,
                'padrao' => $valorPadrao,
            ];

            $schemaPropriedade = self::mapearTipoPhpParaJsonSchema($tipoPhp);
            if (isset($metadadosAtributo->descricoesParametros[$nomeParametro])) {
                $schemaPropriedade['description'] = $metadadosAtributo->descricoesParametros[$nomeParametro];
            }

            $propriedadesJson[$nomeParametro] = $schemaPropriedade;

            if ($ehObrigatorio) {
                $obrigatoriosJson[] = $nomeParametro;
            }
        }

        $schemaJson = [
            'type' => 'object',
            'properties' => $propriedadesJson,
        ];

        if ($obrigatoriosJson !== []) {
            $schemaJson['required'] = $obrigatoriosJson;
        }

        return [
            'nome' => $metadadosAtributo->nome,
            'descricao' => $metadadosAtributo->descricao,
            'modulo' => $metadadosAtributo->modulo,
            'somente_leitura' => $metadadosAtributo->somenteLeitura,
            'classe' => $nomeClasseServico,
            'metodo' => $metodoReflexao->getName(),
            'requer_tenant_id' => $requerTenantId,
            'parametros_ordem' => $parametrosOrdem,
            'schema_json' => $schemaJson,
        ];
    }

    /**
     * Converte o tipo escalar do PHP para o tipo correspondente no JSON Schema Draft-07.
     *
     * @return array<string, string>
     */
    public static function mapearTipoPhpParaJsonSchema(string $tipoPhp): array
    {
        return match ($tipoPhp) {
            'int' => ['type' => 'integer'],
            'float' => ['type' => 'number'],
            'bool' => ['type' => 'boolean'],
            'array' => ['type' => 'array'],
            default => ['type' => 'string'],
        };
    }

    /**
     * Coage o valor dinâmico decodificado do JSON do LLM para o tipo estrito esperado pelo método PHP.
     */
    public static function coagirTipoParametro(mixed $valorRecebido, string $tipoPhpEsperado): mixed
    {
        return match ($tipoPhpEsperado) {
            'int' => (int) $valorRecebido,
            'float' => (float) $valorRecebido,
            'bool' => (bool) $valorRecebido,
            'string' => (string) $valorRecebido,
            'array' => is_array($valorRecebido) ? $valorRecebido : [$valorRecebido],
            default => $valorRecebido,
        };
    }
}

