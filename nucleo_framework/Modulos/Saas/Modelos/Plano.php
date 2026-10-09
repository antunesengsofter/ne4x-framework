<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas\Modelos;

/**
 * Entidade de Domínio representando um Plano de Assinatura e seus limites de recursos.
 */
final class Plano
{
    /**
     * @param int $id Identificador do plano.
     * @param string $nome Nome comercial (ex: 'Starter', 'Pro', 'Enterprise').
     * @param string $slug Slug do plano (ex: 'starter').
     * @param int $limiteUsuarios Máximo de usuários permitidos (-1 para ilimitado).
     * @param int $limiteProdutos Máximo de produtos no catálogo (-1 para ilimitado).
     * @param list<string> $modulosLiberados Lista de módulos autorizados (ex: ['crm', 'erp', 'cms']).
     */
    public function __construct(
        public readonly int $id,
        public readonly string $nome,
        public readonly string $slug,
        public readonly int $limiteUsuarios = 5,
        public readonly int $limiteProdutos = 50,
        public readonly array $modulosLiberados = ['crm', 'cms']
    ) {
    }

    public static function deArray(array $dados): self
    {
        $modulos = $dados['modulos_liberados'] ?? ['crm', 'cms'];
        if (is_string($modulos)) {
            $modulos = json_decode($modulos, true) ?? ['crm', 'cms'];
        }

        return new self(
            id: (int) ($dados['id'] ?? 0),
            nome: (string) ($dados['nome'] ?? ''),
            slug: (string) ($dados['slug'] ?? ''),
            limiteUsuarios: (int) ($dados['limite_usuarios'] ?? 5),
            limiteProdutos: (int) ($dados['limite_produtos'] ?? 50),
            modulosLiberados: (array) $modulos
        );
    }

    /**
     * Verifica se o plano concede acesso a um determinado módulo.
     */
    public function moduloPermitido(string $modulo): bool
    {
        return in_array(strtolower($modulo), array_map('strtolower', $this->modulosLiberados), true);
    }
}
