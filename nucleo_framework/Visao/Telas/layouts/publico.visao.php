<!doctype html>
<html lang="{{ $idiomaAtual ?? 'pt-BR' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Conheça o ne4x-framework para SaaS B2B em PHP, com acesso por empresa, CMS, API de IA e MCP.">
    <title>{{ $titulo ?? 'ne4x-framework' }}</title>
    <link rel="stylesheet" href="/ativos/inicio.css">
    <script src="/ativos/tema-publico.js" defer></script>
</head>
<body>
    <a class="pular" href="#conteudo">Pular para o conteúdo</a>
    <header class="topo">
        <div class="limite barra">
            <a class="marca" href="/"><span aria-hidden="true">N</span> ne4x-framework</a>
            <nav aria-label="Navegação principal">
                <a href="/#recursos">Recursos</a>
                <a href="/#arquitetura">Arquitetura</a>
                <a href="/documentacao">Documentação</a>
                <a href="/blog" <?= isset($artigos) || isset($artigo) ? 'aria-current="true"' : '' ?>>Blog</a>
            </nav>
            <div class="acoes acoes-topo">
                <button id="tema-publico" class="botao alternativa" type="button" hidden>Tema</button>
                <a class="botao primario" href="/login" aria-label="Entrar no painel">Entrar <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </header>
    <main id="conteudo" tabindex="-1">
        @renderiza('conteudo')
    </main>
    <footer class="rodape">
        <div class="limite rodape-grade">
            <div><a class="marca" href="/"><span aria-hidden="true">N</span> ne4x-framework</a><p>Framework PHP para produtos SaaS B2B.</p></div>
            <nav aria-label="Produto"><h2>Produto</h2><a href="/#recursos">Recursos</a><a href="/site">Portal CMS</a><a href="/blog">Blog</a><a href="/templates">Templates</a></nav>
            <nav aria-label="Desenvolvedores"><h2>Desenvolvedores</h2><a href="/documentacao">Documentação</a><a href="/documentacao#ia">API de IA</a><a href="/documentacao#mcp">MCP</a><a href="/documentacao#monitoramento">Monitoramento</a></nav>
            <nav aria-label="Área da empresa"><h2>Área da empresa</h2><a href="/login">Entrar no painel</a><a href="/documentacao#acesso">Acesso e permissões</a><a href="/documentacao#cms">Publicar conteúdo</a></nav>
        </div>
        <div class="limite direitos"><small>© <?= date('Y') ?> ne4x-framework</small></div>
    </footer>
</body>
</html>
