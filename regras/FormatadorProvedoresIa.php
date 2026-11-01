<?php

declare(strict_types=1);

namespace Regras;

/**
 * Formatador Multi-Provedor de Declarações de Ferramentas de IA (Camada regras/).
 *
 * Converte o mapa interno de ferramentas compiladas para os contratos exigidos por
 * OpenAI/Groq, Google Gemini, Anthropic Claude e Model Context Protocol (MCP).
 */
final class FormatadorProvedoresIa
{
    /**
     * Exporta as declarações das ferramentas para o provedor especificado ('openai', 'gemini' ou 'anthropic').
     *
     * @param array<string, array<string, mixed>> $mapaFerramentas
     * @param array<int, string>|null             $modulosPermitidos
     * @return array<int, array<string, mixed>>
     */
    public static function exportarParaProvedor(
        array $mapaFerramentas,
        string $nomeProvedor = 'openai',
        ?array $modulosPermitidos = null,
        bool $apenasSomenteLeitura = false
    ): array {
        $listaDeclaracoes = [];

        foreach ($mapaFerramentas as $definicaoFerramenta) {
            if ($modulosPermitidos !== null && !in_array($definicaoFerramenta['modulo'], $modulosPermitidos, true)) {
                continue;
            }

            if ($apenasSomenteLeitura && !$definicaoFerramenta['somente_leitura']) {
                continue;
            }

            $listaDeclaracoes[] = match ($nomeProvedor) {
                'anthropic' => [
                    'name' => $definicaoFerramenta['nome'],
                    'description' => $definicaoFerramenta['descricao'],
                    'input_schema' => $definicaoFerramenta['schema_json'],
                ],
                'gemini' => [
                    'name' => $definicaoFerramenta['nome'],
                    'description' => $definicaoFerramenta['descricao'],
                    'parameters' => $definicaoFerramenta['schema_json'],
                ],
                default => [
                    'type' => 'function',
                    'function' => [
                        'name' => $definicaoFerramenta['nome'],
                        'description' => $definicaoFerramenta['descricao'],
                        'parameters' => $definicaoFerramenta['schema_json'],
                    ],
                ],
            };
        }

        return $listaDeclaracoes;
    }

    /**
     * Exporta o catálogo de ferramentas no padrão oficial Model Context Protocol (MCP tools/list).
     *
     * @param array<string, array<string, mixed>> $mapaFerramentas
     * @param array<int, string>|null             $modulosPermitidos
     * @return array<int, array{name: string, description: string, inputSchema: array<string, mixed>}>
     */
    public static function exportarParaMcp(
        array $mapaFerramentas,
        ?array $modulosPermitidos = null,
        bool $apenasSomenteLeitura = false
    ): array {
        $ferramentasMcp = [];

        foreach ($mapaFerramentas as $definicaoFerramenta) {
            if ($modulosPermitidos !== null && !in_array($definicaoFerramenta['modulo'], $modulosPermitidos, true)) {
                continue;
            }

            if ($apenasSomenteLeitura && !$definicaoFerramenta['somente_leitura']) {
                continue;
            }

            $ferramentasMcp[] = [
                'name' => (string) $definicaoFerramenta['nome'],
                'description' => (string) $definicaoFerramenta['descricao'],
                'inputSchema' => (array) $definicaoFerramenta['schema_json'],
            ];
        }

        return $ferramentasMcp;
    }
}

