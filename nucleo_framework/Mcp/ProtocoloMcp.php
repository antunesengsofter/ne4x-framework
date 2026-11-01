<?php

declare(strict_types=1);

namespace Nucleo\Mcp;

use InvalidArgumentException;

/**
 * Utilitário de Mensageria e Envelopes JSON-RPC 2.0 para o Model Context Protocol (MCP).
 *
 * Em conformidade com a especificação JSON-RPC 2.0 e MCP (2024-11-05).
 */
final class ProtocoloMcp
{
    public const VERSAO_JSONRPC = '2.0';
    public const VERSAO_MCP = '2024-11-05';

    // Códigos de erro padrão JSON-RPC 2.0
    public const ERRO_PARSE = -32700;
    public const ERRO_REQUISICAO_INVALIDA = -32600;
    public const ERRO_METODO_NAO_ENCONTRADO = -32601;
    public const ERRO_PARAMETROS_INVALIDOS = -32602;
    public const ERRO_INTERNO = -32603;

    /**
     * Decodifica uma mensagem JSON bruta.
     *
     * @throws InvalidArgumentException Se o JSON for malformado.
     * @return array<string, mixed>
     */
    public static function decodificarMensagem(string $jsonBruto): array
    {
        $texto = trim($jsonBruto);
        if ($texto === '') {
            throw new InvalidArgumentException('Mensagem vazia.', self::ERRO_PARSE);
        }

        if (function_exists('json_validate') && !json_validate($texto)) {
            throw new InvalidArgumentException('JSON inválido ou corrompido.', self::ERRO_PARSE);
        }

        $dados = json_decode($texto, true);
        if (!is_array($dados)) {
            throw new InvalidArgumentException('Payload não pôde ser decodificado como array.', self::ERRO_PARSE);
        }

        return $dados;
    }

    /**
     * Valida se a mensagem respeita a especificação JSON-RPC 2.0.
     *
     * @param array<string, mixed> $mensagem
     * @throws InvalidArgumentException Se faltar campos obrigatórios.
     */
    public static function validarRequisicao(array $mensagem): void
    {
        if (($mensagem['jsonrpc'] ?? '') !== self::VERSAO_JSONRPC) {
            throw new InvalidArgumentException("O campo 'jsonrpc' deve ser exatamente '2.0'.", self::ERRO_REQUISICAO_INVALIDA);
        }

        if (!isset($mensagem['method']) || !is_string($mensagem['method']) || trim($mensagem['method']) === '') {
            throw new InvalidArgumentException("O campo 'method' é obrigatório e deve ser uma string não vazia.", self::ERRO_REQUISICAO_INVALIDA);
        }
    }

    /**
     * Verifica se uma mensagem é uma notificação (não aguarda resposta).
     *
     * @param array<string, mixed> $mensagem
     */
    public static function isNotificacao(array $mensagem): bool
    {
        return !array_key_exists('id', $mensagem) || $mensagem['id'] === null;
    }

    /**
     * Constrói uma resposta JSON-RPC 2.0 de sucesso.
     *
     * @param int|string|null $id
     * @param mixed           $resultado
     * @return array{jsonrpc: string, id: int|string|null, result: mixed}
     */
    public static function criarRespostaSucesso(int|string|null $id, mixed $resultado): array
    {
        return [
            'jsonrpc' => self::VERSAO_JSONRPC,
            'id' => $id,
            'result' => $resultado,
        ];
    }

    /**
     * Constrói uma resposta JSON-RPC 2.0 de erro padronizada.
     *
     * @param int|string|null $id
     * @param int             $codigo
     * @param string          $mensagem
     * @param mixed           $dados
     * @return array{jsonrpc: string, id: int|string|null, error: array{code: int, message: string, data?: mixed}}
     */
    public static function criarRespostaErro(int|string|null $id, int $codigo, string $mensagem, mixed $dados = null): array
    {
        $erro = [
            'code' => $codigo,
            'message' => $mensagem,
        ];

        if ($dados !== null) {
            $erro['data'] = $dados;
        }

        return [
            'jsonrpc' => self::VERSAO_JSONRPC,
            'id' => $id,
            'error' => $erro,
        ];
    }

    /**
     * Serializa uma estrutura para string JSON compacta e segura.
     *
     * @param array<string, mixed> $dados
     */
    public static function serializar(array $dados): string
    {
        return (string) json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
