<?php

declare(strict_types=1);

namespace Backend\Controladores;

use Dados\RepositorioDominios;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\Repositorios\RepositorioTenants;
use Nucleo\Seguranca\GerenciadorSessao;
use Nucleo\Seguranca\ServicoAutenticador;

final class ControladorLogin
{
    public function exibir(Requisicao $requisicao): Resposta
    {
        if (!(new GerenciadorSessao())->iniciar()) {
            return Resposta::html('Sessão indisponível.', 503);
        }
        return $this->formulario(empresa: $this->empresaDoHost($requisicao) ?? '');
    }

    public function entrarWeb(Requisicao $requisicao): Resposta
    {
        $sessao = new GerenciadorSessao();
        if (!$sessao->iniciar()) {
            return Resposta::html('Sessão indisponível.', 503);
        }
        if (!GerenciadorSessao::validarCsrf($requisicao->dadosPost['_csrf'] ?? null)) {
            return $this->formulario('Atualize a página e tente novamente.', 403);
        }
        return $this->entrar($requisicao->dadosPost, true, $this->empresaDoHost($requisicao));
    }

    public function entrarApi(Requisicao $requisicao): Resposta
    {
        return $this->entrar($requisicao->obterJson() ?: $requisicao->dadosPost, false, $this->empresaDoHost($requisicao));
    }

    public function sair(Requisicao $requisicao): Resposta
    {
        if ($requisicao->obterCabecalho('authorization') !== null) {
            return Resposta::json(['erro' => 'Operação disponível para sessões web.'], 403);
        }
        return (new GerenciadorSessao())->destruir()
            ? Resposta::redirecionar('/login', 303)
            : Resposta::html('Não foi possível encerrar a sessão.', 503);
    }

    private function entrar(array $dados, bool $web, ?string $empresaHost): Resposta
    {
        $empresa = is_string($dados['empresa'] ?? null) ? strtolower(trim($dados['empresa'])) : '';
        if ($empresaHost !== null && $empresa !== '' && $empresa !== $empresaHost) {
            return $web ? $this->formulario('Empresa incompatível com o endereço.', 403, empresa: $empresaHost)
                : Resposta::json(['erro' => 'Empresa incompatível com o endereço.'], 403);
        }
        $empresa = $empresaHost ?? $empresa;
        $email = is_string($dados['email'] ?? null) ? trim($dados['email']) : '';
        $senha = is_string($dados['senha'] ?? null) ? $dados['senha'] : '';
        $codigo = is_string($dados['codigo_2fa'] ?? null) ? $dados['codigo_2fa'] : null;
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/D', $empresa) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 191 || $senha === '' || strlen($senha) > 4096) {
            $resultado = ['sucesso' => false, 'mensagem' => 'Informe empresa, e-mail e senha válidos.'];
            $status = 400;
        } else {
            $tenant = (new RepositorioTenants())->buscarAtivaComPlano($empresa);
            $resultado = $tenant?->estaAtivo()
                ? (new ServicoAutenticador())->autenticar($email, $senha, $codigo, $tenant->id, $web)
                : ['sucesso' => false];
            if ($resultado['sucesso'] && $tenant !== null) {
                \Nucleo\Modulos\Saas\ContextoTenant::definirAtivo(new \Nucleo\Modulos\Saas\ContextoTenant(
                    $tenant->id, $tenant->slug, $tenant->razaoSocial, $tenant->status, $tenant->planoId,
                    ['usuario' => (int) $resultado['usuario']['id']]
                ));
            }
            $status = match (true) {
                $resultado['sucesso'] => 200,
                isset($resultado['retry_after']) => 429,
                isset($resultado['indisponivel']) => 503,
                !empty($resultado['requer_2fa']) => 403,
                default => 401,
            };
            if ($status === 401 && empty($resultado['segundo_fator_invalido'])) {
                $resultado['mensagem'] = 'Credenciais inválidas.';
            }
        }

        if ($web) {
            $segundoFator = !empty($resultado['requer_2fa']) || !empty($resultado['segundo_fator_invalido']);
            return $resultado['sucesso'] ? Resposta::redirecionar('/painel', 303)
                : $this->formulario($resultado['mensagem'], $status, $segundoFator, $empresa, $email);
        }

        $cabecalhos = ['Cache-Control' => 'no-store'];
        if ($status === 429) {
            $cabecalhos['Retry-After'] = (string) $resultado['retry_after'];
        }
        return Resposta::json($resultado, $status, $cabecalhos);
    }

    private function empresaDoHost(Requisicao $requisicao): ?string
    {
        $host = RepositorioDominios::normalizar($requisicao->obterCabecalho('host'));
        return $host === null ? null : (new RepositorioDominios())->empresaPorHost($host);
    }

    private function formulario(string $erro = '', int $status = 200, bool $segundoFator = false, string $empresa = '', string $email = ''): Resposta
    {
        $csrf = GerenciadorSessao::tokenCsrf();
        ob_start();
        require CAMINHO_RAIZ_PROJETO . 'frontend/visoes/autenticacao/login.php';
        return Resposta::html((string) ob_get_clean(), $status, ['Cache-Control' => 'no-store']);
    }
}
