<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\Repositorios\RepositorioPlanos;
use Nucleo\Modulos\Saas\Servicos\VerificadorLimitesSaas;

/**
 * Controlador de Endpoints do Módulo SaaS.
 */
class ControladorTenant
{
    private VerificadorLimitesSaas $verificadorLimites;

    public function __construct(
        private readonly ?RepositorioPlanos $repositorioPlanos = null
    ) {
        $repositorio = $this->repositorioPlanos ?? new RepositorioPlanos();
        $this->verificadorLimites = new VerificadorLimitesSaas($repositorio);
    }

    /**
     * Retorna os dados do locatário ativo e os limites de seu plano contratado.
     */
    public function info(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json([
                'sucesso' => false,
                'erro' => 'Nenhum tenant ativo foi identificado para esta requisição.',
            ], 400);
        }

        $tenant = ContextoTenant::obterAtivo();
        $plano = $this->verificadorLimites->obterPlanoTenant($tenant);

        return Resposta::json([
            'sucesso' => true,
            'tenant' => [
                'id' => $tenant->id,
                'slug' => $tenant->slug,
                'razao_social' => $tenant->razaoSocial,
                'status' => $tenant->status,
                'ativo' => $tenant->estaAtivo(),
            ],
            'plano' => [
                'id' => $plano->id,
                'nome' => $plano->nome,
                'limite_usuarios' => $plano->limiteUsuarios,
                'limite_produtos' => $plano->limiteProdutos,
                'modulos_liberados' => $plano->modulosLiberados,
            ],
        ]);
    }
}
