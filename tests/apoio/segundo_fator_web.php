<?php

declare(strict_types=1);

use Nucleo\Http\Requisicao;

$totp = new \Nucleo\Seguranca\Validador2FaTotp();
$segredo = $totp->gerarSegredo();
$salvarSegundoFator = $pdo->prepare('UPDATE usuarios SET habilitado_2fa = ?, segredo_2fa = ? WHERE id = ?');
$salvarSegundoFator->execute([1, $segredo, $atorA]);
try {
    $loginWeb = static fn (array $dados) => $http->lidar(Requisicao::criarSimulada(
        'POST', '/login', dadosPost: $dados, cabecalhos: ['Host' => $host]
    ));
    $desafio = $loginWeb($form);
    $esperar(403, $desafio->status, 'Login web exige o segundo fator');
    $agora = time();
    $codigosDeTeste = array_map(
        static fn (int $janela): string => $totp->calcularCodigo($segredo, $agora + $janela * 30),
        [-2, -1, 0, 1, 2]
    );
    $codigoInvalido = array_values(array_diff(['000000', '000001', '000002', '000003', '000004', '000005'], $codigosDeTeste))[0];
    $recusa = $loginWeb($form + ['codigo_2fa' => $codigoInvalido]);
    $esperar(401, $recusa->status, 'Login web recusa código 2FA inválido');
    if (!str_contains($recusa->conteudo, 'name="codigo_2fa"')
        || !str_contains($recusa->conteudo, 'role="alert" tabindex="-1" autofocus')
        || !str_contains($recusa->conteudo, 'Código 2FA incorreto ou expirado.')) {
        throw new RuntimeException('O formulário deve manter o campo 2FA e focar o aviso de erro.');
    }
    $recusaApi = $pedir('POST', '/api/auth/login', [
        'empresa' => $slugA, 'email' => $email, 'senha' => $senha, 'codigo_2fa' => $codigoInvalido,
    ]);
    $esperar(401, $recusaApi->status, 'API preserva a recusa do código 2FA');
    if (json_decode($recusaApi->conteudo, true, flags: JSON_THROW_ON_ERROR) !== [
        'sucesso' => false, 'mensagem' => 'Credenciais inválidas.',
    ]) {
        throw new RuntimeException('O erro de autenticação da API deve continuar genérico.');
    }
    $sessao = $loginWeb($form + ['codigo_2fa' => $totp->calcularCodigo($segredo)]);
} finally {
    $salvarSegundoFator->execute([0, null, $atorA]);
}
