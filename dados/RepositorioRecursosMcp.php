<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use Throwable;

/**
 * Repositório de Acesso a Dados dos Recursos MCP (Camada dados/).
 *
 * Exclusivo para comunicação parametrizada com o MySQL/MariaDB (InnoDB).
 * Proibido conter regras de negócio, cálculos financeiros ou formatação visual.
 */
final class RepositorioRecursosMcp
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

    /**
     * Busca a lista de produtos do ERP vinculados ao locatário ativo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarProdutosErpPorTenant(int $identificadorTenant, int $limiteRegistros = 100): array
    {
        try {
            $instanciaPdo = $this->conexaoBanco->obterPdo();
            $comandoSql = 'SELECT id, codigo, nome, estoque_atual, preco_venda
                           FROM erp_produtos
                           WHERE id_tenant = :identificador_tenant
                           LIMIT :limite_registros';
            $declaracaoPreparada = $instanciaPdo->prepare($comandoSql);
            $declaracaoPreparada->bindValue(':identificador_tenant', $identificadorTenant, \PDO::PARAM_INT);
            $declaracaoPreparada->bindValue(':limite_registros', $limiteRegistros, \PDO::PARAM_INT);
            $declaracaoPreparada->execute();

            return $declaracaoPreparada->fetchAll();
        } catch (Throwable $erroBanco) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $erroBanco, [
                'recurso' => 'ne4x://erp/produtos',
                'tenant_id' => $identificadorTenant,
            ]);
            return [];
        }
    }

    /**
     * Busca a lista de artigos publicados no CMS do locatário ativo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarArtigosCmsPorTenant(int $identificadorTenant, int $limiteRegistros = 50): array
    {
        try {
            $instanciaPdo = $this->conexaoBanco->obterPdo();
            $comandoSql = 'SELECT id, titulo, slug, status, publicado_em, criado_em
                           FROM cms_artigos
                           WHERE id_tenant = :identificador_tenant
                           ORDER BY id DESC
                           LIMIT :limite_registros';
            $declaracaoPreparada = $instanciaPdo->prepare($comandoSql);
            $declaracaoPreparada->bindValue(':identificador_tenant', $identificadorTenant, \PDO::PARAM_INT);
            $declaracaoPreparada->bindValue(':limite_registros', $limiteRegistros, \PDO::PARAM_INT);
            $declaracaoPreparada->execute();

            return $declaracaoPreparada->fetchAll();
        } catch (Throwable $erroBanco) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $erroBanco, [
                'recurso' => 'ne4x://cms/artigos',
                'tenant_id' => $identificadorTenant,
            ]);
            return [];
        }
    }

    /**
     * Busca as oportunidades comerciais do pipeline CRM do locatário ativo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarNegociosPipelineCrmPorTenant(int $identificadorTenant): array
    {
        try {
            $instanciaPdo = $this->conexaoBanco->obterPdo();
            $comandoSql = 'SELECT id, titulo, valor, estagio, probabilidade
                           FROM crm_negocios
                           WHERE id_tenant = :identificador_tenant';
            $declaracaoPreparada = $instanciaPdo->prepare($comandoSql);
            $declaracaoPreparada->bindValue(':identificador_tenant', $identificadorTenant, \PDO::PARAM_INT);
            $declaracaoPreparada->execute();

            return $declaracaoPreparada->fetchAll();
        } catch (Throwable $erroBanco) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $erroBanco, [
                'recurso' => 'ne4x://crm/pipeline',
                'tenant_id' => $identificadorTenant,
            ]);
            return [];
        }
    }

    /**
     * Busca os contratos e assinaturas ativas do locatário ativo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarAssinaturasPorTenant(int $identificadorTenant): array
    {
        try {
            $instanciaPdo = $this->conexaoBanco->obterPdo();
            $comandoSql = 'SELECT id, id_cliente, titulo_plano, valor_mensal, dia_vencimento, situacao, chave_pix
                           FROM com_assinaturas
                           WHERE id_tenant = :identificador_tenant
                             AND excluido_em IS NULL';
            $declaracaoPreparada = $instanciaPdo->prepare($comandoSql);
            $declaracaoPreparada->bindValue(':identificador_tenant', $identificadorTenant, \PDO::PARAM_INT);
            $declaracaoPreparada->execute();

            return $declaracaoPreparada->fetchAll();
        } catch (Throwable $erroBanco) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $erroBanco, [
                'recurso' => 'ne4x://crm/assinaturas',
                'tenant_id' => $identificadorTenant,
            ]);
            return [];
        }
    }
}

