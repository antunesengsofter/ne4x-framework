<?php

declare(strict_types=1);

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;

$fase = $argv[1] ?? '';
if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing'
    || !str_starts_with((string) getenv('DB_DATABASE'), 'ne4x_saas_verificacao_legado_')
    || !in_array($fase, ['preflight', 'dados', 'integridade', 'antes', 'depois'], true)) {
    fwrite(STDERR, "Use APP_ENV=testing, banco descartável ne4x_saas_verificacao_legado_* e fase preflight, dados, integridade, antes ou depois.\n");
    exit(2);
}

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

$pdo = ConexaoBanco::obterInstancia()->obterPdo();
$garantir = static function (bool $condicao, string $mensagem): void {
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
};
$arquivos = glob(dirname(__DIR__) . '/database/*.sql');
$executarMigrador = static function (string $comando): array {
    $processo = proc_open([PHP_BINARY, dirname(__DIR__) . '/bin/migrador.php', $comando], [
        1 => ['pipe', 'w'], 2 => ['redirect', 1],
    ], $pipes);
    if (!is_resource($processo)) {
        throw new RuntimeException('Não foi possível iniciar o migrador.');
    }
    $saida = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($processo), $saida];
};
if ($fase === 'preflight') {
    $contarTabelas = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()';
    $garantir((int) $pdo->query($contarTabelas)->fetchColumn() === 0, 'O preflight exige um banco vazio.');
    [$codigo, $saida] = $executarMigrador('status');
    $garantir($codigo === 0 && substr_count($saida, '[PENDENTE]') === count($arquivos), 'Status deve listar todas as migrações pendentes.');
    $garantir((int) $pdo->query($contarTabelas)->fetchColumn() === 0, 'Status não deve criar tabelas.');

    $trava = "SHA2(CONCAT('ne4x:migrador:', IF(@@lower_case_table_names = 0, DATABASE(), LOWER(DATABASE()))), 256)";
    $garantir((int) $pdo->query("SELECT GET_LOCK($trava, 0)")->fetchColumn() === 1, 'A sessão de teste precisa obter a trava.');
    try {
        [$codigo, $saida] = $executarMigrador('migrar');
        $garantir($codigo === 1 && str_contains($saida, 'trava de migração'), 'O migrador concorrente deve recusar a execução.');
        $garantir((int) $pdo->query($contarTabelas)->fetchColumn() === 0, 'A execução recusada não deve criar tabelas.');
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($trava)");
    }
    echo "Status e trava de migração verificados no banco vazio.\n";
    exit(0);
}

