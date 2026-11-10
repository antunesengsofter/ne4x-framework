<!-- ==============================================================================
     ne4x-framework — Template Modelo 02: Editorial / Cursos / Blog Acadêmico
     Origem: origem/template/Modelo-02.html ("Professor Bob")
     ============================================================================== -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professor Bob — Economia, Finanças e Blog Editorial | ne4x-framework</title>
    <link href="https://fonts.googleapis.com/css2?family=Jura:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Jura', sans-serif;
            background-color: #f5e6c7;
            color: #3c4459;
            margin: 0;
            padding: 0;
            padding-bottom: 70px;
        }
        /* Barra de Controle do Desenvolvedor ne4x */
        .barra-dev-ne4x {
            background-color: #2b3040;
            color: #d1d5db;
            padding: 6px 16px;
            font-size: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #4a5568;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .barra-dev-ne4x a {
            color: #63b3ed;
            text-decoration: none;
            margin-left: 12px;
            font-weight: 600;
        }
        .barra-dev-ne4x a:hover {
            text-decoration: underline;
        }
        header {
            background-color: #3c4459;
            color: #f5e6c7;
            padding: 2.5em 1em;
            text-align: center;
        }
        header h1 {
            margin: 0 0 0.2em 0;
            font-size: 2.5rem;
            letter-spacing: -1px;
        }
        header p {
            margin: 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        nav {
            background-color: #ebd0a3;
            padding: 0.8em 1em;
            text-align: center;
            border-bottom: 2px solid #dfbe8a;
            position: sticky;
            top: 31px;
            z-index: 90;
        }
        nav a {
            margin: 0 12px;
            text-decoration: none;
            color: #3c4459;
            font-weight: 700;
            font-size: 0.95rem;
            transition: color 0.2s;
        }
        nav a:hover {
            color: #1a202c;
            text-decoration: underline;
        }
        section {
            padding: 2.5em 1.5em;
            max-width: 860px;
            margin: auto;
            border-bottom: 1px solid #e2cb9f;
        }
        section:last-of-type {
            border-bottom: none;
        }
        h2 {
            color: #2b3140;
            border-left: 4px solid #3c4459;
            padding-left: 12px;
            margin-top: 0;
        }
        p {
            line-height: 1.8;
            font-size: 1.05rem;
        }
        .grid-cards-editorial {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        .card-editorial {
            background-color: #faeed3;
            border: 1px solid #e0c89c;
            padding: 16px;
            border-radius: 6px;
        }
        .card-editorial h3 {
            margin-top: 0;
            font-size: 1.15rem;
        }
        footer {
            background-color: #3c4459;
            color: #f5e6c7;
            text-align: center;
            padding: 1em;
            position: fixed;
            width: 100%;
            bottom: 0;
            left: 0;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

    <!-- Barra de Controle do Desenvolvedor ne4x -->
    <div class="barra-dev-ne4x">
        <div>
            <strong>⚡ ne4x-framework</strong> | Template Modelo 02: Editorial / Cursos / Blog ("Professor Bob")
        </div>
        <div>
            <a href="/templates">&larr; Voltar à Galeria de Templates</a>
            <a href="/">Início</a>
            <a href="/blog">Blog CMS</a>
            <a href="/painel">Painel</a>
        </div>
    </div>

    <header>
        <h1>Professor Bob</h1>
        <p>Economia, Finanças Pessoais, Investimentos & Estratégia</p>
    </header>

    <nav>
        <a href="#sobre-mim">Sobre Mim</a>
        <a href="#experiencia">Experiência</a>
        <a href="#projetos">Projetos</a>
        <a href="#blog">Blog</a>
        <a href="#cursos">Cursos</a>
        <a href="#artigos">Artigos</a>
        <a href="#livros">Livros</a>
        <a href="#contato">Contato</a>
    </nav>

    <section id="sobre-mim">
        <h2>Sobre Mim</h2>
        <p>Bem-vindo ao meu espaço de reflexão econômica! Sou o <strong>Professor Bob</strong>, especialista em Macroeconomia, Finanças Corporativas e Análise de Investimentos. Com mais de 15 anos de atuação acadêmica e executiva, meu objetivo é descomplicar a tomada de decisão financeira para estudantes, investidores e empresários.</p>
    </section>

    <section id="experiencia">
        <h2>Experiência & Formação</h2>
        <p>Aqui você encontrará detalhes sobre minha trajetória profissional e contribuições ao ecossistema:</p>
        <div class="grid-cards-editorial">
            <div class="card-editorial">
                <h3>🏛️ Cátedra Universitária</h3>
                <p>Professor titular de Teoria Macroeconômica e Econometria em instituições de ponta.</p>
            </div>
            <div class="card-editorial">
                <h3>📊 Consultoria de Mercado</h3>
                <p>Elaboração de cenários econômicos e relatórios de risco para fundos e fintechs.</p>
            </div>
            <div class="card-editorial">
                <h3>🎙️ Palestrante & Autor</h3>
                <p>Mais de 100 palestras ministradas em simpósios nacionais e internacionais de finanças.</p>
            </div>
        </div>
    </section>

    <section id="projetos">
        <h2>Projetos em Destaque</h2>
        <p>Iniciativas educacionais e de pesquisa aplicada que transformam teorias complexas em impacto social e empresarial direto.</p>
    </section>

    <section id="blog">
        <h2>Últimos Ensaios no Blog</h2>
        <p>Artigos semanais cobrindo inflação, taxas de juros, valuation e o futuro das moedas digitais no Brasil e no mundo.</p>
        <p><a href="/blog" style="color: #3c4459; font-weight: bold; text-decoration: underline;">&rarr; Explorar todos os artigos no Blog Oficial do CMS</a></p>
    </section>

    <section id="cursos">
        <h2>Cursos & Masterclasses</h2>
        <p>Programas intensivos com turmas abertas:</p>
        <ul>
            <li><strong>Mastering Valuation:</strong> Análise fundamentalista de fluxo de caixa descontado.</li>
            <li><strong>Finanças Pessoais Blindadas:</strong> Como construir patrimônio com proteção inflacionária.</li>
            <li><strong>Inteligência de Dados para Economistas:</strong> Python e modelos quantitativos aplicados.</li>
        </ul>
    </section>

    <section id="artigos">
        <h2>Publicações & Papers</h2>
        <p>Compilação de artigos acadêmicos revisados por pares e artigos de opinião veiculados nos principais jornais e portais de economia.</p>
    </section>

    <section id="livros">
        <h2>Livros Publicados</h2>
        <p>Obras disponíveis nas principais livrarias:</p>
        <ul>
            <li><em>"O Dinheiro no Tempo: Ciclos, Juros e Prosperidade"</em> (2023)</li>
            <li><em>"Guia Prático de Alocação de Ativos para o Investidor Comum"</em> (2021)</li>
        </ul>
    </section>

    <section id="contato">
        <h2>Contato & Mentorias</h2>
        <p>Para convites de palestras, consultorias corporativas ou imprensa, entre em contato através das redes ou envie um e-mail para <code>bob@exemplo.com.br</code>.</p>
    </section>

    <footer>
        <p>&copy; <?= date('Y') ?> Professor Bob. Template renderizado pelo <strong>ne4x-framework</strong>.</p>
    </footer>

</body>
</html>

