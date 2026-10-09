<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Trader\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Trader\Repositorios\RepositorioTrader;
use Nucleo\Modulos\Trader\Servicos\ServicoAnaliseGrafica;

/**
 * Controlador de Endpoints do Módulo Trader.
 */
class ControladorTrader
{
    private RepositorioTrader $repositorioTrader;
    private ServicoAnaliseGrafica $servicoAnalise;

    public function __construct(?RepositorioTrader $repTrader = null)
    {
        $this->repositorioTrader = $repTrader ?? new RepositorioTrader();
        $this->servicoAnalise = new ServicoAnaliseGrafica($this->repositorioTrader);
    }

    /**
     * Retorna a lista de ativos cadastrados no portfólio do tenant.
     */
    public function ativos(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $ativos = $this->repositorioTrader->listarAtivos();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($ativos),
            'ativos' => array_map(static fn($a): array => [
                'id' => $a->id,
                'simbolo' => $a->simbolo,
                'nome' => $a->nome,
                'tipo' => $a->tipo,
            ], $ativos),
        ]);
    }

    /**
     * Retorna o resumo técnico de um ativo (último preço, variação e SMA-9).
     */
    public function resumo(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $ativoId = (int) ($requisicao->obterParametro('ativo_id') ?? 1);
        $resumo = $this->servicoAnalise->consolidarResumoAtivo($ativoId);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'resumo' => $resumo,
        ]);
    }
}
