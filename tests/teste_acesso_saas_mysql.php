<?php

declare(strict_types=1);

use Dados\RepositorioAdministracao;
use Dados\RepositorioConversasPrivadas;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

if (getenv('APP_ENV') !== 'testing' || !str_starts_with((string) getenv('DB_DATABASE'), 'ne4x_saas_verificacao_')) {
    fwrite(STDERR, "Use um banco de teste com prefixo ne4x_saas_verificacao_ e APP_ENV=testing.\n");
    exit(2);
}

$pdo = ConexaoBanco::obterInstancia()->obterPdo();
$marca = bin2hex(random_bytes(5));
$criarEmpresa = static function (string $slug) use ($pdo): int {
    $stmt = $pdo->prepare(
        'INSERT INTO saas_tenants (slug, razao_social, documento, email, plano_id)
         VALUES (:slug, :nome, :doc, :email, 2)'
    );
    $stmt->execute(['slug' => $slug, 'nome' => $slug, 'doc' => $slug, 'email' => $slug . '@example.invalid']);
    return (int) $pdo->lastInsertId();
};
$slugA = "acesso-a-{$marca}";
$slugB = "acesso-b-{$marca}";
$empresaA = $criarEmpresa($slugA);
$empresaB = $criarEmpresa($slugB);
$admin = new RepositorioAdministracao();
$senha = bin2hex(random_bytes(18));
$email = "admin-{$marca}@example.invalid";
$atorA = $admin->primeiroAdministrador($empresaA, 'Admin A', $email, password_hash($senha, PASSWORD_DEFAULT));
$admin->primeiroAdministrador($empresaB, 'Admin B', $email, password_hash($senha, PASSWORD_DEFAULT));
$http = new NucleoHttp();
$pedir = static function (string $metodo, string $path, array $dados = [], array $cabecalhos = []) use ($http) {
    return $http->lidar(Requisicao::criarSimulada(
        $metodo, $path, cabecalhos: $cabecalhos, corpoBruto: json_encode($dados, JSON_THROW_ON_ERROR)
    ));
};
$esperar = static function (int $esperado, int $observado, string $caso): void {
    if ($esperado !== $observado) {
        throw new RuntimeException("{$caso}: esperado {$esperado}, recebido {$observado}");
    }
};
$obterToken = static function (string $slug, string $login) use ($pedir, $esperar, $senha): array {
    $resposta = $pedir('POST', '/api/auth/login', ['empresa' => $slug, 'email' => $login, 'senha' => $senha]);
    $esperar(200, $resposta->status, 'Login por empresa');
    return ['Authorization' => 'Bearer ' . json_decode($resposta->conteudo, true)['token_jwt']];
};
$esperar(0, $admin->criarPapeisIniciais($empresaA), 'Modelos de papéis são idempotentes');
$tokenA = $obterToken($slugA, $email);
$tokenB = $obterToken($slugB, $email);
$novoEmail = "editor-{$marca}@example.invalid";
$novo = $pedir('POST', '/api/admin/usuarios', ['nome' => 'Editor', 'email' => $novoEmail, 'senha' => $senha], $tokenA);
$esperar(201, $novo->status, 'Criar conta');
$id = (int) json_decode($novo->conteudo, true)['id'];
$papel = $pedir('POST', '/api/admin/papeis', ['nome' => 'editor'], $tokenA);
$esperar(201, $papel->status, 'Criar papel');
$papelId = (int) json_decode($papel->conteudo, true)['id'];
try {
    $vinculo = $pdo->prepare('INSERT INTO usuarios_papeis (id_tenant, id_usuario, id_papel) VALUES (:empresa, :usuario, :papel)');
    $vinculo->execute(['empresa' => $empresaB, 'usuario' => $id, 'papel' => $papelId]);
    throw new RuntimeException('A chave composta aceitou um vínculo de outra empresa.');
} catch (PDOException $erro) {
    $esperar(1452, (int) ($erro->errorInfo[1] ?? 0), 'Chave estrangeira composta');
}
$esperar(409, $pedir('PUT', "/api/admin/usuarios/{$id}/papeis", ['papeis' => [$papelId]], $tokenB)->status, 'Isolamento da gestão');
$esperar(200, $pedir('PUT', "/api/admin/papeis/{$papelId}/permissoes", ['permissoes' => ['cms.artigos.visualizar']], $tokenA)->status, 'Editar permissões');
$tokenEditor = $obterToken($slugA, $novoEmail);
$contato = $pdo->prepare("INSERT INTO crm_contatos (id_tenant, nome, email) VALUES (:empresa, 'Contato A', 'contato@example.invalid')");
$contato->execute(['empresa' => $empresaA]);
$idContato = (int) $pdo->lastInsertId();
$diagnostico = new \Dados\DiagnosticoIntegridadeSaas();
$esperar(0, array_sum($diagnostico->verificarDominio($pdo)), 'Migração preserva as referências de domínio');
$pdo->beginTransaction();
try {
    $negocio = $pdo->prepare("INSERT INTO crm_negocios (id_tenant, contato_id, titulo) VALUES (:empresa, :contato, 'Fixture de vínculo')");
    $negocio->execute(['empresa' => $empresaA, 'contato' => $idContato]);
    try {
        $negocio->execute(['empresa' => $empresaB, 'contato' => $idContato]);
        throw new RuntimeException('A chave de CRM aceitou um contato de outra empresa.');
    } catch (PDOException $erro) {
        $esperar(1452, (int) ($erro->errorInfo[1] ?? 0), 'Chave composta de CRM');
    }
} finally {
    $pdo->rollBack();
}
foreach ([[$tokenA, 1], [$tokenB, 0]] as [$tokenPainel, $esperado]) {
    $painel = $pedir('GET', '/painel', [], $tokenPainel);
    $esperar(200, $painel->status, 'Painel com indicadores');
    if (!str_contains($painel->conteudo, 'data-indicador="contatos">' . $esperado . '</dd>')) {
        throw new RuntimeException('O painel não mostrou o total isolado da empresa.');
    }
}
if (str_contains($pedir('GET', '/painel', [], $tokenEditor)->conteudo, 'data-indicador="contatos"')) {
    throw new RuntimeException('O painel mostrou um indicador sem permissão.');
}
$esperar(403, $pedir('GET', '/api/cms/artigos', [], $tokenEditor)->status, 'Sem atribuição');
$consultaVinculos = $pedir('GET', "/api/admin/usuarios/{$id}/papeis", [], $tokenA);
$esperar(200, $consultaVinculos->status, 'Consultar vínculos editáveis');
$versaoVazia = json_decode($consultaVinculos->conteudo, true)['versao'];
$esperar(404, $pedir('GET', "/api/admin/usuarios/{$id}/papeis", [], $tokenB)->status, 'Consulta de vínculos de outra empresa');
$esperar(200, $pedir('PUT', "/api/admin/usuarios/{$id}/papeis", ['papeis' => [$papelId], 'versao' => $versaoVazia], $tokenA)->status, 'Atribuir papel');
$opcoes = json_decode($pedir('GET', "/api/admin/usuarios/{$id}/papeis", [], $tokenA)->conteudo, true)['opcoes'];
$esperar(1, (int) array_column($opcoes, 'marcado', 'valor')[$papelId], 'Atribuição existente vem marcada');
$esperar(409, $pedir('PUT', "/api/admin/usuarios/{$id}/papeis", ['papeis' => [], 'versao' => $versaoVazia], $tokenA)->status, 'Atribuição obsoleta não pode apagar vínculos');
$opcoesPapel = json_decode($pedir('GET', "/api/admin/papeis/{$papelId}/permissoes", [], $tokenA)->conteudo, true)['opcoes'];
$esperar(1, (int) array_column($opcoesPapel, 'marcado', 'valor')['cms.artigos.visualizar'], 'Permissão existente vem marcada');
$esperar(404, $pedir('GET', "/api/admin/papeis/{$papelId}/permissoes", [], $tokenB)->status, 'Consulta de papel de outra empresa');
$esperar(200, $pedir('GET', '/api/cms/artigos', [], $tokenEditor)->status, 'Permissão efetiva na requisição seguinte');
$edicao = ['cms.artigos.visualizar', 'cms.artigos.criar', 'cms.artigos.editar'];
$esperar(200, $pedir('PUT', "/api/admin/papeis/{$papelId}/permissoes", ['permissoes' => $edicao], $tokenA)->status, 'Delegar edição de rascunho');
$categoria = $pdo->prepare("INSERT INTO cms_categorias (id_tenant, nome, slug) VALUES (:empresa, 'Teste', 'teste')");
$categoria->execute(['empresa' => $empresaA]);
$idCategoria = (int) $pdo->lastInsertId();
$gravacao = ['titulo' => 'Editar rascunho', 'slug' => 'editar-rascunho', 'categoria_id' => $idCategoria];
$salvarArtigo = static fn (array $dados, array $credencial) => $http->lidar(Requisicao::criarSimulada(
    'POST', '/admin/blog/salvar', dadosPost: $dados, cabecalhos: $credencial
));
$esperar(302, $salvarArtigo($gravacao, $tokenEditor)->status, 'Editor cria rascunho');
$artigos = new \Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos();
$idArtigo = $artigos->obterPorSlug('editar-rascunho', $empresaA)->id;
$gravacao['id'] = $idArtigo;
$esperar(302, $salvarArtigo($gravacao, $tokenEditor)->status, 'Editor altera rascunho');
$esperar(403, $salvarArtigo($gravacao + ['status' => 'publicado'], $tokenEditor)->status, 'Editor sem permissão de publicar');
$esperar(302, $salvarArtigo($gravacao + ['status' => 'publicado'], $tokenA)->status, 'Administrador publica');
$esperar(404, $salvarArtigo($gravacao, $tokenEditor)->status, 'Editor não retira publicação pela edição');
$esperar(409, $pedir('PATCH', "/api/admin/usuarios/{$atorA}", ['status' => 'bloqueado'], $tokenA)->status, 'Proteger administrador inicial');
$esperar(200, $pedir('PATCH', "/api/admin/usuarios/{$id}", ['status' => 'bloqueado'], $tokenA)->status, 'Bloquear editor');
$esperar(403, $pedir('GET', '/api/cms/artigos', [], $tokenEditor)->status, 'Credencial de usuário bloqueado');
$repoConversas = new RepositorioConversasPrivadas();
$legado = $pdo->prepare("INSERT INTO ia_sessoes_chat (id_tenant, titulo) VALUES (:empresa, 'Conversa legada')");
$legado->execute(['empresa' => $empresaA]);
$idLegado = (int) $pdo->lastInsertId();
$esperar($idLegado, (int) $repoConversas->pendentes($empresaA)['conversas'][0]['id'], 'Inventário de conversas sem proprietário');
$esperar(0, count($repoConversas->pendentes($empresaB)['conversas']), 'Outra empresa não enxerga conversas pendentes');
$esperar(1, (int) $repoConversas->atribuir($empresaA, $atorA, $idLegado), 'Atribuir conversa legada');
$esperar(0, count($repoConversas->pendentes($empresaA)['conversas']), 'Conversa atribuída sai da lista de pendentes');
$conversa = $repoConversas->criar($empresaA, $atorA, 'Conversa de teste');
$esperar(404, $pedir('POST', '/api/ia/conversar', ['sessao_id' => $conversa, 'mensagem' => 'teste'], $tokenB)->status, 'Conversa de outra empresa');

