<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Ia\Servicos\ServicoGatewayIa;
use Nucleo\Modulos\Saas\ContextoTenant;
use Regras\ConfiguracaoProvedoresEmpresa;

final class ControladorProvedoresIa
{
    private ServicoGatewayIa $gateway;

    public function __construct(?ServicoGatewayIa $gateway = null)
    {
        if (ContextoTenant::temTenantAtivo()) {
            $tenant = ContextoTenant::obterAtivo();
            $gateway ??= new ServicoGatewayIa(ConfiguracaoProvedoresEmpresa::carregar($tenant->slug));
        }
        $this->gateway = $gateway ?? new ServicoGatewayIa();
    }

    public function sincronizar(Requisicao $requisicao): Resposta
    {
        $dados = $requisicao->obterJson();
        if (ContextoTenant::temTenantAtivo() && $dados !== []) {
            return Resposta::json(['erro' => 'Configure as chaves da empresa no ambiente.'], 422);
        }
        $tenant = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : null;
        $chaves = $tenant === null && is_array($dados['chaves'] ?? null) ? $dados['chaves'] : [];
        $resultado = $this->gateway->sincronizarCatalogoModelos($chaves, $tenant);
        return Resposta::json([
            'sucesso' => true,
            'mensagem' => 'Sincronização dinâmica de modelos concluída.',
            'resultado' => $resultado,
        ]);
    }

    public function status(Requisicao $requisicao): Resposta
    {
        $tenant = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo()->id : null;
        $catalogo = $this->gateway->obterCatalogoModelos($tenant);
        $consolidados = $this->gateway->obterCatalogoModelosConsolidado($tenant);
        $status = [];
        foreach (['google', 'openai', 'openrouter'] as $provedor) {
            $info = $catalogo['fornecedores'][$provedor] ?? [];
            $status[$provedor] = [
                'nome' => $info['nome'] ?? ucfirst($provedor),
                'configurado' => !empty($info['tem_chave']),
                'total_modelos' => count(array_filter($consolidados, static fn (array $m): bool => ($m['provedor'] ?? '') === $provedor)),
            ];
        }
        return Resposta::json([
            'sucesso' => true, 'provedores_principais' => $status,
            'total_modelos_disponiveis' => count($consolidados),
        ]);
    }
}
