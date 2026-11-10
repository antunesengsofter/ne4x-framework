<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'ne4x-framework — Framework Corporativo Ágil para SaaS B2B em PHP 8.3+' }}</title>
    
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
            --destaque-roxo: #a855f7;
        }
        [data-tema="light"] {
            --bg-base: #f8fafc;
            --bg-card: #ffffff;
            --bg-borda: #e2e8f0;
            --texto-principal: #0f172a;
            --texto-secundario: #475569;
            --destaque-azul: #0284c7;
            --destaque-verde: #10b981;
            --destaque-roxo: #8b5cf6;
        }
        @media (prefers-color-scheme: light) {
            [data-tema="sistema"] {
                --bg-base: #f8fafc;
                --bg-card: #ffffff;
                --bg-borda: #e2e8f0;
                --texto-principal: #0f172a;
                --texto-secundario: #475569;
                --destaque-azul: #0284c7;
                --destaque-verde: #10b981;
                --destaque-roxo: #8b5cf6;
            }
        }
        @media (prefers-color-scheme: dark) {
            [data-tema="sistema"] {
                --bg-base: #070b14;
                --bg-card: #0d1527;
                --bg-borda: #1e293b;
                --texto-principal: #f8fafc;
                --texto-secundario: #94a3b8;
                --destaque-azul: #38bdf8;
                --destaque-verde: #34d399;
                --destaque-roxo: #a855f7;
            }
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

    <!-- Topo / Header da Landing Page Oficial -->
    <header class="border-b border-[var(--bg-borda)] sticky top-0 z-50 backdrop-blur-md bg-[var(--bg-base)]/90">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="/" class="flex items-center gap-3 group">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-sky-500/20">
                    ⚡
                </span>
                <div>
                    <span class="font-bold text-xl tracking-tight text-[var(--texto-principal)]">ne4x-framework</span>
                    <span class="text-xs block text-[var(--destaque-azul)] font-mono">PHP 8.3+ • MySQL 8.4 InnoDB</span>
                </div>
            </a>

            <!-- Menu Central -->
            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-[var(--texto-secundario)]">
                <a href="#recursos" class="hover:text-[var(--destaque-azul)] transition-colors">Recursos</a>
                <a href="#arquitetura" class="hover:text-[var(--destaque-azul)] transition-colors">Arquitetura</a>
                <a href="/site" class="hover:text-[var(--destaque-azul)] transition-colors">Site CMS</a>
                <a href="/blog" class="hover:text-[var(--destaque-azul)] transition-colors">Blog</a>
                <a href="/templates" class="hover:text-[var(--destaque-azul)] transition-colors">Templates</a>
            </nav>

            <!-- Ações e Seletores -->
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

                <!-- Botão Painel -->
                <a href="/painel" class="hidden sm:inline-flex items-center gap-2 bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-md shadow-sky-500/20 transition-all transform hover:-translate-y-0.5">
                    📊 Acessar Painel
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="relative pt-20 pb-24 overflow-hidden border-b border-[var(--bg-borda)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-sky-500/30 bg-sky-500/10 text-sky-400 text-xs font-mono uppercase tracking-wider mb-6">
                <span class="w-2 h-2 rounded-full bg-sky-400 animate-ping"></span>
                Release 2026 • 100% POO em pt-BR • Zero-Mock
            </div>
            
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-[var(--texto-principal)] max-w-4xl mx-auto leading-tight mb-6">
                O Micro-Kernel Corporativo Ágil para <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 via-blue-500 to-indigo-500">SaaS B2B Multi-Tenant</span>
            </h1>
            
            <p class="text-lg sm:text-xl text-[var(--texto-secundario)] max-w-2xl mx-auto mb-10 leading-relaxed">
                Desenvolvido para operações de missão crítica em <strong>PHP 8.3+</strong> e <strong>MySQL 8.4 InnoDB</strong>. TTFB abaixo de 250ms, consumo de RAM inferior a 4.0 MB, isolamento hermético entre empresas e integração nativa com IA e MCP.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="/painel" class="bg-sky-500 hover:bg-sky-600 text-white font-bold px-8 py-3.5 rounded-xl shadow-lg shadow-sky-500/25 transition-all transform hover:-translate-y-0.5">
                    Explorar Painel de Controle &rarr;
                </a>
                <a href="/blog" class="bg-[var(--bg-card)] hover:bg-[var(--bg-borda)] border border-[var(--bg-borda)] text-[var(--texto-principal)] font-bold px-8 py-3.5 rounded-xl transition-all">
                    Acessar Blog Oficial
                </a>
                <a href="/templates" class="bg-[var(--bg-card)] hover:bg-[var(--bg-borda)] border border-[var(--bg-borda)] text-[var(--texto-principal)] font-bold px-8 py-3.5 rounded-xl transition-all">
                    🎨 Ver Galeria de Templates
                </a>
            </div>

            <!-- Badges de Métricas Reais -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto mt-16 text-left">
                <div class="p-4 rounded-xl border border-[var(--bg-borda)] bg-[var(--bg-card)]">
                    <span class="text-xs text-[var(--texto-secundario)] block">Memória RAM Runtime</span>
                    <span class="text-2xl font-bold text-emerald-400 font-mono">&lt; 4.0 MB</span>
                    <span class="text-[11px] text-[var(--texto-secundario)] block mt-1">memory_get_peak_usage</span>
                </div>
                <div class="p-4 rounded-xl border border-[var(--bg-borda)] bg-[var(--bg-card)]">
                    <span class="text-xs text-[var(--texto-secundario)] block">Latência Média (TTFB)</span>
                    <span class="text-2xl font-bold text-sky-400 font-mono">&lt; 250 ms</span>
                    <span class="text-[11px] text-[var(--texto-secundario)] block mt-1">Conexão Lazy PDO</span>
                </div>
                <div class="p-4 rounded-xl border border-[var(--bg-borda)] bg-[var(--bg-card)]">
                    <span class="text-xs text-[var(--texto-secundario)] block">AI Gateway Unificado</span>
                    <span class="text-2xl font-bold text-purple-400 font-mono">/v1/models</span>
                    <span class="text-[11px] text-[var(--texto-secundario)] block mt-1">Gemini • OpenAI • OpenRouter</span>
                </div>
                <div class="p-4 rounded-xl border border-[var(--bg-borda)] bg-[var(--bg-card)]">
                    <span class="text-xs text-[var(--texto-secundario)] block">Suíte de Testes</span>
                    <span class="text-2xl font-bold text-amber-400 font-mono">20/20 PASS</span>
                    <span class="text-[11px] text-[var(--texto-secundario)] block mt-1">Zero-Mock Determinístico</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção de Recursos Principais -->
    <section id="recursos" class="py-24 border-b border-[var(--bg-borda)] bg-[var(--bg-base)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-mono uppercase tracking-widest text-sky-400 font-bold block mb-2">
                    // MÓDULOS DE DOMÍNIO ENTERPRISE
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[var(--texto-principal)]">
                    Tudo o que sua aplicação SaaS precisa para escalar
                </h2>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Card 1 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-sky-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-2xl mb-4">
                        🏢
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">SaaS Multi-Tenant Estrito</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Segregação nativa por coluna (<code>id_tenant</code>) com proteção anti-IDOR e Soft Delete auditável em todas as tabelas.
                    </p>
                    <a href="/painel" class="text-xs font-bold text-sky-400 mt-4 inline-block hover:underline">Ver no Painel &rarr;</a>
                </div>

                <!-- Card 2 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-emerald-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-2xl mb-4">
                        💳
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">CRM & Assinaturas Recorrentes</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Gestão de planos, contratos, contatos comerciais e emissão automática de fatura PIX no padrão Banco Central.
                    </p>
                    <a href="/crm/assinaturas" class="text-xs font-bold text-emerald-400 mt-4 inline-block hover:underline">Ver Assinaturas &rarr;</a>
                </div>

                <!-- Card 3 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-purple-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-2xl mb-4">
                        📰
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">CMS com Editor Gutenberg</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Site institucional, Blog público e painel administrativo com editor de blocos WordPress Gutenberg serializado em HTML.
                    </p>
                    <a href="/admin/blog" class="text-xs font-bold text-purple-400 mt-4 inline-block hover:underline">Acessar Admin do Blog &rarr;</a>
                </div>

                <!-- Card 4 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-amber-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-2xl mb-4">
                        🤖
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">IA Gateway Multi-Provedor</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Pré-configurado para Google Gemini, OpenAI e OpenRouter, com auto-discovery de modelos, SSE Streaming e rota <code>/v1/models</code>.
                    </p>
                    <a href="/v1/models" class="text-xs font-bold text-amber-400 mt-4 inline-block hover:underline">Testar /v1/models &rarr;</a>
                </div>

                <!-- Card 5 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-indigo-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-2xl mb-4">
                        🔌
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">Servidor MCP Nativo</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Suporte oficial ao Model Context Protocol (MCP 2024-11-05) via HTTP/SSE em <code>/mcp</code> e Stdio em <code>bin/mcp.php</code>.
                    </p>
                    <a href="/mcp" class="text-xs font-bold text-indigo-400 mt-4 inline-block hover:underline">Ver MCP Server &rarr;</a>
                </div>

                <!-- Card 6 -->
                <div class="p-6 rounded-2xl border border-[var(--bg-borda)] bg-[var(--bg-card)] hover:border-pink-500/50 transition-all">
                    <div class="w-12 h-12 rounded-xl bg-pink-500/10 text-pink-400 flex items-center justify-center text-2xl mb-4">
                        🎨
                    </div>
                    <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">Templates Prontos para Uso</h3>
                    <p class="text-sm text-[var(--texto-secundario)] leading-relaxed">
                        Galeria de templates integrados (Modelo 01 Tech/SaaS e Modelo 02 Editorial) prontos para renderizar no motor nativo.
                    </p>
                    <a href="/templates" class="text-xs font-bold text-pink-400 mt-4 inline-block hover:underline">Explorar Templates &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Rodapé -->
    <footer class="mt-auto py-12 border-t border-[var(--bg-borda)] bg-[var(--bg-card)] text-sm text-[var(--texto-secundario)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div>
                <strong>ne4x-framework</strong> &copy; <?= date('Y') ?> — Framework Corporativo Ágil para SaaS B2B.
            </div>
            <div class="flex gap-6">
                <a href="/painel" class="hover:text-[var(--destaque-azul)]">Painel</a>
                <a href="/site" class="hover:text-[var(--destaque-azul)]">Site CMS</a>
                <a href="/blog" class="hover:text-[var(--destaque-azul)]">Blog</a>
                <a href="/admin/blog" class="hover:text-[var(--destaque-azul)]">Admin Blog</a>
                <a href="/templates" class="hover:text-[var(--destaque-azul)]">Templates</a>
                <a href="/api/status" class="hover:text-[var(--destaque-azul)]">API Health</a>
            </div>
        </div>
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
