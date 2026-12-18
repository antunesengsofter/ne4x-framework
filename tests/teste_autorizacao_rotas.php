<?php

declare(strict_types=1);

use Backend\Middlewares\AutorizarRota;
use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Roteador;
use Nucleo\Modulos\Saas\ContextoTenant;

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

$verificar = static function (bool $resultado, string $descricao): void {
    if (!$resultado) {
        throw new RuntimeException($descricao);
    }
};

$consultas = 0;
$chamadas = 0;
$identidade = null;
$acesso = [
    'slug' => 'acme', 'razao_social' => 'ACME', 'plano_id' => 1,
    'modulos' => ['crm'], 'permissoes' => [],
];
$middleware = new AutorizarRota(
    static function () use (&$identidade): ?array { return $identidade; },
    static function () use (&$consultas, &$acesso): ?array {
        $consultas++;
        return $acesso;
    },
);
$rotas = new Roteador();
$rotas->obter('/api/teste/{id}', static function (Requisicao $req, array $parametros) use (&$chamadas): array {
    $chamadas++;
    return ['empresa' => ContextoTenant::obterAtivo()->id, 'id' => $parametros['id']];
}, 'crm.contatos.visualizar');
$rotas->obter('/api/rota-sem-politica', static fn (): array => ['valor' => 'privado']);
$rotas->postar('/api/teste/csrf', static fn (): array => [], 'crm.contatos.visualizar');
$http = new NucleoHttp($rotas, $middleware);
$pedir = static fn (string $metodo, string $path) => $http->lidar(Requisicao::criarSimulada($metodo, $path));

$verificar($pedir('GET', '/v1/health')->status === 200 && $consultas === 0, 'Rota p?blica consultou autoriza??o.');
$verificar($pedir('GET', '/api/teste/1')->status === 401 && $chamadas === 0, 'Rota privada aceita visitante.');
$verificar($pedir('GET', '/api/rota-sem-politica')->status === 403, 'Rota sem classifica??o foi despachada.');
$verificar($pedir('POST', '/api/teste/1')->status === 405, 'M?todo incompat?vel deveria retornar 405.');
$identidade = ['id' => 10, 'id_tenant' => 6, 'tipo_auth' => 'jwt'];
$verificar($pedir('GET', '/api/teste/1')->status === 403 && $chamadas === 0, 'Permiss?o ausente aceita.');
$acesso['permissoes'] = ['crm.contatos.visualizar'];
$resposta = $pedir('GET', '/api/teste/12');
$verificar($resposta->status === 200 && json_decode($resposta->conteudo, true) === ['empresa' => 6, 'id' => '12'], 'Contexto da rota diverge.');
$verificar(!ContextoTenant::temTenantAtivo(), 'Empresa permaneceu ap?s a requisi??o.');
$identidade['id_tenant'] = 9;
$verificar(json_decode($pedir('GET', '/api/teste/12')->conteudo, true)['empresa'] === 9, 'Contexto indevidamente reutilizado.');
$identidade['tipo_auth'] = 'pat';
$verificar($pedir('GET', '/api/teste/1')->status === 403, 'PAT sem escopo aceito.');
$identidade['escopos'] = ['crm.contatos.visualizar'];
$verificar($pedir('GET', '/api/teste/1')->status === 200, 'PAT com escopo e permiss?o recusado.');
unset($identidade['tipo_auth']);
$verificar($pedir('POST', '/api/teste/csrf')->status === 403, 'Sess?o sem CSRF aceitou escrita.');
$acesso['modulos'] = [];
$verificar($pedir('GET', '/api/teste/1')->status === 403, 'Plano sem m?dulo aceito.');
$acesso = null;
$verificar($pedir('GET', '/api/teste/1')->status === 403, 'Identidade inativa aceita.');
echo "Controle HTTP de acesso passou.\n";
