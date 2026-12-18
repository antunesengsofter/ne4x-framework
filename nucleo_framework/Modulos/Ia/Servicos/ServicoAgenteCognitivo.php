<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Servicos;

use Nucleo\Integracao\ClienteCmsHttp;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Throwable;

/**
 * Serviço de Orquestração Cognitiva, Montagem de Contexto e Conexão com Modelos de IA.
 */
class ServicoAgenteCognitivo
{
    private ClienteCmsHttp $clienteHttp;

    public function __construct(
        private readonly RepositorioChat $repositorioChat,
        ?ClienteCmsHttp $clienteHttp = null,
        private readonly ?string $chaveGemini = null
    ) {
        $this->clienteHttp = $clienteHttp ?? new ClienteCmsHttp();
    }

    /**
     * Heurística rápida O(1) de contagem aproximada de tokens sem bibliotecas externas pesadas.
     */
    public function estimarTokens(string $texto): int
    {
        $comprimento = mb_strlen($texto, 'UTF-8');
        return (int) max(1, ceil($comprimento / 4));
    }

    /**
     * Monta o array da janela de contexto formatado para chamadas em provedores LLM.
     * 
     * @return list<array{role: string, content: string}>
     */
    public function montarJanelaContexto(int $sessaoId, string $systemPrompt, int $limite = 10): array
    {
        $mensagens = $this->repositorioChat->listarMensagens($sessaoId, $limite);

        $janela = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($mensagens as $msg) {
            $janela[] = [
                'role' => $msg->papel,
                'content' => $msg->conteudo,
            ];
        }

        return $janela;
    }

    /**
     * Executa um ciclo completo de interação conversacional.
     * 
     * @param callable(list<array{role: string, content: string}>): string|null $provedorIa
     * @return array{usuario_msg_id: int, resposta_msg_id: int, resposta: string, tokens_totais: int, provedor: string}
     */
    public function interagir(
        int $sessaoId,
        string $mensagemUsuario,
        string $systemPrompt = "Você é o assistente inteligente do ne4x-framework.",
        ?callable $provedorIa = null
    ): array {
        $tokensUsuario = $this->estimarTokens($mensagemUsuario);
        $userMsgId = $this->repositorioChat->adicionarMensagem($sessaoId, 'user', $mensagemUsuario, $tokensUsuario);

        $contexto = $this->montarJanelaContexto($sessaoId, $systemPrompt);
        $nomeProvedor = 'local_cognitivo';

        // 1. Provedor customizado injetado
        if ($provedorIa !== null) {
            $respostaTexto = (string) $provedorIa($contexto);
            $nomeProvedor = 'personalizado';
        } else {
            // 2. Conector nativo Google Gemini REST (se GEMINI_API_KEY estiver configurada)
            $respostaGemini = $this->consultarGeminiRest($contexto, $systemPrompt);

            if ($respostaGemini !== null && trim($respostaGemini) !== '') {
                $respostaTexto = $respostaGemini;
                $nomeProvedor = 'google_gemini';
            } else {
                // 3. Resposta cognitiva nativa e determinística
                $respostaTexto = sprintf(
                    "[Agente ne4x] Compreendido com sucesso. Processamento cognitivo nativo para sessão #%d: '%s'.",
                    $sessaoId,
                    mb_strimwidth($mensagemUsuario, 0, 70, '...')
                );
            }
        }

        $tokensResposta = $this->estimarTokens($respostaTexto);
        $assistMsgId = $this->repositorioChat->adicionarMensagem($sessaoId, 'assistant', $respostaTexto, $tokensResposta);

        return [
            'usuario_msg_id' => $userMsgId,
            'resposta_msg_id' => $assistMsgId,
            'resposta' => $respostaTexto,
            'tokens_totais' => $tokensUsuario + $tokensResposta,
            'provedor' => $nomeProvedor,
        ];
    }

    /**
     * Conector REST de baixa latência para Google Gemini (gemini-1.5-flash).
     * 
     * @param list<array{role: string, content: string}> $contexto
     */
    public function consultarGeminiRest(array $contexto, string $systemPrompt): ?string
    {
        $apiKey = $this->chaveGemini ?? getenv('GEMINI_API_KEY');
        if (!is_string($apiKey) || trim($apiKey) === '' || str_starts_with($apiKey, 'mock-')) {
            return null;
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode(trim($apiKey));

        $contents = [];
        foreach ($contexto as $item) {
            if ($item['role'] === 'system') {
                continue;
            }
            $contents[] = [
                'role' => ($item['role'] === 'assistant' ? 'model' : 'user'),
                'parts' => [
                    ['text' => (string) $item['content']]
                ],
            ];
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 1024,
            ]
        ];

        try {
            $resultado = $this->clienteHttp->postar(
                url: $url,
                dados: $payload,
                cabecalhos: ['Content-Type' => 'application/json']
            );

            if ($resultado->sucesso && $resultado->status === 200) {
                $json = $resultado->obterJson();
                $texto = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                if (is_string($texto) && trim($texto) !== '') {
                    return trim($texto);
                }
            }
        } catch (Throwable) {
            // Em caso de timeout ou indisponibilidade externa, retorna null para fallback
        }

        return null;
    }
}