$versoes = $pdo->query('SELECT versao FROM sis_migracoes ORDER BY versao')->fetchAll(PDO::FETCH_COLUMN);
if ($fase === 'integridade') {
    $garantir(count($versoes) === 5 && str_starts_with(end($versoes), '005_'), 'O ensaio exige o esquema legado 005.');
    $vinculosEsperados = $pdo->query('SELECT CONCAT_WS(\':\', id, id_tenant, id_cliente) FROM com_assinaturas WHERE id IN (2, 3) ORDER BY id')
        ->fetchAll(PDO::FETCH_COLUMN);
    $garantir($vinculosEsperados === ['2:1:2', '3:2:3'], 'As duas assinaturas devem conservar os vínculos da carga inicial.');
    $pdo->exec('UPDATE com_assinaturas SET id_cliente = CASE id WHEN 2 THEN 3 ELSE 90001 END WHERE id IN (2, 3)');
    try {
        [$codigo, $saida] = $executarMigrador('migrar');
        $garantir($codigo === 1 && str_contains($saida, '017_integridade_relacoes_dominio.sql: Vínculos incompatíveis')
            && str_contains($saida, '"assinaturas_clientes":2'), 'A migração 017 deve apontar os dois vínculos incompatíveis.');
        $versao = $pdo->query('SELECT MAX(versao) FROM sis_migracoes')->fetchColumn();
        $garantir(str_starts_with($versao, '016_'), 'O histórico deve parar na migração 016.');
        $indice = $pdo->query("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE()
            AND table_name='crm_contatos' AND index_name='uk_contato_empresa'")->fetchColumn();
        $garantir((int) $indice === 0, 'A migração deve interromper antes do primeiro DDL da versão 017.');
    } finally {
        $pdo->exec('UPDATE com_assinaturas SET id_cliente = id WHERE id IN (2, 3)');
    }
    echo "A migração 017 recusou um vínculo entre empresas e um vínculo sem cliente antes do DDL.\n";
    exit(0);
}

$senhaA = 'Senha-da-fixture-legada-A';
$senhaB = 'Senha-da-fixture-legada-B';
$email = 'legado-ensaio@example.invalid';
$outroEmail = 'outra-conta-legada@example.invalid';

if ($fase === 'dados') {
    $garantir(count($versoes) === 5 && str_starts_with(end($versoes), '005_'), 'O ensaio exige o esquema legado 005.');
    $pdo->exec('UPDATE saas_tenants SET plano_id = 2 WHERE id IN (1, 2)');
    $conta = $pdo->prepare('INSERT INTO usuarios (id, id_tenant, nome, email, hash_senha) VALUES (?, ?, ?, ?, ?)');
    $conta->execute([901, 1, 'Conta A', $email, password_hash($senhaA, PASSWORD_DEFAULT)]);
    $conta->execute([902, 2, 'Conta B', $email, password_hash($senhaB, PASSWORD_DEFAULT)]);
    $conta->execute([903, 1, 'Outra conta A', $outroEmail, password_hash($senhaA, PASSWORD_DEFAULT)]);
    $pdo->exec("INSERT INTO papeis (id, id_tenant, nome_papel) VALUES (901, 1, 'papel_legado'), (902, 2, 'papel_legado')");
    $pdo->exec("INSERT INTO permissoes (id, nome_permissao, modulo)
        VALUES (901, 'ia.conversas.visualizar', 'ia'), (902, 'legado.acao', 'sistema')");
    $pdo->exec('INSERT INTO papeis_permissoes (id_papel, id_permissao) VALUES (901, 901), (902, 901), (901, 902)');
    $pdo->exec('INSERT INTO usuarios_papeis (id_usuario, id_papel) VALUES (901, 901), (902, 902), (903, 901)');
    $pdo->exec("INSERT INTO ia_sessoes_chat (id, id_tenant, titulo) VALUES (901, 1, 'Conversa A'), (902, 2, 'Conversa B')");
    $pdo->exec("INSERT INTO ia_mensagens_chat (id, id_tenant, sessao_id, papel, conteudo)
        VALUES (901, 1, 901, 'user', 'Histórico A'), (902, 2, 902, 'user', 'Histórico B')");
    exit(0);
}

$esperadas = array_map(static fn (string $arquivo): string => pathinfo($arquivo, PATHINFO_FILENAME), $arquivos);
$garantir($versoes === $esperadas, 'O histórico deve conter todas as migrações atuais.');
$vinculos = $pdo->query("SELECT CONCAT_WS(':', id_tenant, id_usuario, id_papel) FROM usuarios_papeis ORDER BY id_usuario")
    ->fetchAll(PDO::FETCH_COLUMN);
$garantir($vinculos === ['1:901:901', '2:902:902', '1:903:901'], 'Os vínculos precisam manter a empresa e o papel.');
$concessoes = $pdo->query("SELECT CONCAT_WS(':', pp.id_papel, p.nome_permissao) FROM papeis_permissoes pp
    JOIN permissoes p ON p.id = pp.id_permissao ORDER BY pp.id_papel, p.nome_permissao")->fetchAll(PDO::FETCH_COLUMN);
$garantir($concessoes === ['901:ia.conversas.visualizar', '901:legado.acao', '902:ia.conversas.visualizar'],
    'As concessões legadas precisam ser preservadas.');
$historico = $pdo->query("SELECT CONCAT_WS(':', id_tenant, sessao_id, conteudo) FROM ia_mensagens_chat ORDER BY id")
    ->fetchAll(PDO::FETCH_COLUMN);
$garantir($historico === ['1:901:Histórico A', '2:902:Histórico B'], 'O histórico de ambas as empresas precisa ser preservado.');

$http = new NucleoHttp();
$pedir = static function (string $metodo, string $rota, array $dados = [], array $cabecalhos = []) use ($http): array {
    $resposta = $http->lidar(Requisicao::criarSimulada(
        $metodo, $rota, cabecalhos: $cabecalhos, corpoBruto: json_encode($dados, JSON_THROW_ON_ERROR)
    ));
    return [$resposta->status, json_decode($resposta->conteudo, true, flags: JSON_THROW_ON_ERROR)];
};

foreach ([['acme', $email, $senhaA, 901], ['globex', $email, $senhaB, 902], ['acme', $outroEmail, $senhaA, 903]]
    as [$empresa, $login, $senha, $usuario]) {
    [$status, $resposta] = $pedir('POST', '/api/auth/login', ['empresa' => $empresa, 'email' => $login, 'senha' => $senha]);
    $garantir($status === 200 && isset($resposta['token_jwt']), 'A conta legada deve autenticar.');
    [$status, $resposta] = $pedir('GET', '/api/ia/sessoes', cabecalhos: ['Authorization' => 'Bearer ' . $resposta['token_jwt']]);
    $visiveis = array_map('intval', array_column($resposta['sessoes'] ?? [], 'id'));
    $esperado = $fase === 'depois' && $usuario === 901 ? [901] : [];
    $garantir($status === 200 && $visiveis === $esperado, 'A visibilidade deve seguir o proprietário da conversa.');
}

echo "Contas, permissões e conversas legadas verificadas na fase {$fase}.\n";
