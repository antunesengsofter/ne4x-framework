<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas;

use RuntimeException;

/**
 * Representa e gerencia o contexto do Tenant ativo no ciclo de vida da requisição.
 * 
 * Mantém os dados da empresa locatária atual e provê acesso O(1)
 * para injeção automática de filtros no RepositorioTenantBase.
 */
final class ContextoTenant
{
    private static ?self $instanciaAtiva = null;

    /**
     * @param int $id Identificador primário no banco de dados.
     * @param string $slug Identificador único para URLs ou subdomínios (ex: 'acme').
     * @param string $razaoSocial Nome oficial da organização.
     * @param string $status Estado da conta ('ativo', 'suspenso', 'cancelado').
     * @param int $planoId Identificador do plano contratado.
     * @param array<string, mixed> $metadados Configurações específicas adicionais.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $razaoSocial,
        public readonly string $status = 'ativo',
        public readonly int $planoId = 1,
        public readonly array $metadados = []
    ) {
    }

    /**
     * Define a instância global do tenant ativo para a requisição corrente.
     */
    public static function definirAtivo(self $contexto): void
    {
        self::$instanciaAtiva = $contexto;
    }

    /**
     * Obtém o tenant ativo da requisição atual.
     * 
     * @throws RuntimeException Se nenhum tenant foi inicializado no ciclo HTTP.
     */
    public static function obterAtivo(): self
    {
        if (self::$instanciaAtiva === null) {
            throw new RuntimeException("Nenhum tenant ativo foi definido no contexto da requisição.");
        }

        return self::$instanciaAtiva;
    }

    /**
     * Verifica se existe um tenant ativo configurado.
     */
    public static function temTenantAtivo(): bool
    {
        return self::$instanciaAtiva !== null;
    }

    /**
     * Reseta o contexto de tenant (útil para testes unitários ou término do ciclo).
     */
    public static function limpar(): void
    {
        self::$instanciaAtiva = null;
    }

    /**
     * Verifica se a conta do tenant está regular e apta a realizar operações.
     */
    public function estaAtivo(): bool
    {
        return $this->status === 'ativo';
    }
}
