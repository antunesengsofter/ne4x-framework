<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'Painel Corporativo' }} — @t('comum.rodape')</title>
    <script>
        (function() {
            const temaSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
            document.documentElement.setAttribute('data-tema', temaSalvo);
        })();
    </script>
    <style>
        :root, [data-tema="dark"] {
            --bg-principal: #0b0f19;
            --bg-card: #131c2e;
            --bg-borda: #1f2d48;
            --bg-sidebar: #070b14;
            --texto-principal: #f8fafc;
            --texto-secundario: #94a3b8;
            --destaque-azul: #38bdf8;
            --destaque-verde: #34d399;
            --destaque-roxo: #a855f7;
            --destaque-alerta: #f59e0b;
        }

        [data-tema="light"] {
            --bg-principal: #f8fafc;
            --bg-card: #ffffff;
            --bg-borda: #e2e8f0;
            --bg-sidebar: #ffffff;
            --texto-principal: #0f172a;
            --texto-secundario: #64748b;
            --destaque-azul: #0284c7;
            --destaque-verde: #10b981;
            --destaque-roxo: #8b5cf6;
            --destaque-alerta: #d97706;
        }

        @media (prefers-color-scheme: light) {
            [data-tema="sistema"] {
                --bg-principal: #f8fafc;
                --bg-card: #ffffff;
                --bg-borda: #e2e8f0;
                --bg-sidebar: #ffffff;
                --texto-principal: #0f172a;
                --texto-secundario: #64748b;
                --destaque-azul: #0284c7;
                --destaque-verde: #10b981;
                --destaque-roxo: #8b5cf6;
                --destaque-alerta: #d97706;
            }
        }

        @media (prefers-color-scheme: dark) {
            [data-tema="sistema"] {
                --bg-principal: #0b0f19;
                --bg-card: #131c2e;
                --bg-borda: #1f2d48;
                --bg-sidebar: #070b14;
                --texto-principal: #f8fafc;
                --texto-secundario: #94a3b8;
                --destaque-azul: #38bdf8;
                --destaque-verde: #34d399;
                --destaque-roxo: #a855f7;
                --destaque-alerta: #f59e0b;
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease; }
        body { background-color: var(--bg-principal); color: var(--texto-principal); display: flex; min-height: 100vh; }
        
        /* Barra Lateral (Sidebar) */
        aside.barra-lateral { width: 260px; background-color: var(--bg-sidebar); border-right: 1px solid var(--bg-borda); padding: 24px 16px; display: flex; flex-direction: column; }
        .logo-marca { font-size: 1.15rem; font-weight: 700; color: var(--destaque-azul); display: flex; align-items: center; gap: 8px; margin-bottom: 32px; letter-spacing: -0.5px; }
        .logo-versao { font-size: 0.7rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 2px 6px; border-radius: 4px; }
        .menu-nav { list-style: none; display: flex; flex-direction: column; gap: 6px; }
        .menu-nav a { display: flex; align-items: center; gap: 10px; color: var(--texto-secundario); text-decoration: none; padding: 10px 14px; border-radius: 8px; font-size: 0.9rem; }
        .menu-nav a:hover, .menu-nav a.ativo { background-color: var(--bg-card); color: var(--texto-principal); }

        .menu-titulo { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--texto-secundario); padding: 10px 14px 2px; font-weight: 600; opacity: 0.7; }

        /* Conteúdo Principal */
        main.painel-conteudo { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        header.topo-navegacao { height: 64px; border-bottom: 1px solid var(--bg-borda); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; background: var(--bg-principal); }
        .crumb-titulo { font-size: 1rem; font-weight: 600; color: var(--texto-principal); }
        .topo-acoes { display: flex; align-items: center; gap: 16px; }

        .badge-status { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; background: rgba(52, 211, 153, 0.1); color: var(--destaque-verde); padding: 4px 10px; border-radius: 9999px; border: 1px solid rgba(52, 211, 153, 0.2); }
        .ponto-pulso { width: 8px; height: 8px; background: var(--destaque-verde); border-radius: 50%; box-shadow: 0 0 8px var(--destaque-verde); }

        /* Controles de Tema e Idioma */
        .seletor-grupo { display: flex; align-items: center; background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 2px; }
        .btn-seletor { background: none; border: none; color: var(--texto-secundario); padding: 4px 8px; font-size: 0.8rem; cursor: pointer; border-radius: 6px; display: flex; align-items: center; gap: 4px; text-decoration: none; }
        .btn-seletor:hover, .btn-seletor.ativo { background-color: var(--bg-borda); color: var(--texto-principal); }

        .container-area { padding: 32px; max-width: 1300px; margin: 0 auto; width: 100%; }
        
        /* Cards de Métricas */
        .grid-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .card-metrica { background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .card-titulo { font-size: 0.85rem; color: var(--texto-secundario); font-weight: 500; }
        .card-valor { font-size: 1.75rem; font-weight: 700; color: var(--texto-principal); }
        .card-info { font-size: 0.75rem; color: var(--destaque-azul); }

        /* Tabelas Corporativas */
        .secao-tabela { background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .tabela-header { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .tabela-header h2 { font-size: 1.1rem; color: var(--texto-principal); }
        table.tabela-dados { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        table.tabela-dados th { padding: 12px 16px; border-bottom: 1px solid var(--bg-borda); color: var(--texto-secundario); font-weight: 600; }
        table.tabela-dados td { padding: 14px 16px; border-bottom: 1px solid var(--bg-borda); color: var(--texto-principal); }
        table.tabela-dados tr:hover { background-color: rgba(56, 189, 248, 0.04); }

        footer.rodape { margin-top: auto; padding: 20px 32px; border-top: 1px solid var(--bg-borda); text-align: center; font-size: 0.8rem; color: var(--texto-secundario); }
    </style>
</head>
<body>
    <aside class="barra-lateral">
        <div class="logo-marca">
            ⚡ ne4x-framework
            <span class="logo-versao">v1.0</span>
        </div>
        <ul class="menu-nav">
            <li><a href="/?lang=<?= $idiomaAtual ?? 'pt-BR' ?>" class="ativo">📊 @t('menu.painel')</a></li>
            <li><a href="/api/status?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">🩺 @t('menu.status')</a></li>
            <li><a href="/api/webhooks/cms?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">🔌 @t('menu.webhooks')</a></li>
            
            <li class="menu-titulo">Módulos Corporativos</li>
            <li><a href="/api/saas/tenant?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">🏢 SaaS & Locatários</a></li>
            <li><a href="/api/crm/contatos?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">👥 CRM Comercial</a></li>
            <li><a href="/api/erp/produtos?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">📦 ERP & Estoque</a></li>
            <li><a href="/api/cms/artigos?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">📰 CMS Conteúdo</a></li>
            <li><a href="/api/ia/sessoes?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">🤖 IA Cognitiva</a></li>
            <li><a href="/api/trader/ativos?lang=<?= $idiomaAtual ?? 'pt-BR' ?>">📈 Trader Mercado</a></li>
        </ul>
    </aside>

    <main class="painel-conteudo">
        <header class="topo-navegacao">
            <div class="crumb-titulo">@t('comum.titulo_painel')</div>
            
            <div class="topo-acoes">
                <!-- Seletor de Idioma -->
                <div class="seletor-grupo" title="@t('idioma.rotulo')">
                    <a href="?lang=pt-BR" class="btn-seletor <?= ($idiomaAtual ?? 'pt-BR') === 'pt-BR' ? 'ativo' : '' ?>" onclick="definirIdiomaCookie('pt-BR')">🇧🇷 PT</a>
                    <a href="?lang=en-US" class="btn-seletor <?= ($idiomaAtual ?? '') === 'en-US' ? 'ativo' : '' ?>" onclick="definirIdiomaCookie('en-US')">🇺🇸 EN</a>
                    <a href="?lang=es-ES" class="btn-seletor <?= ($idiomaAtual ?? '') === 'es-ES' ? 'ativo' : '' ?>" onclick="definirIdiomaCookie('es-ES')">🇪🇸 ES</a>
                </div>

                <!-- Seletor de Tema -->
                <div class="seletor-grupo" title="@t('tema.rotulo')">
                    <button type="button" class="btn-seletor" onclick="trocarTema('dark')" title="@t('tema.escuro')">🌙</button>
                    <button type="button" class="btn-seletor" onclick="trocarTema('light')" title="@t('tema.claro')">☀️</button>
                    <button type="button" class="btn-seletor" onclick="trocarTema('sistema')" title="@t('tema.sistema')">💻</button>
                </div>

                <div class="badge-status">
                    <span class="ponto-pulso"></span>
                    @t('comum.status_ativo')
                </div>
            </div>
        </header>

        <div class="container-area">
            @renderiza('conteudo')
        </div>

        <footer class="rodape">
            @t('comum.rodape') &copy; <?= date('Y') ?> — @t('comum.subtitulo')
        </footer>
    </main>

    <script>
        function trocarTema(tema) {
            document.documentElement.setAttribute('data-tema', tema);
            localStorage.setItem('ne4x_tema', tema);
        }

        function definirIdiomaCookie(idioma) {
            document.cookie = "ne4x_lang=" + idioma + ";path=/;max-age=31536000;SameSite=Lax";
        }
    </script>
</body>
</html>
