<?php

declare(strict_types=1);

$h = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pode = static fn (string $p): bool => in_array($p, $permissoes, true);
$papeisEditaveis = array_filter($papeis, static fn (array $papel): bool => $papel['nome_papel'] !== 'administrador_empresa');
$formatoPapel = 'Use de 2 a 50 caracteres. Comece com uma letra minúscula e use letras minúsculas, números ou sublinhados.';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $h($csrf) ?>">
    <title>Usuários e papéis | NE4X</title>
    <script src="/ativos/administracao.js" defer></script>
    <link rel="stylesheet" href="/ativos/acesso.css">
</head>
<body class="acesso-admin">
<main>
    <a href="/painel">Voltar ao painel</a>
    <h1>Usuários e papéis</h1>
    <p><?= $h($tenant->razaoSocial) ?></p>
    <noscript><p>Ative o JavaScript para alterar usuários, papéis e permissões.</p></noscript>
    <?php if ($pode('sistema.usuarios.visualizar')): ?>
        <section>
            <h2>Usuários</h2>
            <form method="get" action="/admin/acesso">
                <label>Pesquisar por nome ou e-mail <input name="q" value="<?= $h($busca) ?>" maxlength="150"></label>
                <button type="submit">Pesquisar</button>
            </form>
            <?php if ($pagina > 1 || $maisUsuarios): ?>
                <nav aria-label="Páginas de usuários">
                    <?php if ($pagina > 1): ?>
                        <a href="?pagina=<?= $pagina - 1 ?>&amp;q=<?= rawurlencode($busca) ?>">Anterior</a>
                    <?php endif; ?>
                    <?php if ($maisUsuarios): ?>
                        <a href="?pagina=<?= $pagina + 1 ?>&amp;q=<?= rawurlencode($busca) ?>">Próxima</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            <div class="tabela" tabindex="0" role="region" aria-label="Lista de usuários">
                <table>
                    <thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Situação</th></tr></thead>
                    <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr><td><?= $h($usuario['nome']) ?></td><td><?= $h($usuario['email']) ?></td><td><?= $h($usuario['status']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pode('sistema.usuarios.criar')): ?>
                <form method="post" data-api="/api/admin/usuarios" data-method="POST">
                    <h3>Cadastrar usuário</h3>
                    <label>Nome <input name="nome" autocomplete="off" required maxlength="150"></label>
                    <label>E-mail <input name="email" type="email" required maxlength="191"></label>
                    <label>Senha inicial <input name="senha" type="password" autocomplete="new-password" required minlength="12" maxlength="72"></label>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit">Cadastrar</button>
                </form>
            <?php endif; ?>
            <?php if ($pode('sistema.usuarios.editar')): ?>
                <form method="post" data-api="/api/admin/usuarios/{id}" data-method="PATCH">
                    <h3>Editar usuário</h3>
                    <label>Usuário
                        <select name="_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?= (int) $usuario['id'] ?>"><?= $h($usuario['nome']) ?> (<?= $h($usuario['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Novo nome <input name="nome" maxlength="150"></label>
                    <label>Novo e-mail <input name="email" type="email" maxlength="191"></label>
                    <?php if ($pode('sistema.usuarios.bloquear')): ?>
                        <label>Situação
                            <select name="status">
                                <option value="">Manter situação</option>
                                <option value="ativo">Ativo</option>
                                <option value="inativo">Inativo</option>
                                <option value="bloqueado">Bloqueado</option>
                            </select>
                        </label>
                    <?php endif; ?>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit">Salvar usuário</button>
                </form>
            <?php endif; ?>
            <?php if ($pode('sistema.papeis.atribuir') && $pode('sistema.papeis.visualizar')): ?>
                <form method="post" data-api="/api/admin/usuarios/{id}/papeis" data-method="PUT" data-vinculos="papeis">
                    <h3>Editar papéis de um usuário</h3>
                    <label>Usuário
                        <select name="_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?= (int) $usuario['id'] ?>"><?= $h($usuario['nome']) ?> (<?= $h($usuario['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <fieldset data-opcoes disabled><legend>Papéis que o usuário deve ter</legend><div data-lista></div></fieldset>
                    <p data-status role="status">Selecione o registro para carregar as atribuições atuais.</p>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit" disabled>Salvar papéis</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($pode('sistema.papeis.visualizar')): ?>
        <section id="papeis">
            <h2>Papéis</h2>
            <?php if ($paginaPapeis > 1 || $maisPapeis): ?>
                <nav aria-label="Páginas de papéis">
                    <?php if ($paginaPapeis > 1): ?>
                        <a href="?pagina_papeis=<?= $paginaPapeis - 1 ?>&amp;pagina=<?= $pagina ?>&amp;q=<?= rawurlencode($busca) ?>#papeis">Anterior</a>
                    <?php endif; ?>
                    <?php if ($maisPapeis): ?>
                        <a href="?pagina_papeis=<?= $paginaPapeis + 1 ?>&amp;pagina=<?= $pagina ?>&amp;q=<?= rawurlencode($busca) ?>#papeis">Próxima</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            <ul>
                <?php foreach ($papeis as $papel): ?>
                    <li><?= $h($papel['nome_papel']) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($pode('sistema.papeis.criar')): ?>
                <form method="post" data-api="/api/admin/papeis" data-method="POST">
                    <label>Novo papel <input name="nome" required maxlength="50" pattern="[a-z][a-z0-9_]{1,49}" aria-describedby="formato-novo-papel"></label>
                    <small id="formato-novo-papel"><?= $h($formatoPapel) ?></small>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit">Criar papel</button>
                </form>
            <?php endif; ?>
            <?php if ($pode('sistema.papeis.editar') && $papeisEditaveis !== []): ?>
                <form method="post" data-api="/api/admin/papeis/{id}" data-method="PATCH" data-renomear>
                    <h3>Renomear papel</h3>
                    <label>Papel
                        <select name="_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($papeisEditaveis as $papel): ?>
                                <option value="<?= (int) $papel['id'] ?>"><?= $h($papel['nome_papel']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Novo nome
                        <input name="nome" required maxlength="50" pattern="[a-z][a-z0-9_]{1,49}" aria-describedby="formato-papel">
                    </label>
                    <small id="formato-papel"><?= $h($formatoPapel) ?></small>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit">Renomear</button>
                </form>
                <form method="post" data-api="/api/admin/papeis/{id}/permissoes" data-method="PUT" data-vinculos="permissoes">
                    <h3>Editar permissões de um papel</h3>
                    <label>Papel
                        <select name="_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($papeisEditaveis as $papel): ?>
                                <option value="<?= (int) $papel['id'] ?>"><?= $h($papel['nome_papel']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <fieldset data-opcoes disabled><legend>Permissões que o papel deve ter</legend><div data-lista></div></fieldset>
                    <p data-status role="status">Selecione o registro para carregar as atribuições atuais.</p>
                    <p role="status" tabindex="-1" data-retorno></p>
                    <button type="submit" disabled>Salvar permissões</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
