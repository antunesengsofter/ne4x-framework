<?php

declare(strict_types=1);

use Backend\Middlewares\AutorizarRota;
use Dados\RepositorioSeguranca;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Roteador;
use Nucleo\Modulos\Saas\Repositorios\RepositorioTenants;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    return;
}

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

$opcoes = [];
foreach (array_slice($argv, 2) as $argumento) {
    if (preg_match('/^--(empresa|usuario)=(.+)$/D', $argumento, $partes) !== 1 || isset($opcoes[$partes[1]])) {
        fwrite(STDERR, "Uso: acesso:simular --empresa=CODIGO --usuario=ID\n");
        exit(2);
    }
    $opcoes[$partes[1]] = $partes[2];
}
$usuario = filter_var($opcoes['usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$tenant = (new RepositorioTenants())->buscarPorSlug($opcoes['empresa'] ?? '');
if (!$usuario || !$tenant?->estaAtivo()) {
    fwrite(STDERR, "Informe uma empresa ativa e o ID do usuário.\n");
    exit(2);
}
$acesso = (new RepositorioSeguranca())->carregarAcesso($usuario, $tenant->id);
if ($acesso === null) {
    fwrite(STDERR, "Usuário ativo não localizado nessa empresa.\n");
    exit(1);
}

$roteador = new Roteador();
(require CAMINHO_NUCLEO . 'Configuracao/rotas.php')($roteador);
$autorizador = new AutorizarRota();
$identidade = ['id' => $usuario, 'id_tenant' => $tenant->id];
$rotas = [];
foreach ($roteador->obterTodasRotas() as $rota) {
    $politica = $rota['politica'];
    $resultado = match (true) {
        $politica === null || $politica === 'bloqueado' => 'negado',
        $politica === 'publico' || $politica === 'cms_publico' => 'público',
        $politica === 'desenvolvimento' => 'restrito ao ambiente',
        $politica === 'webhook_cms' || str_starts_with($politica, 'integracao.') => 'credencial de serviço',
        in_array($politica, ['crm.assinaturas.salvar', 'cms.artigos.salvar', 'sistema.usuarios.editar'], true)
            => 'depende dos dados enviados',
        default => $autorizador->permite(
            $politica, $acesso, $identidade, Requisicao::criarSimulada($rota['metodo'], $rota['caminho'])
        ) ? 'permitido' : 'negado',
    };
    unset($rota['controlador'], $rota['tipo']);
    $rotas[] = $rota + ['resultado' => $resultado];
}

echo json_encode(['empresa' => $tenant->slug, 'usuario' => $usuario, 'rotas' => $rotas], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
    PHP_EOL;
