<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Servicos;

use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;

/**
 * Serviço de Orquestração Cognitiva, Montagem de Contexto e Estimativa de Tokens.
 */
class ServicoAgenteCognitivo
{
    public function __construct(
        private readonly RepositorioChat $repositorioChat
    ) {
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
     * @return array{usuario_msg_id: int, resposta_msg_id: int, resposta: string, tokens_totais: int}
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

        // Se nenhum provedor de IA externo (Google Gemini / OpenAI) for injetado, executa resposta cognitiva nativa
        if ($provedorIa !== null) {
            $respostaTexto = (string) $provedorIa($contexto);
        } else {
            $respostaTexto = sprintf(
                "[Agente ne4x] Compreendido com sucesso. Processamento cognitivo simulado para: '%s'.",
                mb_strimwidth($mensagemUsuario, 0, 60, '...')
            );
        }

        $tokensResposta = $this->estimarTokens($respostaTexto);
        $assistMsgId = $this->repositorioChat->adicionarMensagem($sessaoId, 'assistant', $respostaTexto, $tokensResposta);

        return [
            'usuario_msg_id' => $userMsgId,
            'resposta_msg_id' => $assistMsgId,
            'resposta' => $respostaTexto,
            'tokens_totais' => $tokensUsuario + $tokensResposta,
        ];
    }
}
