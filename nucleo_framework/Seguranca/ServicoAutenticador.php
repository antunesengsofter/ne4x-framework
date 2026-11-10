<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

use Dados\RepositorioSeguranca;
use Nucleo\Http\Requisicao;

/**
 * Serviço Orquestrador de Autenticação Híbrida (Sessão, JWT, PAT e 2FA).
 */
class ServicoAutenticador
{
    private RepositorioSeguranca $repositorio;
    private GeradorJwtNativo $jwt;
    private Validador2FaTotp $totp;
    private LimitadorRequisicoes $limitador;
    private GerenciadorSessao $sessao;
    private ControleAcessoRbac $rbac;

    public function __construct(
        ?RepositorioSeguranca $repositorio = null,
        ?GeradorJwtNativo $jwt = null,
        ?Validador2FaTotp $totp = null,
        ?LimitadorRequisicoes $limitador = null,
        ?GerenciadorSessao $sessao = null,
        ?ControleAcessoRbac $rbac = null
    ) {
        $this->repositorio = $repositorio ?? new RepositorioSeguranca();
        $this->jwt = $jwt ?? new GeradorJwtNativo();
        $this->totp = $totp ?? new Validador2FaTotp();
        $this->limitador = $limitador ?? new LimitadorRequisicoes();
        $this->sessao = $sessao ?? new GerenciadorSessao();
        $this->rbac = $rbac ?? new ControleAcessoRbac();
    }

    /**
     * Autentica usuário com e-mail, senha e segundo fator opcional/obrigatório.
     * 
     * @return array{sucesso: bool, requer_2fa?: bool, usuario?: array, token_jwt?: string, mensagem?: string}
     */
    public function autenticar(string $email, string $senha, ?string $codigo2Fa = null, int $idTenant = 1): array
    {
        $identificadorThrottle = "login:{$idTenant}:" . strtolower(trim($email));
        if ($this->limitador->atingiuLimite($identificadorThrottle, 5, 300)) {
            $restam = $this->limitador->segundosRestantes($identificadorThrottle);
            return [
                'sucesso' => false,
                'mensagem' => "Muitas tentativas falhas. Tente novamente em {$restam} segundos.",
            ];
        }

        $usuario = $this->repositorio->buscarUsuarioPorEmail($email, $idTenant);
        if (!$usuario || !password_verify($senha, (string) ($usuario['hash_senha'] ?? ''))) {
            $this->limitador->registrarTentativa($identificadorThrottle, 300);
            return ['sucesso' => false, 'mensagem' => 'Credenciais inválidas.'];
        }

        if (($usuario['status'] ?? 'ativo') !== 'ativo') {
            return ['sucesso' => false, 'mensagem' => 'Conta inativa ou bloqueada.'];
        }

        // Verificação de 2FA TOTP
        if (!empty($usuario['habilitado_2fa'])) {
            if ($codigo2Fa === null || trim($codigo2Fa) === '') {
                return [
                    'sucesso' => false,
                    'requer_2fa' => true,
                    'usuario_id' => (int) $usuario['id'],
                    'mensagem' => 'Código 2FA de 6 dígitos obrigatório.',
                ];
            }

            $segredo2Fa = (string) ($usuario['segredo_2fa'] ?? '');
            if (!$this->totp->validarCodigo($segredo2Fa, $codigo2Fa)) {
                $this->limitador->registrarTentativa($identificadorThrottle, 300);
                return ['sucesso' => false, 'mensagem' => 'Código 2FA incorreto ou expirado.'];
            }
        }

        $this->limitador->limparTentativas($identificadorThrottle);

        // Carrega RBAC
        $permissoes = $this->repositorio->buscarPermissoesUsuario((int) $usuario['id'], $idTenant);
        $papeis = $this->repositorio->buscarPapeisUsuario((int) $usuario['id'], $idTenant);
        $this->rbac->definirPermissoes((int) $usuario['id'], $permissoes);
        $this->rbac->definirPapeis((int) $usuario['id'], $papeis);

        // Registra Sessão Web Segura
        $this->sessao->regenerar();
        $this->sessao->definir('usuario_autenticado', [
            'id' => (int) $usuario['id'],
            'id_tenant' => $idTenant,
            'email' => $usuario['email'],
            'nome' => $usuario['nome'],
        ]);

        // Emite JWT
        $tokenJwt = $this->jwt->emitir([
            'sub' => (int) $usuario['id'],
            'tenant_id' => $idTenant,
            'email' => $usuario['email'],
            'nome' => $usuario['nome'],
            'papeis' => $papeis,
        ], 86400);

        return [
            'sucesso' => true,
            'usuario' => [
                'id' => (int) $usuario['id'],
                'nome' => $usuario['nome'],
                'email' => $usuario['email'],
                'papeis' => $papeis,
            ],
            'token_jwt' => $tokenJwt,
        ];
    }

    /**
     * Resolve o usuário autenticado da requisição HTTP (via Header Bearer ou Sessão).
     */
    public function resolverUsuarioRequisicao(Requisicao $requisicao): ?array
    {
        // 1. Tenta Header Authorization: Bearer <token>
        $cabecalhoAuth = $requisicao->obterCabecalho('authorization') ?? $requisicao->obterCabecalho('Authorization');
        if ($cabecalhoAuth && str_starts_with($cabecalhoAuth, 'Bearer ')) {
            $token = trim(substr($cabecalhoAuth, 7));
            return $this->resolverPorToken($token);
        }

        // 2. Tenta Sessão Web
        if ($this->sessao->tem('usuario_autenticado')) {
            return (array) $this->sessao->obter('usuario_autenticado');
        }

        return null;
    }

    public function resolverPorToken(string $token): ?array
    {
        // Tenta decodificar como JWT
        $payloadJwt = $this->jwt->validar($token);
        if ($payloadJwt && isset($payloadJwt['sub'])) {
            return [
                'id' => (int) $payloadJwt['sub'],
                'id_tenant' => (int) ($payloadJwt['tenant_id'] ?? 1),
                'email' => $payloadJwt['email'] ?? '',
                'nome' => $payloadJwt['nome'] ?? '',
                'tipo_auth' => 'jwt',
            ];
        }

        // Tenta resolver como Personal Access Token (PAT)
        $hashToken = hash('sha256', $token);
        $pat = $this->repositorio->buscarTokenAcesso($hashToken);
        if ($pat && (empty($pat['expiracao']) || strtotime($pat['expiracao']) > time())) {
            return [
                'id' => (int) $pat['id_usuario'],
                'id_tenant' => (int) $pat['id_tenant'],
                'tipo_auth' => 'pat',
                'nome_token' => $pat['nome_token'],
            ];
        }

        return null;
    }

    /**
     * Emite um Personal Access Token (PAT) opaco de 64 caracteres.
     */
    public function gerarPersonalAccessToken(int $idUsuario, string $nomeToken, ?int $diasValidade = 30, int $idTenant = 1): array
    {
        $tokenBruto = 'ne4x_pat_' . bin2hex(random_bytes(24));
        $hashToken = hash('sha256', $tokenBruto);
        $expiracao = $diasValidade !== null ? date('Y-m-d H:i:s', time() + ($diasValidade * 86400)) : null;

        $this->repositorio->criarTokenAcesso($idUsuario, $nomeToken, $hashToken, '*', $expiracao, $idTenant);

        return [
            'token_bruto' => $tokenBruto,
            'hash_token' => $hashToken,
            'expiracao' => $expiracao,
        ];
    }
}

