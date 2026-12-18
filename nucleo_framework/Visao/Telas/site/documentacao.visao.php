@estende('layouts/publico')

@secao('conteudo')
<section class="faixa">
    <div class="limite secao">
        <p class="chapeu">Central de documentação</p>
        <h1>Documentação do ne4x-framework</h1>
        <p class="introducao">Prepare o ambiente, configure o acesso da empresa e conecte suas aplicações.</p>
    </div>
</section>
<div class="limite secao guias">
    <nav class="indice" aria-label="Nesta documentação">
        <a href="#primeiros-passos">Primeiros passos</a><a href="#arquitetura">Arquitetura</a><a href="#acesso">Acesso e permissões</a>
        <a href="#crm">CRM e assinaturas</a><a href="#cms">Site e blog</a><a href="#ia">API de IA</a><a href="#mcp">MCP</a><a href="#monitoramento">Monitoramento</a>
    </nav>
    <div class="topicos">
        <section id="primeiros-passos">
            <h2>Primeiros passos</h2>
            <p>Tenha PHP 8.2 ou superior, MySQL 8.4 e as extensões PDO MySQL, cURL e mbstring. Configure a raiz do servidor web como <code>public_html</code>. Copie <code>.env.example</code> para <code>.env</code> e defina o acesso ao banco e um <code>JWT_SECRET</code> aleatório de pelo menos 32 bytes.</p>
            <pre><code>php bin/ne4x.php ambiente:verificar
php bin/migrador.php status
php bin/migrador.php migrar
php bin/ne4x.php rotas:auditar</code></pre>
            <p>Em uma instalação existente, faça o backup do banco antes da migração. Se o diagnóstico apontar vínculos incompatíveis, revise a origem dos registros antes de aplicar as chaves do novo esquema.</p>
        </section>
        <section id="arquitetura">
            <h2>Arquitetura</h2>
            <p>O ponto de entrada em <code>public_html</code> usa as rotas declaradas em <code>nucleo_framework/Configuracao/rotas.php</code>. O middleware aplica a política antes do controlador. As regras ficam nos módulos e em <code>regras/</code>, enquanto os repositórios em <code>dados/</code> concentram o acesso a dados.</p>
            <p>Ao criar um módulo, declare permissões por ação e vincule operações ao contexto da empresa. Use as mesmas regras de negócio na CLI e na API quando ambos os canais oferecerem a operação.</p>
        </section>
        <section id="acesso">
            <h2>Acesso e permissões</h2>
            <p>Em uma empresa cadastrada, o operador da plataforma cria o primeiro administrador pela CLI. Envie a senha pela entrada padrão a partir de uma fonte protegida.</p>
            <pre><code>php bin/ne4x.php empresa:administrador-inicial acme "Nome" admin@example.invalid
php bin/ne4x.php empresa:dominio acme acme.example.invalid</code></pre>
            <p>O usuário entra com código da empresa, e-mail e senha. Um subdomínio cadastrado já preenche o código. No painel, administradores da empresa gerenciam seus usuários e papéis. Visibilidade de módulos e de ações depende do papel e do plano.</p>
            <a href="/login">Ir para o login <span aria-hidden="true">→</span></a>
        </section>
        <section id="crm">
            <h2>CRM e assinaturas</h2>
            <p>As rotas <code>/api/crm/contatos</code>, <code>/api/crm/funil</code> e <code>/api/crm/assinaturas</code> operam na empresa autenticada. Use um perfil com acesso ao CRM e permissões de leitura ou alteração conforme a operação. A página de assinaturas fica no painel.</p>
        </section>
        <section id="cms">
            <h2>Site e blog</h2>
            <p>O portal e o blog exibem conteúdo publicado para a empresa do domínio cadastrado. No endereço compartilhado, defina <code>NE4X_CMS_PUBLIC_COMPANY</code>. Para editar ou publicar artigos, entre no painel com as permissões do CMS.</p>
            <div class="acoes"><a href="/site?lang=pt-BR">Abrir portal CMS</a><a href="/blog">Abrir blog</a></div>
        </section>
        <section id="ia">
            <h2>API de IA</h2>
            <p>Um operador da plataforma emite uma credencial de integração por empresa. Use <code>ia.modelos.visualizar</code> para listar modelos e <code>ia.gateway.conversar</code> para enviar mensagens a <code>POST /v1/chat/completions</code>. As chamadas enviam o token como Bearer e dependem de módulo, provedor e cota configurados.</p>
            <pre><code>php bin/ne4x.php integracao:criar acme ia.modelos.visualizar
curl -H "Authorization: Bearer SEU_TOKEN" https://seu-dominio.example/v1/models</code></pre>
            <p>Uma chamada direta pelo navegador, sem o cabeçalho de autenticação, recebe HTTP 401.</p>
        </section>
        <section id="mcp">
            <h2>Model Context Protocol</h2>
            <p>O transporte local usa o ponto de entrada Stdio <code>php bin/mcp.php</code>. Para HTTP, emita um token com escopo <code>mcp.leitura</code> e configure o cliente para enviar o cabeçalho Bearer nas chamadas de <code>/mcp</code> e <code>/mcp/sse</code>.</p>
            <pre><code>php bin/ne4x.php integracao:criar acme mcp.leitura
curl -H "Authorization: Bearer SEU_TOKEN" https://seu-dominio.example/mcp</code></pre>
            <p>Use <code>POST /mcp</code> para mensagens JSON-RPC. Uma visita sem token a <code>GET /mcp</code> recebe HTTP 401.</p>
        </section>
        <section id="monitoramento">
            <h2>Monitoramento</h2>
            <p><code>GET /v1/health</code> informa se a aplicação responde. <code>GET /api/status</code> também consulta o banco e retorna HTTP 503 se a conexão ou a consulta falhar. As duas rotas retornam JSON sem exigir login.</p>
            <div class="acoes"><a href="/v1/health">Ver disponibilidade</a><a href="/api/status?lang=pt-BR">Ver estado do banco</a></div>
        </section>
    </div>
</div>
@endsection
