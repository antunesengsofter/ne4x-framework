<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Modelos;

/**
 * Entidade de Domínio representando uma Oportunidade / Negócio no Pipeline do CRM.
 */
final class Negocio
{
    /**
     * @param int $id Identificador do negócio.
     * @param int $idTenant Locatário proprietário.
     * @param int $contatoId Contato / Lead associado.
     * @param string $titulo Título descritivo do negócio.
     * @param float $valor Valor monetário da negociação.
     * @param string $estagio Estágio no funil ('prospeccao', 'qualificacao', 'proposta', 'negociacao', 'ganho', 'perdido').
     * @param int $probabilidade Probabilidade de fechamento em percentual (0 a 100).
     */
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly int $contatoId,
        public readonly string $titulo,
        public readonly float $valor,
        public readonly string $estagio = 'prospeccao',
        public readonly int $probabilidade = 20,
        public readonly ?string $criadoEm = null
    ) {
    }

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            contatoId: (int) ($dados['contato_id'] ?? 0),
            titulo: (string) ($dados['titulo'] ?? ''),
            valor: (float) ($dados['valor'] ?? 0.0),
            estagio: (string) ($dados['estagio'] ?? 'prospeccao'),
            probabilidade: (int) ($dados['probabilidade'] ?? 20),
            criadoEm: isset($dados['criado_em']) ? (string) $dados['criado_em'] : null
        );
    }

    /**
     * Retorna o valor esperado ponderado pela probabilidade do estágio.
     */
    public function valorPonderado(): float
    {
        return round($this->valor * ($this->probabilidade / 100), 2);
    }
}
