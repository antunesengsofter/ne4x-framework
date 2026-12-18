<?php

declare(strict_types=1);

$rotaPapel = "/api/admin/papeis/{$papelId}";
$rotaPermissoes = $rotaPapel . '/permissoes';
$antesRenomear = $pedir('GET', $rotaPermissoes, [], $tokenA)->conteudo;
$novoNomePapel = 'editor_' . $marca;
$renomeado = $pedir('PATCH', $rotaPapel, ['nome' => $novoNomePapel, 'nome_anterior' => 'editor'], $tokenA);
$esperar(200, $renomeado->status, 'Renomear papel comum');
$esperar(409, $pedir('PATCH', $rotaPapel, ['nome' => 'nome_obsoleto', 'nome_anterior' => 'editor'], $tokenA)->status, 'Nome anterior divergente');
$esperar(409, $pedir('PATCH', $rotaPapel, ['nome' => 'administrador_empresa', 'nome_anterior' => $novoNomePapel], $tokenA)->status, 'Nome reservado');
$esperar(409, $pedir('PATCH', $rotaPapel, ['nome' => 'nome_de_outra_empresa'], $tokenB)->status, 'Papel fora da empresa');
$esperar(201, $pedir('POST', '/api/admin/papeis', ['nome' => 'nome_duplicado'], $tokenA)->status, 'Preparar nome duplicado');
$esperar(409, $pedir('PATCH', $rotaPapel, ['nome' => 'nome_duplicado', 'nome_anterior' => $novoNomePapel], $tokenA)->status, 'Papel com nome duplicado');
$depoisRenomear = $pedir('GET', $rotaPermissoes, [], $tokenA)->conteudo;
if ($depoisRenomear !== $antesRenomear) {
    throw new RuntimeException('Renomear alterou as permissões do papel.');
}
$consultaAtribuicao = $pedir('GET', "/api/admin/usuarios/{$id}/papeis", [], $tokenA);
$papeisAtuais = array_column(json_decode($consultaAtribuicao->conteudo, true, flags: JSON_THROW_ON_ERROR)['opcoes'], null, 'valor');
if ($papeisAtuais[$papelId]['rotulo'] !== $novoNomePapel || !$papeisAtuais[$papelId]['marcado']) {
    throw new RuntimeException('Atribuição anterior ausente após renomear.');
}
