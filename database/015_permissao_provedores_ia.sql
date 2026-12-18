INSERT INTO permissoes (nome_permissao, modulo) VALUES ('ia.provedores.gerenciar', 'ia')
ON DUPLICATE KEY UPDATE modulo = VALUES(modulo);

INSERT INTO papeis_permissoes (id_papel, id_permissao)
SELECT p.id, pm.id FROM papeis p
JOIN permissoes pm ON pm.nome_permissao = 'ia.provedores.gerenciar'
WHERE p.nome_papel = 'administrador_empresa'
AND NOT EXISTS (
    SELECT 1 FROM papeis_permissoes pp WHERE pp.id_papel = p.id AND pp.id_permissao = pm.id
);
