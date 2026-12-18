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
    <link rel="stylesheet" href="/ativos/painel-oficial.css">
</head>
<body>
    <?php
        $idiomaParam = $idiomaAtual ?? ($idiomaAtivo ?? 'pt-BR');
        $tenantMenu = \Nucleo\Modulos\Saas\ContextoTenant::temTenantAtivo() ? \Nucleo\Modulos\Saas\ContextoTenant::obterAtivo() : null;
        $usuarioMenu = isset($tenantMenu?->metadados['usuario']);
        $permiteMenu = static function (string $permissao) use ($tenantMenu): bool {
            return in_array(explode('.', $permissao, 2)[0], $tenantMenu?->metadados['modulos'] ?? [], true)
                && in_array($permissao, $tenantMenu?->metadados['permissoes'] ?? [], true);
        };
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
                <?php if ($permiteMenu('cms.artigos.visualizar')): ?>
                <li>
                    <a href="/admin/blog?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/admin/blog') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span class="menu-texto">@t('menu.admin_blog')</span>
                        <span class="menu-badge menu-badge-azul">@t('menu.badge_blocos')</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- SEÇÃO 3: OPERAÇÕES B2B & CRM -->
            <div class="menu-secao">@t('menu.secao_negocios')</div>
            <ul class="menu-nav">
                <?php if ($permiteMenu('crm.assinaturas.visualizar')): ?>
                <li>
                    <a href="/crm/assinaturas?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/crm/assinaturas') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <span class="menu-texto">@t('menu.assinaturas')</span>
                        <span class="menu-badge menu-badge-verde">@t('menu.badge_pix')</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($usuarioMenu): ?>
                <li>
                    <a href="/api/saas/tenant?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/saas') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></svg>
                        <span class="menu-texto">@t('menu.saas')</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($permiteMenu('crm.contatos.visualizar')): ?>
                <li>
                    <a href="/api/crm/contatos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/crm/contatos') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span class="menu-texto">@t('menu.crm')</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($permiteMenu('erp.produtos.visualizar')): ?>
                <li>
                    <a href="/api/erp/produtos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/erp') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                        <span class="menu-texto">@t('menu.erp')</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($permiteMenu('cms.artigos.visualizar')): ?>
                <li>
                    <a href="/api/cms/artigos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/cms/artigos') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                        <span class="menu-texto">@t('menu.cms_conteudo')</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- SEÇÃO 4: INTELIGÊNCIA & SISTEMA -->
            <div class="menu-secao">@t('menu.secao_sistema')</div>
            <ul class="menu-nav">
                <?php if ($permiteMenu('ia.conversas.visualizar')): ?>
                <li>
                    <a href="/api/ia/sessoes?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/ia') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></svg>
                        <span class="menu-texto">@t('menu.ia')</span>
                        <span class="menu-badge menu-badge-roxo">@t('menu.badge_ia')</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($permiteMenu('trader.ativos.visualizar')): ?>
                <li>
                    <a href="/api/trader/ativos?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/trader') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        <span class="menu-texto">@t('menu.trader')</span>
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="/api/status?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/status') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span class="menu-texto">@t('menu.status')</span>
                    </a>
                </li>
                <?php if ($permiteMenu('cms.eventos.visualizar')): ?>
                <li>
                    <a href="/api/webhooks/cms?lang=<?= $idiomaParam ?>" class="<?= $estaAtivo('/api/webhooks') ?>">
                        <svg class="menu-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 16.98h-5.99c-1.1 0-1.95.94-2.48 1.9A4 4 0 0 1 2 17c0-2.21 1.79-4 4-4h1"/><path d="M6 7.02h5.99c1.1 0 1.95-.94 2.48-1.9A4 4 0 0 1 22 7c0 2.21-1.79 4-4 4h-1"/><circle cx="6" cy="7" r="1"/><circle cx="18" cy="17" r="1"/></svg>
                        <span class="menu-texto">@t('menu.webhooks')</span>
                    </a>
                </li>
                <?php endif; ?>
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
                        <span class="tenant-nome"><?= htmlspecialchars($tenantMenu?->razaoSocial ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>

                    </div>
                </div>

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

