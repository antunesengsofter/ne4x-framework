<?php

declare(strict_types=1);

namespace Backend\Middlewares;

use Closure;
use Dados\RepositorioSeguranca;
use Dados\RepositorioDominios;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Seguranca\GerenciadorSessao;
use Nucleo\Seguranca\ServicoAutenticador;
use PDOException;

final class AutorizarRota
{
    public function __construct(private ?Closure $resolverIdentidade = null, private ?Closure $carregarAcesso = null)
    {
    }

    public function __invoke(?string $politica, Requisicao $requisicao): ?Resposta
    {
        if ($politica === 'publico' || $politica === 'webhook_cms') {
            return null;
        }
        if ($politica === 'desenvolvimento') {
            return in_array(getenv('APP_ENV'), ['local', 'desenvolvimento', 'testing'], true)
                ? null : Resposta::json(['erro' => 'Rota não encontrada.'], 404);
        }
        if ($politica === 'bloqueado' || $politica === null) {
            return Resposta::json(['erro' => 'Acesso indisponível.'], 403);
        }

        if ($politica === 'cms_publico') {
            return $this->resolverCmsPublico($requisicao);
        }
        $escopoIntegracao = match ($politica) {
            'integracao.filas' => 'filas.processar',
            'integracao.ia.modelos' => 'ia.modelos.visualizar',
            'integracao.ia.chat' => 'ia.gateway.conversar',
            'integracao.mcp' => 'mcp.leitura',
            default => null,
        };
        if ($escopoIntegracao !== null) {
            return $this->autorizarIntegracao($escopoIntegracao, $requisicao);
        }

        try {
            $identidade = $this->resolverIdentidade !== null
                ? ($this->resolverIdentidade)($requisicao)
                : (new ServicoAutenticador())->resolverUsuarioRequisicao($requisicao);
            if ($identidade === null) {
                return str_starts_with($requisicao->caminho, '/api/')
                    ? Resposta::json(['erro' => 'Autenticação necessária.'], 401, ['WWW-Authenticate' => 'Bearer'])
                    : Resposta::redirecionar('/login');
            }
            $host = RepositorioDominios::normalizar($requisicao->obterCabecalho('host'));
            $acesso = $this->consultarAcesso($identidade, $host);
        } catch (PDOException | \Nucleo\Comum\ExcecaoBanco $erro) {
            \Backend\RegistradorHistoricoSistema::registrarExcecao('ACESSO', $erro);
            return Resposta::json(['erro' => 'Serviço de autenticação indisponível.'], 503);
        }

        if ($acesso === null || !$this->permite($politica, $acesso, $identidade, $requisicao)) {
            return Resposta::json(['erro' => 'Acesso negado.'], 403);
        }

        if (!isset($identidade['tipo_auth']) && !in_array($requisicao->metodo, ['GET', 'HEAD'], true)) {
            $token = $requisicao->obterCabecalho('x-csrf-token') ?? $requisicao->dadosPost['_csrf'] ?? null;
            if (!GerenciadorSessao::validarCsrf($token)) {
                return Resposta::json(['erro' => 'Validação CSRF falhou.'], 403);
            }
        }

        ContextoTenant::definirAtivo(new ContextoTenant(
            (int) $identidade['id_tenant'], $acesso['slug'], $acesso['razao_social'], 'ativo', (int) $acesso['plano_id'],
            ['modulos' => $acesso['modulos'], 'permissoes' => $this->permissoesDaCredencial($acesso, $identidade), 'usuario' => (int) $identidade['id']]
        ));
        return null;
    }

    private function consultarAcesso(array $identidade, ?string $host): ?array
    {
        if ($this->carregarAcesso !== null) {
            $empresaHost = $host === null ? null : (new RepositorioDominios())->empresaPorHost($host);
            $acesso = ($this->carregarAcesso)($identidade);
            return $empresaHost === null || $empresaHost === ($acesso['slug'] ?? null) ? $acesso : null;
        }

        $repositorio = new RepositorioSeguranca();
        $usuario = (int) $identidade['id'];
        $empresa = (int) $identidade['id_tenant'];
        $hashJwt = $identidade['hash_jwt'] ?? null;
        return $host === null ? $repositorio->carregarAcesso($usuario, $empresa, $hashJwt)
            : $repositorio->carregarAcessoNoHost($usuario, $empresa, $hashJwt, $host);
    }

