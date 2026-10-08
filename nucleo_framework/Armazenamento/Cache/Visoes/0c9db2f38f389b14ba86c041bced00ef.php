<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string)($titulo ?? 'Painel Corporativo' ?? ""), ENT_QUOTES, "UTF-8") ?> — Framework Corporativo Ágil</title>
    <style>
        :root {
            --bg-principal: #0f172a;
            --bg-card: #1e293b;
            --bg-borda: #334155;
            --texto-principal: #f8fafc;
            --texto-secundario: #94a3b8;
            --destaque-azul: #38bdf8;
            --destaque-verde: #34d399;
            --destaque-roxo: #a855f7;
            --destaque-alerta: #f59e0b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background-color: var(--bg-principal); color: var(--texto-principal); display: flex; min-height: 100vh; }
        
        /* Barra Lateral (Sidebar) */
        aside.barra-lateral { width: 260px; background-color: #0b1120; border-right: 1px solid var(--bg-borda); padding: 24px 16px; display: flex; flex-direction: column; }
        .logo-marca { font-size: 1.15rem; font-weight: 700; color: var(--destaque-azul); display: flex; align-items: center; gap: 8px; margin-bottom: 32px; letter-spacing: -0.5px; }
        .logo-versao { font-size: 0.7rem; background: #1e3a8a; color: #bfdbfe; padding: 2px 6px; border-radius: 4px; }
        .menu-nav { list-style: none; display: flex; flex-direction: column; gap: 6px; }
        .menu-nav a { display: flex; align-items: center; gap: 10px; color: var(--texto-secundario); text-decoration: none; padding: 10px 14px; border-radius: 8px; font-size: 0.9rem; transition: all 0.2s; }
        .menu-nav a:hover, .menu-nav a.ativo { background-color: var(--bg-card); color: #fff; }

        /* Conteúdo Principal */
        main.painel-conteudo { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        header.topo-navegacao { height: 64px; border-bottom: 1px solid var(--bg-borda); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); }
        .crumb-titulo { font-size: 1rem; font-weight: 600; color: #fff; }
        .badge-status { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; background: rgba(52, 211, 153, 0.1); color: var(--destaque-verde); padding: 4px 10px; border-radius: 9999px; border: 1px solid rgba(52, 211, 153, 0.2); }
        .ponto-pulso { width: 8px; height: 8px; background: var(--destaque-verde); border-radius: 50%; box-shadow: 0 0 8px var(--destaque-verde); }

        .container-area { padding: 32px; max-width: 1300px; margin: 0 auto; width: 100%; }
        
        /* Cards de Métricas */
        .grid-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .card-metrica { background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2); }
        .card-titulo { font-size: 0.85rem; color: var(--texto-secundario); font-weight: 500; }
        .card-valor { font-size: 1.75rem; font-weight: 700; color: #fff; }
        .card-info { font-size: 0.75rem; color: var(--destaque-azul); }

        /* Tabelas Corporativas */
        .secao-tabela { background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 12px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2); }
        .tabela-header { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .tabela-header h2 { font-size: 1.1rem; color: #fff; }
        table.tabela-dados { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem; }
        table.tabela-dados th { padding: 12px 16px; border-bottom: 1px solid var(--bg-borda); color: var(--texto-secundario); font-weight: 600; }
        table.tabela-dados td { padding: 14px 16px; border-bottom: 1px solid rgba(51, 65, 85, 0.5); color: #e2e8f0; }
        table.tabela-dados tr:hover { background-color: rgba(51, 65, 85, 0.3); }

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
            <li><a href="/api_app/" class="ativo">📊 Painel Principal</a></li>
            <li><a href="/api_app/api/status">🩺 Status da API</a></li>
            <li><a href="/api_app/api/webhooks/cms">🔌 Webhooks CMS</a></li>
        </ul>
    </aside>

    <main class="painel-conteudo">
        <header class="topo-navegacao">
            <div class="crumb-titulo"><?= htmlspecialchars((string)($titulo ?? 'Dashboard Corporativo' ?? ""), ENT_QUOTES, "UTF-8") ?></div>
            <div class="badge-status">
                <span class="ponto-pulso"></span>
                LiteSpeed / O(1) Ativo
            </div>
        </header>

        <div class="container-area">
            <?= $this->obterSecao('conteudo') ?>
        </div>

        <footer class="rodape">
            Framework Corporativo Ágil &copy; <?= date('Y') ?> — Micro-Kernel em PHP 8.2+ para Hospedagem Compartilhada
        </footer>
    </main>
</body>
</html>
