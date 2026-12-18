<?php

declare(strict_types=1);

$executarEstado = static function (string $comando, string $codigo, int $esperado) use ($esperar): array {
    $processo = proc_open([PHP_BINARY, dirname(__DIR__, 2) . '/bin/ne4x.php', $comando, $codigo],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($processo)) {
        throw new RuntimeException('CLI de empresas não iniciou.');
    }
    $saida = stream_get_contents($pipes[1]);
    $erro = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $esperar($esperado, proc_close($processo), $comando . ' ' . $erro);
    return $esperado === 0 ? json_decode($saida, true, flags: JSON_THROW_ON_ERROR) : [];
};

$filaEstado = new \Dados\RepositorioFilaTarefas();
$canalEstado = 'estado-' . $marca;
$classeTarefa = \Nucleo\Filas\Trabalhos\TrabalhoEnvioEmailSimulado::class;
$tarefaA = $filaEstado->enfileirar($empresaA, $canalEstado, $classeTarefa, []);
$tarefaB = $filaEstado->enfileirar($empresaB, $canalEstado, $classeTarefa, []);
$planoEmpresa = $pdo->prepare('UPDATE saas_tenants SET plano_id = :plano WHERE id = :empresa');
$planoEmpresa->execute(['plano' => 4294967295, 'empresa' => $empresaA]);
try {
    $esperar(403, $pedir('GET', '/api/admin/usuarios', [], $tokenA)->status, 'Conta de empresa sem plano recusada');
    $esperar(401, $pedir('POST', '/api/auth/login', ['empresa' => $slugA, 'email' => $email, 'senha' => $senha])->status, 'Login de empresa sem plano recusado');
    $esperar(404, $pedir('GET', '/blog', [], ['Host' => $host])->status, 'CMS recusa host de empresa sem plano');
} finally {
    $planoEmpresa->execute(['plano' => 2, 'empresa' => $empresaA]);
}
$empresasCms = new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants();
$esperar($empresaA, $empresasCms->buscarAtivaComPlanoPorHost($host, $slugB)?->id ?? 0, 'CMS respeita o host cadastrado');
$esperar($empresaB, $empresasCms->buscarAtivaComPlanoPorHost('sem-cadastro.example.invalid', $slugB)?->id ?? 0,
    'CMS usa a empresa padrão para host sem cadastro');
$emTransicao = $filaEstado->reservarProximaTarefa($canalEstado, $empresaA);
$esperar($tarefaA, (int) ($emTransicao['id'] ?? 0), 'Tarefa reservada antes da suspensão');
$estadoSuspenso = $executarEstado('empresa:suspender', $slugA, 0);
$esperar(1, (int) $estadoSuspenso['alterado'], 'Suspensão alterou a empresa');
$esperar(0, (int) $executarEstado('empresa:suspender', $slugA, 0)['alterado'], 'Suspensão idempotente');
$filaComCorrida = new class($emTransicao) extends \Dados\RepositorioFilaTarefas {
    public function __construct(private array $reservada) { parent::__construct(); }
    public function reservarProximaTarefa(string $canal = 'padrao', ?int $idTenant = null): ?array
    {
        return $this->reservada;
    }
};
if ((new \Regras\ServicoExecutorFila($filaComCorrida))->processarProxima($canalEstado, $empresaA) !== null) {
    throw new RuntimeException('O worker executou uma tarefa reservada antes da suspensão.');
}

$esperar(403, $pedir('GET', '/api/admin/usuarios', [], $tokenA)->status, 'JWT da empresa suspensa');
$esperar(401, $pedir('POST', '/api/auth/login', ['empresa' => $slugA, 'email' => $email, 'senha' => $senha])->status, 'Login da empresa suspensa');
$esperar(401, $pedir('POST', '/v1/chat/completions', $mensagens, $cabecalhosChat)->status, 'Integração da empresa suspensa');
$esperar(403, $pedir('POST', '/api/webhooks/cms', $evento, $cabecalhosWebhook)->status, 'Webhook da empresa suspensa');
$esperar(404, $pedir('GET', '/blog', [], ['Host' => $host])->status, 'CMS recusa host de empresa suspensa');
$esperar(200, $pedir('GET', '/api/admin/usuarios', [], $tokenB)->status, 'Segunda empresa permanece ativa');
$esperar($tarefaB, (int) ($filaEstado->reservarProximaTarefa($canalEstado)['id'] ?? 0), 'Fila geral reserva tarefa da empresa ativa');
$filaEstado->concluirTarefa($tarefaB);
$esperar(0, (int) ($filaEstado->reservarProximaTarefa($canalEstado, $empresaA)['id'] ?? 0), 'Fila escopada pausa tarefas');
$consultaTarefa = $pdo->prepare('SELECT status, tentativas FROM fila_tarefas WHERE id = :id');
$consultaTarefa->execute(['id' => $tarefaA]);
$pendente = $consultaTarefa->fetch();
if ($pendente['status'] !== 'pendente' || (int) $pendente['tentativas'] !== 0) {
    throw new RuntimeException('A suspensão alterou indevidamente a tarefa pendente.');
}

$eventosEstado = $executarEstado('acesso:auditar', $slugA, 0);
$transicoes = array_filter($eventosEstado, static fn ($linha) => $linha['evento'] === 'estado_empresa');
$esperar(1, count($transicoes), 'Uma transição registrada na CLI durante a suspensão');
$eventoSuspenso = array_column($transicoes, null, 'correlacao')[$estadoSuspenso['correlacao']] ?? null;
if (!is_array($eventoSuspenso) || $eventoSuspenso['status_http'] !== null || $eventoSuspenso['detalhes']['atual'] !== 'suspenso') {
    throw new RuntimeException('Auditoria da suspensão incompleta.');
}
$planoEmpresa->execute(['plano' => 4294967295, 'empresa' => $empresaA]);
try {
    $executarEstado('empresa:reativar', $slugA, 1);
} finally {
    $planoEmpresa->execute(['plano' => 2, 'empresa' => $empresaA]);
}

$gatilhoEstado = 'teste_estado_' . bin2hex(random_bytes(5));
$pdo->exec("CREATE TRIGGER {$gatilhoEstado} BEFORE INSERT ON auditoria_acesso FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Falha de auditoria simulada'");
try {
    $executarEstado('empresa:reativar', $slugA, 1);
    $esperar(403, $pedir('GET', '/api/admin/usuarios', [], $tokenA)->status, 'Falha de auditoria reverte a reativação');
} finally {
    $pdo->exec("DROP TRIGGER {$gatilhoEstado}");
}

$estadoAtivo = $executarEstado('empresa:reativar', $slugA, 0);
$esperar(1, (int) $estadoAtivo['alterado'], 'Reativação válida');
$esperar(0, (int) $executarEstado('empresa:reativar', $slugA, 0)['alterado'], 'Reativação idempotente');
$esperar(200, $pedir('GET', '/api/admin/usuarios', [], $tokenA)->status, 'JWT vigente após reativação');
$esperar(200, $pedir('POST', '/v1/chat/completions', $mensagens, $cabecalhosChat)->status, 'Integração vigente após reativação');
$reservada = $filaEstado->reservarProximaTarefa($canalEstado, $empresaA);
$esperar($tarefaA, (int) ($reservada['id'] ?? 0), 'Fila retoma tarefa da empresa reativada');
$esperar(1, (int) $reservada['tentativas'], 'Primeira tentativa após retomada');
$filaEstado->concluirTarefa($tarefaA);
