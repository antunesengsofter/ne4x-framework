<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Modelos;

/**
 * Entidade de Domínio representando uma Sessão de Chat com Agente de IA.
 */
final class SessaoChat
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $titulo,
        public readonly string $modelo = 'gemini-2.5-pro',
        public readonly float $temperatura = 0.7,
        public readonly bool $ativo = true,
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            titulo: (string) ($dados['titulo'] ?? 'Nova Conversa'),
            modelo: (string) ($dados['modelo'] ?? 'gemini-2.5-pro'),
            temperatura: (float) ($dados['temperatura'] ?? 0.7),
            ativo: (bool) ($dados['ativo'] ?? true),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }
}
