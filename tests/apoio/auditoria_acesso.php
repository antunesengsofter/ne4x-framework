<?php

declare(strict_types=1);

$auditoria = new \Dados\RepositorioAuditoriaAcesso();
$auditoriaA = array_column($auditoria->listar($empresaA), null, 'correlacao');
$auditoriaB = array_column($auditoria->listar($empresaB), null, 'correlacao');
$criado = $auditoriaA[$novo->cabecalhos['X-Request-Id']] ?? [];
$esperar($atorA, (int) ($criado['id_usuario'] ?? 0), 'Ator da criação');
$esperar($id, (int) ($criado['detalhes']['id'] ?? 0), 'Alvo da criação');
$correlacaoPat = $pat->cabecalhos['X-Request-Id'];
$detalhesPat = $auditoriaA[$correlacaoPat]['detalhes'] ?? [];
if (($detalhesPat['escopos'] ?? null) !== ['cms.artigos.visualizar'] || isset($auditoriaB[$correlacaoPat])) {
    throw new RuntimeException('Auditoria do PAT sem escopo ou visível fora da própria empresa.');
}
$alteracoesPermissoes = array_filter(array_column($auditoriaA, 'detalhes'), static fn ($evento) =>
    ($evento['acao'] ?? null) === 'definir_permissoes' && ($evento['id'] ?? null) === $papelId
    && in_array('cms.artigos.visualizar', $evento['adicionados'], true));
$esperar(1, count($alteracoesPermissoes), 'Permissão adicionada auditada');
$registroSerializado = json_encode($auditoriaA, JSON_THROW_ON_ERROR);
foreach ([$senha, $novoEmail, substr($cabecalhosPat['Authorization'], 7)] as $privado) {
    if (str_contains($registroSerializado, $privado)) {
        throw new RuntimeException('Dado de autenticação ou perfil exposto na auditoria.');
    }
}
$versaoAtual = json_decode($pedir('GET', "/api/admin/usuarios/{$id}/papeis", [], $tokenA)->conteudo, true)['versao'];
$remocao = $pedir('PUT', "/api/admin/usuarios/{$id}/papeis", ['papeis' => [], 'versao' => $versaoAtual], $tokenA);
$esperar(200, $remocao->status, 'Remoção de papel auditada');
$obsoleto = $pedir('PUT', "/api/admin/usuarios/{$id}/papeis", ['papeis' => [$papelId], 'versao' => $versaoAtual], $tokenA);
$esperar(409, $obsoleto->status, 'Conflito de edição auditado');
$auditoriaA = array_column($auditoria->listar($empresaA), null, 'correlacao');
$detalhes = $auditoriaA[$remocao->cabecalhos['X-Request-Id']]['detalhes'] ?? null;
$esperado = ['acao' => 'definir_papeis', 'recurso' => 'usuario', 'id' => $id, 'adicionados' => [], 'removidos' => [$papelId]];
if ($detalhes != $esperado) {
    throw new RuntimeException('Diferença da remoção incorreta na auditoria.');
}
$conflito = $auditoriaA[$obsoleto->cabecalhos['X-Request-Id']] ?? [];
if (($conflito['status_http'] ?? null) != 409 || !array_key_exists('detalhes', $conflito) || $conflito['detalhes'] !== null) {
    throw new RuntimeException('Conflito registrado como mudança realizada.');
}
$gancho = 'teste_auditoria_' . bin2hex(random_bytes(5));
$pdo->exec("CREATE TRIGGER {$gancho} BEFORE INSERT ON auditoria_acesso FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Falha de persistência simulada'");
try {
    $log = \Backend\RegistradorHistoricoSistema::obterCaminhoArquivoLog();
    clearstatcache(true, $log);
    $offset = is_file($log) ? filesize($log) : 0;
    $apelido = 'Editor de contingência ' . $marca;
    $contingencia = $pedir('PATCH', "/api/admin/usuarios/{$id}", ['nome' => $apelido], $tokenA);
    $esperar(200, $contingencia->status, 'Atualização durante a falha de auditoria');
    $correlacaoFalha = $contingencia->cabecalhos['X-Request-Id'];
    $novosEventos = file_get_contents($log, offset: $offset);
    foreach (explode("\n", (string) $novosEventos) as $linha) {
        if (str_contains($linha, $correlacaoFalha)) {
            $linhaFalha = $linha;
            break;
        }
    }
    if (!isset($linhaFalha) || !str_contains($linhaFalha, 'Persistência de auditoria indisponível.')
        || !str_contains($linhaFalha, '"campos_informados":["nome"]') || str_contains($linhaFalha, $apelido)) {
        throw new RuntimeException('Registro de contingência ausente ou com informação de perfil.');
    }
    $perfil = $http->lidar(\Nucleo\Http\Requisicao::criarSimulada('GET', '/api/admin/usuarios', ['q' => $novoEmail], cabecalhos: $tokenA));
    if (json_decode($perfil->conteudo, true)['usuarios'][0]['nome'] !== $apelido) {
        throw new RuntimeException('Alteração não persistiu durante a falha de auditoria.');
    }
} finally {
    $pdo->exec("DROP TRIGGER {$gancho}");
}
$aposFalha = $pedir('PATCH', "/api/admin/usuarios/{$id}", ['nome' => 'Editor'], $tokenA);
$esperar(200, $aposFalha->status, 'Retomada normal da auditoria');
$eventosDepois = array_column($auditoria->listar($empresaA), null, 'correlacao');
if (isset($eventosDepois[$correlacaoFalha]) || !isset($eventosDepois[$aposFalha->cabecalhos['X-Request-Id']])) {
    throw new RuntimeException('Auditoria persistida incorretamente após a recuperação.');
}
