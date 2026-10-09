<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Modelos;

/**
 * Entidade de Domínio representando uma Mensagem trocada com Agentes de IA.
 */
final class MensagemChat
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly int $sessaoId,
        public readonly string $papel, // 'system', 'user', 'assistant'
        public readonly string $conteudo,
        public readonly int $tokensEstimados = 0,
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            sessaoId: (int) ($dados['sessao_id'] ?? 0),
            papel: (string) ($dados['papel'] ?? 'user'),
            conteudo: (string) ($dados['conteudo'] ?? ''),
            tokensEstimados: (int) ($dados['tokens_estimados'] ?? 0),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }
}
