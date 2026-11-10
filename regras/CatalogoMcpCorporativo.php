<?php

declare(strict_types=1);

namespace Regras;

use Dados\RepositorioRecursosMcp;
use Nucleo\Mcp\ServidorMcp;

/**
 * Catálogo Corporativo de Recursos URI (ne4x://) e Prompts do Servidor MCP (Camada regras/).
 *
 * Contém exclusivamente regras de consolidação, cálculos de pipeline ponderado
 * e geração de prompts corporativos, delegando 100% do SQL para Dados\RepositorioRecursosMcp.
 */
final class CatalogoMcpCorporativo
{
    /**
     * Registra todos os recursos URI (ne4x://*) e templates de prompt no ServidorMcp.
     */
    public static function configurarCatalogoPadrao(
        ServidorMcp $servidorMcp,
        ?RepositorioRecursosMcp $repositorioRecursos = null
    ): void {
        $repositorioAtivo = $repositorioRecursos ?? new RepositorioRecursosMcp();

        self::registrarRecursosCorporativos($servidorMcp, $repositorioAtivo);
        self::registrarPromptsCorporativos($servidorMcp);
    }

    private static function registrarRecursosCorporativos(
        ServidorMcp $servidorMcp,
        RepositorioRecursosMcp $repositorioRecursos
    ): void {
        $servidorMcp->registrarRecurso(
            'ne4x://erp/produtos',
            'Catálogo de Produtos do ERP',
            'Lista de produtos, saldo em estoque e preços do locatário ativo.',
            'application/json',
            static function (int $identificadorTenant) use ($repositorioRecursos): array {
                $listaProdutosAtivos = $repositorioRecursos->buscarProdutosErpPorTenant($identificadorTenant);
                return [
                    'tenant_id' => $identificadorTenant,
                    'total' => count($listaProdutosAtivos),
                    'produtos' => $listaProdutosAtivos,
                ];
            }
        );

        $servidorMcp->registrarRecurso(
            'ne4x://saas/info',
            'Metadados e Cotas do Tenant SaaS',
            'Informações sobre o locatário ativo, cotas de IA, limites de usuários e módulos autorizados.',
            'application/json',
            static function (int $identificadorTenant): array {
                return [
                    'tenant_id' => $identificadorTenant,
                    'plano' => 'Pro Enterprise',
                    'limites' => [
                        'max_usuarios' => 50,
                        'max_requisicoes_ia_mes' => 100000,
                        'tokens_ia_acumulados' => 1250,
                    ],
                    'modulos_habilitados' => ['crm', 'erp', 'cms', 'saas', 'trader', 'ia'],
                    'status' => 'ativo',
                ];
            }
        );

        $servidorMcp->registrarRecurso(
            'ne4x://cms/artigos',
            'Artigos Publicados no CMS',
            'Catálogo de artigos, notícias e tutoriais publicados no CMS corporativo.',
            'application/json',
            static function (int $identificadorTenant) use ($repositorioRecursos): array {
                $listaArtigosPublicados = $repositorioRecursos->buscarArtigosCmsPorTenant($identificadorTenant);
                return [
                    'tenant_id' => $identificadorTenant,
                    'total' => count($listaArtigosPublicados),
                    'artigos' => $listaArtigosPublicados,
                ];
            }
        );

        $servidorMcp->registrarRecurso(
            'ne4x://crm/pipeline',
            'Pipeline e Funil Comercial do CRM',
            'Métricas de negócios, estágios do funil e valores ponderados por probabilidade.',
            'application/json',
            static function (int $identificadorTenant) use ($repositorioRecursos): array {
                $listaNegociosAtivos = $repositorioRecursos->buscarNegociosPipelineCrmPorTenant($identificadorTenant);
                $totalOrcamentoBruto = 0.0;
                $totalOrcamentoPonderado = 0.0;

                foreach ($listaNegociosAtivos as $registroNegocio) {
                    $valorNegocio = (float) ($registroNegocio['valor'] ?? 0.0);
                    $probabilidadeFechamento = (float) ($registroNegocio['probabilidade'] ?? 0.0);
                    $totalOrcamentoBruto += $valorNegocio;
                    $totalOrcamentoPonderado += ($valorNegocio * ($probabilidadeFechamento / 100.0));
                }

                return [
                    'tenant_id' => $identificadorTenant,
                    'total_negocios' => count($listaNegociosAtivos),
                    'valor_total_bruto' => round($totalOrcamentoBruto, 2),
                    'valor_total_ponderado' => round($totalOrcamentoPonderado, 2),
                    'negocios' => $listaNegociosAtivos,
                ];
            }
        );

        $servidorMcp->registrarRecurso(
            'ne4x://crm/assinaturas',
            'Contratos e Assinaturas Recorrentes do CRM',
            'Lista de contratos ativos, receita mensal recorrente (MRR) e dados de cobrança.',
            'application/json',
            static function (int $identificadorTenant) use ($repositorioRecursos): array {
                $listaAssinaturas = $repositorioRecursos->buscarAssinaturasPorTenant($identificadorTenant);
                $receitaRecorrente = 0.0;
                foreach ($listaAssinaturas as $assinatura) {
                    if (($assinatura['situacao'] ?? '') === 'ativa') {
                        $receitaRecorrente += (float) ($assinatura['valor_mensal'] ?? 0.0);
                    }
                }

                return [
                    'tenant_id' => $identificadorTenant,
                    'total_assinaturas' => count($listaAssinaturas),
                    'mrr_total' => round($receitaRecorrente, 2),
                    'assinaturas' => $listaAssinaturas,
                ];
            }
        );
    }

