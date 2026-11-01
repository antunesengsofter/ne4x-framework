<?php

declare(strict_types=1);

namespace Regras;

use Generator;
use Nucleo\Integracao\ClienteStreamIa;

/**
 * Simulador Cognitivo Determinístico para Fallback Offline e Testes de IA (Camada regras/).
 *
 * Gera respostas compatíveis com a especificação OpenAI (síncronas ou via Generator SSE)
 * quando nenhuma chave de API externa está configurada no ambiente.
 */
final class SimuladorCognitivoIa
{
    /**
     * Extrai a última mensagem enviada pelo papel 'user' na conversa.
     *
     * @param array<int, array{role: string, content: string}> $listaMensagens
     */
    public static function extrairUltimaPerguntaUsuario(array $listaMensagens): string
    {
        for ($indice = count($listaMensagens) - 1; $indice >= 0; $indice--) {
            if (($listaMensagens[$indice]['role'] ?? '') === 'user') {
                return (string) ($listaMensagens[$indice]['content'] ?? '');
            }
        }

        return (string) ($listaMensagens[0]['content'] ?? '');
    }

    /**
     * Constrói o texto e a contagem de tokens do fallback cognitivo determinístico.
     *
     * @return array{pergunta: string, resposta: string, tokens_pergunta: int, tokens_resposta: int, tokens_total: int}
     */
    public static function calcularInteracaoFallback(
        array $listaMensagens,
        string $nomeFornecedor,
        string $nomeModeloReal,
        int $identificadorTenant
    ): array {
        $ultimaPergunta = self::extrairUltimaPerguntaUsuario($listaMensagens);
        $textoResposta = sprintf(
            "[Ne4x IA Gateway] Resposta cognitiva determinística para o Tenant #%d usando %s/%s sobre a mensagem: \"%s\".",
            $identificadorTenant,
            $nomeFornecedor,
            $nomeModeloReal,
            mb_strimwidth($ultimaPergunta, 0, 80, '...')
        );

        $tokensPergunta = ClienteStreamIa::estimarTokensO1($ultimaPergunta);
        $tokensResposta = ClienteStreamIa::estimarTokensO1($textoResposta);

        return [
            'pergunta' => $ultimaPergunta,
            'resposta' => $textoResposta,
            'tokens_pergunta' => $tokensPergunta,
            'tokens_resposta' => $tokensResposta,
            'tokens_total' => $tokensPergunta + $tokensResposta,
        ];
    }

    /**
     * Monta o envelope JSON síncrono compatível com chat.completion.
     *
     * @param array{pergunta: string, resposta: string, tokens_pergunta: int, tokens_resposta: int, tokens_total: int} $dadosCalculados
     * @return array<string, mixed>
     */
    public static function montarEnvelopeSincrono(
        array $dadosCalculados,
        string $nomeFornecedor,
        string $nomeModeloReal,
        int $identificadorTenant
    ): array {
        return [
            'id' => 'chatcmpl-ne4x-' . bin2hex(random_bytes(8)),
            'object' => 'chat.completion',
            'created' => time(),
            'model' => "{$nomeFornecedor}/{$nomeModeloReal}",
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => $dadosCalculados['resposta'],
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => $dadosCalculados['tokens_pergunta'],
                'completion_tokens' => $dadosCalculados['tokens_resposta'],
                'total_tokens' => $dadosCalculados['tokens_total'],
            ],
            'ne4x_gateway' => [
                'tenant_id' => $identificadorTenant,
                'fornecedor' => $nomeFornecedor,
                'modelo' => $nomeModeloReal,
                'tokens_gastos' => $dadosCalculados['tokens_total'],
                'modo' => 'cognitivo_fallback',
            ],
        ];
    }

    /**
     * Emite fragmentos de palavras via Generator para simular deltas SSE em tempo real.
     *
     * @return Generator<int, array{texto: string, tokens_estimados: int, finalizado: bool, bruto: array<string, mixed>}>
     */
    public static function criarGeneratorStreaming(string $textoRespostaCompleta): Generator
    {
        $listaPalavras = explode(' ', $textoRespostaCompleta);
        $totalPalavras = count($listaPalavras);

        foreach ($listaPalavras as $indicePalavra => $palavraAtual) {
            $fragmentoTexto = ($indicePalavra === 0 ? '' : ' ') . $palavraAtual;
            yield $indicePalavra => [
                'texto' => $fragmentoTexto,
                'tokens_estimados' => ClienteStreamIa::estimarTokensO1($fragmentoTexto),
                'finalizado' => ($indicePalavra === $totalPalavras - 1),
                'bruto' => ['fallback' => true],
            ];
        }
    }
}

