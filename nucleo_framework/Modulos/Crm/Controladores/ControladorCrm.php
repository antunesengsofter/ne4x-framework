<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Crm\Repositorios\RepositorioContatos;
use Nucleo\Modulos\Crm\Repositorios\RepositorioNegocios;
use Nucleo\Modulos\Crm\Servicos\ServicoPipelineVendas;
use Nucleo\Modulos\Saas\ContextoTenant;

/**
 * Controlador de Endpoints do Módulo CRM.
 */
class ControladorCrm
{
    private RepositorioContatos $repositorioContatos;
    private RepositorioNegocios $repositorioNegocios;
    private ServicoPipelineVendas $servicoPipeline;

    public function __construct(
        ?RepositorioContatos $repContatos = null,
        ?RepositorioNegocios $repNegocios = null
    ) {
        $this->repositorioContatos = $repContatos ?? new RepositorioContatos();
        $this->repositorioNegocios = $repNegocios ?? new RepositorioNegocios();
        $this->servicoPipeline = new ServicoPipelineVendas($this->repositorioNegocios);
    }

    /**
     * Retorna a lista de contatos pertencentes ao tenant ativo.
     */
    public function contatos(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $contatos = $this->repositorioContatos->listarContatos();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($contatos),
            'contatos' => array_map(static fn($c): array => [
                'id' => $c->id,
                'nome' => $c->nome,
                'email' => $c->email,
                'telefone' => $c->telefone,
                'cargo' => $c->cargo,
                'empresa_nome' => $c->empresaNome,
                'status' => $c->status,
            ], $contatos),
        ]);
    }

    /**
     * Retorna a visão consolidada do funil de vendas (pipeline comercial).
     */
    public function funil(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $metricas = $this->servicoPipeline->consolidarMetricas();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'funil' => $metricas,
        ]);
    }
}
