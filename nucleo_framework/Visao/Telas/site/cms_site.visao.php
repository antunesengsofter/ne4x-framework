<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'Site Institucional do CMS — ne4x-framework' }}</title>
    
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

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        :root, [data-tema="dark"] {
            --bg-base: #070b14;
            --bg-card: #0d1527;
            --bg-borda: #1e293b;
            --texto-principal: #f8fafc;
            --texto-secundario: #94a3b8;
            --destaque-azul: #38bdf8;
            --destaque-verde: #34d399;
        }
        [data-tema="light"] {
            --bg-base: #f8fafc;
            --bg-card: #ffffff;
            --bg-borda: #e2e8f0;
            --texto-principal: #0f172a;
            --texto-secundario: #475569;
            --destaque-azul: #0284c7;
            --destaque-verde: #10b981;
        }
        body {
            background-color: var(--bg-base);
            color: var(--texto-principal);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            transition: background-color 0.2s, color 0.2s;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased">

    <!-- Topo / Header -->
    <header class="border-b border-[var(--bg-borda)] sticky top-0 z-50 backdrop-blur-md bg-[var(--bg-base)]/90">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="/" class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-sky-600 flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-emerald-500/20">
                    🏢
                </span>
                <div>
                    <span class="font-bold text-xl tracking-tight text-[var(--texto-principal)]">Portal Corporativo CMS</span>
                    <span class="text-xs block text-emerald-400 font-mono">Gerenciado pelo ne4x CMS</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-[var(--texto-secundario)]">
                <a href="/" class="hover:text-emerald-400 transition-colors">Início</a>
                <a href="/site" class="text-emerald-400 font-bold">Site CMS</a>
                <a href="/blog" class="hover:text-emerald-400 transition-colors">Blog</a>
                <a href="/admin/blog" class="hover:text-emerald-400 transition-colors">Admin Blog</a>
                <a href="/templates" class="hover:text-emerald-400 transition-colors">Templates</a>
                <a href="/documentacao#cms" class="hover:text-emerald-400 transition-colors">Documentação</a>
            </nav>

            <div class="flex items-center gap-3">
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
                            style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid var(--bg-borda); background: var(--bg-card); color: var(--texto-secundario); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;">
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
                                style="height: 28px; padding: 0 7px; border-radius: 6px; border: 1px solid var(--bg-borda); background: var(--bg-card); color: var(--texto-secundario); font-size: 11px; font-weight: 600; letter-spacing: 0.5px; cursor: pointer;">
                            <?= strtoupper(substr($idiomaAtivo ?? ($idiomaAtual ?? 'pt-BR'), 0, 2)) ?>
                        </button>
                        <div x-show="menuIdioma" x-cloak
                             style="position: absolute; right: 0; top: 32px; min-width: 110px; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 999; padding: 4px;">
                            <button type="button" @click="trocarIdioma('pt-BR')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--texto-principal); cursor: pointer; border-radius: 4px;">PT · Português</button>
                            <button type="button" @click="trocarIdioma('en-US')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--texto-principal); cursor: pointer; border-radius: 4px;">EN · English</button>
                            <button type="button" @click="trocarIdioma('es-ES')" style="display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 11px; background: none; border: none; color: var(--texto-principal); cursor: pointer; border-radius: 4px;">ES · Español</button>
                        </div>
                    </div>
                </div>

                <a href="/painel" class="hidden sm:inline-flex bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-all">
                    Painel
                </a>
            </div>
        </div>
    </header>

    <!-- Hero do Site Público -->
    <section class="py-20 bg-[var(--bg-base)] border-b border-[var(--bg-borda)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block px-3 py-1 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-full text-xs font-mono uppercase tracking-widest mb-4">
                CMS Multi-Tenant Ativo
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-[var(--texto-principal)] tracking-tight mb-6">
                Portal Institucional Dinâmico e Desacoplado
            </h1>
            <p class="text-lg text-[var(--texto-secundario)] max-w-2xl mx-auto mb-8">
                Páginas públicas gerenciadas diretamente pelo CMS do <code>ne4x-framework</code> com suporte nativo a Webhooks HMAC SHA-256 para WordPress, Drupal e Joomla.
            </p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="/blog" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-6 py-3 rounded-xl transition-all shadow-lg shadow-emerald-600/20">
                    Acessar Blog Oficial &rarr;
                </a>
                <a href="/admin/blog" class="bg-[var(--bg-card)] border border-[var(--bg-borda)] text-[var(--texto-principal)] font-bold px-6 py-3 rounded-xl hover:bg-[var(--bg-borda)] transition-all">
                    Gerenciar no Admin do Blog
                </a>
            </div>
        </div>
    </section>

    <!-- Últimos Artigos em Destaque no Site -->
    <section class="py-20 bg-[var(--bg-card)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center mb-12">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[var(--texto-principal)]">
                        Últimas Publicações do Blog
                    </h2>
                    <p class="text-sm text-[var(--texto-secundario)] mt-1">Conteúdo gerado e renderizado via editor Gutenberg.</p>
                </div>
                <a href="/blog" class="text-emerald-400 hover:underline text-sm font-bold">Ver todos &rarr;</a>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <?php if (!empty($artigos)): ?>
                    <?php foreach (array_slice($artigos, 0, 3) as $artigo): ?>
                    <article class="bg-[var(--bg-base)] border border-[var(--bg-borda)] rounded-2xl overflow-hidden hover:border-emerald-500/50 transition-all flex flex-col justify-between">
                        <div>
                            <?php if (!empty($artigo->imagemDestaque)): ?>
                            <img src="<?= htmlspecialchars($artigo->imagemDestaque, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-48 object-cover" />
                            <?php else: ?>
                            <div class="w-full h-48 bg-emerald-950/30 flex items-center justify-center text-4xl text-emerald-400">
                                📰
                            </div>
                            <?php endif; ?>
                            <div class="p-6">
                                <span class="text-xs text-emerald-400 font-mono font-semibold block mb-2">
                                    ⏱️ <?= (int)$artigo->tempoLeituraMinutos ?> min de leitura
                                </span>
                                <h3 class="text-lg font-bold text-[var(--texto-principal)] mb-3 line-clamp-2">
                                    <a href="/blog/<?= htmlspecialchars($artigo->slug, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-emerald-400 transition-colors">
                                        <?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>
                                <p class="text-sm text-[var(--texto-secundario)] line-clamp-3 mb-4">
                                    <?= htmlspecialchars($artigo->resumo, ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                        </div>
                        <div class="p-6 pt-0 border-t border-[var(--bg-borda)]/50 mt-4 flex justify-between items-center text-xs text-[var(--texto-secundario)]">
                            <span>✍️ <?= htmlspecialchars($artigo->autor, ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="/blog/<?= htmlspecialchars($artigo->slug, ENT_QUOTES, 'UTF-8') ?>" class="text-emerald-400 font-bold hover:underline">Ler post &rarr;</a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-3 text-center py-12 text-[var(--texto-secundario)]">
                        Nenhum artigo publicado no momento. <a href="/admin/blog/criar" class="text-emerald-400 underline">Criar primeiro artigo no Admin</a>.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Rodapé -->
    <footer class="mt-auto py-8 border-t border-[var(--bg-borda)] bg-[var(--bg-base)] text-center text-xs text-[var(--texto-secundario)]">
        &copy; <?= date('Y') ?> Portal CMS — Renderizado pelo <strong>ne4x-framework</strong>.
    </footer>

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

