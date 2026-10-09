<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Servicos;

use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Nucleo\Modulos\Saas\Modelos\Plano;
use Nucleo\Modulos\Saas\Repositorios\RepositorioPlanos;

/**
 * Serviço de Governança de Limites de Recursos e Módulos por Plano SaaS.
 */
class VerificadorLimitesSaas
{
    public function __construct(
        private readonly RepositorioPlanos $repositorioPlanos
    ) {
    }

    /**
     * Obtém o plano vinculado ao tenant ativo.
     */
    public function obterPlanoTenant(?ContextoTenant $contexto = null): Plano
    {
        $contextoAtivo = $contexto ?? ContextoTenant::obterAtivo();
        $plano = $this->repositorioPlanos->buscarEntidadePorId($contextoAtivo->planoId);

        if ($plano === null) {
            // Plano padrão com limites conservadores se não encontrado
            return new Plano(
                id: $contextoAtivo->planoId,
                nome: 'Plano Padrão',
                slug: 'padrao',
                limiteUsuarios: 3,
                limiteProdutos: 20,
                modulosLiberados: ['crm', 'cms']
            );
        }

        return $plano;
    }

    /**
     * Valida se o locatário tem permissão para acessar determinado módulo de domínio.
     * 
     * @throws ExcecaoLimiteTenant Se o módulo não estiver incluído no plano contratado.
     */
    public function validarAcessoModulo(string $modulo, ?ContextoTenant $contexto = null): void
    {
        $plano = $this->obterPlanoTenant($contexto);

        if (!$plano->moduloPermitido($modulo)) {
            throw new ExcecaoLimiteTenant(sprintf(
                "Acesso Negado: O módulo [%s] não está habilitado no plano [%s]. Faça upgrade para liberar esta funcionalidade.",
                strtoupper($modulo),
                $plano->nome
            ));
        }
    }

    /**
     * Valida se um novo produto pode ser cadastrado com base no teto do plano.
     * 
     * @throws ExcecaoLimiteTenant Se o limite já foi atingido.
     */
    public function validarLimiteProdutos(int $totalAtual, ?ContextoTenant $contexto = null): void
    {
        $plano = $this->obterPlanoTenant($contexto);

        if ($plano->limiteProdutos !== -1 && $totalAtual >= $plano->limiteProdutos) {
            throw new ExcecaoLimiteTenant(sprintf(
                "Limite de Catálogo Atingido: Seu plano [%s] permite no máximo %d produtos (Total atual: %d).",
                $plano->nome,
                $plano->limiteProdutos,
                $totalAtual
            ));
        }
    }

    /**
     * Valida se um novo usuário pode ser adicionado à equipe.
     * 
     * @throws ExcecaoLimiteTenant Se o limite de usuários foi alcançado.
     */
    public function validarLimiteUsuarios(int $totalAtual, ?ContextoTenant $contexto = null): void
    {
        $plano = $this->obterPlanoTenant($contexto);

        if ($plano->limiteUsuarios !== -1 && $totalAtual >= $plano->limiteUsuarios) {
            throw new ExcecaoLimiteTenant(sprintf(
                "Limite de Membros Atingido: Seu plano [%s] permite até %d usuários (Total atual: %d).",
                $plano->nome,
                $plano->limiteUsuarios,
                $totalAtual
            ));
        }
    }
}
