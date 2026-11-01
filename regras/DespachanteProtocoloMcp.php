<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Mcp\ProtocoloMcp;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;
use Throwable;

/**
 * Despachante de Chamadas de Ferramentas, Recursos e Prompts do Servidor MCP (Camada regras/).
 *
 * Isola a execução de tools/call, resources/list, resources/read, prompts/list e prompts/get
 * mantendo ServidorMcp enxuto (< 180 linhas) e registrando falhas em historico_sistema.log.
 */
final class DespachanteProtocoloMcp
{
    /**
     * Executa uma ferramenta registrada com injeção forçada do identificador de locatário.
     *
     * @param array<string, mixed>    $parametrosRpc
     * @param array<int, string>|null $modulosPermitidos
     * @return array<string, mixed>
     */
    public static function executarChamadaFerramenta(
        int|string|null $identificadorRpc,
        array $parametrosRpc,
        RegistroFerramentasIa $registroFerramentas,
        int $identificadorTenant,
        ?array $modulosPermitidos
    ): array {
        $nomeFerramenta = $parametrosRpc['name'] ?? null;
        if (!is_string($nomeFerramenta) || trim($nomeFerramenta) === '') {
            return ProtocoloMcp::criarRespostaErro(
                $identificadorRpc,
                ProtocoloMcp::ERRO_PARAMETROS_INVALIDOS,
                "Parâmetro obrigatório 'name' ausente na chamada de tools/call."
            );
        }

        $argumentosChamada = is_array($parametrosRpc['arguments'] ?? null) ? $parametrosRpc['arguments'] : [];

        try {
            $resultadoFerramenta = $registroFerramentas->executar(
                $nomeFerramenta,
                $argumentosChamada,
                $identificadorTenant,
                $modulosPermitidos
            );
            $textoResultado = is_string($resultadoFerramenta)
                ? $resultadoFerramenta
                : (string) json_encode($resultadoFerramenta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, [
                'content' => [['type' => 'text', 'text' => $textoResultado]],
                'isError' => false,
            ]);
        } catch (Throwable $erroExecucao) {
            RegistradorHistoricoSistema::registrarExcecao('MCP', $erroExecucao, ['ferramenta' => $nomeFerramenta]);
            return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, [
                'content' => [['type' => 'text', 'text' => "Falha na execução da ferramenta '{$nomeFerramenta}': " . $erroExecucao->getMessage()]],
                'isError' => true,
            ]);
        }
    }

    /**
     * Lista o catálogo de recursos URI corporativos registrados no servidor MCP.
     *
     * @param array<string, array<string, mixed>> $catalogoRecursos
     * @return array<string, mixed>
     */
    public static function listarRecursos(int|string|null $identificadorRpc, array $catalogoRecursos): array
    {
        $listaRecursos = [];
        foreach ($catalogoRecursos as $itemRecurso) {
            $listaRecursos[] = [
                'uri' => $itemRecurso['uri'],
                'name' => $itemRecurso['name'],
                'description' => $itemRecurso['description'],
                'mimeType' => $itemRecurso['mimeType'],
            ];
        }

        return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, ['resources' => $listaRecursos]);
    }

    /**
     * Lê o conteúdo de um recurso URI corporativo no escopo do Tenant.
     *
     * @param array<string, mixed>                $parametrosRpc
     * @param array<string, array<string, mixed>> $catalogoRecursos
     * @return array<string, mixed>
     */
    public static function lerRecurso(
        int|string|null $identificadorRpc,
        array $parametrosRpc,
        array $catalogoRecursos,
        int $identificadorTenant
    ): array {
        $uriSolicitada = $parametrosRpc['uri'] ?? null;
        if (!is_string($uriSolicitada) || !isset($catalogoRecursos[$uriSolicitada])) {
            return ProtocoloMcp::criarRespostaErro(
                $identificadorRpc,
                ProtocoloMcp::ERRO_PARAMETROS_INVALIDOS,
                "Recurso MCP não encontrado para a URI: '{$uriSolicitada}'."
            );
        }

        $itemRecurso = $catalogoRecursos[$uriSolicitada];
        $dadosBrutos = ($itemRecurso['provedor'])($identificadorTenant);
        $textoConteudo = is_string($dadosBrutos)
            ? $dadosBrutos
            : (string) json_encode($dadosBrutos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, [
            'contents' => [['uri' => $uriSolicitada, 'mimeType' => $itemRecurso['mimeType'], 'text' => $textoConteudo]],
        ]);
    }

    /**
     * Lista ou obtém um prompt corporativo do catálogo MCP.
     *
     * @param array<string, mixed>                $parametrosRpc
     * @param array<string, array<string, mixed>> $catalogoPrompts
     * @return array<string, mixed>
     */
    public static function despacharPrompt(
        string $acaoPrompt,
        int|string|null $identificadorRpc,
        array $parametrosRpc,
        array $catalogoPrompts,
        int $identificadorTenant
    ): array {
        if ($acaoPrompt === 'list') {
            $listaPrompts = [];
            foreach ($catalogoPrompts as $itemPrompt) {
                $listaPrompts[] = [
                    'name' => $itemPrompt['name'],
                    'description' => $itemPrompt['description'],
                    'arguments' => $itemPrompt['arguments'],
                ];
            }
            return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, ['prompts' => $listaPrompts]);
        }

        $nomePrompt = $parametrosRpc['name'] ?? null;
        if (!is_string($nomePrompt) || !isset($catalogoPrompts[$nomePrompt])) {
            return ProtocoloMcp::criarRespostaErro(
                $identificadorRpc,
                ProtocoloMcp::ERRO_PARAMETROS_INVALIDOS,
                "Prompt MCP não encontrado: '{$nomePrompt}'."
            );
        }

        $itemPrompt = $catalogoPrompts[$nomePrompt];
        $argumentosPrompt = is_array($parametrosRpc['arguments'] ?? null) ? $parametrosRpc['arguments'] : [];

        return ProtocoloMcp::criarRespostaSucesso($identificadorRpc, [
            'description' => $itemPrompt['description'],
            'messages' => ($itemPrompt['gerador'])($argumentosPrompt, $identificadorTenant),
        ]);
    }
}