    private function resolverCmsPublico(Requisicao $requisicao): ?Resposta
    {
        $host = RepositorioDominios::normalizar($requisicao->obterCabecalho('host'));
        $slugPadrao = getenv('NE4X_CMS_PUBLIC_COMPANY') ?: 'acme';
        $empresas = new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants();
        $tenant = $host === null ? $empresas->buscarAtivaComPlano($slugPadrao)
            : $empresas->buscarAtivaComPlanoPorHost($host, $slugPadrao);
        if (!$tenant?->estaAtivo()) {
            return Resposta::json(['erro' => 'Site não encontrado.'], 404);
        }
        ContextoTenant::definirAtivo(new ContextoTenant(
            $tenant->id, $tenant->slug, $tenant->razaoSocial, $tenant->status, $tenant->planoId
        ));
        return null;
    }

    private function autorizarIntegracao(string $escopo, Requisicao $requisicao): ?Resposta
    {
        $auth = $requisicao->obterCabecalho('authorization') ?? '';
        if (preg_match('/^Bearer (ne4x_serv_[a-f0-9]{64})$/iD', $auth, $partes) !== 1) {
            return Resposta::json(['erro' => 'Credencial de integração necessária.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }
        $empresa = (new \Dados\RepositorioIntegracoes())->autenticar($partes[1], $escopo);
        if ($empresa === null) {
            return Resposta::json(['erro' => 'Credencial de integração inválida.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }
        $modulos = (array) json_decode($empresa['modulos_liberados'], true);
        if (str_starts_with($escopo, 'ia.') && !in_array('ia', $modulos, true)) {
            return Resposta::json(['erro' => 'Módulo indisponível no plano.'], 403);
        }
        $host = RepositorioDominios::normalizar($requisicao->obterCabecalho('host'));
        $empresaHost = $host === null ? null : (new RepositorioDominios())->empresaPorHost($host);
        if ($empresaHost !== null && $empresaHost !== $empresa['slug']) {
            return Resposta::json(['erro' => 'Acesso negado.'], 403);
        }
        ContextoTenant::definirAtivo(new ContextoTenant(
            (int) $empresa['id'], $empresa['slug'], $empresa['razao_social'], 'ativo', (int) $empresa['plano_id'],
            ['integracao' => $escopo, 'modulos' => $modulos]
        ));
        return null;
    }

    public function permite(string $politica, array $acesso, array $identidade, Requisicao $requisicao): bool
    {
        if ($politica === 'sistema.sessao.encerrar') {
            return true;
        }
        if ($politica === 'autenticado') {
            return ($identidade['tipo_auth'] ?? '') !== 'pat';
        }

        if ($politica === 'sistema.acesso.tela') {
            return !isset($identidade['tipo_auth']) && array_intersect(
                ['sistema.usuarios.visualizar', 'sistema.papeis.visualizar'], $acesso['permissoes']
            ) !== [];
        }

        $modulo = explode('.', $politica, 2)[0];
        if ($modulo !== 'sistema' && !in_array($modulo, $acesso['modulos'], true)) {
            return false;
        }

        $exigidas = match ($politica) {
            'sistema.usuarios.editar' => isset($requisicao->obterJson()['status'])
                ? ['sistema.usuarios.editar', 'sistema.usuarios.bloquear'] : ['sistema.usuarios.editar'],
            'crm.assinaturas.salvar' => [
                'crm.assinaturas.' . ((int) (($requisicao->obterJson() ?: $requisicao->dadosPost)['id'] ?? 0) > 0 ? 'editar' : 'criar'),
            ],
            'cms.artigos.salvar' => $this->permissoesEdicaoCms($requisicao->dadosPost),
            default => [$politica],
        };
        foreach ($exigidas as $permissao) {
            if (!in_array($permissao, $acesso['permissoes'], true)) {
                return false;
            }
            if (($identidade['tipo_auth'] ?? '') === 'pat' && !in_array($permissao, $identidade['escopos'] ?? [], true)) {
                return false;
            }
        }
        return true;
    }

    private function permissoesEdicaoCms(array $dados): array
    {
        $acao = filter_var($dados['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            ? 'cms.artigos.editar' : 'cms.artigos.criar';
        return ($dados['status'] ?? '') === 'publicado' ? [$acao, 'cms.artigos.publicar'] : [$acao];
    }

    private function permissoesDaCredencial(array $acesso, array $identidade): array
    {
        return ($identidade['tipo_auth'] ?? '') === 'pat'
            ? array_values(array_intersect($acesso['permissoes'], $identidade['escopos'] ?? []))
            : $acesso['permissoes'];
    }
}
