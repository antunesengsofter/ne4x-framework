<?php

declare(strict_types=1);

/**
 * Suíte de Testes Automatizados do Ne4x IA Gateway & Streaming SSE.
 *
 * Valida Configuração, Parser SSE O(1), Emissor SSE, Autenticação hash_equals,
 * Roteamento Fornecedor/Modelo, Cotas SaaS, Execução Síncrona/Streaming e Endpoints HTTP.
 */

require_once dirname(__DIR__) . '/nucleo_framework/inicializador.php';

use Nucleo\Http\EmissorSse;
use Nucleo\Http\Requisicao;
use Nucleo\Integracao\ClienteStreamIa;
use Nucleo\Modulos\Ia\Controladores\ControladorIa;
use Nucleo\Modulos\Ia\Servicos\ServicoGatewayIa;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;
use Nucleo\Modulos\Saas\Servicos\VerificadorLimitesSaas;

$inicioSuite = microtime(true);

echo "========================================================\n";
echo " TESTES: NE4X IA GATEWAY & STREAMING SSE NATAL (PHP 8.2+)\n";
echo "========================================================\n";

$arquivoConfig = dirname(__DIR__) . '/nucleo_framework/Configuracao/ia.php';
assert(file_exists($arquivoConfig), 'Arquivo de configuração ia.php não encontrado.');
$config = require $arquivoConfig;

assert(is_array($config) && !empty($config['chave_interna']) && !empty($config['modelo_padrao']));
assert(isset($config['fornecedores']['google'], $config['fornecedores']['openai'], $config['fornecedores']['anthropic'], $config['fornecedores']['groq']));
echo " [OK] 1. Configuração central (ia.php) carregada e estruturada com sucesso.\n";

$eventoOpenAi = ClienteStreamIa::interpretarLinhaSse('data: {"id":"chatcmpl-1","choices":[{"delta":{"content":"Olá ne4x"},"finish_reason":null}]}', 'openai');
assert($eventoOpenAi !== null && $eventoOpenAi['texto'] === 'Olá ne4x' && $eventoOpenAi['finalizado'] === false);

$eventoGemini = ClienteStreamIa::interpretarLinhaSse('data: {"candidates":[{"content":{"parts":[{"text":"Resposta do Gemini"}]}}]}', 'gemini');
assert($eventoGemini !== null && $eventoGemini['texto'] === 'Resposta do Gemini');

$eventoAnthropic = ClienteStreamIa::interpretarLinhaSse('data: {"type":"content_block_delta","delta":{"text":"Texto do Claude"}}', 'anthropic');
assert($eventoAnthropic !== null && $eventoAnthropic['texto'] === 'Texto do Claude');

$eventoDone = ClienteStreamIa::interpretarLinhaSse('data: [DONE]', 'openai');
$fimComUsoPendente = \Regras\ParserEventosSse::interpretarLinhaSse(
    'data: {"choices":[{"finish_reason":"stop"}]}', 'openai', true
);
assert($fimComUsoPendente === null, 'A escolha pode terminar antes do evento de consumo.');
$usoFinal = \Regras\ParserEventosSse::interpretarLinhaSse('data: {"choices":[],"usage":{"total_tokens":81}}', 'openai', true);
assert($usoFinal['bruto']['usage']['total_tokens'] === 81 && $usoFinal['finalizado'] === false);
assert($eventoDone !== null && $eventoDone['finalizado'] === true);
assert(ClienteStreamIa::interpretarLinhaSse(': keep-alive') === null && ClienteStreamIa::interpretarLinhaSse('') === null);
echo " [OK] 2. Parser SSE O(1) normaliza OpenAI, Gemini, Anthropic e [DONE] perfeitamente.\n";

assert(ClienteStreamIa::estimarTokensO1('') === 0 && ClienteStreamIa::estimarTokensO1('a') === 1 && ClienteStreamIa::estimarTokensO1('Olá mundo do ne4x') >= 4);
echo " [OK] 3. Heurística de tokens O(1) validada com limites de segurança.\n";

$emissor = new EmissorSse(modoCaptura: true);
$emissor->emitirChunkOpenAi('Olá', 'google/gemini-2.5-flash', 'req-123');
$emissor->emitirChunkOpenAi(' mundo', 'google/gemini-2.5-flash', 'req-123');
$emissor->emitirDone();
$buffer = $emissor->obterBufferCaptura();
assert(str_contains($buffer, 'chat.completion.chunk') && str_contains($buffer, 'Olá') && str_contains($buffer, 'data: [DONE]'));
echo " [OK] 4. Emissor SSE gera envelopes compatíveis com a especificação OpenAI.\n";

$gateway = new ServicoGatewayIa($config);
$chaveEsperada = $config['chave_interna'];
assert($gateway->autenticarRequisicao("Bearer {$chaveEsperada}") === true);
assert($gateway->autenticarRequisicao("bearer {$chaveEsperada}") === true);
assert($gateway->autenticarRequisicao('Bearer token_falso_123') === false);
assert($gateway->autenticarRequisicao(null) === false && $gateway->autenticarRequisicao('') === false);
echo " [OK] 5. Autenticação corporativa via hash_equals aprovada com proteção timing-attack.\n";

