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
    private ?RepositorioPlanos $repositorioPlanos;

    public function __construct(
        ?RepositorioPlanos $repositorioPlanos = null
    ) {
        $this->repositorioPlanos = $repositorioPlanos;
        if ($this->repositorioPlanos === null && class_exists(RepositorioPlanos::class)) {
            try {
                $this->repositorioPlanos = new RepositorioPlanos();
            } catch (\Throwable) {
                $this->repositorioPlanos = null;
            }
        }
    }

    /**
     * Obtém o plano vinculado ao tenant ativo.
     */
    public function obterPlanoTenant(?ContextoTenant $contexto = null): Plano
    {
        $contextoAtivo = $contexto ?? (ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo() : null);
        $planoId = $contextoAtivo?->planoId ?? 1;

        if ($this->repositorioPlanos !== null) {
            $plano = $this->repositorioPlanos->buscarEntidadePorId($planoId);
            if ($plano !== null) {
                return $plano;
            }
        }

        // Plano padrão com limites conservadores se não encontrado
        return new Plano(
            id: $planoId,
            nome: 'Plano Padrão',
            slug: 'padrao',
            limiteUsuarios: 3,
            limiteProdutos: 20,
            modulosLiberados: ['crm', 'cms', 'ia'],
            limiteTokensIa: 50000
        );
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

    /**
     * Valida se a quantidade acumulada de tokens consumidos no mês excede o limite do plano.
     * 
     * @throws ExcecaoLimiteTenant Se a cota mensal de tokens de IA estiver esgotada.
     */
    public function validarLimiteTokensIa(int $tokensConsumidosMes, ?ContextoTenant $contexto = null): void
    {
        $plano = $this->obterPlanoTenant($contexto);

        if ($plano->limiteTokensIa !== -1 && $tokensConsumidosMes >= $plano->limiteTokensIa) {
            throw new ExcecaoLimiteTenant(sprintf(
                "Limite de Tokens Atingido: Seu plano [%s] atingiu a cota de %d tokens mensais de IA (Consumo atual: %d). Faça upgrade do seu plano para continuar gerando respostas com IA.",
                $plano->nome,
                $plano->limiteTokensIa,
                $tokensConsumidosMes
            ));
        }
    }
}

