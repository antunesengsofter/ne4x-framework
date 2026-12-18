<nav class="blog-idiomas" aria-label="Idioma do blog">
    <?php foreach (['pt-BR' => 'Português', 'en-US' => 'English', 'es-ES' => 'Español'] as $codigo => $nome): ?>
        <a href="?<?= htmlspecialchars(http_build_query(['lang' => $codigo] + ($parametros ?? [])), ENT_QUOTES, 'UTF-8') ?>"
           lang="<?= $codigo ?>" data-idioma-publico="<?= $codigo ?>" <?= $codigo === $idiomaAtual ? 'aria-current="true"' : '' ?>><?= $nome ?></a>
    <?php endforeach; ?>
</nav>
