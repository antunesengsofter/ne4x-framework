<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Seguranca\ServicoAutenticador;

/**
 * Controlador de Autenticação, Sessão, Tokens e Perfil de Acesso.
 */
class ControladorAutenticacao
{
    private ServicoAutenticador $autenticador;

    public function __construct(?ServicoAutenticador $autenticador = null)
    {
        $this->autenticador = $autenticador ?? new ServicoAutenticador();
    }

    public function criarTokenAcesso(Requisicao $requisicao): Resposta
    {
        $usuario = $this->autenticador->resolverUsuarioRequisicao($requisicao);
        if (!$usuario) {
            return Resposta::json(['erro' => 'Não autenticado.'], 401);
        }

        $dados = $requisicao->obterJson() ?: $requisicao->dadosPost;
        $nomeToken = (string) ($dados['nome_token'] ?? 'Token Pessoal');
        $diasValidade = isset($dados['dias_validade']) ? (int) $dados['dias_validade'] : 30;

        $escopos = $dados['escopos'] ?? null;
        $permitidos = \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo()->metadados['permissoes'] ?? [];
        if (($usuario['tipo_auth'] ?? '') === 'pat' || !is_array($escopos) || $escopos === []
            || strlen($nomeToken) > 100 || $diasValidade < 1 || $diasValidade > 90) {
            return Resposta::json(['erro' => 'Informe nome, validade de 1 a 90 dias e escopos expl?citos.'], 422);
        }
        foreach ($escopos as $escopo) {
            if (!is_string($escopo) || $escopo === '*' || !in_array($escopo, $permitidos, true)) {
                return Resposta::json(['erro' => 'Escopo n?o autorizado.'], 403);
            }
        }

        $escopos = array_values(array_unique($escopos));
        $tokenGerado = $this->autenticador->gerarPersonalAccessToken(
            idUsuario: (int) $usuario['id'],
            nomeToken: $nomeToken,
            diasValidade: $diasValidade,
            idTenant: (int) $usuario['id_tenant'],
            escopos: $escopos
        );

        return Resposta::json([
            'sucesso' => true,
            'token' => $tokenGerado['token_bruto'],
            'expira_em' => $tokenGerado['expiracao'],
            'aviso' => 'Copie este token agora, ele não será exibido novamente.',
        ], 201, auditoria: ['acao' => 'emitir', 'recurso' => 'pat', 'escopos' => $escopos, 'dias_validade' => $diasValidade]);
    }

    public function listarTokens(Requisicao $requisicao): Resposta
    {
        $tenant = \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo();
        $tokens = (new \Dados\RepositorioCredenciais())->listar($tenant->id, $tenant->metadados['usuario']);
        return Resposta::json(['tokens' => $tokens], 200, ['Cache-Control' => 'no-store']);
    }

    public function revogarToken(Requisicao $requisicao, array $parametros): Resposta
    {
        $tenant = \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo();
        $revogado = (new \Dados\RepositorioCredenciais())->revogarPat($tenant->id, $tenant->metadados['usuario'], (int) $parametros['id']);
        return $revogado
            ? new Resposta('', 204, auditoria: ['acao' => 'revogar', 'recurso' => 'pat', 'id' => (int) $parametros['id']])
            : Resposta::json(['erro' => 'Token não encontrado.'], 404);
    }

    public function logout(Requisicao $requisicao): Resposta
    {
        $credenciais = new \Dados\RepositorioCredenciais();
        $auth = $requisicao->obterCabecalho('authorization');
        if ($auth === null) {
            return (new \Nucleo\Seguranca\GerenciadorSessao())->destruir()
                ? new Resposta('', 204) : Resposta::json(['erro' => 'Sessão indisponível.'], 503);
        }
        $token = substr($auth, 7);
        $jwt = (new \Nucleo\Seguranca\GeradorJwtNativo())->validar($token);
        if ($jwt !== null) {
            $credenciais->revogarJwt($token, $jwt['exp']);
        } else {
            $tenant = \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo();
            $identidade = $this->autenticador->resolverPorToken($token);
            if ($identidade !== null) {
                $credenciais->revogarPat($tenant->id, $tenant->metadados['usuario'], $identidade['id_token']);
            }
        }
        return new Resposta('', 204);
    }

    public function permissoes(Requisicao $requisicao): Resposta
    {
        $contexto = \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo();
        $modulos = $contexto->metadados['modulos'];
        $permissoes = array_values(array_filter($contexto->metadados['permissoes'], static function (string $permissao) use ($modulos): bool {
            $modulo = explode('.', $permissao, 2)[0];
            return $modulo === 'sistema' || in_array($modulo, $modulos, true);
        }));
        return Resposta::json(['permissoes' => $permissoes], 200, ['Cache-Control' => 'no-store']);
    }

    public function perfil(Requisicao $requisicao): Resposta
    {
        $usuario = $this->autenticador->resolverUsuarioRequisicao($requisicao);
        if (!$usuario) {
            return Resposta::json(['erro' => 'Não autenticado.'], 401);
        }

        return Resposta::json([
            'sucesso' => true,
            'usuario' => array_intersect_key($usuario, array_flip(['id', 'id_tenant', 'nome', 'email', 'tipo_auth'])),
        ]);
    }
}

