<?php

declare(strict_types=1);

namespace Backend\Controladores;

use Dados\RepositorioEventosEmpresa;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Integracao\ReceptorGancho;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\Repositorios\RepositorioTenants;

final class ControladorWebhookEmpresa
{
    public function receber(Requisicao $requisicao): Resposta
    {
        $codigo = $requisicao->obterCabecalho('x-ne4x-empresa') ?? '';
        $chaves = json_decode(getenv('NE4X_CMS_WEBHOOK_KEYS') ?: '{}', true);
        $chave = is_array($chaves) ? ($chaves[$codigo] ?? null) : null;
        if (!is_string($chave) || strlen($chave) < 32
            || count(array_keys($chaves, $chave, true)) !== 1) {
            return Resposta::json(['erro' => 'Integração não autorizada.'], 403);
        }
        if (strlen($requisicao->corpoBruto) > 1048576) {
            return Resposta::json(['erro' => 'Payload excede 1 MiB.'], 413);
        }
        $recebido = (new ReceptorGancho($chave))->processar($requisicao);
        $empresa = (new RepositorioTenants())->buscarAtivaComPlano($codigo);
        if (!$empresa?->estaAtivo()) {
            return Resposta::json(['erro' => 'Integração não autorizada.'], 403);
        }
        if (!is_string($recebido['origem']) || mb_strlen($recebido['origem']) > 100
            || !is_string($recebido['evento']) || mb_strlen($recebido['evento']) > 100
            || !is_array($recebido['dados']) || $requisicao->obterJson() === []) {
            return Resposta::json(['erro' => 'Payload de evento inválido.'], 422);
        }

        $novo = (new RepositorioEventosEmpresa())->registrar(
            $empresa->id, $recebido['origem'], $recebido['evento'],
            $recebido['dados'], hash('sha256', $requisicao->corpoBruto)
        );
        return Resposta::json(['sucesso' => true, 'novo' => $novo], $novo ? 201 : 200);
    }

    public function listar(Requisicao $requisicao): Resposta
    {
        return Resposta::json(
            ['eventos' => (new RepositorioEventosEmpresa())->listar(ContextoTenant::obterAtivo()->id)],
            200,
            ['Cache-Control' => 'no-store']
        );
    }
}