$chave = bin2hex(random_bytes(32));
putenv('NE4X_CMS_WEBHOOK_KEYS=' . json_encode([$slugA => $chave, $slugB => bin2hex(random_bytes(32))], JSON_THROW_ON_ERROR));
$evento = ['origem' => 'teste', 'evento' => 'publicacao', 'dados' => ['id' => 1]];
$assinatura = hash_hmac('sha256', json_encode($evento, JSON_THROW_ON_ERROR), $chave);
$cabecalhosWebhook = ['X-Ne4x-Empresa' => $slugA, 'X-Assinatura-Webhook' => $assinatura];
$esperar(201, $pedir('POST', '/api/webhooks/cms', $evento, $cabecalhosWebhook)->status, 'Webhook assinado');
$esperar(200, $pedir('POST', '/api/webhooks/cms', $evento, $cabecalhosWebhook)->status, 'Entrega duplicada');
$cabecalhosWebhook['X-Ne4x-Empresa'] = $slugB;
$esperar(403, $pedir('POST', '/api/webhooks/cms', $evento, $cabecalhosWebhook)->status, 'Chave de outra empresa');
$eventosB = $pedir('GET', '/api/webhooks/cms', [], $tokenB);
$esperar(200, $eventosB->status, 'Consultar webhooks da própria empresa');
$esperar(0, count(json_decode($eventosB->conteudo, true)['eventos']), 'Sigilo dos webhooks');
$host = $slugA . '.example.invalid';
(new \Dados\RepositorioDominios())->cadastrar($empresaA, $host);
$esperar(200, $pedir('GET', '/api/admin/usuarios', [], $tokenA + ['Host' => $host])->status, 'Credencial da empresa no domínio registrado');
$esperar(200, $pedir('GET', '/api/admin/usuarios', [], $tokenB + ['Host' => 'compartilhado.example.invalid'])->status, 'Credencial aceita em endereço compartilhado');
$esperar(403, $pedir('GET', '/api/admin/usuarios', [], $tokenB + ['Host' => $host])->status, 'Credencial incompatível com domínio registrado');
$esperar(200, $pedir('POST', '/api/auth/login', ['email' => $email, 'senha' => $senha], ['Host' => $host])->status, 'Login com domínio registrado');
$esperar(204, $pedir('POST', '/api/auth/logout', [], $tokenA)->status, 'Revogação do JWT');
$esperar(403, $pedir('GET', '/api/admin/usuarios', [], $tokenA)->status, 'JWT revogado não é reutilizável');
$tokenA = $obterToken($slugA, $email);
$pat = $pedir('POST', '/api/auth/tokens', ['nome_token' => 'Leitura', 'escopos' => ['cms.artigos.visualizar']], $tokenA);
$esperar(201, $pat->status, 'Emissão de PAT com escopo explícito');
$cabecalhosPat = ['Authorization' => 'Bearer ' . json_decode($pat->conteudo, true)['token']];
$esperar(200, $pedir('GET', '/api/cms/artigos', [], $cabecalhosPat)->status, 'PAT ativo');
$esperar(403, $pedir('GET', '/api/admin/usuarios', [], $cabecalhosPat)->status, 'PAT restrito ao escopo');
$esperar(204, $pedir('POST', '/api/auth/logout', [], $cabecalhosPat)->status, 'Revogação do PAT');
$esperar(401, $pedir('GET', '/api/cms/artigos', [], $cabecalhosPat)->status, 'PAT revogado não é reutilizável');
$integracoes = new \Dados\RepositorioIntegracoes();
$credencialFila = $integracoes->criar($empresaA, 'filas.processar');
$cabecalhosFila = ['Authorization' => 'Bearer ' . $credencialFila['token']];
$esperar(401, $pedir('POST', '/api/filas/processar')->status, 'Fila exige credencial de serviço');
$esperar(200, $pedir('POST', '/api/filas/processar', [], $cabecalhosFila)->status, 'Gatilho de fila autorizado');
$integracoes->revogar($empresaA, $credencialFila['id']);
$esperar(401, $pedir('POST', '/api/filas/processar', [], $cabecalhosFila)->status, 'Credencial de fila revogada');
$credencialMcp = $integracoes->criar($empresaA, 'mcp.leitura');
$cabecalhosMcp = ['Authorization' => 'Bearer ' . $credencialMcp['token']];
$pedirRpc = static fn (string $metodo, array $parametros = []) => $pedir(
    'POST', '/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $metodo, 'params' => $parametros], $cabecalhosMcp
);
$lista = $pedirRpc('tools/list');
$esperar(200, $lista->status, 'Lista MCP autenticada');
$nomes = array_column(json_decode($lista->conteudo, true)['result']['tools'], 'name');
if (!in_array('erp_consultar_produto_sku', $nomes, true) || in_array('crm_gerar_cobranca_pix_assinatura', $nomes, true)) {
    throw new RuntimeException('Catálogo MCP diverge da política de leitura.');
}
$negado = $pedirRpc('tools/call', ['name' => 'crm_gerar_cobranca_pix_assinatura']);
$esperar(-32003, (int) json_decode($negado->conteudo, true)['error']['code'], 'MCP recusa operações fora da lista');
$credencialModelos = $integracoes->criar($empresaA, 'ia.modelos.visualizar');
$esperar(200, $pedir('GET', '/v1/models', [], ['Authorization' => 'Bearer ' . $credencialModelos['token']])->status, 'Catálogo de modelos autorizado');
$esperar(401, $pedir('GET', '/v1/models', [], $cabecalhosMcp)->status, 'Escopo MCP não inclui modelos');
putenv('NE4X_IA_PROVIDER_KEYS=' . json_encode([$slugA => ['google' => 'mock-ne4x-a', 'openrouter' => 'mock-ne4x-a']], JSON_THROW_ON_ERROR));
$provedoresA = $pedir('GET', '/api/ia/provedores/status', [], $tokenA);
$provedoresB = $pedir('GET', '/api/ia/provedores/status', [], $tokenB);
$esperar(200, $provedoresA->status, 'Status privado de provedores');
$esperar(200, $provedoresB->status, 'Status de provedores da outra empresa');
if (json_decode($provedoresA->conteudo, true)['provedores_principais']['google']['configurado'] ===
    json_decode($provedoresB->conteudo, true)['provedores_principais']['google']['configurado']) {
    throw new RuntimeException('Configuração do provedor não ficou isolada por empresa.');
}
$esperar(422, $pedir('POST', '/api/ia/provedores/sincronizar', ['chaves' => ['google' => 'mock-ignorar']], $tokenA)->status, 'Chaves apenas no ambiente');
$esperar(200, $pedir('POST', '/api/ia/provedores/sincronizar', [], $tokenA)->status, 'Sincronização do catálogo da empresa');
$credencialChat = $integracoes->criar($empresaA, 'ia.gateway.conversar');
$cabecalhosChat = ['Authorization' => 'Bearer ' . $credencialChat['token']];
$mensagens = ['messages' => [['role' => 'user', 'content' => 'Olá']]];
$esperar(422, $pedir('POST', '/v1/chat/completions', $mensagens + ['sessao_id' => $conversa], $cabecalhosChat)->status, 'Integração sem acesso a conversa privada');
$esperar(200, $pedir('POST', '/v1/chat/completions', $mensagens, $cabecalhosChat)->status, 'Gateway com credencial de serviço');
ob_start();
try {
    $streamPendente = $pedir('POST', '/v1/chat/completions', $mensagens + ['stream' => true], $cabecalhosChat);
    if (ob_get_contents() !== '' || !isset($streamPendente->cabecalhos['X-Request-Id'])
        || $streamPendente->cabecalhos['Content-Type'] !== 'text/event-stream; charset=utf-8') {
        throw new RuntimeException('A rota SSE escreveu antes de o kernel preparar os cabeçalhos.');
    }
} finally {
    ob_end_clean();
}
$uso = $pdo->prepare('SELECT tokens_reservados FROM ia_consumo_mensal WHERE id_tenant = :empresa');
$uso->execute(['empresa' => $empresaA]);
if ((int) $uso->fetchColumn() <= 0) {
    throw new RuntimeException('Consumo mensal não foi reservado.');
}
$consumo = new \Dados\RepositorioConsumoIa();
$reservaConciliavel = $consumo->reservar($empresaA, 100);
$esperar(0, (int) $consumo->conciliar($empresaB, $reservaConciliavel, 10), 'Outra empresa não pode conciliar a reserva');
$uso->execute(['empresa' => $empresaA]);
$saldoAntes = (int) $uso->fetchColumn();
$esperar(1, (int) $consumo->conciliar($empresaA, $reservaConciliavel, 35), 'Conciliação do consumo');
$esperar(0, (int) $consumo->conciliar($empresaA, $reservaConciliavel, 17), 'Conciliação idempotente');
$uso->execute(['empresa' => $empresaA]);
$esperar($saldoAntes - 65, (int) $uso->fetchColumn(), 'Cota reflete apenas o consumo confirmado');
$provedorLocal = getenv('NE4X_TESTE_PROVEDOR_LOCAL');
if (is_string($provedorLocal) && preg_match('~^http://127\.0\.0\.1:\d{4,5}$~D', $provedorLocal) === 1) {
    $config = require CAMINHO_NUCLEO . 'Configuracao/ia.php';
    $config['fornecedores']['openai']['chave_api'] = 'fixture-local';
    $config['fornecedores']['openai']['endpoint'] = $provedorLocal;
    $repoChat = new \Nucleo\Modulos\Ia\Repositorios\RepositorioChat();
    $gateway = new \Nucleo\Modulos\Ia\Servicos\ServicoGatewayIa($config, repositorioChat: $repoChat);
    \Nucleo\Modulos\Saas\ContextoTenant::definirAtivo(new \Nucleo\Modulos\Saas\ContextoTenant($empresaA, $slugA, $slugA, planoId: 2));
    try {
        foreach ([false, true] as $stream) {
            $uso->execute(['empresa' => $empresaA]);
            $antes = (int) $uso->fetchColumn();
            $resultado = $gateway->processarChat($mensagens['messages'], 'openai/gpt-4o', stream: $stream, limitarConsumo: true);
            if ($resultado instanceof Generator) {
                $emissor = new \Nucleo\Http\EmissorSse(modoCaptura: true);
                $emissor->transmitirGeneratorOpenAi($resultado, 'openai/gpt-4o');
                if (!str_contains($emissor->obterBufferCaptura(), 'Resposta local')) {
                    throw new RuntimeException('O emissor SSE não entregou o conteúdo do provedor local.');
                }
            }
            $uso->execute(['empresa' => $empresaA]);
            $esperar($antes + 81, (int) $uso->fetchColumn(), $stream ? 'Conciliação SSE' : 'Conciliação síncrona');
        }
        $fluxoPrivado = $gateway->processarChat($mensagens['messages'], 'openai/gpt-4o', sessaoId: $conversa, stream: true);
        $emissorPrivado = new \Nucleo\Http\EmissorSse(modoCaptura: true);
        $emissorPrivado->transmitirGeneratorOpenAi($fluxoPrivado, 'openai/gpt-4o');
        $esperar(2, count($repoChat->listarMensagens($conversa)), 'O evento terminal preserva o histórico privado');
    } finally {
        \Nucleo\Modulos\Saas\ContextoTenant::limpar();
    }
}
try {
    $consumo->reservar($empresaA, 5000000);
    throw new RuntimeException('A reserva ultrapassou o limite do plano.');
} catch (\Nucleo\Modulos\Saas\ExcecaoLimiteTenant) {
    // O total mensal continua limitado.
}
$formulario = $http->lidar(Requisicao::criarSimulada('GET', '/login', cabecalhos: ['Host' => $host]));
$esperar(200, $formulario->status, 'Formulário de login');
if (!str_contains($formulario->conteudo, $slugA)) {
    throw new RuntimeException('Código da empresa ausente no login web.');
}
$csrf = \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf();
$form = ['email' => $email, 'senha' => $senha, '_csrf' => $csrf];
require __DIR__ . '/apoio/segundo_fator_web.php';
$esperar(303, $sessao->status, 'Login por sessão');
$esperar(200, $pedir('GET', '/admin/acesso')->status, 'Administração web autenticada');
$esperar(403, $pedir('POST', '/logout')->status, 'Proteção CSRF de logout');
$csrf = \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf();
$esperar(303, $pedir('POST', '/logout', [], ['X-CSRF-Token' => $csrf])->status, 'Encerrar sessão web');
$esperar(302, $pedir('GET', '/painel')->status, 'Sessão web encerrada');
$correlacao = $eventosB->cabecalhos['X-Request-Id'] ?? '';
if (strlen($correlacao) !== 32) {
    throw new RuntimeException('Identificador de correlação ausente.');
}
require __DIR__ . '/apoio/renomear_papel.php';
require __DIR__ . '/apoio/auditoria_acesso.php';
require __DIR__ . '/apoio/estado_empresa.php';

echo "Administração, papéis, webhooks, domínios, conversas privadas, revogação, auditoria e estado de empresas validados em MySQL.\n";
