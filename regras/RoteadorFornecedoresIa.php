<?php

declare(strict_types=1);

namespace Regras;

/**
 * Roteador Inteligente de Fornecedores e Validador de Autenticação do Gateway de IA (Camada regras/).
 *
 * Contém a lógica de separação 'fornecedor/modelo', inferência por prefixo,
 * montagem de cabeçalhos específicos (OpenAI/Anthropic) e validação em tempo constante.
 */
final class RoteadorFornecedoresIa
{
    /**
     * Valida o token corporativo interno via comparação criptográfica em tempo constante (hash_equals).
     */
    public static function validarCabecalhoAutorizacao(
        ?string $cabecalhoAutorizacao,
        string $tokenCorporativoEsperado
    ): bool {
        if ($cabecalhoAutorizacao === null || trim($cabecalhoAutorizacao) === '' || $tokenCorporativoEsperado === '') {
            return false;
        }

        $tokenExtraido = trim((string) preg_replace('/^Bearer\s+/i', '', $cabecalhoAutorizacao));
        return hash_equals($tokenCorporativoEsperado, $tokenExtraido);
    }

    /**
     * Separa a string de modelo no formato 'fornecedor/modelo' ou infere pelo prefixo conhecido.
     *
     * @return array{0: string, 1: string} [nomeFornecedor, nomeModeloReal]
     */
    public static function separarFornecedorModelo(string $identificadorModelo, string $modeloPadraoFallback = 'google/gemini-2.5-flash'): array
    {
        $modeloLimpo = trim($identificadorModelo);
        if ($modeloLimpo === '') {
            $modeloLimpo = $modeloPadraoFallback;
        }

        if (str_contains($modeloLimpo, '/')) {
            $partesModelo = explode('/', $modeloLimpo, 2);
            return [strtolower(trim($partesModelo[0])), trim($partesModelo[1])];
        }

        if (str_starts_with($modeloLimpo, 'gemini-')) {
            return ['google', $modeloLimpo];
        }
        if (str_starts_with($modeloLimpo, 'claude-')) {
            return ['anthropic', $modeloLimpo];
        }
        if (str_starts_with($modeloLimpo, 'llama-') || str_starts_with($modeloLimpo, 'mixtral-')) {
            return ['groq', $modeloLimpo];
        }
        if (str_starts_with($modeloLimpo, 'deepseek-')) {
            return ['openrouter', $modeloLimpo];
        }

        return ['openai', $modeloLimpo];
    }

    /**
     * Monta os cabeçalhos HTTP de autenticação para o fornecedor selecionado.
     *
     * @return array<string, string>
     */
    public static function montarCabecalhosFornecedor(string $nomeFornecedor, string $chaveApiFornecedor): array
    {
        if ($nomeFornecedor === 'anthropic') {
            return [
                'x-api-key' => $chaveApiFornecedor,
                'anthropic-version' => '2023-06-01',
            ];
        }

        return [
            'Authorization' => 'Bearer ' . $chaveApiFornecedor,
        ];
    }

    /**
     * Formata o catálogo público de fornecedores e modelos ativos sem expor chaves secretas.
     *
     * @param array<string, mixed> $configuracaoGateway
     * @return array<string, mixed>
     */
    public static function formatarCatalogoModelos(array $configuracaoGateway): array
    {
        $catalogoFormatado = [];
        $listaFornecedores = (array) ($configuracaoGateway['fornecedores'] ?? []);

        foreach ($listaFornecedores as $chaveFornecedor => $dadosFornecedor) {
            $catalogoFormatado[$chaveFornecedor] = [
                'nome' => $dadosFornecedor['nome'] ?? $chaveFornecedor,
                'tem_chave' => !empty($dadosFornecedor['chave_api']),
                'modelos' => $dadosFornecedor['modelos_disponiveis'] ?? [],
            ];
        }

        return [
            'modelo_padrao' => $configuracaoGateway['modelo_padrao'] ?? 'google/gemini-2.5-flash',
            'fornecedores' => $catalogoFormatado,
        ];
    }
}

