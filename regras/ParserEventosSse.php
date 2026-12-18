<?php

declare(strict_types=1);

namespace Regras;

/**
 * Parser Determinístico em O(1) de Linhas Server-Sent Events (SSE) e Estimador de Tokens (Camada regras/).
 *
 * Normaliza deltas de OpenAI/Groq/OpenRouter, Anthropic Claude e Google Gemini
 * sem acoplamento com cURL ou transporte de rede.
 */
final class ParserEventosSse
{
    /**
     * Interpreta uma linha do protocolo SSE ("data: {...}") em tempo constante O(1).
     *
     * @return array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}|null
     */
    public static function interpretarLinhaSse(string $linhaBrutaSse, string $nomeProvedor = 'openai', bool $aguardarUso = false): ?array
    {
        if (!str_starts_with($linhaBrutaSse, 'data:')) {
            return null;
        }

        $conteudoDataJson = ltrim(substr($linhaBrutaSse, 5));
        if ($conteudoDataJson === '') {
            return null;
        }

        if ($conteudoDataJson === '[DONE]') {
            return [
                'texto' => '',
                'tokens_estimados' => 0,
                'finalizado' => true,
                'bruto' => ['done' => true],
            ];
        }

        if (function_exists('json_validate') && !json_validate($conteudoDataJson)) {
            return null;
        }

        $jsonDecodificado = json_decode($conteudoDataJson, true);
        if (!is_array($jsonDecodificado)) {
            return null;
        }

        $textoDelta = '';
        $fluxoFinalizado = false;

        switch ($nomeProvedor) {
            case 'anthropic':
                $tipoEvento = $jsonDecodificado['type'] ?? '';
                if ($tipoEvento === 'content_block_delta') {
                    $textoDelta = (string) ($jsonDecodificado['delta']['text'] ?? '');
                } elseif ($tipoEvento === 'message_stop') {
                    $fluxoFinalizado = true;
                }
                break;

            case 'gemini':
                $textoDelta = (string) ($jsonDecodificado['candidates'][0]['content']['parts'][0]['text'] ?? '');
                $motivoParada = $jsonDecodificado['candidates'][0]['finishReason'] ?? null;
                if ($motivoParada !== null && $motivoParada !== '') {
                    $fluxoFinalizado = true;
                }
                break;

            case 'openai':
            default:
                $textoDelta = (string) ($jsonDecodificado['choices'][0]['delta']['content'] ?? '');
                $motivoParada = $jsonDecodificado['choices'][0]['finish_reason'] ?? null;
                if ($motivoParada !== null && $motivoParada !== '') {
                    $fluxoFinalizado = !$aguardarUso;
                }
                break;
        }

        if ($textoDelta === '' && !$fluxoFinalizado && !isset($jsonDecodificado['usage']['total_tokens'])) {
            return null;
        }

        return [
            'texto' => $textoDelta,
            'tokens_estimados' => self::estimarTokensO1($textoDelta),
            'finalizado' => $fluxoFinalizado,
            'bruto' => $jsonDecodificado,
        ];
    }

    /**
     * Estimativa heurística de tokens em O(1) (~4 bytes UTF-8 por token).
     */
    public static function estimarTokensO1(string $fragmentoTexto): int
    {
        $tamanhoBytes = strlen($fragmentoTexto);
        if ($tamanhoBytes === 0) {
            return 0;
        }

        return max(1, (int) ceil($tamanhoBytes / 4));
    }
}

