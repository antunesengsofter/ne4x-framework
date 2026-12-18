<?php

declare(strict_types=1);

namespace Nucleo\Mcp;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Mcp\Ferramentas\FerramentasIntrospeccaoSistema;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;
use Regras\CatalogoMcpCorporativo;
use Regras\DespachanteProtocoloMcp;
use Throwable;

/**
 * Servidor Nativo Model Context Protocol (MCP) — Especificação 2024-11-05.
 *
 * Orquestra o protocolo JSON-RPC 2.0 delegando o catálogo para Regras\CatalogoMcpCorporativo,
 * o despacho de handlers para Regras\DespachanteProtocoloMcp e o SQL para Dados\RepositorioRecursosMcp.
 */
class ServidorMcp
{
    private RegistroFerramentasIa $registroFerramentas;
    private int $tenantId;
    /** @var array<int, string>|null */
    private ?array $modulosPermitidos;
    private ?array $ferramentasPermitidas = null;
    private bool $inicializado = false;
    private string $nomeServidor = 'ne4x-framework-mcp';
    private string $versaoServidor = '1.0.0';

    /** @var array<string, array{uri: string, name: string, description: string, mimeType: string, provedor: callable}> */
    private array $catalogoRecursos = [];

    /** @var array<string, array{name: string, description: string, arguments: array<int, array<string, mixed>>, gerador: callable}> */
    private array $catalogoPrompts = [];

    /** @param array<int, string>|null $modulosPermitidos */
    public function __construct(?RegistroFerramentasIa $registro = null, int $tenantId = 1, ?array $modulosPermitidos = null)
    {
        $this->tenantId = max(1, $tenantId);
        $this->modulosPermitidos = $modulosPermitidos;

        if ($registro !== null) {
            $this->registroFerramentas = $registro;
        } else {
            $this->registroFerramentas = new RegistroFerramentasIa();
            $caminhoCache = defined('CAMINHO_ARMAZENAMENTO')
                ? CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php'
                : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Armazenamento' . DIRECTORY_SEPARATOR . 'cache_ferramentas_ia.php';

            if (!$this->registroFerramentas->carregarDeCacheCompilado($caminhoCache)) {
                $this->registroFerramentas->registrarServico(ServicoEstoque::class);
                $this->registroFerramentas->registrarServico(\Regras\ServicoAssinaturasRecorrentes::class);
                $this->registroFerramentas->registrarServico(FerramentasIntrospeccaoSistema::class);
            }

            $mapaAtual = $this->registroFerramentas->obterMapaFerramentas();
            if (!isset($mapaAtual['crm_consultar_assinatura']) || !isset($mapaAtual['ne4x_obter_info_sistema'])) {
                $this->registroFerramentas->registrarServico(\Regras\ServicoAssinaturasRecorrentes::class);
                $this->registroFerramentas->registrarServico(FerramentasIntrospeccaoSistema::class);
                $this->registroFerramentas->salvarCacheCompilado($caminhoCache);
            }
        }

        CatalogoMcpCorporativo::configurarCatalogoPadrao($this);
    }

    public function restringirLeitura(array $modulos): void
    {
        $this->modulosPermitidos = $modulos;
        $this->ferramentasPermitidas = [];
        if (in_array('erp', $modulos, true)) {
            $this->ferramentasPermitidas = ['erp_consultar_produto_sku', 'erp_resumo_financeiro_estoque'];
        }
        if (in_array('crm', $modulos, true)) {
            $this->ferramentasPermitidas[] = 'crm_consultar_assinatura';
        }
        foreach (array_keys($this->catalogoRecursos) as $uri) {
            $modulo = explode('/', substr($uri, strlen('ne4x://')), 2)[0];
            if ($modulo !== 'saas' && !in_array($modulo, $modulos, true)) {
                unset($this->catalogoRecursos[$uri]);
            }
        }
        $this->catalogoPrompts = [];
    }

    public function definirTenantId(int $tenantId): self
    {
        $this->tenantId = max(1, $tenantId);
        return $this;
    }

    public function obterTenantId(): int
    {
        return $this->tenantId;
    }

    public function obterRegistroFerramentas(): RegistroFerramentasIa
    {
        return $this->registroFerramentas;
    }

    public function registrarRecurso(string $uri, string $nome, string $descricao, string $mimeType, callable $provedor): self
    {
        $this->catalogoRecursos[$uri] = [
            'uri' => $uri,
            'name' => $nome,
            'description' => $descricao,
            'mimeType' => $mimeType,
            'provedor' => $provedor,
        ];
        return $this;
    }

    /** @param array<int, array{name: string, description: string, required?: bool}> $argumentos */
    public function registrarPrompt(string $nome, string $descricao, array $argumentos, callable $gerador): self
    {
        $this->catalogoPrompts[$nome] = [
            'name' => $nome,
            'description' => $descricao,
            'arguments' => $argumentos,
            'gerador' => $gerador,
        ];
        return $this;
    }

