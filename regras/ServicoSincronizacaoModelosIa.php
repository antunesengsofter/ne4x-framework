<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Dados\RepositorioCatalogoModelos;
use Throwable;

/**
 * Serviço de Sincronização Dinâmica e Catálogo de Modelos de IA (Camada regras/).
 *
 * Responsável por consultar as APIs oficiais do Google Gemini, OpenAI e OpenRouter,
 * normalizar os modelos disponíveis, aplicar filtros inteligentes de relevância de chat
 * e persistir em cache compilado O(1) e banco MySQL InnoDB multi-tenant.
 */
class ServicoSincronizacaoModelosIa
{
    use DescobertaCatalogoProvedores;
    use CacheCatalogoModelos;

    /** @var array<string, mixed> */
    private array $config;
    private string $caminhoCache;
    private int $tempoLimiteCurl;

    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(?array $config = null, ?string $caminhoCache = null, int $tempoLimiteCurl = 5)
    {
        $arquivoConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Configuracao' . DIRECTORY_SEPARATOR . 'ia.php';
        $this->config = $config ?? (is_file($arquivoConfig) ? (array) require $arquivoConfig : []);

        $this->caminhoCache = $caminhoCache ?? (
            defined('CAMINHO_ARMAZENAMENTO')
                ? CAMINHO_ARMAZENAMENTO . 'cache_modelos_ia.php'
                : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Armazenamento' . DIRECTORY_SEPARATOR . 'cache_modelos_ia.php'
        );

        $this->tempoLimiteCurl = max(2, $tempoLimiteCurl);
    }

    /**
     * Retorna o catálogo consolidado de modelos (do cache O(1), banco ou fallback).
     *
     * @return array<string, array<string, mixed>> Mapa [id_modelo => dados_modelo]
     */
    public function obterCatalogoConsolidado(?int $tenantId = null): array
    {
        $cache = $this->carregarCacheDoDisco($tenantId);
        if ($cache !== null && !empty($cache['modelos'])) {
            return (array) $cache['modelos'];
        }

        // Se não houver cache em disco, gera com base nos modelos padrão pré-configurados
        return $this->montarCatalogoPadraoFallback();
    }

    /**
     * Sincroniza dinamicamente os modelos de todos os provedores ativos.
     *
     * @param array<string, string> $chavesSubstitutas Chaves opcionais fornecidas em runtime
     * @return array{sucesso: bool, sincronizados: array<string, int>, total_modelos: int, erros: array<string, string>}
     */
    public function sincronizarTodos(array $chavesSubstitutas = [], ?int $tenantId = null): array
    {
        $fornecedores = (array) ($this->config['fornecedores'] ?? []);
        $modelosConsolidados = [];
        $relatorioSincronizacao = [];
        $erros = [];

        // 1. Google Gemini
        $this->injetarModelosPadrao($modelosConsolidados, 'google');
        $chaveGemini = trim($chavesSubstitutas['google'] ?? $fornecedores['google']['chave_api'] ?? '');
        if ($chaveGemini !== '' && !str_starts_with($chaveGemini, 'mock-') && !str_starts_with($chaveGemini, 'sua-chave')) {
            try {
                $modelosGemini = $this->sincronizarGoogleGemini($chaveGemini);
                $relatorioSincronizacao['google'] = count($modelosGemini);
                foreach ($modelosGemini as $m) {
                    $modelosConsolidados[$m['id']] = $m;
                }
            } catch (Throwable $e) {
                $erros['google'] = $e->getMessage();
                $relatorioSincronizacao['google'] = count($fornecedores['google']['modelos_padrao'] ?? []);
            }
        } else {
            $relatorioSincronizacao['google'] = count($fornecedores['google']['modelos_padrao'] ?? []);
        }

        // 2. OpenAI
        $this->injetarModelosPadrao($modelosConsolidados, 'openai');
        $chaveOpenAi = trim($chavesSubstitutas['openai'] ?? $fornecedores['openai']['chave_api'] ?? '');
        if ($chaveOpenAi !== '' && !str_starts_with($chaveOpenAi, 'mock-') && !str_starts_with($chaveOpenAi, 'sua-chave')) {
            try {
                $modelosOpenAi = $this->sincronizarOpenAi($chaveOpenAi);
                $relatorioSincronizacao['openai'] = count($modelosOpenAi);
                foreach ($modelosOpenAi as $m) {
                    $modelosConsolidados[$m['id']] = $m;
                }
            } catch (Throwable $e) {
                $erros['openai'] = $e->getMessage();
                $relatorioSincronizacao['openai'] = count($fornecedores['openai']['modelos_padrao'] ?? []);
            }
        } else {
            $relatorioSincronizacao['openai'] = count($fornecedores['openai']['modelos_padrao'] ?? []);
        }

        // 3. OpenRouter
        $this->injetarModelosPadrao($modelosConsolidados, 'openrouter');
        $chaveOpenRouter = trim($chavesSubstitutas['openrouter'] ?? $fornecedores['openrouter']['chave_api'] ?? '');
        if ($chaveOpenRouter !== '' && !str_starts_with($chaveOpenRouter, 'mock-') && !str_starts_with($chaveOpenRouter, 'sua-chave')) {
            try {
                $modelosOpenRouter = $this->sincronizarOpenRouter($chaveOpenRouter);
                $relatorioSincronizacao['openrouter'] = count($modelosOpenRouter);
                foreach ($modelosOpenRouter as $m) {
                    $modelosConsolidados[$m['id']] = $m;
                }
            } catch (Throwable $e) {
                $erros['openrouter'] = $e->getMessage();
                $relatorioSincronizacao['openrouter'] = count($fornecedores['openrouter']['modelos_padrao'] ?? []);
            }
        } else {
            $relatorioSincronizacao['openrouter'] = count($fornecedores['openrouter']['modelos_padrao'] ?? []);
        }

        // Salva catálogo no cache de alta performance
        $this->salvarCacheEmDisco($modelosConsolidados, $tenantId);

        // Se houver conexão com MySQL, persiste na tabela de catálogo
        if ($tenantId !== null) {
            (new RepositorioCatalogoModelos())->atualizar($modelosConsolidados, $tenantId);
        }

        RegistradorHistoricoSistema::registrarEvento(
            'IA_GATEWAY',
            'INFO',
            'Sincronização de modelos de IA concluída. Total de modelos ativos: ' . count($modelosConsolidados)
        );

        return [
            'sucesso' => true,
            'sincronizados' => $relatorioSincronizacao,
            'total_modelos' => count($modelosConsolidados),
            'erros' => $erros,
        ];
    }

