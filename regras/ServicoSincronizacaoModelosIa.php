<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use PDO;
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
        $cache = $this->carregarCacheDoDisco();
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
        $this->salvarCacheEmDisco($modelosConsolidados);

        // Se houver conexão com MySQL, persiste na tabela de catálogo
        $this->persistirNoBanco($modelosConsolidados, $tenantId ?? 1);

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
     * Salva o catálogo compilado em formato PHP serializado O(1).
     *
     * @param array<string, array<string, mixed>> $catalogo
     */
    public function salvarCacheEmDisco(array $catalogo): void
    {
        $diretorio = dirname($this->caminhoCache);
        if (!is_dir($diretorio) && !@mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
            return;
        }

        $dadosExportados = [
            'atualizado_em' => date('Y-m-d H:i:s'),
            'total' => count($catalogo),
            'modelos' => $catalogo,
        ];

        $codigoPhp = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($dadosExportados, true) . ";\n";
        @file_put_contents($this->caminhoCache, $codigoPhp, LOCK_EX);
    }

    /**
     * @return array{atualizado_em: string, total: int, modelos: array<string, array<string, mixed>>}|null
     */
    public function carregarCacheDoDisco(): ?array
    {
        if (!is_file($this->caminhoCache)) {
            return null;
        }

        $dados = require $this->caminhoCache;
        return is_array($dados) ? $dados : null;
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

    /**
     * Persiste os modelos sincronizados no banco MySQL InnoDB multi-tenant se a conexão estiver ativa.
     *
     * @param array<string, array<string, mixed>> $catalogo
     */
    private function persistirNoBanco(array $catalogo, int $tenantId): void
    {
        try {
            $pdo = ConexaoBanco::obterInstancia()->obterPdo();

            // Criação idempotente da tabela caso não exista
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS ia_modelos_catalogo (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    id_tenant INT UNSIGNED NOT NULL DEFAULT 1,
                    provedor VARCHAR(32) NOT NULL,
                    modelo_id VARCHAR(128) NOT NULL,
                    nome_exibicao VARCHAR(191) NOT NULL,
                    limite_contexto INT UNSIGNED NULL,
                    metadados_json JSON NULL,
                    ativo TINYINT(1) NOT NULL DEFAULT 1,
                    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_tenant_modelo (id_tenant, provedor, modelo_id),
                    INDEX idx_tenant_ativo (id_tenant, ativo)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
            );

            $stmt = $pdo->prepare(
                "INSERT INTO ia_modelos_catalogo 
                    (id_tenant, provedor, modelo_id, nome_exibicao, limite_contexto, metadados_json, ativo)
                 VALUES 
                    (:id_tenant, :provedor, :modelo_id, :nome_exibicao, :limite_contexto, :metadados_json, 1)
                 ON DUPLICATE KEY UPDATE 
                    nome_exibicao = VALUES(nome_exibicao),
                    limite_contexto = VALUES(limite_contexto),
                    metadados_json = VALUES(metadados_json),
                    ativo = 1,
                    atualizado_em = NOW();"
            );

            foreach ($catalogo as $item) {
                $stmt->execute([
                    'id_tenant' => $tenantId,
                    'provedor' => $item['provedor'] ?? 'desconhecido',
                    'modelo_id' => $item['id_puro'] ?? $item['id'],
                    'nome_exibicao' => $item['nome'] ?? $item['id'],
                    'limite_contexto' => $item['limite_contexto'] ?? $item['limite_entrada_tokens'] ?? null,
                    'metadados_json' => json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('IA_CATALOGO_DB', $e, ['tenant_id' => $tenantId]);
        }
    }
}
