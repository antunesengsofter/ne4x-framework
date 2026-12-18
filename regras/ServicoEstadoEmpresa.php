<?php

declare(strict_types=1);

namespace Regras;

use Dados\RepositorioAuditoriaAcesso;
use DomainException;
use Nucleo\Modulos\Saas\Repositorios\RepositorioTenants;

final class ServicoEstadoEmpresa
{
    public function alterar(string $codigo, bool $suspender): array
    {
        $destino = $suspender ? 'suspenso' : 'ativo';
        $empresas = new RepositorioTenants();

        return $empresas->executarTransacional(function (RepositorioTenants $empresas) use ($codigo, $suspender, $destino): array {
            $empresa = $empresas->buscarPorSlug($codigo, bloquear: true);
            if ($empresa === null || !in_array($empresa->status, ['ativo', 'suspenso'], true)) {
                throw new DomainException('Empresa não encontrada ou estado incompatível com a operação.');
            }

            if (!$suspender && !$empresas->temPlano($empresa->id)) {
                throw new DomainException('Reativação exige um plano existente para a empresa.');
            }

            $alterado = $empresa->status !== $destino;
            $correlacao = null;
            if ($alterado) {
                $empresas->atualizar($empresa->id, ['status' => $destino]);
                $correlacao = bin2hex(random_bytes(16));
                (new RepositorioAuditoriaAcesso())->registrar([
                    'correlacao' => $correlacao,
                    'evento' => 'estado_empresa',
                    'status' => null,
                    'empresa' => $empresa->id,
                    'usuario' => null,
                    'detalhes' => ['origem' => 'cli', 'anterior' => $empresa->status, 'atual' => $destino],
                ]);
            }

            return ['empresa' => $empresa->slug, 'status' => $destino, 'alterado' => $alterado, 'correlacao' => $correlacao];
        });
    }
}
