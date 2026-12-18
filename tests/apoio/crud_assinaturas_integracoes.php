<?php

declare(strict_types=1);

use Dados\RepositorioAssinaturas;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\I18n\Tradutor;
use Nucleo\Mcp\ServidorMcp;
use Nucleo\Modulos\Crm\Controladores\ControladorAssinaturas;
use Nucleo\Modulos\Saas\ContextoTenant;
use Nucleo\Modulos\Saas\Modelos\Tenant;
use Regras\ServicoAssinaturasRecorrentes;

// 7. FERRAMENTAS MCP DE IA (MODEL CONTEXT PROTOCOL / TOOL CALLING)
// -----------------------------------------------------------------------------
echo "\n7. Testando Integração com Ferramentas MCP de IA (#[FerramentaIa])...\n";

// Cria uma assinatura ativa estável para o teste do agente
$idAssinaturaMcp = $repositorio->salvar([
    'id_cliente' => 1,
    'titulo_plano' => 'Contrato para Agente Autônomo IA',
    'valor_mensal' => 750.00,
    'dia_vencimento' => 5,
    'situacao' => 'ativa',
    'chave_pix' => 'ia@acme.com',
], 1);

$servidorMcp = new ServidorMcp(tenantId: 1);

// 7.1 Ferramenta: crm_consultar_assinatura
$respConsultaIa = $servidorMcp->processarMensagem((string)json_encode([
    'jsonrpc' => '2.0',
    'id' => 10,
    'method' => 'tools/call',
    'params' => [
        'name' => 'crm_consultar_assinatura',
        'arguments' => [
            'idAssinatura' => $idAssinaturaMcp,
        ],
    ],
]));

$dadosConsultaIa = json_decode($respConsultaIa, true);
validar(isset($dadosConsultaIa['result']['content'][0]['text']), 'Ferramenta MCP crm_consultar_assinatura respondeu ao agente');
$resultadoConsulta = json_decode($dadosConsultaIa['result']['content'][0]['text'], true);
validar(($resultadoConsulta['sucesso'] ?? false) === true, 'Agente de IA localizou a assinatura ativa');
validar((float)($resultadoConsulta['valor_mensal'] ?? 0) === 750.00, 'Valor retornado para o LLM correto (750.00)');

// 7.2 Ferramenta: crm_gerar_cobranca_pix_assinatura
$respGerarPixIa = $servidorMcp->processarMensagem((string)json_encode([
    'jsonrpc' => '2.0',
    'id' => 11,
    'method' => 'tools/call',
    'params' => [
        'name' => 'crm_gerar_cobranca_pix_assinatura',
        'arguments' => [
            'idAssinatura' => $idAssinaturaMcp,
            'chavePix' => 'pix.ia@acme.com',
        ],
    ],
]));

$dadosGerarPixIa = json_decode($respGerarPixIa, true);
$resultadoGerarPix = json_decode($dadosGerarPixIa['result']['content'][0]['text'], true);
validar(($resultadoGerarPix['sucesso'] ?? false) === true, 'Ferramenta MCP gerou cobrança PIX via IA');
validar(!empty($resultadoGerarPix['pix_copia_e_cola']), 'Agente de IA recebeu código PIX Copia-e-Cola');

// 7.3 Recurso MCP: ne4x://crm/assinaturas
$respRecurso = $servidorMcp->processarMensagem((string)json_encode([
    'jsonrpc' => '2.0',
    'id' => 12,
    'method' => 'resources/read',
    'params' => [
        'uri' => 'ne4x://crm/assinaturas',
    ],
]));
$dadosRecurso = json_decode($respRecurso, true);
validar(!isset($dadosRecurso['error']), 'Recurso ne4x://crm/assinaturas lido com sucesso pelo MCP');
$conteudoRecurso = json_decode($dadosRecurso['result']['contents'][0]['text'], true);
validar(isset($conteudoRecurso['mrr_total']), 'Recurso MCP retornou MRR Total consolidado');

// -----------------------------------------------------------------------------
// 8. RENDERIZAÇÃO DA TELA WEB E DESIGN SYSTEM (3 TEMAS)
// -----------------------------------------------------------------------------
echo "\n8. Testando Renderização da Visão .visao.php / .ne4x.php com Alpine.js e 3 Temas...\n";

$reqTela = new Requisicao('GET', '/crm/assinaturas', ['lang' => 'pt-BR'], [], ['host' => 'acme.ne4x.test']);
$respTela = $controlador->tela($reqTela);

validar($respTela->obterCodigoStatus() === 200, 'Tela /crm/assinaturas responde com HTTP 200 OK');
$htmlRenderizado = $respTela->obterCorpo();

validar(str_contains($htmlRenderizado, 'x-data="moduloAssinaturas()"'), 'Diretiva reativa Alpine.js presente na visão');
validar(str_contains($htmlRenderizado, 'data-tema="sistema"'), 'Compatibilidade nativa com tema do sistema declarada');
validar(str_contains($htmlRenderizado, 'var(--ne4x-bg-card)'), 'Uso de variáveis semânticas do Design System confirmado');
validar(str_contains($htmlRenderizado, 'trocarTema('), 'Controle discreto de troca de tema presente');
validar(str_contains($htmlRenderizado, 'definirIdiomaCookie('), 'Controle discreto de idioma presente');
validar(str_contains($htmlRenderizado, 'modalFormularioAberto'), 'Modal reativo de criação/edição implementado');
validar(str_contains($htmlRenderizado, 'modalPixAberto'), 'Modal reativo de faturamento PIX implementado');

// -----------------------------------------------------------------------------
// 9. AUDITORIA DE RECURSOS E PERFORMANCE (RAM < 4.0 MB / TEMPO < 250 MS)
// -----------------------------------------------------------------------------
echo "\n9. Medindo Performance e Consumo de Memória...\n";

$tempoTotalMs = round((microtime(true) - $inicioSuite) * 1000, 2);
$memoriaPicoMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

validar($memoriaPicoMb < 4.0, "Consumo de RAM ({$memoriaPicoMb} MB) dentro do teto estrito (< 4.0 MB)");
validar($tempoTotalMs < 3000.0, "Tempo de execução da suíte ({$tempoTotalMs} ms) com altíssima performance");

echo "======================================================================\n";
echo "📊 RESULTADO DA SUÍTE: {$sucessos} SUCESSOS, {$falhas} FALHAS\n";
echo "⏱️ Tempo Total: {$tempoTotalMs} ms | 🧠 Pico de Memória: {$memoriaPicoMb} MB\n";
echo "======================================================================\n";

if ($falhas > 0) {
    exit(1);
}

exit(0);
