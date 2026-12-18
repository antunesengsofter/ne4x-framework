@estende('layouts/publico')

@secao('conteudo')
<section class="hero">
    <div class="limite hero-grade">
        <div>
            <p class="chapeu">Framework PHP para SaaS B2B</p>
            <h1>Construa seu SaaS.<br><span>Comece pelo produto.</span></h1>
            <p class="introducao">O ne4x-framework reúne gestão de empresas, permissões, conteúdo e integrações em uma base PHP. Cada equipe acessa os dados e as operações permitidas para a sua empresa.</p>
            <div class="acoes">
                <a class="botao primario" href="/documentacao#primeiros-passos">Começar com NE4X <span aria-hidden="true">→</span></a>
                <a class="botao alternativa" href="/#recursos">Explorar recursos</a>
            </div>
            <p class="plataforma">PHP 8.2+ <span aria-hidden="true">·</span> MySQL 8.4 <span aria-hidden="true">·</span> CLI e API</p>
        </div>
        <aside class="terminal" aria-label="Exemplo de configuração local">
            <div class="terminal-topo"><span aria-hidden="true">›_</span> Terminal do projeto</div>
            <div class="terminal-corpo">
                <p>Preparar o ambiente</p>
                <code><span>$</span> php bin/ne4x.php ambiente:verificar</code>
                <code><span>$</span> php bin/migrador.php migrar</code>
                <code><span>$</span> php bin/ne4x.php rotas:auditar</code>
                <a href="/documentacao#primeiros-passos">Ver guia de instalação <span aria-hidden="true">↗</span></a>
            </div>
        </aside>
    </div>
</section>
<section id="recursos" class="secao limite" aria-labelledby="titulo-recursos">
    <p class="chapeu">Recursos</p>
    <h2 id="titulo-recursos">Do primeiro acesso à operação</h2>
    <p class="introducao">Use os módulos que seu produto precisa e configure o acesso de cada equipe.</p>
    <div class="cartoes">
        <?php foreach ([
            ['Acesso por empresa', 'Login com código da empresa, e-mail e senha. Papéis determinam quais módulos e ações aparecem no painel.', '/documentacao#acesso', 'Entender as permissões'],
            ['CRM e assinaturas', 'Organize contatos, negócios e contratos recorrentes por empresa. Consulte assinaturas e gere cobranças PIX conforme as permissões.', '/documentacao#crm', 'Conhecer o CRM'],
            ['Site e blog', 'Publique páginas e artigos com editor de blocos. A área editorial controla o que chega ao portal e ao blog.', '/site', 'Explorar o portal CMS'],
            ['Gateway de IA', 'Consulte modelos e envie mensagens por uma API comum. As conversas salvas ficam vinculadas ao usuário que as possui.', '/documentacao#ia', 'Documentação da API de IA'],
            ['Servidor MCP', 'Conecte ferramentas de desenvolvimento pelo terminal ou use uma integração HTTP com credencial própria.', '/documentacao#mcp', 'Configurar MCP'],
            ['Templates de interface', 'Confira os exemplos de páginas SaaS e editoriais renderizados pelo motor de templates do framework.', '/templates', 'Abrir a galeria'],
        ] as [$nome, $descricao, $rota, $acao]): ?>
            <article class="cartao"><h3><?= $nome ?></h3><p><?= $descricao ?></p><a href="<?= $rota ?>"><?= $acao ?> <span aria-hidden="true">→</span></a></article>
        <?php endforeach; ?>
    </div>
</section>
<section id="arquitetura" class="faixa" aria-labelledby="titulo-arquitetura">
    <div class="secao limite arquitetura">
        <div><p class="chapeu">Arquitetura</p><h2 id="titulo-arquitetura">Camadas com responsabilidades claras</h2>
            <p class="introducao">O Micro-Kernel HTTP encaminha cada requisição à rota e aplica sua política de acesso antes de chegar ao módulo.</p>
            <a class="botao alternativa" href="/documentacao#arquitetura">Ler sobre as camadas</a>
        </div>
        <ol class="camadas">
            <li><strong>Apresentação</strong><span>Páginas, formulários e respostas de API.</span></li>
            <li><strong>Aplicação</strong><span>Rotas, autorização e fluxo dos casos de uso.</span></li>
            <li><strong>Domínio</strong><span>Regras de negócio de cada módulo.</span></li>
            <li><strong>Dados</strong><span>Repositórios PDO e consultas delimitadas por empresa.</span></li>
        </ol>
    </div>
</section>
@endsection
