<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Seguranca\GerenciadorSessao;

final class ControladorDashboard
{
    public function inicio(Requisicao $requisicao): Resposta
    {
        $idioma = $requisicao->obterIdiomaPreferido();
        $tradutor = \Nucleo\I18n\Tradutor::instancia();
        $tradutor->definirIdioma($idioma);
        $tenant = ContextoTenant::obterAtivo();
        $links = [
            ['crm', 'crm.assinaturas.visualizar', '/crm/assinaturas', 'Assinaturas'],
            ['cms', 'cms.artigos.visualizar', '/admin/blog', 'Artigos'],
            ['crm', 'crm.contatos.visualizar', '/api/crm/contatos', 'Contatos'],
            ['erp', 'erp.produtos.visualizar', '/api/erp/produtos', 'Produtos'],
            ['trader', 'trader.ativos.visualizar', '/api/trader/ativos', 'Ativos'],
        ];
        $rotas = array_filter($links, static fn (array $link): bool =>
            in_array($link[0], $tenant->metadados['modulos'] ?? [], true) &&
            in_array($link[1], $tenant->metadados['permissoes'] ?? [], true));
        if (array_intersect(['sistema.usuarios.visualizar', 'sistema.papeis.visualizar'], $tenant->metadados['permissoes'] ?? []) !== []) {
            $rotas[] = ['sistema', '', '/admin/acesso', 'Usuários e papéis'];
        }
        $indicadores = (new \Dados\RepositorioIndicadores())->obter(
            $tenant->id, $tenant->metadados['modulos'] ?? [], $tenant->metadados['permissoes'] ?? []
        );
        $rotulosIndicadores = [
            'assinaturas' => 'Assinaturas', 'contatos' => 'Contatos', 'produtos' => 'Produtos',
            'artigos' => 'Artigos', 'ativos' => 'Ativos',
        ];
        $csrf = session_status() === PHP_SESSION_ACTIVE ? GerenciadorSessao::tokenCsrf() : null;
        ob_start();
        require CAMINHO_RAIZ_PROJETO . 'frontend/visoes/autenticacao/painel.php';
        return Resposta::html((string) ob_get_clean(), 200, ['Cache-Control' => 'no-store']);
    }
}
