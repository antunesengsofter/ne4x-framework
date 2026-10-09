<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Ia\Repositorios\RepositorioChat;
use Nucleo\Modulos\Ia\Servicos\ServicoAgenteCognitivo;
use Nucleo\Modulos\Saas\ContextoTenant;

/**
 * Controlador de Endpoints do Módulo IA.
 */
class ControladorIa
{
    private RepositorioChat $repositorioChat;
    private ServicoAgenteCognitivo $servicoAgente;

    public function __construct(?RepositorioChat $repChat = null)
    {
        $this->repositorioChat = $repChat ?? new RepositorioChat();
        $this->servicoAgente = new ServicoAgenteCognitivo($this->repositorioChat);
    }

    /**
     * Retorna a lista de sessões ativas do tenant.
     */
    public function sessoes(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $sessoes = $this->repositorioChat->listarSessoes();
        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'total' => count($sessoes),
            'sessoes' => array_map(static fn($s): array => [
                'id' => $s->id,
                'titulo' => $s->titulo,
                'modelo' => $s->modelo,
                'temperatura' => $s->temperatura,
            ], $sessoes),
        ]);
    }

    /**
     * Interage com o agente cognitivo em uma sessão.
     */
    public function conversar(Requisicao $requisicao): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não inicializado.'], 400);
        }

        $sessaoId = (int) ($requisicao->obterDado('sessao_id') ?? 1);
        $mensagem = (string) ($requisicao->obterDado('mensagem') ?? '');

        if (trim($mensagem) === '') {
            return Resposta::json(['sucesso' => false, 'erro' => 'Mensagem não pode ser vazia.'], 422);
        }

        $resultado = $this->servicoAgente->interagir($sessaoId, $mensagem);

        return Resposta::json([
            'sucesso' => true,
            'tenant_id' => ContextoTenant::obterAtivo()->id,
            'resultado' => $resultado,
        ]);
    }
}
