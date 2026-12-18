<?php

declare(strict_types=1);

namespace Backend;

use Dados\RepositorioAuditoriaAcesso;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use Throwable;

final class AuditoriaHttp
{
    public function registrar(Requisicao $requisicao, Resposta $resposta, string $correlacao): void
    {
        $status = $resposta->status;
        $caminho = $requisicao->caminho;
        $evento = match (true) {
            $requisicao->metodo === 'POST' && in_array($caminho, ['/login', '/api/auth/login'], true) => 'login',
            $requisicao->metodo === 'POST' && in_array($caminho, ['/logout', '/api/auth/logout'], true) => 'logout',
            !in_array($requisicao->metodo, ['GET', 'HEAD'], true) && str_starts_with($caminho, '/api/admin/') => 'administracao',
            !in_array($requisicao->metodo, ['GET', 'HEAD'], true) && str_starts_with($caminho, '/api/auth/tokens') => 'credencial',
            in_array($status, [401, 403], true) => 'recusa',
            default => null,
        };
        if ($evento === null) {
            return;
        }

        $contexto = ContextoTenant::temTenantAtivo() ? ContextoTenant::obterAtivo() : null;
        $dados = [
            'correlacao' => $correlacao,
            'evento' => $evento,
            'status' => $status,
            'empresa' => $contexto?->id,
            'usuario' => $contexto?->metadados['usuario'] ?? null,
            'detalhes' => $resposta->auditoria === [] ? null : $resposta->auditoria,
        ];
        try {
            (new RepositorioAuditoriaAcesso())->registrar($dados);
        } catch (Throwable) {
            if (!RegistradorHistoricoSistema::registrarEvento('ACESSO', 'AVISO', 'Persistência de auditoria indisponível.', $dados)) {
                error_log('Persistência de auditoria indisponível. ' . json_encode($dados, JSON_INVALID_UTF8_SUBSTITUTE));
            }
        }
    }
}
