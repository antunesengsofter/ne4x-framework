<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?> — Blog ne4x-framework</title>
    
    <script>
        (function() {
            const temaSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
            document.documentElement.setAttribute('data-tema', temaSalvo);
        })();
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        :root, [data-tema="dark"] {
            --bg-base: #070b14;
            --bg-card: #0d1527;
            --bg-borda: #1e293b;
            --texto-principal: #f8fafc;
            --texto-secundario: #94a3b8;
            --destaque-azul: #38bdf8;
            --destaque-verde: #34d399;
            --ne4x-bg-card: #0d1527;
            --ne4x-borda: #1e293b;
            --ne4x-texto-primario: #f8fafc;
            --ne4x-texto-secundario: #cbd5e1;
            --ne4x-primaria: #38bdf8;
        }
        [data-tema="light"] {
            --bg-base: #f8fafc;
            --bg-card: #ffffff;
            --bg-borda: #e2e8f0;
            --texto-principal: #0f172a;
            --texto-secundario: #475569;
            --destaque-azul: #0284c7;
            --destaque-verde: #10b981;
            --ne4x-bg-card: #f8fafc;
            --ne4x-borda: #e2e8f0;
            --ne4x-texto-primario: #0f172a;
            --ne4x-texto-secundario: #334155;
            --ne4x-primaria: #0284c7;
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
            <a href="/blog" class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-sky-500/20">
                    📰
                </span>
                <div>
                    <span class="font-bold text-xl tracking-tight text-[var(--texto-principal)]">Blog Oficial</span>
                    <span class="text-xs block text-sky-400 font-mono">ne4x-framework • Leitura</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-[var(--texto-secundario)]">
                <a href="/" class="hover:text-sky-400 transition-colors">Início</a>
                <a href="/site" class="hover:text-sky-400 transition-colors">Site CMS</a>
                <a href="/blog" class="text-sky-400 font-bold">Blog</a>
                <a href="/admin/blog" class="hover:text-sky-400 transition-colors">Admin Blog</a>
                <a href="/templates" class="hover:text-sky-400 transition-colors">Templates</a>
            </nav>

            <div class="flex items-center gap-3">
                <!-- Seletor de Idioma -->
                <div class="flex items-center bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-lg p-1 text-xs">
                    <a href="?lang=pt-BR" class="px-2 py-1 rounded <?= ($idiomaAtual ?? 'pt-BR') === 'pt-BR' ? 'bg-[var(--bg-borda)] text-[var(--texto-principal)] font-bold' : 'text-[var(--texto-secundario)]' ?>" onclick="definirIdiomaCookie('pt-BR')">PT</a>
                    <a href="?lang=en-US" class="px-2 py-1 rounded <?= ($idiomaAtual ?? '') === 'en-US' ? 'bg-[var(--bg-borda)] text-[var(--texto-principal)] font-bold' : 'text-[var(--texto-secundario)]' ?>" onclick="definirIdiomaCookie('en-US')">EN</a>
                    <a href="?lang=es-ES" class="px-2 py-1 rounded <?= ($idiomaAtual ?? '') === 'es-ES' ? 'bg-[var(--bg-borda)] text-[var(--texto-principal)] font-bold' : 'text-[var(--texto-secundario)]' ?>" onclick="definirIdiomaCookie('es-ES')">ES</a>
                </div>

                <!-- Seletor de Tema -->
                <div class="flex items-center bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-lg p-1 text-xs">
                    <button type="button" onclick="trocarTema('dark')" class="px-2 py-1 rounded hover:bg-[var(--bg-borda)]">🌙</button>
                    <button type="button" onclick="trocarTema('light')" class="px-2 py-1 rounded hover:bg-[var(--bg-borda)]">☀️</button>
                    <button type="button" onclick="trocarTema('sistema')" class="px-2 py-1 rounded hover:bg-[var(--bg-borda)]">💻</button>
                </div>

                <a href="/blog" class="hidden sm:inline-flex border border-[var(--bg-borda)] hover:bg-[var(--bg-card)] text-[var(--texto-principal)] px-4 py-2 rounded-lg text-sm font-semibold transition-all">
                    &larr; Voltar
                </a>
            </div>
        </div>
    </header>

    <!-- Cabeçalho do Artigo -->
    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex-1 w-full">
        <!-- Breadcrumbs -->
        <nav class="flex items-center gap-2 text-xs font-mono text-[var(--texto-secundario)] mb-8">
            <a href="/" class="hover:text-sky-400">Início</a>
            <span>/</span>
            <a href="/blog" class="hover:text-sky-400">Blog</a>
            <span>/</span>
            <span class="text-sky-400 truncate max-w-xs"><?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?></span>
        </nav>

        <header class="mb-10">
            <div class="flex items-center gap-4 text-xs font-mono text-[var(--texto-secundario)] mb-4">
                <span class="bg-sky-500/10 text-sky-400 border border-sky-500/20 px-2.5 py-1 rounded-full font-bold">
                    ⏱️ <?= (int)$artigo->tempoLeituraMinutos ?> min de leitura
                </span>
                <span>Publicado em <?= !empty($artigo->publicadoEm) ? date('d/m/Y \à\s H:i', strtotime($artigo->publicadoEm)) : date('d/m/Y') ?></span>
                <span>•</span>
                <span>✍️ <?= htmlspecialchars($artigo->autor, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[var(--texto-principal)] leading-tight mb-6">
                <?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <?php if (!empty($artigo->resumo)): ?>
            <p class="text-lg sm:text-xl text-[var(--texto-secundario)] leading-relaxed italic border-l-4 border-sky-500 pl-4 py-1">
                <?= htmlspecialchars($artigo->resumo, ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php endif; ?>
        </header>

        <!-- Imagem de Destaque -->
        <?php if (!empty($artigo->imagemDestaque)): ?>
        <figure class="mb-12 rounded-2xl overflow-hidden border border-[var(--bg-borda)] shadow-xl">
            <img src="<?= htmlspecialchars($artigo->imagemDestaque, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>" class="w-full max-h-[500px] object-cover" />
        </figure>
        <?php endif; ?>

        <!-- Conteúdo Renderizado dos Blocos Gutenberg -->
        <div class="conteudo-gutenberg text-[var(--texto-principal)] leading-relaxed space-y-4">
            <?= $conteudoHtmlFormatado ?>
        </div>

        <!-- Rodapé do Artigo -->
        <div class="mt-16 pt-8 border-t border-[var(--bg-borda)] flex flex-col sm:flex-row justify-between items-center gap-4">
            <a href="/blog" class="inline-flex items-center gap-2 text-sky-400 font-bold hover:underline">
                &larr; Voltar para a lista de artigos
            </a>
            <div class="flex gap-2">
                <a href="/admin/blog/<?= (int)$artigo->id ?>/editar" class="text-xs bg-[var(--bg-card)] border border-[var(--bg-borda)] px-3 py-1.5 rounded-lg text-[var(--texto-secundario)] hover:text-white">
                    ✏️ Editar no Admin Gutenberg
                </a>
            </div>
        </div>
    </article>

    <!-- Rodapé Geral -->
    <footer class="mt-auto py-12 border-t border-[var(--bg-borda)] bg-[var(--bg-card)] text-sm text-[var(--texto-secundario)] text-center">
        <strong>ne4x-framework</strong> &copy; <?= date('Y') ?> — Artigo renderizado nativamente em PHP via <code>RenderizadorGutenberg</code>.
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

