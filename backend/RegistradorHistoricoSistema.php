<?php

declare(strict_types=1);

namespace Backend;

/**
 * Registrador Determinístico Central do Diário de Bordo (historico_sistema.log).
 *
 * Garante a política de Zero Falha Silenciosa em todas as camadas (dados/, regras/, backend/, frontend/),
 * gravando eventos críticos, avisos e auditorias com data, hora, camada e contexto.
 */
final class RegistradorHistoricoSistema
{
    private const NOME_ARQUIVO_LOG = 'historico_sistema.log';

    /**
     * Registra um evento ou erro estruturado no arquivo historico_sistema.log na raiz do projeto.
     *
     * @param string               $camadaOrigem   Ex: 'DADOS', 'REGRAS', 'BACKEND', 'FRONTEND', 'MCP'
     * @param string               $nivelSeveridade Ex: 'INFO', 'AVISO', 'ERRO', 'CRITICO'
     * @param string               $mensagemEvento Descrição clara e autoexplicativa do evento
     * @param array<string, mixed> $contextoExtra  Metadados opcionais para diagnóstico
     */
    public static function registrarEvento(
        string $camadaOrigem,
        string $nivelSeveridade,
        string $mensagemEvento,
        array $contextoExtra = []
    ): bool {
        $caminhoArquivoLog = self::obterCaminhoArquivoLog();
        $carimboDataHora = date('Y-m-d H:i:s');
        $camadaNormalizada = strtoupper(trim($camadaOrigem));
        $nivelNormalizado = strtoupper(trim($nivelSeveridade));

        $sufixoContexto = '';
        if ($contextoExtra !== []) {
            $jsonContexto = json_encode(
                $contextoExtra,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            if (is_string($jsonContexto)) {
                $sufixoContexto = ' | contexto=' . $jsonContexto;
            }
        }

        $linhaFormatada = sprintf(
            "[%s] [%s] [%s] %s%s\n",
            $carimboDataHora,
            $nivelNormalizado,
            $camadaNormalizada,
            $mensagemEvento,
            $sufixoContexto
        );

        return @file_put_contents($caminhoArquivoLog, $linhaFormatada, FILE_APPEND | LOCK_EX) !== false;
    }

    /**
     * Atalho semântico para registrar eventos informativos.
     *
     * @param array<string, mixed> $contextoExtra
     */
    public static function registrarInfo(
        string $camadaOrigem,
        string $mensagemEvento,
        array $contextoExtra = []
    ): bool {
        return self::registrarEvento($camadaOrigem, 'INFO', $mensagemEvento, $contextoExtra);
    }

    /**
     * Atalho semântico para registrar exceções capturadas em blocos try/catch sem engolir erros.
     */
    public static function registrarExcecao(
        string $camadaOrigem,
        \Throwable $excecaoCapturada,
        array $contextoExtra = []
    ): bool {
        $contextoCompleto = array_merge($contextoExtra, [
            'excecao' => get_class($excecaoCapturada),
            'codigo' => $excecaoCapturada->getCode(),
            'arquivo' => basename($excecaoCapturada->getFile()) . ':' . $excecaoCapturada->getLine(),
        ]);

        return self::registrarEvento(
            $camadaOrigem,
            'ERRO',
            $excecaoCapturada->getMessage(),
            $contextoCompleto
        );
    }

    /**
     * Retorna o caminho absoluto para o arquivo historico_sistema.log na raiz do projeto.
     */
    public static function obterCaminhoArquivoLog(): string
    {
        if (defined('CAMINHO_RAIZ_PROJETO')) {
            return CAMINHO_RAIZ_PROJETO . self::NOME_ARQUIVO_LOG;
        }

        return dirname(__DIR__) . DIRECTORY_SEPARATOR . self::NOME_ARQUIVO_LOG;
    }
}

