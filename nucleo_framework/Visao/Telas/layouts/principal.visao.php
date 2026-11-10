<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'Painel Corporativo' }} — @t('comum.rodape')</title>
    <!-- 1. Script Síncrono Anti-FOUC no <head> (Executa antes da pintura da tela) -->
    <script>
    (function() {
        const modoSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
        const prefereEscuro = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const temaEfetivo = modoSalvo === 'sistema' ? (prefereEscuro ? 'dark' : 'light') : modoSalvo;
        document.documentElement.setAttribute('data-tema', temaEfetivo);
        document.documentElement.setAttribute('data-modo-tema', modoSalvo);
    })();
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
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

            --ne4x-bg-principal: #0b0f19;
            --ne4x-bg-card: #131c2e;
            --ne4x-bg-borda: #1f2d48;
            --ne4x-bg-sidebar: #070b14;
            --ne4x-texto-primario: #f8fafc;
            --ne4x-texto-secundario: #94a3b8;
            --ne4x-borda: #1f2d48;
            --ne4x-primaria: #38bdf8;
            --ne4x-sucesso: #34d399;
            --ne4x-alerta: #f59e0b;
            --ne4x-perigo: #ef4444;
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

            --ne4x-bg-principal: #f8fafc;
            --ne4x-bg-card: #ffffff;
            --ne4x-bg-borda: #e2e8f0;
            --ne4x-bg-sidebar: #ffffff;
            --ne4x-texto-primario: #0f172a;
            --ne4x-texto-secundario: #64748b;
            --ne4x-borda: #e2e8f0;
            --ne4x-primaria: #0284c7;
            --ne4x-sucesso: #10b981;
            --ne4x-alerta: #d97706;
            --ne4x-perigo: #dc2626;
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
        
        /* Barra Lateral (Sidebar Corporativa B2B) */
        aside.barra-lateral {
            width: 270px;
            min-width: 270px;
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--bg-borda);
            padding: 20px 14px 16px;
            display: flex;
            flex-direction: column;
            height: 100vh;
            position: sticky;
            top: 0;
            user-select: none;
            box-sizing: border-box;
        }

        .logo-marca {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding: 2px 6px;
            text-decoration: none;
            color: inherit;
        }
        .logo-icone {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(168, 85, 247, 0.2));
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: var(--destaque-azul);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(56, 189, 248, 0.15);
            flex-shrink: 0;
        }
        .logo-texto {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.4px;
            color: var(--texto-principal);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .logo-versao {
            font-size: 0.65rem;
            font-weight: 700;
            background: rgba(56, 189, 248, 0.12);
            color: var(--destaque-azul);
            border: 1px solid rgba(56, 189, 248, 0.25);
            padding: 2px 5px;
            border-radius: 4px;
            line-height: 1;
            margin-left: auto;
        }

        .menu-nav-container {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
            margin-right: -4px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .menu-nav-container::-webkit-scrollbar {
            width: 4px;
        }
        .menu-nav-container::-webkit-scrollbar-track {
            background: transparent;
        }
        .menu-nav-container::-webkit-scrollbar-thumb {
            background: var(--bg-borda);
            border-radius: 4px;
        }
        .menu-nav-container::-webkit-scrollbar-thumb:hover {
            background: var(--destaque-azul);
        }

        .menu-secao {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--texto-secundario);
            opacity: 0.65;
            padding: 14px 10px 4px;
            list-style: none;
        }
        .menu-secao:first-child {
            padding-top: 2px;
        }

        .menu-nav {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .menu-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--texto-secundario);
            text-decoration: none;
            padding: 7px 10px;
            border-radius: 7px;
            font-size: 0.84rem;
            font-weight: 500;
            line-height: 1.25;
            transition: all 0.15s ease-in-out;
            border-left: 2px solid transparent;
        }
        .menu-nav a:hover {
            background-color: var(--bg-card);
            color: var(--texto-principal);
            border-left-color: var(--destaque-azul);
            transform: translateX(2px);
        }
        .menu-nav a.ativo {
            background: rgba(56, 189, 248, 0.1);
            color: var(--destaque-azul);
            font-weight: 600;
            border-left-color: var(--destaque-azul);
        }
        [data-tema="light"] .menu-nav a.ativo {
            background: rgba(2, 132, 199, 0.09);
            color: var(--destaque-azul);
        }

        .menu-nav a .menu-icone {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            stroke-width: 1.85px;
            transition: transform 0.15s ease;
        }
        .menu-nav a:hover .menu-icone {
            transform: scale(1.1);
        }

        .menu-texto {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Micro-Badges de Navegação */
        .menu-badge {
            font-size: 0.6rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            padding: 2px 5px;
            border-radius: 4px;
            line-height: 1;
            text-transform: uppercase;
            flex-shrink: 0;
        }
        .menu-badge-azul {
            background: rgba(56, 189, 248, 0.14);
            color: var(--destaque-azul);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }
        .menu-badge-verde {
            background: rgba(52, 211, 153, 0.14);
            color: var(--destaque-verde);
            border: 1px solid rgba(52, 211, 153, 0.3);
        }
        .menu-badge-roxo {
            background: rgba(168, 85, 247, 0.14);
            color: var(--destaque-roxo);
            border: 1px solid rgba(168, 85, 247, 0.3);
        }

        /* Rodapé Fixo da Barra Lateral (Tenant e Servidor MCP) */
        .sidebar-rodape {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--bg-borda);
        }
        .card-tenant {
            background: var(--bg-card);
            border: 1px solid var(--bg-borda);
            border-radius: 9px;
            padding: 9px 10px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .tenant-topo {
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .tenant-avatar {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(52, 211, 153, 0.2));
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: var(--destaque-azul);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .tenant-dados {
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
        }
        .tenant-nome {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--texto-principal);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tenant-sub {
            font-size: 0.66rem;
            color: var(--texto-secundario);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mcp-status-link {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--destaque-verde);
            text-decoration: none;
            padding-top: 6px;
            border-top: 1px dashed var(--bg-borda);
            transition: color 0.15s ease;
        }
        .mcp-status-link:hover {
            color: var(--destaque-azul);
        }
        .ponto-pulso-mini {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: var(--destaque-verde);
            box-shadow: 0 0 6px var(--destaque-verde);
            flex-shrink: 0;
        }

        /* Conteúdo Principal */
        main.painel-conteudo { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        header.topo-navegacao { height: 64px; border-bottom: 1px solid var(--bg-borda); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; background: var(--bg-principal); }
        .crumb-titulo { font-size: 1rem; font-weight: 600; color: var(--texto-principal); }
        .topo-acoes { display: flex; align-items: center; gap: 16px; }

        .badge-status { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; background: rgba(52, 211, 153, 0.1); color: var(--destaque-verde); padding: 4px 10px; border-radius: 9999px; border: 1px solid rgba(52, 211, 153, 0.2); }
        .ponto-pulso { width: 8px; height: 8px; background: var(--destaque-verde); border-radius: 50%; box-shadow: 0 0 8px var(--destaque-verde); }

        /* Controles de Tema e Idioma (Micro-botões discretos 28x28px) */
        .seletor-grupo { display: flex; align-items: center; background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 2px; }
        .btn-seletor { background: none; border: none; color: var(--texto-secundario); min-width: 28px; height: 28px; padding: 2px 6px; font-size: 0.78rem; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 4px; text-decoration: none; }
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
    <?php
        $idiomaParam = $idiomaAtual ?? ($idiomaAtivo ?? 'pt-BR');
        $rotaAtual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $estaAtivo = fn(string $rota) => ($rotaAtual === $rota || ($rota !== '/' && $rota !== '/painel' && str_starts_with($rotaAtual, $rota))) ? 'ativo' : '';
    ?>
    <aside class="barra-lateral">
        <a href="/painel?lang=<?= $idiomaParam ?>" class="logo-marca" title="ne4x-framework v1.0">
            <div class="logo-icone">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>
            </div>
            <div class="logo-texto">
                ne4x-framework
            </div>
            <span class="logo-versao">v1.0</span>
        </a>

        <div class="menu-nav-container">
            <!-- SEÇÃO 1: VISÃO GERAL -->
            <div class="menu-secao">@t('menu.secao_geral')</div>
            <ul class="menu-nav">
                <li>
                    <a href="/painel?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/painel') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span class="menu-texto">@t('menu.painel')</span>
                    </a>
                </li>
                <li>
                    <a href="/?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        <span class="menu-texto">@t('menu.site')</span>
                    </a>
                </li>
                <li>
                    <a href="/templates?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/templates') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                        <span class="menu-texto">@t('menu.templates')</span>
                    </a>
                </li>
            </ul>

            <!-- SEÇÃO 2: GESTÃO EDITORIAL & CMS -->
            <div class="menu-secao">@t('menu.secao_cms')</div>
            <ul class="menu-nav">
                <li>
                    <a href="/site?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/site') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
                        <span class="menu-texto">@t('menu.cms_site')</span>
                    </a>
                </li>
                <li>
                    <a href="/blog?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/blog') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        <span class="menu-texto">@t('menu.blog')</span>
                    </a>
                </li>
                <li>
                    <a href="/admin/blog?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/admin/blog') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span class="menu-texto">@t('menu.admin_blog')</span>
                        <span class="menu-badge menu-badge-azul">@t('menu.badge_blocos')</span>
                    </a>
                </li>
            </ul>

            <!-- SEÇÃO 3: OPERAÇÕES B2B & CRM -->
            <div class="menu-secao">@t('menu.secao_negocios')</div>
            <ul class="menu-nav">
                <li>
                    <a href="/crm/assinaturas?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/crm/assinaturas') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <span class="menu-texto">@t('menu.assinaturas')</span>
                        <span class="menu-badge menu-badge-verde">@t('menu.badge_pix')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/saas/tenant?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/saas') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></svg>
                        <span class="menu-texto">@t('menu.saas')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/crm/contatos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/crm/contatos') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span class="menu-texto">@t('menu.crm')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/erp/produtos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/erp') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                        <span class="menu-texto">@t('menu.erp')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/cms/artigos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/cms/artigos') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                        <span class="menu-texto">@t('menu.cms_conteudo')</span>
                    </a>
                </li>
            </ul>

            <!-- SEÇÃO 4: INTELIGÊNCIA & SISTEMA -->
            <div class="menu-secao">@t('menu.secao_sistema')</div>
            <ul class="menu-nav">
                <li>
                    <a href="/api/ia/sessoes?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/ia') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
                        <span class="menu-texto">@t('menu.ia')</span>
                        <span class="menu-badge menu-badge-roxo">@t('menu.badge_ia')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/trader/ativos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/trader') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        <span class="menu-texto">@t('menu.trader')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/status?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/status') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span class="menu-texto">@t('menu.status')</span>
                    </a>
                </li>
                <li>
                    <a href="/api/webhooks/cms?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/webhooks') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 16.98h-5.99c-1.1 0-1.95.94-2.48 1.9A4 4 0 0 1 2 17c0-2.21 1.79-4 4-4h1"/><path d="M6 7.02h5.99c1.1 0 1.95-.94 2.48-1.9A4 4 0 0 1 22 7c0 2.21-1.79 4-4 4h-1"/><circle cx="6" cy="7" r="1"/><circle cx="18" cy="17" r="1"/></svg>
                        <span class="menu-texto">@t('menu.webhooks')</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- RODAPÉ DA SIDEBAR: TENANT & MCP -->
        <div class="sidebar-rodape">
            <div class="card-tenant">
                <div class="tenant-topo">
                    <div class="tenant-avatar">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4M5 21V10.85M19 21V10.85M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>
                    </div>
                    <div class="tenant-dados">
                        <span class="tenant-nome">@t('menu.tenant_padrao')</span>
                        <span class="tenant-sub">@t('menu.plano_pro')</span>
                    </div>
                </div>
                <a href="/mcp" class="mcp-status-link" title="@t('menu.mcp_status')">
                    <span class="ponto-pulso-mini"></span>
                    <span>@t('menu.mcp_status')</span>
                </a>
            </div>
        </div>
    </aside>

    <main class="painel-conteudo">
        <header class="topo-navegacao">
            <div class="crumb-titulo">@t('comum.titulo_painel')</div>
            
            <div class="topo-acoes">
                <!-- 2. Micro-Controles Discretos no Header (Canto Superior Direito) -->
                <div class="ne4x-controles-discretos" style="display: inline-flex; align-items: center; gap: 6px;"
                     x-data="{
                        modoTema: localStorage.getItem('ne4x_tema') || 'sistema',
                        menuIdioma: false,
                        alternarTema() {
                            const ordem = ['light', 'dark', 'sistema'];
                            this.modoTema = ordem[(ordem.indexOf(this.modoTema) + 1) % 3];
                            localStorage.setItem('ne4x_tema', this.modoTema);
                            const escuro = window.matchMedia('(prefers-color-scheme: dark)').matches;
                            const efetivo = this.modoTema === 'sistema' ? (escuro ? 'dark' : 'light') : this.modoTema;
                            document.documentElement.setAttribute('data-tema', efetivo);
                            document.documentElement.setAttribute('data-modo-tema', this.modoTema);
                        },
                        trocarIdioma(sigla) {
                            document.cookie = 'ne4x_idioma=' + sigla + ';path=/;max-age=31536000;SameSite=Lax';
                            document.cookie = 'ne4x_lang=' + sigla + ';path=/;max-age=31536000;SameSite=Lax';
                            window.location.reload();
                        }
                     }">

                    <!-- Botãozinho Discreto de Tema (28x28px): Ciclo Dia -> Noite -> Sistema -->
                    <button type="button" @click="alternarTema()"
                            :title="modoTema === 'light' ? 'Modo Dia (Claro)' : (modoTema === 'dark' ? 'Modo Noite (Escuro)' : 'Modo do Sistema')"
                            style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid var(--ne4x-borda); background: var(--ne4x-bg-card); color: var(--ne4x-texto-secundario); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
                        <!-- Ícone Sol (Light) -->
                        <svg x-show="modoTema === 'light'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
                        <!-- Ícone Lua (Dark) -->
                        <svg x-show="modoTema === 'dark'" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <!-- Ícone Monitor (Sistema Operacional) -->
                        <svg x-show="modoTema === 'sistema'" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    </button>

                    <!-- Botãozinho Discreto de Idioma (PT | EN | ES) -->
                    <div style="position: relative;" @click.outside="menuIdioma = false">
                        <button type="button" @click="menuIdioma = !menuIdioma"
                                title="Idioma / Language"
                                style="height: 28px; padding: 0 7px; border-radius: 6px; border: 1px solid var(--ne4x-borda); background: var(--ne4x-bg-card); color: var(--ne4x-texto-secundario); font-size: 11px; font-weight: 600; letter-spacing: 0.5px; cursor: pointer;">
                            <?= strtoupper(substr($idiomaAtivo ?? ($idiomaAtual ?? 'pt-BR'), 0, 2)) ?>
                        </button>
                        <div x-show="menuIdioma" x-cloak
                             style="position: absolute; right: 0; top: 32px; min-width: 110px; background: var(--ne4x-bg-card); border: 1px solid var(--ne4x-borda); border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 999; padding: 4px;">
                            <button type="button" @click="trocarIdioma('pt-BR')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--ne4x-texto-primario); cursor: pointer; border-radius: 4px;">PT · Português</button>
                            <button type="button" @click="trocarIdioma('en-US')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--ne4x-texto-primario); cursor: pointer; border-radius: 4px;">EN · English</button>
                            <button type="button" @click="trocarIdioma('es-ES')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--ne4x-texto-primario); cursor: pointer; border-radius: 4px;">ES · Español</button>
                        </div>
                    </div>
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