    private static function registrarPromptsCorporativos(ServidorMcp $servidorMcp): void
    {
        $servidorMcp->registrarPrompt(
            'analise_estoque_critico',
            'Prompt corporativo para diagnóstico de ruptura de estoque no ERP.',
            [
                [
                    'name' => 'diasPrevisao',
                    'description' => 'Horizonte de previsão em dias para análise de estoque crítico (padrão: 30)',
                    'required' => false,
                ],
            ],
            static function (array $argumentosRecebidos, int $identificadorTenant): array {
                $diasJanelaPrevisao = isset($argumentosRecebidos['diasPrevisao'])
                    ? (int) $argumentosRecebidos['diasPrevisao']
                    : 30;
                $textoInstrucaoPrompt = "Você é o assistente inteligente de Supply Chain do ne4x-framework. " .
                    "Analise a situação de estoque do locatário #{$identificadorTenant} considerando uma janela de demanda de {$diasJanelaPrevisao} dias. " .
                    "Use as ferramentas 'erp_consultar_produto_sku' e 'erp_resumo_financeiro_estoque' para identificar itens em risco de ruptura e sugerir reposição imediata.";

                return [
                    [
                        'role' => 'user',
                        'content' => [
                            'type' => 'text',
                            'text' => $textoInstrucaoPrompt,
                        ],
                    ],
                ];
            }
        );

        $servidorMcp->registrarPrompt(
            'auditoria_seguranca_tenant',
            'Audita o consumo de tokens de IA, limites de usuários e módulos contratados.',
            [
                [
                    'name' => 'nivelDetalhe',
                    'description' => 'Nível de profundidade da auditoria: resumo ou completo',
                    'required' => false,
                ],
            ],
            static function (array $argumentosRecebidos, int $identificadorTenant): array {
                $nivelProfundidadeAuditoria = (string) ($argumentosRecebidos['nivelDetalhe'] ?? 'completo');
                $textoInstrucaoPrompt = "Você é o auditor de governança e segurança do ne4x-framework. " .
                    "Inspecione os metadados do recurso 'ne4x://saas/info' para o locatário #{$identificadorTenant} em nível '{$nivelProfundidadeAuditoria}'. " .
                    "Verifique se o consumo de tokens de IA está dentro da curva esperada e aponte possíveis excessos de cota.";

                return [
                    [
                        'role' => 'user',
                        'content' => [
                            'type' => 'text',
                            'text' => $textoInstrucaoPrompt,
                        ],
                    ],
                ];
            }
        );
    }
}

