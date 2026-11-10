<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;

$nucleo = new NucleoHttp();

echo "======================================================================\n";
echo "🌐 PROVA DE VIDA DETERMINÍSTICA: NUCLEO HTTP DISPATCH REAL\n";
echo "======================================================================\n";

// 1. Despacho da tela /crm/assinaturas com header x-tenant-id
$reqTela = Requisicao::criarSimulada(
    metodo: 'GET',
    caminho: '/crm/assinaturas',
    parametros: ['lang' => 'pt-BR'],
    dadosPost: [],
    cabecalhos: ['x-tenant-id' => '1', 'host' => 'localhost']
);
$resTela = $nucleo->lidar($reqTela);
printf("1. GET /crm/assinaturas        -> HTTP %d (HTML %d bytes)\n", $resTela->status, strlen($resTela->conteudo));
assert($resTela->status === 200, 'GET /crm/assinaturas deve retornar 200');

// 2. Despacho da API GET /api/crm/assinaturas
$reqApiListar = Requisicao::criarSimulada(
    metodo: 'GET',
    caminho: '/api/crm/assinaturas',
    parametros: [],
    dadosPost: [],
    cabecalhos: ['x-tenant-id' => '1']
);
$resApiListar = $nucleo->lidar($reqApiListar);
printf("2. GET /api/crm/assinaturas    -> HTTP %d (%s)\n", $resApiListar->status, substr($resApiListar->conteudo, 0, 75) . '...');
assert($resApiListar->status === 200, 'GET /api/crm/assinaturas deve retornar 200');

// 3. Despacho da API POST /api/crm/assinaturas (Criação de nova assinatura)
$novoPlano = 'Plano Kernel Test ' . time();
$reqApiSalvar = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/crm/assinaturas',
    parametros: [],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json', 'x-tenant-id' => '1'],
    corpoBruto: json_encode([
        'id_cliente' => 1,
        'titulo_plano' => $novoPlano,
        'valor_mensal' => 380.00,
        'dia_vencimento' => 12,
        'situacao' => 'ativa',
        'chave_pix' => 'financeiro@acme.com',
    ]) ?: ''
);
$resApiSalvar = $nucleo->lidar($reqApiSalvar);
printf("3. POST /api/crm/assinaturas   -> HTTP %d (%s)\n", $resApiSalvar->status, $resApiSalvar->conteudo);
assert($resApiSalvar->status === 201, 'POST /api/crm/assinaturas deve retornar 201');
$jsonSalvo = json_decode($resApiSalvar->conteudo, true);
$idCriado = (int)($jsonSalvo['id'] ?? 0);
assert($idCriado > 0, 'ID criado deve ser maior que zero');

// 4. Despacho da API POST /api/crm/assinaturas/{id}/pix (Geração de fatura PIX)
$reqApiPix = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: "/api/crm/assinaturas/{$idCriado}/pix",
    parametros: [],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json', 'x-tenant-id' => '1'],
    corpoBruto: json_encode(['chave_pix' => 'financeiro@acme.com']) ?: ''
);
$resApiPix = $nucleo->lidar($reqApiPix);
printf("4. POST /api/crm/.../pix       -> HTTP %d (%s)\n", $resApiPix->status, substr($resApiPix->conteudo, 0, 85) . '...');
assert($resApiPix->status === 200, 'POST /api/crm/.../pix deve retornar 200');

// 5. Despacho da API POST /api/crm/assinaturas/{id}/excluir (Soft Delete)
$reqApiExcluir = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: "/api/crm/assinaturas/{$idCriado}/excluir",
    parametros: [],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json', 'x-tenant-id' => '1'],
    corpoBruto: json_encode(['id' => $idCriado]) ?: ''
);
$resApiExcluir = $nucleo->lidar($reqApiExcluir);
printf("5. POST /api/crm/.../excluir   -> HTTP %d (%s)\n", $resApiExcluir->status, $resApiExcluir->conteudo);
assert($resApiExcluir->status === 200, 'POST /api/crm/.../excluir deve retornar 200');

echo "======================================================================\n";
echo "✅ FLUXO HTTP DE PONTA A PONTA VALIDADO NO NUCLEO COM 100% DE SUCESSO!\n";
echo "======================================================================\n";

