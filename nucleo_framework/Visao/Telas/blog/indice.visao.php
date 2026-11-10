<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'Blog Oficial — ne4x-framework' }}</title>
    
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
                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-sky-500/20">
                    📰
                </span>
                <div>
                    <span class="font-bold text-xl tracking-tight text-[var(--texto-principal)]">Blog Oficial</span>
                    <span class="text-xs block text-sky-400 font-mono">ne4x-framework • Gutenberg Blocks</span>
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

                <a href="/admin/blog/criar" class="hidden sm:inline-flex bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-all">
                    ✍️ Escrever Post
                </a>
            </div>
        </div>
    </header>

    <!-- Cabeçalho do Blog -->
    <section class="py-16 bg-[var(--bg-base)] border-b border-[var(--bg-borda)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="text-xs font-mono uppercase tracking-widest text-sky-400 font-bold block mb-2">
                    // CONHECIMENTO & ARQUITETURA DE SOFTWARE
                </span>
                <h1 class="text-4xl sm:text-5xl font-extrabold text-[var(--texto-principal)] tracking-tight mb-4">
                    Artigos, Engenharia & Melhores Práticas
                </h1>
                <p class="text-lg text-[var(--texto-secundario)]">
                    Explore ensaios técnicos, novidades sobre PHP 8.3, governança multi-tenant, gateways de IA e Model Context Protocol.
                </p>
            </div>

            <!-- Barra de Filtros e Busca -->
            <form method="GET" action="/blog" class="mt-8 flex flex-col sm:flex-row gap-4 max-w-2xl">
                <input 
                    type="text" 
                    name="busca" 
                    value="<?= htmlspecialchars((string)($buscaAtiva ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
                    placeholder="Buscar artigos por palavra-chave..." 
                    class="flex-1 bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-xl px-4 py-3 text-sm text-[var(--texto-principal)] focus:outline-none focus:border-sky-500"
                />
                <select name="categoria" class="bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-xl px-4 py-3 text-sm text-[var(--texto-principal)] focus:outline-none focus:border-sky-500">
                    <option value="">Todas as Categorias</option>
                    <?php if (!empty($categorias)): ?>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat->id ?>" <?= ($categoriaAtiva ?? null) === (int)$cat->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat->nome, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white font-bold px-6 py-3 rounded-xl text-sm transition-all">
                    Filtrar
                </button>
            </form>
        </div>
    </section>

    <!-- Lista de Artigos em Grid -->
    <main class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex-1">
        <?php if (!empty($artigos)): ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($artigos as $artigo): ?>
                <article class="bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-2xl overflow-hidden hover:border-sky-500/50 hover:shadow-xl transition-all flex flex-col justify-between group">
                    <div>
                        <a href="/blog/<?= htmlspecialchars($artigo->slug, ENT_QUOTES, 'UTF-8') ?>" class="block overflow-hidden">
                            <?php if (!empty($artigo->imagemDestaque)): ?>
                            <img src="<?= htmlspecialchars($artigo->imagemDestaque, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>" class="w-full h-52 object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" />
                            <?php else: ?>
                            <div class="w-full h-52 bg-sky-950/20 flex items-center justify-center text-5xl">
                                📄
                            </div>
                            <?php endif; ?>
                        </a>

                        <div class="p-6">
                            <div class="flex items-center justify-between text-xs text-[var(--texto-secundario)] font-mono mb-3">
                                <span class="text-sky-400 font-semibold">⏱️ <?= (int)$artigo->tempoLeituraMinutos ?> min de leitura</span>
                                <span><?= !empty($artigo->publicadoEm) ? date('d/m/Y', strtotime($artigo->publicadoEm)) : 'Recente' ?></span>
                            </div>

                            <h2 class="text-xl font-bold text-[var(--texto-principal)] mb-3 leading-snug group-hover:text-sky-400 transition-colors">
                                <a href="/blog/<?= htmlspecialchars($artigo->slug, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($artigo->titulo, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h2>

                            <p class="text-sm text-[var(--texto-secundario)] line-clamp-3 leading-relaxed">
                                <?= htmlspecialchars($artigo->resumo, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <div class="p-6 pt-0 border-t border-[var(--bg-borda)]/60 mt-4 flex items-center justify-between text-xs text-[var(--texto-secundario)]">
                        <span class="font-medium">✍️ <?= htmlspecialchars($artigo->autor, ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="/blog/<?= htmlspecialchars($artigo->slug, ENT_QUOTES, 'UTF-8') ?>" class="text-sky-400 font-bold hover:underline flex items-center gap-1">
                            Ler artigo &rarr;
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-20 bg-[var(--bg-card)] border border-[var(--bg-borda)] rounded-2xl">
                <span class="text-5xl block mb-4">🔍</span>
                <h3 class="text-xl font-bold text-[var(--texto-principal)] mb-2">Nenhum artigo encontrado</h3>
                <p class="text-sm text-[var(--texto-secundario)] max-w-md mx-auto mb-6">
                    Não encontramos publicações correspondentes aos filtros selecionados. Tente buscar por outros termos ou limpe o filtro.
                </p>
                <a href="/blog" class="text-sky-400 underline font-semibold text-sm">Ver todos os artigos</a>
            </div>
        <?php endif; ?>
    </main>

    <!-- Rodapé -->
    <footer class="mt-auto py-12 border-t border-[var(--bg-borda)] bg-[var(--bg-card)] text-sm text-[var(--texto-secundario)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div>
                <strong>ne4x-framework Blog</strong> &copy; <?= date('Y') ?> — Editor de Blocos Gutenberg integrado.
            </div>
            <div class="flex gap-6">
                <a href="/" class="hover:text-sky-400">Início</a>
                <a href="/site" class="hover:text-sky-400">Site CMS</a>
                <a href="/admin/blog" class="hover:text-sky-400">Admin do Blog</a>
                <a href="/templates" class="hover:text-sky-400">Templates</a>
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

