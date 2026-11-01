<?php

declare(strict_types=1);

/**
 * Teste Automatizado do Módulo de Integração CMS e Webhooks HMAC SHA-256.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Integracao\ClienteCmsHttp;
use Nucleo\Integracao\ReceptorGancho;
use Nucleo\Http\Requisicao;
use Nucleo\Comum\ExcecaoSeguranca;

$inicio = microtime(true);

// 1. Teste do Cliente HTTP cURL Nativo com Timeouts
$clienteHttp = new ClienteCmsHttp([
    'timeout_conexao_s' => 1,
    'timeout_total_s' => 2,
]);

// Teste de fallback gracioso contra IP inalcançável (não deve gerar fatal error)
$resultadoInalcancavel = $clienteHttp->requisitar('GET', 'http://192.0.2.1/endpoint_ficticio');
assert($resultadoInalcancavel->sucesso === false, 'Requisição para IP inalcançável deve falhar graciosamente');
assert($resultadoInalcancavel->status === 0, 'Status de rede deve ser 0');
assert(str_contains($resultadoInalcancavel->erro ?? '', 'Falha de conectividade'), 'Mensagem de erro deve ser estruturada');

// 2. Teste do Receptor de Webhooks com HMAC SHA-256
$chaveSecreta = 'chave_teste_corporativa_hmac_2026';
$receptor = new ReceptorGancho($chaveSecreta, 'x-assinatura-webhook');

$corpoJson = json_encode([
    'origem' => 'WordPress Portal',
    'evento' => 'usuario_cadastrado',
    'dados' => ['id' => 88, 'email' => 'admin@empresa.com.br'],
], JSON_UNESCAPED_UNICODE);

$assinaturaValida = $receptor->gerarAssinatura($corpoJson);

// Teste com Assinatura Válida
$reqValida = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/webhooks/cms',
    parametros: [],
    dadosPost: [],
    cabecalhos: [
        'Content-Type' => 'application/json',
        'X-Assinatura-Webhook' => $assinaturaValida,
    ],
    corpoBruto: $corpoJson
);

$eventoProcessado = $receptor->processar($reqValida);
assert($eventoProcessado['valido'] === true, 'Evento legítimo deve ser validado com sucesso');
assert($eventoProcessado['origem'] === 'WordPress Portal');
assert($eventoProcessado['evento'] === 'usuario_cadastrado');
assert($eventoProcessado['dados']['id'] === 88);

// Teste de Rejeição de Assinatura Adulterada (Ataque de Falsificação)
$assinaturaAdulterada = substr($assinaturaValida, 0, -2) . 'ff';
$reqAdulterada = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/webhooks/cms',
    parametros: [],
    dadosPost: [],
    cabecalhos: [
        'Content-Type' => 'application/json',
        'X-Assinatura-Webhook' => $assinaturaAdulterada,
    ],
    corpoBruto: $corpoJson
);

$erroAssinatura = false;
try {
    $receptor->processar($reqAdulterada);
} catch (ExcecaoSeguranca $e) {
    $erroAssinatura = true;
    assert(str_contains($e->getMessage(), 'Assinatura HMAC SHA-256 inválida'));
}
assert($erroAssinatura, 'Receptor deveria rejeitar assinatura HMAC adulterada');

// Teste de Rejeição de Payload Modificado em Trânsito
$reqPayloadModificado = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/webhooks/cms',
    parametros: [],
    dadosPost: [],
    cabecalhos: [
        'Content-Type' => 'application/json',
        'X-Assinatura-Webhook' => $assinaturaValida,
    ],
    corpoBruto: $corpoJson . ' ' // Adição de um único caractere invalida o HMAC
);

$erroPayload = false;
try {
    $receptor->processar($reqPayloadModificado);
} catch (ExcecaoSeguranca $e) {
    $erroPayload = true;
}
assert($erroPayload, 'Receptor deveria rejeitar payload alterado em trânsito');

// Teste de Rejeição de Requisição Sem Cabeçalho de Assinatura
$reqSemCabecalho = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/webhooks/cms',
    parametros: [],
    dadosPost: [],
    cabecalhos: ['Content-Type' => 'application/json'],
    corpoBruto: $corpoJson
);

$erroSemCabecalho = false;
try {
    $receptor->processar($reqSemCabecalho);
} catch (ExcecaoSeguranca $e) {
    $erroSemCabecalho = true;
    assert(str_contains($e->getMessage(), 'ausente'));
}
assert($erroSemCabecalho, 'Receptor deveria rejeitar requisição sem cabeçalho de assinatura');

// 3. Verificação de Memória
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;
assert($memoriaMb < 4.0, "Consumo de memória ({$memoriaMb} MB) ultrapassou 4 MB");

$tempoMs = (microtime(true) - $inicio) * 1000;

echo sprintf(
    "[SUCESSO] Cliente cURL desacoplado e Receptor HMAC SHA-256 validados! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaMb,
    $tempoMs
);
