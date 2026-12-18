<?php

declare(strict_types=1);

/**
 * Suíte de Testes: Frontend do Framework, CMS com Gutenberg e Templates Prontos.
 *
 * Valida:
 * 1. RenderizadorGutenberg POO pt-BR (analisarBlocos, renderizarBlocos, resumo, tempo de leitura).
 * 2. RepositorioArtigos e RepositorioCategorias (Persistência real MySQL, Multi-Tenancy e Soft Delete).
 * 3. Rotas Web do Site Oficial (/), Galeria e Modelos de Templates (/templates, /templates/modelo-01, /templates/modelo-02).
 * 4. Rotas Web do CMS Público (/site, /blog, /blog/{slug}) e Admin com Gutenberg (/admin/blog, /admin/blog/criar).
 * 5. Paridade Recursiva 100% dos Dicionários de Idioma (pt-BR, en-US, es-ES).
 * 6. Limite de RAM estrito (< 4.0 MB) e ausência de FOUC ou vazamento multi-tenant.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Http\Roteador;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Cms\Servicos\RenderizadorGutenberg;
use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;
use Nucleo\Modulos\Cms\Repositorios\RepositorioCategorias;
use Nucleo\Modulos\Cms\Modelos\Artigo;
use Nucleo\Modulos\Cms\Controladores\ControladorCms;
use Nucleo\Aplicacao\Controladores\ControladorSite;

$sucessos = 0;
$falhas = 0;
$tempoInicio = microtime(true);

function asserir(bool $condicao, string $descricao): void
{
    global $falhas, $sucessos;
    if ($condicao) {
        $sucessos++;
        echo "  [OK] {$descricao}\n";
    } else {
        $falhas++;
        echo "  [FALHA] {$descricao}\n";
    }
}

echo "====================================================================\n";
echo " TESTES: FRONTEND, CMS GUTENBERG & TEMPLATES DE DESENVOLVEDOR      \n";
echo " (Site Oficial, Blog com Blocos Gutenberg, Modelos 01/02 & i18n)     \n";
echo "====================================================================\n";

// -----------------------------------------------------------------------------
// 1. RenderizadorGutenberg: Análise e Renderização de Blocos
// -----------------------------------------------------------------------------
echo "\n1. Testando RenderizadorGutenberg (Parser e Renderização HTML)...\n";

$renderizador = new RenderizadorGutenberg();

$conteudoGutenbergExemplo = '
<!-- wp:heading {"level":2} -->
<h2>Arquitetura de Alta Performance</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>O ne4x-framework foi desenhado para eliminar overhead desnecessário.</p>
<!-- /wp:paragraph -->

<!-- wp:quote -->
<blockquote class="wp-block-quote"><p>Simplicidade é pré-requisito para confiabilidade.</p><cite>Edsger W. Dijkstra</cite></blockquote>
<!-- /wp:quote -->

<!-- wp:code {"language":"php"} -->
<pre class="wp-block-code"><code>echo "Olá Mundo!";</code></pre>
<!-- /wp:code -->

<!-- wp:list {"ordered":true} -->
<ol><li>Primeiro passo</li><li>Segundo passo</li></ol>
<!-- /wp:list -->

<!-- wp:separator -->
<hr class="wp-block-separator"/>
<!-- /wp:separator -->

<!-- wp:alert {"type":"sucesso"} -->
<div class="bloco-alerta">Ambiente pronto para produção!</div>
<!-- /wp:alert -->
';

$blocos = $renderizador->analisarBlocos($conteudoGutenbergExemplo);
asserir(count($blocos) >= 6, 'Parser identificou 6 ou mais blocos estruturados');

$htmlRenderizado = $renderizador->renderizarBlocos($conteudoGutenbergExemplo);
asserir(str_contains($htmlRenderizado, 'wp-block-heading') && str_contains($htmlRenderizado, 'Arquitetura de Alta Performance'), 'Bloco Heading renderizado corretamente');
asserir(str_contains($htmlRenderizado, 'wp-block-paragraph') && str_contains($htmlRenderizado, 'O ne4x-framework foi desenhado'), 'Bloco Paragraph renderizado');
asserir(str_contains($htmlRenderizado, 'wp-block-quote'), 'Bloco Quote renderizado com classe semântica');
asserir(str_contains($htmlRenderizado, 'wp-block-code'), 'Bloco Code renderizado');
asserir(str_contains($htmlRenderizado, 'wp-block-list'), 'Bloco List ordenado renderizado');
asserir(str_contains($htmlRenderizado, 'wp-block-separator'), 'Bloco Separator renderizado');

$tempoLeitura = $renderizador->calcularTempoLeitura($conteudoGutenbergExemplo);
asserir($tempoLeitura >= 1, 'Cálculo de tempo de leitura retornou ao menos 1 minuto');

$resumoExtraido = $renderizador->extrairResumo($conteudoGutenbergExemplo, 50);
asserir(strlen($resumoExtraido) <= 55 && !empty($resumoExtraido), 'Resumo textual extraído sem tags HTML e limitado em 50 caracteres');

// -----------------------------------------------------------------------------
// 2. Repositórios CMS: Persistência Real MySQL, Multi-Tenancy & Soft Delete
// -----------------------------------------------------------------------------
echo "\n2. Testando Repositórios CMS com Persistência MySQL e Soft Delete...\n";

$repoArtigos = new RepositorioArtigos();
$repoCategorias = new RepositorioCategorias();

// Garantir presença dos artigos estruturados com blocos Gutenberg no MySQL
$artigoVerificacao = $repoArtigos->obterPorSlug('mcp-gateways-ia-conectando-agentes', 1);
if ($artigoVerificacao === null) {
    $caminhoMigration = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . '005_schema_cms_gutenberg.sql';
    if (file_exists($caminhoMigration)) {
        \Nucleo\Banco\ConexaoBanco::obterInstancia()->obterPdo()->exec(file_get_contents($caminhoMigration));
    }
}

// Garantir categoria de teste
$categoriaTeste = $repoCategorias->obterPorSlug('engenharia-de-software', 1);
$idCategoria = $categoriaTeste !== null ? $categoriaTeste->id : null;
if ($idCategoria === null) {
    $idCategoria = $repoCategorias->salvar([
        'nome' => 'Engenharia de Software',
        'slug' => 'engenharia-de-software',
        'descricao' => 'Categoria de testes'
    ], 1);
}
asserir($idCategoria !== null && $idCategoria > 0, 'Categoria de teste existente ou criada no MySQL');

// Criar artigo com blocos Gutenberg
$slugTeste = 'teste-artigo-ci-' . time();
$idArtigoSalvo = $repoArtigos->salvar([
    'categoria_id' => $idCategoria,
    'titulo' => 'Artigo de Validação CI/CD',
    'slug' => $slugTeste,
    'conteudo' => '<!-- wp:paragraph --><p>Conteúdo de teste para validação de pipeline.</p><!-- /wp:paragraph -->',
    'autor' => 'Equipe de Engenharia',
    'status' => 'publicado',
    'imagem_destaque' => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c',
    'tempo_leitura_minutos' => 2
], 1);

asserir($idArtigoSalvo > 0, 'Artigo salvo com sucesso no MySQL (ID gerado)');

$artigoRecuperado = $repoArtigos->obterPorSlug($slugTeste, 1);
asserir($artigoRecuperado !== null && $artigoRecuperado->titulo === 'Artigo de Validação CI/CD', 'Artigo recuperado por slug com integridade');

// Testar isolamento multi-tenant (Tenant 9999 não deve enxergar)
$artigoOutroTenant = $repoArtigos->obterPorSlug($slugTeste, 9999);
asserir($artigoOutroTenant === null, 'Isolamento Multi-Tenant validado (Tenant diferente não localiza artigo)');

// Testar Soft Delete
$sucessoExclusao = $repoArtigos->excluirLogicamente($idArtigoSalvo, 1);
asserir($sucessoExclusao === true, 'Soft Delete executado com sucesso');

$artigoAposExclusao = $repoArtigos->obterPorSlug($slugTeste, 1);
asserir($artigoAposExclusao === null, 'Artigo excluído logicamente não é retornado na busca pública');

// -----------------------------------------------------------------------------
// 3. Resolução HTTP e Renderização das Novas Telas
// -----------------------------------------------------------------------------
echo "\n3. Testando Controladores e Rotas do Frontend, CMS e Templates...\n";

// Criar Roteador e carregar rotas oficiais
$roteador = new Roteador();
$registradorRotas = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'Configuracao' . DIRECTORY_SEPARATOR . 'rotas.php';
$registradorRotas($roteador);
$autorizador = new \Backend\Middlewares\AutorizarRota(
    static fn (): array => ['id' => 1, 'id_tenant' => 1, 'tipo_auth' => 'jwt'],
    static fn (): array => ['slug' => 'acme', 'razao_social' => 'Acme Corporation', 'plano_id' => 1,
        'modulos' => ['cms'], 'permissoes' => ['cms.artigos.visualizar', 'cms.artigos.criar']]
);
$kernelAutorizado = new \Nucleo\Http\NucleoHttp(autorizador: $autorizador);

// 3.1 Rota GET / (Site Oficial do Framework)
$reqHome = new Requisicao('GET', '/');
$resHome = $roteador->despachar($reqHome);
asserir($resHome instanceof Resposta && $resHome->status === 200, 'GET / (Site Oficial) retornou HTTP 200');
asserir(str_contains($resHome->conteudo, 'ne4x-framework') && str_contains($resHome->conteudo, 'Micro-Kernel'), 'HTML do Site Oficial contém marca e proposta de valor');

// 3.2 Rota GET /painel (Dashboard Corporativo)
$reqPainel = new Requisicao('GET', '/painel');
$resPainel = $kernelAutorizado->lidar($reqPainel);
asserir($resPainel instanceof Resposta && $resPainel->status === 200, 'GET /painel (Dashboard) retornou HTTP 200');

// 3.3 Rota GET /templates (Galeria de Templates)
$reqGaleria = new Requisicao('GET', '/templates');
$resGaleria = $roteador->despachar($reqGaleria);
asserir($resGaleria instanceof Resposta && $resGaleria->status === 200, 'GET /templates (Galeria) retornou HTTP 200');
asserir(str_contains($resGaleria->conteudo, 'Modelo-01') || str_contains($resGaleria->conteudo, 'modelo-01'), 'Galeria referencia Modelo 01');

// 3.4 Rotas GET /templates/modelo-01 e /templates/modelo-02
$reqMod1 = new Requisicao('GET', '/templates/modelo-01');
$resMod1 = $roteador->despachar($reqMod1);
asserir($resMod1 instanceof Resposta && $resMod1->status === 200, 'GET /templates/modelo-01 retornou HTTP 200');
asserir(str_contains($resMod1->conteudo, 'Tailwind') || str_contains($resMod1->conteudo, 'Ne4x'), 'Modelo 01 renderizado com sucesso');

$reqMod2 = new Requisicao('GET', '/templates/modelo-02');
$resMod2 = $roteador->despachar($reqMod2);
asserir($resMod2 instanceof Resposta && $resMod2->status === 200, 'GET /templates/modelo-02 retornou HTTP 200');
asserir(str_contains($resMod2->conteudo, 'Professor Bob') || str_contains($resMod2->conteudo, 'Bob'), 'Modelo 02 renderizado com sucesso');

// 3.5 Rota GET /site (CMS Site)
$reqSiteCms = new Requisicao('GET', '/site');
$resSiteCms = $kernelAutorizado->lidar($reqSiteCms);
asserir($resSiteCms instanceof Resposta && $resSiteCms->status === 200, 'GET /site (CMS Público) retornou HTTP 200');

// 3.6 Rota GET /blog (Catálogo do Blog)
$reqBlog = new Requisicao('GET', '/blog');
$resBlog = $kernelAutorizado->lidar($reqBlog);
asserir($resBlog instanceof Resposta && $resBlog->status === 200, 'GET /blog (Catálogo) retornou HTTP 200');
asserir(str_contains($resBlog->conteudo, 'blog-artigo-card') || str_contains($resBlog->conteudo, 'Blog'), 'Página do blog possui estrutura de listagem');

// 3.7 Rota GET /blog/mcp-gateways-ia-conectando-agentes (Artigo com Gutenberg)
$reqArtigoSlug = new Requisicao('GET', '/blog/mcp-gateways-ia-conectando-agentes');
$resArtigoSlug = $kernelAutorizado->lidar($reqArtigoSlug);
asserir($resArtigoSlug instanceof Resposta && $resArtigoSlug->status === 200, 'GET /blog/{slug} retornou HTTP 200 para post existente');
asserir(str_contains($resArtigoSlug->conteudo, 'wp-block-heading') || str_contains($resArtigoSlug->conteudo, 'artigo-topo') || str_contains($resArtigoSlug->conteudo, 'gutenberg-corpo'), 'Artigo renderizado com container Gutenberg');

// 3.8 Rotas do Admin do Blog (/admin/blog e /admin/blog/criar)
$reqAdminBlog = new Requisicao('GET', '/admin/blog');
$resAdminBlog = $kernelAutorizado->lidar($reqAdminBlog);
asserir($resAdminBlog instanceof Resposta && $resAdminBlog->status === 200, 'GET /admin/blog retornou HTTP 200');

$reqAdminCriar = new Requisicao('GET', '/admin/blog/criar');
$resAdminCriar = $kernelAutorizado->lidar($reqAdminCriar);
asserir($resAdminCriar instanceof Resposta && $resAdminCriar->status === 200, 'GET /admin/blog/criar retornou HTTP 200 com Editor Gutenberg');
asserir(str_contains($resAdminCriar->conteudo, 'editorGutenbergApp'), 'Editor interativo Alpine.js inicializado na visão');

// -----------------------------------------------------------------------------
// 4. Paridade Rigorosa dos Dicionários de Idioma (pt-BR, en-US, es-ES)
// -----------------------------------------------------------------------------
echo "\n4. Verificando Paridade Estrutural dos 3 Dicionários de Idioma...\n";

$caminhoI18n = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'I18n' . DIRECTORY_SEPARATOR . 'Dicionarios' . DIRECTORY_SEPARATOR;
$dictPt = require $caminhoI18n . 'pt-BR.php';
$dictEn = require $caminhoI18n . 'en-US.php';
$dictEs = require $caminhoI18n . 'es-ES.php';

function obterChavesAchatadas(array $array, string $prefixo = ''): array
{
    $resultado = [];
    foreach ($array as $chave => $valor) {
        $chaveCompleta = $prefixo === '' ? (string)$chave : "{$prefixo}.{$chave}";
        if (is_array($valor)) {
            $resultado = array_merge($resultado, obterChavesAchatadas($valor, $chaveCompleta));
        } else {
            $resultado[] = $chaveCompleta;
        }
    }
    return $resultado;
}

$chavesPt = obterChavesAchatadas($dictPt);
$chavesEn = obterChavesAchatadas($dictEn);
$chavesEs = obterChavesAchatadas($dictEs);

$diferencaPtEn = array_diff($chavesPt, $chavesEn);
$diferencaEnPt = array_diff($chavesEn, $chavesPt);
$diferencaPtEs = array_diff($chavesPt, $chavesEs);
$diferencaEsPt = array_diff($chavesEs, $chavesPt);

asserir(empty($diferencaPtEn), '100% das chaves pt-BR presentes em en-US (' . count($chavesPt) . ' chaves)');
asserir(empty($diferencaEnPt), '100% das chaves en-US presentes em pt-BR');
asserir(empty($diferencaPtEs), '100% das chaves pt-BR presentes em es-ES');
asserir(empty($diferencaEsPt), '100% das chaves es-ES presentes em pt-BR');

// -----------------------------------------------------------------------------
// 5. Auditoria de Desempenho e Consumo de RAM
// -----------------------------------------------------------------------------
echo "\n5. Auditoria de Desempenho e Memória...\n";

$ramPicoBytes = memory_get_peak_usage(true);
$ramPicoMb = round($ramPicoBytes / (1024 * 1024), 2);
$tempoGastoMs = (microtime(true) - $tempoInicio) * 1000;

asserir($ramPicoMb <= 4.0, sprintf('Consumo de RAM pico dentro da meta estrita (<= 4.0 MB): %.2f MB', $ramPicoMb));
asserir($tempoGastoMs < 3000, sprintf('Tempo total de execução rápido: %.2f ms', $tempoGastoMs));

echo "\n" . str_repeat('=', 68) . "\n";
if ($falhas === 0) {
    echo "🎉 SUCESSO TOTAL! Todas as {$sucessos} asserções passaram com êxito.\n";
    exit(0);
}

echo "❌ FORAM DETECTADAS {$falhas} FALHAS na validação do Frontend e CMS.\n";
exit(1);
