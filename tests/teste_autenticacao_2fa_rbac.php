<?php

declare(strict_types=1);

/**
 * Suíte de Testes 16: Autenticação Segura, JWT Nativo HS256, 2FA TOTP RFC 6238 e RBAC.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Dados\RepositorioSeguranca;
use Nucleo\Armazenamento\Cache\DriverArquivoCache;
use Nucleo\Armazenamento\Cache\GerenciadorCache;
use Nucleo\Http\Requisicao;
use Nucleo\Seguranca\ControleAcessoRbac;
use Nucleo\Seguranca\GeradorJwtNativo;
use Nucleo\Seguranca\LimitadorRequisicoes;
use Nucleo\Seguranca\ServicoAutenticador;
use Nucleo\Seguranca\Validador2FaTotp;

$inicioGeral = microtime(true);

echo "--- Iniciando Validação da Infraestrutura Core: Autenticação, 2FA & RBAC ---\n";

// 1. Validação do JWT Nativo HS256 (Sem dependências externas)
$jwt = new GeradorJwtNativo('chave_ultra_secreta_teste_ne4x_2026');
$payloadOriginal = [
    'sub' => 42,
    'tenant_id' => 1,
    'email' => 'admin@empresa.com',
    'papeis' => ['admin', 'gestor'],
];

$token = $jwt->emitir($payloadOriginal, ttlSegundos: 3600);
assert(is_string($token) && substr_count($token, '.') === 2, "Token JWT deve conter 3 partes separadas por ponto");

$payloadValidado = $jwt->validar($token);
assert($payloadValidado !== null, "Token legítimo deveria ser validado");
assert($payloadValidado['sub'] === 42, "Subject do token diverge");
assert($payloadValidado['email'] === 'admin@empresa.com', "Email do token diverge");

// Teste de adulteração de token (ataque de integridade)
$tokenAdulterado = $token . 'adulterado';
assert($jwt->validar($tokenAdulterado) === null, "Token adulterado deve ser rejeitado categoricamente");

// Teste de token expirado
$tokenExpirado = $jwt->emitir($payloadOriginal, ttlSegundos: -10);
assert($jwt->validar($tokenExpirado) === null, "Token com exp no passado deve ser rejeitado");

// 2. Validação Matemática de 2FA TOTP (RFC 6238 / RFC 4226)
$totp = new Validador2FaTotp();

// Vetor oficial de teste RFC 6238 (Segredo "12345678901234567890" = Base32 "GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ")
$segredoRfc = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
$codigoEmT59 = $totp->calcularCodigo($segredoRfc, 59);
assert($codigoEmT59 === '287082', "Vetor RFC 6238 em T=59 falhou. Esperado 287082, obtido: {$codigoEmT59}");

$codigoEmT1234567890 = $totp->calcularCodigo($segredoRfc, 1234567890);
assert($codigoEmT1234567890 === '005924', "Vetor RFC 6238 em T=1234567890 falhou. Esperado 005924, obtido: {$codigoEmT1234567890}");

$codigoEmT2000000000 = $totp->calcularCodigo($segredoRfc, 2000000000);
assert($codigoEmT2000000000 === '279037', "Vetor RFC 6238 em T=2000000000 falhou. Esperado 279037, obtido: {$codigoEmT2000000000}");

// Validação em tempo real
$novoSegredo = $totp->gerarSegredo();
assert(strlen($novoSegredo) >= 16, "Segredo gerado deve ter tamanho adequado");
$codigoAtual = $totp->calcularCodigo($novoSegredo);
assert($totp->validarCodigo($novoSegredo, $codigoAtual) === true, "Código atual deve ser aceito");
assert($totp->validarCodigo($novoSegredo, '999999') === false, "Código espúrio deve ser rejeitado");

$uriQrCode = $totp->gerarUriQrCode('Ne4x Corp', 'usuario@empresa.com', $novoSegredo);
assert(str_starts_with($uriQrCode, 'otpauth://totp/'), "URI para app autenticador deve seguir RFC");

// 3. Validação do Limitador de Taxa (Anti-Brute Force)
$diretorioCache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ne4x-login-teste-' . bin2hex(random_bytes(8));
$driverCache = new DriverArquivoCache($diretorioCache);
$limitador = new LimitadorRequisicoes(new GerenciadorCache($driverCache));
$identificadorTeste = 'usuario_teste_ip_127_0_0_1';
$limitador->limparTentativas($identificadorTeste);

for ($i = 1; $i <= 5; $i++) {
    $limitador->registrarTentativa($identificadorTeste, 60);
}
assert($limitador->atingiuLimite($identificadorTeste, 5, 60) === true, "Deveria acusar limite atingido");
$limitador->limparTentativas($identificadorTeste);
assert($limitador->atingiuLimite($identificadorTeste, 5, 60) === false, "Após limpeza não deve estar bloqueado");

// 4. Validação do Controle de Acesso RBAC
$rbac = new ControleAcessoRbac();
$rbac->definirPapeis(10, ['gerente', 'operador']);
$rbac->definirPermissoes(10, ['relatorios.visualizar', 'pedidos.aprovar']);

assert($rbac->temPapel(10, 'gerente') === true, "Usuário 10 deve ser gerente");
assert($rbac->temPapel(10, 'administrador') === false, "Usuário 10 não deve ser administrador");
assert($rbac->pode(10, 'relatorios.visualizar') === true, "Usuário 10 deve poder visualizar relatórios");
assert($rbac->pode(10, 'usuarios.excluir') === false, "Usuário 10 não deve poder excluir usuários");

// Permissão Wildcard (Superadministrador)
$rbac->definirPermissoes(1, ['*']);
assert($rbac->pode(1, 'qualquer.coisa.do.sistema') === true, "Wildcard '*' deve conceder permissão total");

// 5. Validação do Orquestrador de Autenticação (Serviço Integrado)
$repoMock = new class extends RepositorioSeguranca {
    public function __construct() {}
    public function buscarUsuarioPorEmail(string $email, int $idTenant = 1): ?array {
        if ($email === 'teste@empresa.com') {
            return [
                'id' => 100,
                'id_tenant' => $idTenant,
                'nome' => 'Usuário Teste',
                'email' => $email,
                'hash_senha' => password_hash('SenhaSegura123!', PASSWORD_BCRYPT),
                'segredo_2fa' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
                'habilitado_2fa' => 1,
                'status' => 'ativo',
            ];
        }
        return null;
    }
    public function buscarPermissoesUsuario(int $idUsuario, int $idTenant = 1): array {
        return ['erp.produtos.ler', 'erp.produtos.editar'];
    }
    public function buscarPapeisUsuario(int $idUsuario, int $idTenant = 1): array {
        return ['editor'];
    }
    public function buscarTokenAcesso(string $hashToken): ?array {
        if ($hashToken === hash('sha256', 'ne4x_pat_token_valido_teste')) {
            return [
                'id_usuario' => 100,
                'id_tenant' => 1,
                'nome_token' => 'Token Teste',
                'expiracao' => date('Y-m-d H:i:s', time() + 3600),
            ];
        }
        return null;
    }
};

$autenticador = new ServicoAutenticador(
    repositorio: $repoMock,
    jwt: $jwt,
    totp: $totp,
    limitador: $limitador,
    rbac: $rbac
);

// Tentativa de login sem 2FA quando exigido
$resultadoSem2Fa = $autenticador->autenticar('teste@empresa.com', 'SenhaSegura123!', null, 1);
assert($resultadoSem2Fa['sucesso'] === false && !empty($resultadoSem2Fa['requer_2fa']), "Deveria exigir código 2FA");

// Tentativa com código 2FA válido
$codigoValido = $totp->calcularCodigo('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ');
$resultadoCom2Fa = $autenticador->autenticar('teste@empresa.com', 'SenhaSegura123!', $codigoValido, 1, false);
assert($resultadoCom2Fa['sucesso'] === true, "Autenticação com 2FA válido deve passar");
assert(!empty($resultadoCom2Fa['token_jwt']), "JWT deve ser emitido no login bem-sucedido");

// Resolução de requisição via Bearer JWT
$reqComJwt = Requisicao::criarSimulada('GET', '/api/auth/perfil', [], [], [
    'Authorization' => 'Bearer ' . $resultadoCom2Fa['token_jwt'],
]);
$usuarioResolvidoJwt = $autenticador->resolverUsuarioRequisicao($reqComJwt);
assert($usuarioResolvidoJwt !== null && $usuarioResolvidoJwt['id'] === 100, "Usuário deve ser resolvido via JWT");

// Resolução de requisição via Bearer Personal Access Token (PAT)
$reqComPat = Requisicao::criarSimulada('GET', '/api/auth/perfil', [], [], [
    'Authorization' => 'Bearer ne4x_pat_token_valido_teste',
]);
$usuarioResolvidoPat = $autenticador->resolverUsuarioRequisicao($reqComPat);
assert($usuarioResolvidoPat !== null && $usuarioResolvidoPat['id'] === 100, "Usuário deve ser resolvido via PAT");

$driverCache->limpar();
rmdir($diretorioCache);
$tempoTotalMs = (microtime(true) - $inicioGeral) * 1000;
$memoriaRamMb = memory_get_usage(true) / 1024 / 1024;
assert($memoriaRamMb < 4.0, "Consumo de memória excedeu teto de 4 MB");

echo sprintf(
    "[SUCESSO] Autenticação Híbrida, JWT HS256, 2FA TOTP RFC 6238 e RBAC validados com louvor! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaRamMb,
    $tempoTotalMs
);

