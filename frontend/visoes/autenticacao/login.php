<?php

declare(strict_types=1);

$escapar = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesse sua empresa | NE4X</title>
    <link rel="stylesheet" href="/ativos/acesso.css">
</head>
<body class="acesso-login">
    <main>
        <h1>Acesse sua empresa</h1>
        <?php if ($erro !== ''): ?>
            <p role="alert" tabindex="-1" autofocus><?= $escapar($erro) ?>
                <?php if ($segundoFator): ?>Digite a senha novamente e informe um código atual do autenticador.<?php endif; ?>
            </p>
        <?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="_csrf" value="<?= $escapar($csrf) ?>">
            <p><label>Código da empresa <input name="empresa" autocapitalize="none" spellcheck="false" required value="<?= $escapar($empresa) ?>"></label></p>
            <p><label>E-mail <input name="email" type="email" autocomplete="username" required
                value="<?= $escapar($email) ?>"></label></p>
            <p><label>Senha <input type="password" name="senha" autocomplete="current-password" required></label></p>
            <?php if ($segundoFator): ?>
                <p><label>Código de autenticação <input name="codigo_2fa" inputmode="numeric"
                    autocomplete="one-time-code" pattern="[0-9]{6}" required></label></p>
            <?php endif; ?>
            <button type="submit">Entrar</button>
        </form>
        <nav class="links-login" aria-label="Informações do ne4x-framework">
            <a href="/">Página inicial</a>
            <a href="/documentacao#acesso">Como funciona o acesso</a>
        </nav>
    </main>
</body>
</html>
