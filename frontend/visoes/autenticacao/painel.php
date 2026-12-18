<?php

declare(strict_types=1);

$escapar = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="<?= $escapar($idioma) ?>" data-tema="sistema">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escapar($tradutor->traduzir('comum.titulo_painel')) ?> | NE4X</title>
    <script>
        const tema = localStorage.getItem('ne4x_tema');
        if (['light', 'dark'].includes(tema)) document.documentElement.dataset.tema = tema;
    </script>
    <link rel="stylesheet" href="/ativos/acesso.css">
</head>
<body class="acesso-painel">
    <main>
        <h1><?= $escapar($tradutor->traduzir('menu.painel')) ?></h1>
        <p><?= $escapar($tenant->razaoSocial) ?></p>
        <?php if ($indicadores !== []): ?>
            <dl aria-label="Indicadores da empresa">
                <?php foreach ($indicadores as $chave => $total): ?>
                    <div>
                        <dt><?= $escapar($rotulosIndicadores[$chave]) ?></dt>
                        <dd data-indicador="<?= $escapar($chave) ?>"><?= $total ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <?php if ($rotas !== []): ?>
            <nav aria-label="Áreas disponíveis">
                <ul>
                    <?php foreach ($rotas as [, , $url, $rotulo]): ?>
                        <li><a href="<?= $escapar($url) ?>"><?= $escapar($rotulo) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
        <?php if ($csrf !== null): ?>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= $escapar($csrf) ?>">
                <button type="submit">Sair</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