    public function processarMensagem(string $jsonBruto): ?string
    {
        try {
            $dadosRequisicao = ProtocoloMcp::decodificarMensagem($jsonBruto);
        } catch (Throwable $erroDecodificacao) {
            $codigoErro = $erroDecodificacao->getCode() !== 0 ? (int) $erroDecodificacao->getCode() : ProtocoloMcp::ERRO_PARSE;
            return ProtocoloMcp::serializar(ProtocoloMcp::criarRespostaErro(null, $codigoErro, $erroDecodificacao->getMessage()));
        }

        $respostaMcp = $this->processarRequisicao($dadosRequisicao);
        return $respostaMcp === null ? null : ProtocoloMcp::serializar($respostaMcp);
    }

    /**
     * @param array<string, mixed> $requisicao
     * @return array<string, mixed>|null
     */
    public function processarRequisicao(array $requisicao): ?array
    {
        $id = $requisicao['id'] ?? null;
        $isNotificacao = ProtocoloMcp::isNotificacao($requisicao);

        try {
            ProtocoloMcp::validarRequisicao($requisicao);
        } catch (Throwable $erroValidacao) {
            return $isNotificacao ? null : ProtocoloMcp::criarRespostaErro($id, ProtocoloMcp::ERRO_REQUISICAO_INVALIDA, $erroValidacao->getMessage());
        }

        $metodo = (string) $requisicao['method'];
        $params = is_array($requisicao['params'] ?? null) ? $requisicao['params'] : [];
        if ($this->ferramentasPermitidas !== null && $metodo === 'tools/call'
            && !in_array($params['name'] ?? null, $this->ferramentasPermitidas, true)) {
            return $isNotificacao ? null : ProtocoloMcp::criarRespostaErro($id, -32003, 'Operação não autorizada.');
        }


        try {
            return match ($metodo) {
                'initialize' => $this->executarInitialize($id),
                'notifications/initialized', 'initialized' => $this->executarInitialized($id, $isNotificacao),
                'notifications/cancelled' => null,
                'ping' => ProtocoloMcp::criarRespostaSucesso($id, []),
                'roots/list' => $this->ferramentasPermitidas === null ? $this->executarListarRoots($id)
                    : ProtocoloMcp::criarRespostaSucesso($id, ['roots' => []]),
                'tools/list' => ProtocoloMcp::criarRespostaSucesso($id, ['tools' => $this->listarFerramentas()]),
                'tools/call' => DespachanteProtocoloMcp::executarChamadaFerramenta($id, $params, $this->registroFerramentas, $this->tenantId, $this->modulosPermitidos),
                'resources/list' => DespachanteProtocoloMcp::listarRecursos($id, $this->catalogoRecursos),
                'resources/read' => DespachanteProtocoloMcp::lerRecurso($id, $params, $this->catalogoRecursos, $this->tenantId),
                'prompts/list' => DespachanteProtocoloMcp::despacharPrompt('list', $id, $params, $this->catalogoPrompts, $this->tenantId),
                'prompts/get' => DespachanteProtocoloMcp::despacharPrompt('get', $id, $params, $this->catalogoPrompts, $this->tenantId),
                default => $isNotificacao ? null : ProtocoloMcp::criarRespostaErro($id, ProtocoloMcp::ERRO_METODO_NAO_ENCONTRADO, "Método '{$metodo}' não implementado pelo servidor MCP."),
            };
        } catch (Throwable $erroExecucao) {
            RegistradorHistoricoSistema::registrarExcecao('MCP', $erroExecucao, ['metodo' => $metodo]);
            if ($isNotificacao) {
                return null;
            }
            $codigoErro = $erroExecucao->getCode() !== 0 ? (int) $erroExecucao->getCode() : ProtocoloMcp::ERRO_INTERNO;
            return ProtocoloMcp::criarRespostaErro($id, $codigoErro, $erroExecucao->getMessage());
        }
    }

    /** @return array<string, mixed> */
    private function listarFerramentas(): array
    {
        $catalogo = $this->registroFerramentas->exportarSchemaMcp($this->modulosPermitidos);
        return $this->ferramentasPermitidas === null ? $catalogo : array_values(array_filter(
            $catalogo, fn (array $item): bool => in_array($item['name'], $this->ferramentasPermitidas, true)
        ));
    }

    private function executarInitialize(int|string|null $id): array
    {
        return ProtocoloMcp::criarRespostaSucesso($id, [
            'protocolVersion' => ProtocoloMcp::VERSAO_MCP,
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
                'prompts' => ['listChanged' => false],
                'roots' => ['listChanged' => false],
            ],
            'serverInfo' => ['name' => $this->nomeServidor, 'version' => $this->versaoServidor],
            'instructions' => 'Servidor Model Context Protocol (MCP) nativo do ne4x-framework.',
        ]);
    }

    /** @return array<string, mixed> */
    private function executarListarRoots(int|string|null $id): array
    {
        $caminhoRaiz = dirname(__DIR__, 2);
        $uriRaiz = 'file:///' . str_replace('\\', '/', $caminhoRaiz);

        return ProtocoloMcp::criarRespostaSucesso($id, [
            'roots' => [
                [
                    'uri' => $uriRaiz,
                    'name' => 'ne4x-framework',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    private function executarInitialized(int|string|null $id, bool $isNotificacao): ?array
    {
        $this->inicializado = true;
        return $isNotificacao ? null : ProtocoloMcp::criarRespostaSucesso($id, []);
    }
}
