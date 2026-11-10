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

    public function login(Requisicao $requisicao): Resposta
    {
        $dados = $requisicao->obterJson() ?: $requisicao->dadosPost;
        $email = (string) ($dados['email'] ?? '');
        $senha = (string) ($dados['senha'] ?? '');
        $codigo2Fa = isset($dados['codigo_2fa']) ? (string) $dados['codigo_2fa'] : null;
        $idTenant = (int) ($dados['id_tenant'] ?? 1);

        if ($email === '' || $senha === '') {
            return Resposta::json(['erro' => 'E-mail e senha são obrigatórios.'], 400);
        }

        $resultado = $this->autenticador->autenticar($email, $senha, $codigo2Fa, $idTenant);
        $statusHttp = $resultado['sucesso'] ? 200 : (!empty($resultado['requer_2fa']) ? 403 : 401);

        return Resposta::json($resultado, $statusHttp);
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

        $tokenGerado = $this->autenticador->gerarPersonalAccessToken(
            idUsuario: (int) $usuario['id'],
            nomeToken: $nomeToken,
            diasValidade: $diasValidade,
            idTenant: (int) ($usuario['id_tenant'] ?? 1)
        );

        return Resposta::json([
            'sucesso' => true,
            'token' => $tokenGerado['token_bruto'],
            'expira_em' => $tokenGerado['expiracao'],
            'aviso' => 'Copie este token agora, ele não será exibido novamente.',
        ], 201);
    }

    public function perfil(Requisicao $requisicao): Resposta
    {
        $usuario = $this->autenticador->resolverUsuarioRequisicao($requisicao);
        if (!$usuario) {
            return Resposta::json(['erro' => 'Não autenticado.'], 401);
        }

        return Resposta::json([
            'sucesso' => true,
            'usuario' => $usuario,
        ]);
    }
}