    /**
     * Formata o catálogo consolidado no formato canônico da especificação OpenAI (GET /v1/models).
     *
     * @param array<string, array<string, mixed>> $catalogo
     * @return array{object: string, data: array<int, array<string, mixed>>}
     */
    public static function formatarParaOpenAi(array $catalogo): array
    {
        $data = [];
        $timestampAtual = time();

        foreach ($catalogo as $m) {
            $data[] = [
                'id' => $m['id'],
                'object' => 'model',
                'created' => $timestampAtual,
                'owned_by' => $m['provedor'] ?? 'system',
                'permission' => [],
                'root' => $m['id'],
                'parent' => null,
            ];
        }

        return [
            'object' => 'list',
            'data' => $data,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $modelosConsolidados
     */
    private function injetarModelosPadrao(array &$modelosConsolidados, string $provedor): void
    {
        $fornecedores = (array) ($this->config['fornecedores'] ?? []);
        $padroes = (array) ($fornecedores[$provedor]['modelos_padrao'] ?? $fornecedores[$provedor]['modelos_disponiveis'] ?? []);

        foreach ($padroes as $modeloId) {
            $chaveCompleta = "{$provedor}/{$modeloId}";
            $modelosConsolidados[$chaveCompleta] = [
                'id' => $chaveCompleta,
                'id_puro' => $modeloId,
                'nome' => $modeloId,
                'provedor' => $provedor,
                'descricao' => "Modelo {$provedor} {$modeloId} (Padrão)",
                'ativo' => true,
            ];
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function montarCatalogoPadraoFallback(): array
    {
        $catalogo = [];
        $fornecedores = (array) ($this->config['fornecedores'] ?? []);

        foreach (['google', 'openai', 'openrouter', 'anthropic', 'groq'] as $prov) {
            if (isset($fornecedores[$prov])) {
                $this->injetarModelosPadrao($catalogo, $prov);
            }
        }

        return $catalogo;
    }

    /**
     * Executa requisição HTTP segura via cURL com controle rígido de timeout.
     *
     * @param array<int, string> $cabecalhos
     * @return array{status: int, dados: mixed, erro: string|null}
     */

    private function executarRequisicaoHttp(string $metodo, string $url, array $cabecalhos = []): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->tempoLimiteCurl);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ne4x-framework/1.0 (AI-Gateway)');

        $cabecalhosEnvio = array_merge([
            'Accept: application/json',
        ], $cabecalhos);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $cabecalhosEnvio);

        $respostaCorpo = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erroCurl = curl_error($ch);
        curl_close($ch);

        if ($respostaCorpo === false || $erroCurl !== '') {
            return [
                'status' => $httpCode > 0 ? $httpCode : 500,
                'dados' => null,
                'erro' => $erroCurl !== '' ? $erroCurl : 'Falha na conexão cURL.',
            ];
        }

        $dadosDecodificados = json_decode((string) $respostaCorpo, true);

        return [
            'status' => $httpCode,
            'dados' => $dadosDecodificados,
            'erro' => null,
        ];
    }

}