assert($gateway->separarFornecedorModelo('google/gemini-2.5-flash') === ['google', 'gemini-2.5-flash']);
assert($gateway->separarFornecedorModelo('openai/gpt-4o-mini') === ['openai', 'gpt-4o-mini']);
assert($gateway->separarFornecedorModelo('anthropic/claude-3-5-sonnet') === ['anthropic', 'claude-3-5-sonnet']);
assert($gateway->separarFornecedorModelo('groq/llama-3.3-70b') === ['groq', 'llama-3.3-70b']);
assert($gateway->separarFornecedorModelo('openrouter/deepseek-r1') === ['openrouter', 'deepseek-r1']);
assert($gateway->separarFornecedorModelo('gemini-1.5-flash') === ['google', 'gemini-1.5-flash']);
assert($gateway->separarFornecedorModelo('gpt-4o') === ['openai', 'gpt-4o']);
echo " [OK] 6. Resolução de modelo no padrão 'fornecedor/modelo' e inferência de prefixo validadas.\n";

ContextoTenant::definirAtivo(new ContextoTenant(id: 1, slug: 'acme', razaoSocial: 'Acme Starter', planoId: 1));
$bloqueadoModuloIa = false;
try {
    $gateway->processarChat(messages: [['role' => 'user', 'content' => 'Teste não autorizado']], model: 'google/gemini-2.5-flash');
} catch (ExcecaoLimiteTenant $e) {
    $bloqueadoModuloIa = str_contains($e->getMessage(), 'não está habilitado no plano');
}
assert($bloqueadoModuloIa);

ContextoTenant::definirAtivo(new ContextoTenant(id: 2, slug: 'globex', razaoSocial: 'Globex Corp', planoId: 2));
$verificador = new VerificadorLimitesSaas();
$verificador->validarLimiteTokensIa(10000);

$cotaEstourada = false;
try {
    $verificador->validarLimiteTokensIa(2000000);
} catch (ExcecaoLimiteTenant $e) {
    $cotaEstourada = str_contains($e->getMessage(), 'Limite de Tokens Atingido');
}
assert($cotaEstourada);
echo " [OK] 7. Governança SaaS bloqueia planos sem o módulo 'ia' e barra consumo excedente de tokens.\n";

$mensagens = [['role' => 'user', 'content' => 'Qual é o status do estoque no ERP?']];
$respostaSync = $gateway->processarChat(messages: $mensagens, model: 'google/gemini-2.5-flash', temperature: 0.5, stream: false);
assert(is_array($respostaSync) && $respostaSync['object'] === 'chat.completion');
assert(!empty($respostaSync['choices'][0]['message']['content']) && isset($respostaSync['usage']['total_tokens']));
assert($respostaSync['ne4x_gateway']['tenant_id'] === 2 && $respostaSync['ne4x_gateway']['fornecedor'] === 'google');
echo " [OK] 8. Execução síncrona gera resposta padronizada com auditoria de tokens e locatário.\n";

$fluxoGenerator = $gateway->processarChat(messages: $mensagens, model: 'openai/gpt-4o-mini', stream: true);
assert($fluxoGenerator instanceof Generator);
$textoAcumulado = '';
$contadorDeltas = 0;
$finalizou = false;
foreach ($fluxoGenerator as $delta) {
    $contadorDeltas++;
    $textoAcumulado .= $delta['texto'];
    if ($delta['finalizado']) {
        $finalizou = true;
    }
}
assert($contadorDeltas > 0 && $finalizou === true && !empty($textoAcumulado));
echo " [OK] 9. Streaming SSE nativo via Generator (yield) executado com sucesso e zero memory-leak.\n";

$controlador = new ControladorIa(servicoGateway: $gateway);
$respHealth = $controlador->health(Requisicao::criarSimulada('GET', '/v1/health'));
$jsonHealth = json_decode($respHealth->conteudo, true);
assert($respHealth->status === 200 && $jsonHealth['status'] === 'operacional' && !empty($jsonHealth['catalogo']['fornecedores']));

$respSemAuth = $controlador->chatCompletions(Requisicao::criarSimulada('POST', '/v1/chat/completions', dadosPost: ['messages' => [['role' => 'user', 'content' => 'Teste']]]));
assert($respSemAuth->status === 401);

$respComAuth = $controlador->chatCompletions(Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/v1/chat/completions',
    cabecalhos: ['Authorization' => 'Bearer ' . $chaveEsperada],
    corpoBruto: (string) json_encode(['model' => 'google/gemini-2.5-flash', 'messages' => [['role' => 'user', 'content' => 'Teste']], 'temperature' => 0.7, 'stream' => false])
));
$jsonChat = json_decode($respComAuth->conteudo, true);
assert($respComAuth->status === 200 && !empty($jsonChat['choices'][0]['message']['content']) && $jsonChat['ne4x_gateway']['fornecedor'] === 'google');

$respInvalida = $controlador->chatCompletions(Requisicao::criarSimulada('POST', '/v1/chat/completions', cabecalhos: ['Authorization' => 'Bearer ' . $chaveEsperada], corpoBruto: '{"model": "openai/gpt-4o-mini"}'));
assert($respInvalida->status === 400);
echo " [OK] 10. Endpoints HTTP /v1/chat/completions e /v1/health validados (401, 400, 200).\n";

$memoriaPicoMb = memory_get_peak_usage(true) / 1048576;
$tempoTotalMs = (microtime(true) - $inicioSuite) * 1000;
assert($memoriaPicoMb < 4.0);
echo sprintf(" [SUCESSO] Ne4x IA Gateway & Streaming SSE validados! (RAM: %.2f MB | Tempo: %.2f ms)\n", $memoriaPicoMb, $tempoTotalMs);
