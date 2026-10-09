<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Servicos;

use InvalidArgumentException;
use Nucleo\Modulos\Crm\Repositorios\RepositorioNegocios;

/**
 * Serviço de Gestão e Métricas do Funil de Vendas (Pipeline Comercial).
 */
class ServicoPipelineVendas
{
    /**
     * Mapeamento canônico de probabilidades automáticas por estágio do funil.
     * @var array<string, int>
     */
    private const ESTAGIOS_PROBABILIDADES = [
        'prospeccao' => 20,
        'qualificacao' => 40,
        'proposta' => 60,
        'negociacao' => 80,
        'ganho' => 100,
        'perdido' => 0,
    ];

    public function __construct(
        private readonly RepositorioNegocios $repositorioNegocios
    ) {
    }

    /**
     * Move um negócio para o próximo estágio ajustando a probabilidade prevista.
     * 
     * @throws InvalidArgumentException Se o estágio informado não for reconhecido.
     */
    public function moverEstagio(int $negocioId, string $novoEstagio): bool
    {
        $estagioNormalizado = strtolower($novoEstagio);
        if (!array_key_exists($estagioNormalizado, self::ESTAGIOS_PROBABILIDADES)) {
            throw new InvalidArgumentException("Estágio inválido para o pipeline: [{$novoEstagio}].");
        }

        $probabilidade = self::ESTAGIOS_PROBABILIDADES[$estagioNormalizado];
        return $this->repositorioNegocios->mudarEstagio($negocioId, $estagioNormalizado, $probabilidade);
    }

    /**
     * Consolida o resumo quantitativo e financeiro do funil do tenant ativo.
     * 
     * @return array<string, mixed>
     */
    public function consolidarMetricas(): array
    {
        $negocios = $this->repositorioNegocios->listarTodosNegocios();

        $estagios = [
            'prospeccao' => ['quantidade' => 0, 'valor' => 0.0],
            'qualificacao' => ['quantidade' => 0, 'valor' => 0.0],
            'proposta' => ['quantidade' => 0, 'valor' => 0.0],
            'negociacao' => ['quantidade' => 0, 'valor' => 0.0],
            'ganho' => ['quantidade' => 0, 'valor' => 0.0],
            'perdido' => ['quantidade' => 0, 'valor' => 0.0],
        ];

        $totalGeralBruto = 0.0;
        $totalGeralPonderado = 0.0;

        foreach ($negocios as $negocio) {
            $estagio = strtolower($negocio->estagio);
            if (!isset($estagios[$estagio])) {
                $estagio = 'prospeccao';
            }

            $estagios[$estagio]['quantidade']++;
            $estagios[$estagio]['valor'] += $negocio->valor;

            if ($estagio !== 'perdido') {
                $totalGeralBruto += $negocio->valor;
                $totalGeralPonderado += $negocio->valorPonderado();
            }
        }

        $totalNegocios = count($negocios);
        $totalGanhos = $estagios['ganho']['quantidade'];
        $taxaConversao = $totalNegocios > 0 ? round(($totalGanhos / $totalNegocios) * 100, 1) : 0.0;

        return [
            'total_negocios' => $totalNegocios,
            'total_bruto' => round($totalGeralBruto, 2),
            'total_ponderado' => round($totalGeralPonderado, 2),
            'taxa_conversao_pct' => $taxaConversao,
            'estagios' => $estagios,
        ];
    }
}
