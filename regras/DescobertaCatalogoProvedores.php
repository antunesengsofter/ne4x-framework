<?php

declare(strict_types=1);

namespace Regras;


trait DescobertaCatalogoProvedores
{
    /**
     * Sincroniza dinamicamente os modelos do Google Gemini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sincronizarGoogleGemini(string $chaveApi): array
    {
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($chaveApi);
        $resposta = $this->executarRequisicaoHttp('GET', $endpoint, []);

        if ($resposta['status'] !== 200 || !is_array($resposta['dados'])) {
            throw new \RuntimeException('Falha na API Google Gemini: HTTP ' . $resposta['status']);
        }

        $listaModelos = (array) ($resposta['dados']['models'] ?? []);
        $modelosExtraidos = [];

        foreach ($listaModelos as $item) {
            $nomeCompleto = (string) ($item['name'] ?? '');
            $metodos = (array) ($item['supportedGenerationMethods'] ?? []);

            // Filtra exclusivamente modelos que suportam geração de texto/conteúdo
            if (!in_array('generateContent', $metodos, true)) {
                continue;
            }

            $idSemPrefixo = str_starts_with($nomeCompleto, 'models/')
                ? substr($nomeCompleto, 7)
                : $nomeCompleto;

            $modelosExtraidos[] = [
                'id' => 'google/' . $idSemPrefixo,
                'id_puro' => $idSemPrefixo,
                'nome' => (string) ($item['displayName'] ?? $idSemPrefixo),
                'provedor' => 'google',
                'descricao' => (string) ($item['description'] ?? ''),
                'limite_entrada_tokens' => (int) ($item['inputTokenLimit'] ?? 0),
                'limite_saida_tokens' => (int) ($item['outputTokenLimit'] ?? 0),
                'ativo' => true,
            ];
        }

        return $modelosExtraidos;
    }

    /**
     * Sincroniza dinamicamente os modelos da OpenAI.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sincronizarOpenAi(string $chaveApi): array
    {
        $endpoint = 'https://api.openai.com/v1/models';
        $cabecalhos = ['Authorization: Bearer ' . $chaveApi];
        $resposta = $this->executarRequisicaoHttp('GET', $endpoint, $cabecalhos);

        if ($resposta['status'] !== 200 || !is_array($resposta['dados'])) {
            throw new \RuntimeException('Falha na API OpenAI: HTTP ' . $resposta['status']);
        }

        $listaModelos = (array) ($resposta['dados']['data'] ?? []);
        $modelosExtraidos = [];

        foreach ($listaModelos as $item) {
            $id = (string) ($item['id'] ?? '');

            // Filtro inteligente de chat
            $ehModeloChat = str_starts_with($id, 'gpt-') || str_starts_with($id, 'o1') || str_starts_with($id, 'o3') || str_starts_with($id, 'chatgpt-');
            $ehIndesejado = str_contains($id, 'audio') || str_contains($id, 'realtime') || str_contains($id, 'tts') || str_contains($id, 'whisper') || str_contains($id, 'embedding') || str_contains($id, 'dall-e');

            if (!$ehModeloChat || $ehIndesejado) {
                continue;
            }

            $modelosExtraidos[] = [
                'id' => 'openai/' . $id,
                'id_puro' => $id,
                'nome' => $id,
                'provedor' => 'openai',
                'descricao' => 'Modelo de Linguagem OpenAI ' . $id,
                'limite_entrada_tokens' => 128000,
                'limite_saida_tokens' => 16384,
                'ativo' => true,
            ];
        }

        return $modelosExtraidos;
    }

    /**
     * Sincroniza dinamicamente os modelos do OpenRouter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sincronizarOpenRouter(string $chaveApi = ''): array
    {
        $endpoint = 'https://openrouter.ai/api/v1/models';
        $cabecalhos = [];
        if ($chaveApi !== '' && !str_starts_with($chaveApi, 'mock-') && !str_starts_with($chaveApi, 'sua-chave')) {
            $cabecalhos[] = 'Authorization: Bearer ' . $chaveApi;
        }

        $resposta = $this->executarRequisicaoHttp('GET', $endpoint, $cabecalhos);

        if ($resposta['status'] !== 200 || !is_array($resposta['dados'])) {
            throw new \RuntimeException('Falha na API OpenRouter: HTTP ' . $resposta['status']);
        }

        $listaModelos = (array) ($resposta['dados']['data'] ?? []);
        $modelosExtraidos = [];

        // Limita a 100 modelos mais relevantes para não sobrecarregar
        $contador = 0;
        foreach ($listaModelos as $item) {
            if ($contador >= 100) {
                break;
            }

            $id = (string) ($item['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $modelosExtraidos[] = [
                'id' => 'openrouter/' . $id,
                'id_puro' => $id,
                'nome' => (string) ($item['name'] ?? $id),
                'provedor' => 'openrouter',
                'descricao' => (string) ($item['description'] ?? ''),
                'limite_contexto' => (int) ($item['context_length'] ?? 0),
                'precificacao' => $item['pricing'] ?? null,
                'ativo' => true,
            ];

            $contador++;
        }

        return $modelosExtraidos;
    }

}
