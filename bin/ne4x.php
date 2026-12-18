<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    return;
}

$comando = $argv[1] ?? '';
if ($comando === 'acesso:simular') {
    require __DIR__ . '/simular_acesso.php';
    exit(0);
}
if ($comando === 'desempenho:medir') {
    require __DIR__ . '/medir_desempenho.php';
}
if ($comando === 'integridade:verificar') {
    require dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    $pdo = \Nucleo\Banco\ConexaoBanco::obterInstancia()->obterPdo();
    $diagnostico = new \Dados\DiagnosticoIntegridadeSaas();
    $problemas = $diagnostico->verificar($pdo);
    if (in_array('--dominio', $argv, true)) {
        $problemas += $diagnostico->verificarDominio($pdo);
    }
    echo json_encode($problemas, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
    exit(array_sum($problemas) === 0 ? 0 : 1);
}

if ($comando === 'ambiente:verificar') {
    $ausentes = array_values(array_filter(['pdo_mysql', 'mbstring', 'curl'], static fn (string $ext): bool => !extension_loaded($ext)));
    echo json_encode(['php' => PHP_VERSION, 'extensoes_ausentes' => $ausentes], JSON_THROW_ON_ERROR), PHP_EOL;
    exit(PHP_VERSION_ID >= 80200 && $ausentes === [] ? 0 : 1);
}

if (in_array($comando, ['empresa:suspender', 'empresa:reativar'], true)) {
    $codigo = $argv[2] ?? '';
    if (count($argv) !== 3 || !preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/D', $codigo)) {
        fwrite(STDERR, "Uso: empresa:suspender|empresa:reativar CODIGO_EMPRESA\n");
        exit(2);
    }
    require dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    try {
        $estado = (new \Regras\ServicoEstadoEmpresa())->alterar($codigo, $comando === 'empresa:suspender');
        echo json_encode($estado, JSON_THROW_ON_ERROR), PHP_EOL;
        exit(0);
    } catch (\DomainException $erro) {
        fwrite(STDERR, $erro->getMessage() . PHP_EOL);
        exit(1);
    } catch (\PDOException | \Nucleo\Comum\ExcecaoBanco $erro) {
        \Backend\RegistradorHistoricoSistema::registrarExcecao('CLI', $erro);
        fwrite(STDERR, "A transição e a auditoria não puderam ser gravadas.\n");
        exit(1);
    }
}

if (in_array($comando, ['empresa:listar', 'empresa:criar'], true)) {
    require dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    $empresas = new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants();
    try {
        if ($comando === 'empresa:listar') {
            echo json_encode($empresas->buscarTodos([], 100), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
            exit(0);
        }
        [, , $slug, $nome, $documento, $email, $plano] = array_pad($argv, 7, '');
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/D', $slug) || trim($nome) === '' || mb_strlen($nome) > 180
            || trim($documento) === '' || mb_strlen($documento) > 32 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150 || !ctype_digit($plano) || (int) $plano < 1) {
            fwrite(STDERR, "Uso: empresa:criar CODIGO NOME DOCUMENTO EMAIL ID_PLANO\n");
            exit(2);
        }
        $id = $empresas->criarEmpresa($slug, trim($nome), trim($documento), $email, (int) $plano);
        echo json_encode(['id' => $id], JSON_THROW_ON_ERROR), PHP_EOL;
        exit(0);
    } catch (\DomainException | \PDOException $erro) {
        fwrite(STDERR, "A empresa não foi cadastrada. Verifique o plano e a unicidade do código.\n");
        exit(1);
    }
}

if (in_array($comando, ['empresa:dominio', 'conversas:atribuir', 'conversas:pendentes', 'integracao:criar', 'integracao:revogar', 'acesso:auditar', 'empresa:papeis-iniciais'], true)) {
    require dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    $empresa = (new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants())->buscarPorSlug($argv[2] ?? '');
    $consultaOperacional = in_array($comando, ['acesso:auditar', 'integracao:revogar'], true);
    if ($empresa === null || (!$consultaOperacional && !$empresa->estaAtivo())) {
        fwrite(STDERR, $consultaOperacional ? "Informe o código de uma empresa.\n" : "Informe o código de uma empresa ativa.\n");
        exit(2);
    }
    try {
        if ($comando === 'empresa:papeis-iniciais') {
            $novos = (new \Dados\RepositorioAdministracao())->criarPapeisIniciais($empresa->id);
            echo json_encode(['papeis_criados' => $novos], JSON_THROW_ON_ERROR), PHP_EOL;
            exit(0);
        }
        if ($comando === 'conversas:pendentes') {
            $cursor = filter_var($argv[3] ?? '0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($cursor === false) {
                fwrite(STDERR, "Uso: conversas:pendentes CODIGO_EMPRESA [CURSOR]\n");
                exit(2);
            }
            $dados = (new \Dados\RepositorioConversasPrivadas())->pendentes($empresa->id, $cursor);
            echo json_encode($dados, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
            exit(0);
        }
        if ($comando === 'acesso:auditar') {
            $eventos = (new \Dados\RepositorioAuditoriaAcesso())->listar($empresa->id);
            echo json_encode($eventos, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
            exit(0);
        }
        if ($comando === 'integracao:criar') {
            $escopo = $argv[3] ?? '';
            if (!in_array($escopo, ['filas.processar', 'ia.modelos.visualizar', 'ia.gateway.conversar', 'mcp.leitura'], true)) {
                fwrite(STDERR, "Escopos disponíveis: filas.processar, ia.modelos.visualizar, ia.gateway.conversar e mcp.leitura.\n");
                exit(2);
            }
            $emitida = (new \Dados\RepositorioIntegracoes())->criar($empresa->id, $escopo);
            echo json_encode($emitida, JSON_THROW_ON_ERROR), PHP_EOL;
            exit(0);
        }
        if ($comando === 'integracao:revogar') {
            exit((new \Dados\RepositorioIntegracoes())->revogar($empresa->id, (int) ($argv[3] ?? 0)) ? 0 : 1);
        }
        if ($comando === 'empresa:dominio') {
            $host = \Dados\RepositorioDominios::normalizar($argv[3] ?? null);
            if ($host === null) {
                exit(2);
            }
            (new \Dados\RepositorioDominios())->cadastrar($empresa->id, $host);
        } elseif (!(new \Dados\RepositorioConversasPrivadas())->atribuir(
            $empresa->id, (int) ($argv[4] ?? 0), (int) ($argv[3] ?? 0)
        )) {
            fwrite(STDERR, "Usuário ou conversa fora da empresa.\n");
            exit(1);
        }
    } catch (\PDOException $erro) {
        \Backend\RegistradorHistoricoSistema::registrarExcecao('CLI', $erro);
        fwrite(STDERR, "Operação não executada. Verifique os vínculos existentes.\n");
        exit(1);
    }
    echo json_encode(['sucesso' => true]), PHP_EOL;
    exit(0);
}

if ($comando === 'empresa:administrador-inicial') {
    require dirname(__DIR__) . '/nucleo_framework/inicializador.php';
    $empresa = (new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants())->buscarPorSlug($argv[2] ?? '');
    $nome = trim($argv[3] ?? '');
    $email = trim($argv[4] ?? '');
    if ($empresa === null || $nome === '' || mb_strlen($nome) > 150 || strlen($email) > 191
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || stream_isatty(STDIN)) {
        fwrite(STDERR, "Informe código da empresa, nome e e-mail. Forneça a senha por STDIN de uma fonte segura.\n");
        exit(2);
    }
    $senha = rtrim(fgets(STDIN, 256) ?: '', "\r\n");
    if (strlen($senha) < 12 || strlen($senha) > 72 || str_contains($senha, "\0")) {
        fwrite(STDERR, "A senha deve ter entre 12 e 72 bytes.\n");
        exit(2);
    }
    try {
        $id = (new \Dados\RepositorioAdministracao())->primeiroAdministrador(
            $empresa->id, $nome, $email, password_hash($senha, PASSWORD_DEFAULT)
        );
        echo json_encode(['id' => $id], JSON_THROW_ON_ERROR), PHP_EOL;
        exit(0);
    } catch (\DomainException $erro) {
        fwrite(STDERR, $erro->getMessage() . PHP_EOL);
        exit(1);
    }
}

if (!in_array($comando, ['rotas:listar', 'rotas:auditar'], true)) {
    fwrite(STDERR, "Uso: php bin/ne4x.php ambiente:verificar|rotas:listar|rotas:auditar|empresa:administrador-inicial|empresa:suspender|empresa:reativar\n");
    exit(2);
}

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

$roteador = new Roteador();
(require CAMINHO_NUCLEO . 'Configuracao/rotas.php')($roteador);
$rotas = $roteador->obterTodasRotas();
$semPolitica = array_values(array_filter($rotas, static fn (array $rota): bool => $rota['politica'] === null));
echo json_encode($comando === 'rotas:listar' ? $rotas : [
    'total' => count($rotas),
    'sem_politica' => $semPolitica,
    'indisponiveis' => count(array_filter($rotas, static fn (array $rota): bool => $rota['politica'] === 'bloqueado')),
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
exit($semPolitica === [] ? 0 : 1);
