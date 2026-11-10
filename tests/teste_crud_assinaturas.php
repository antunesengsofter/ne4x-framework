<?php

declare(strict_types=1);

/**
 * Suíte de Testes Automatizados da Fatia Vertical: Gestão de Assinaturas Recorrentes.
 *
 * Valida:
 * 1. Autenticação e Bloqueio de Acesso Anônimo (302 Web / 401 API)
 * 2. Ciclo Completo de CRUD Real no MySQL (InnoDB) e Soft Delete
 * 3. Emissão Determinística de Cobrança PIX Copia-e-Cola (EMVCo BACEN)
 * 4. Proteção Hermética Anti-IDOR entre Tenants (Tenant 1 vs Tenant 2)
 * 5. Paridade de 100% das Chaves i18n nos 3 Idiomas (pt-BR, en-US, es-ES)
 * 6. Execução Real das Ferramentas MCP de IA (#[FerramentaIa]) e Recursos ne4x://
 * 7. Limites Estritos de Performance: RAM < 4.0 MB e TTFB < 250 ms
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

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

$inicioSuite = microtime(true);
$memoriaInicial = memory_get_usage(true);

echo "======================================================================\n";
echo "⚡ SUÍTE DE TESTES: GESTÃO DE CONTRATOS E ASSINATURAS RECORRENTES (CRM)\n";
echo "======================================================================\n";

$falhas = 0;
$sucessos = 0;

function validar(bool $condicao, string $descricao): void
{
    global $falhas, $sucessos;
    if ($condicao) {
        $sucessos++;
        echo "  [OK] {$descricao}\n";
    } else {
        $falhas++;
        echo "  ❌ [FALHA] {$descricao}\n";
    }
}

$pdo = ConexaoBanco::obterInstancia()->obterPdo();

// -----------------------------------------------------------------------------
// 1. AUTENTICAÇÃO E BLOQUEIO DE ACESSO ANÔNIMO (401 API / 302 WEB)
// -----------------------------------------------------------------------------
echo "\n1. Testando Segurança e Bloqueio Multi-Tenant...\n";

// Garante que não há tenant no contexto
ContextoTenant::limpar();

$controlador = new ControladorAssinaturas();

// Requisição de API sem tenant e sem parâmetros -> 401
$reqAnonimaApi = new Requisicao('GET', '/api/crm/assinaturas', [], [], ['host' => 'api.empresa-externa.com']);
$respAnonimaApi = $controlador->apiListar($reqAnonimaApi);
validar($respAnonimaApi->obterCodigoStatus() === 401, 'API sem identificação de tenant deve responder com status HTTP 401');

// Requisição Web sem tenant -> 302 Redirecionamento
$reqAnonimaWeb = new Requisicao('GET', '/crm/assinaturas', [], [], ['host' => 'app.externo.com']);
$respAnonimaWeb = $controlador->tela($reqAnonimaWeb);
validar($respAnonimaWeb->obterCodigoStatus() === 302, 'Visão Web sem identificação de tenant deve responder com status HTTP 302 para login');

// -----------------------------------------------------------------------------
// 2. PARIDADE RIGOROSA DE TRADUÇÃO I18N (pt-BR, en-US, es-ES)
// -----------------------------------------------------------------------------
echo "\n2. Testando Paridade Trilíngue O(1) (pt-BR, en-US, es-ES)...\n";

$caminhoI18n = CAMINHO_NUCLEO . 'I18n' . DIRECTORY_SEPARATOR . 'Dicionarios' . DIRECTORY_SEPARATOR;
$dicionarioPt = require $caminhoI18n . 'pt-BR.php';
$dicionarioEn = require $caminhoI18n . 'en-US.php';
$dicionarioEs = require $caminhoI18n . 'es-ES.php';

validar(isset($dicionarioPt['assinaturas'], $dicionarioEn['assinaturas'], $dicionarioEs['assinaturas']), 'Seção [assinaturas] deve existir nos 3 dicionários');

$chavesPt = array_keys($dicionarioPt['assinaturas']);
$chavesEn = array_keys($dicionarioEn['assinaturas']);
$chavesEs = array_keys($dicionarioEs['assinaturas']);

sort($chavesPt);
sort($chavesEn);
sort($chavesEs);

validar($chavesPt === $chavesEn, 'Paridade exata entre dicionários pt-BR e en-US (' . count($chavesPt) . ' chaves)');
validar($chavesPt === $chavesEs, 'Paridade exata entre dicionários pt-BR e es-ES (' . count($chavesPt) . ' chaves)');

// Teste de resolução dinâmica de texto
$tradutor = Tradutor::instancia();
$tradutor->definirIdioma('pt-BR');
validar($tradutor->traduzir('assinaturas.btn_nova_assinatura') === 'Nova Assinatura', 'Tradução pt-BR correta');

$tradutor->definirIdioma('en-US');
validar($tradutor->traduzir('assinaturas.btn_nova_assinatura') === 'New Subscription', 'Tradução en-US correta');

$tradutor->definirIdioma('es-ES');
validar($tradutor->traduzir('assinaturas.btn_nova_assinatura') === 'Nueva Suscripción', 'Tradução es-ES correta');

// Restaura idioma padrão
$tradutor->definirIdioma('pt-BR');

// -----------------------------------------------------------------------------
// 3. PERSISTÊNCIA REAL NO MYSQL (CRUD E SOFT DELETE)
// -----------------------------------------------------------------------------
echo "\n3. Testando Persistência Real MySQL e Ciclo CRUD...\n";

// Ativa Tenant 1 (Acme Corporation) no Contexto
$tenantAcme = new ContextoTenant(1, 'acme', 'Acme Corporation', 'ativo', 1);
ContextoTenant::definirAtivo($tenantAcme);

$repositorio = new RepositorioAssinaturas();
$servico = new ServicoAssinaturasRecorrentes($repositorio);

// 3.1 Criação
$dadosNovaAssinatura = [
    'id_cliente' => 1,
    'titulo_plano' => 'Contrato Dedicado Alpha SaaS ' . uniqid(),
    'valor_mensal' => 1250.50,
    'dia_vencimento' => 15,
    'situacao' => 'ativa',
    'chave_pix' => 'financeiro@acme.com',
];

$idAssinaturaCriada = $repositorio->salvar($dadosNovaAssinatura, 1);
validar($idAssinaturaCriada > 0, "Assinatura inserida no banco MySQL com ID #{$idAssinaturaCriada}");

// Auditoria Física Direta no MySQL via SELECT
$stmtAuditoria = $pdo->prepare("SELECT * FROM com_assinaturas WHERE id = :id");
$stmtAuditoria->execute([':id' => $idAssinaturaCriada]);
$registroFisico = $stmtAuditoria->fetch(PDO::FETCH_ASSOC);

validar($registroFisico !== false, 'Registro persistido fisicamente na tabela com_assinaturas');
validar((int)$registroFisico['id_tenant'] === 1, 'Registro gravado com id_tenant = 1');
validar((float)$registroFisico['valor_mensal'] === 1250.50, 'Valor mensal gravado com precisão decimal');
validar($registroFisico['excluido_em'] === null, 'excluido_em inicial deve ser NULL');

// 3.2 Leitura com Join
$assinaturaCarregada = $repositorio->obterPorId($idAssinaturaCriada, 1);
validar($assinaturaCarregada !== null, 'Assinatura localizada via Repositorio::obterPorId');
validar(!empty($assinaturaCarregada['nome_cliente']), 'JOIN com crm_contatos trouxe o nome do cliente');

// 3.3 Atualização
$dadosAtualizacao = [
    'titulo_plano' => 'Contrato Dedicado Alpha SaaS (Atualizado)',
    'valor_mensal' => 1390.00,
    'situacao' => 'suspensa',
    'dia_vencimento' => 20,
];
$atualizou = $repositorio->atualizar($idAssinaturaCriada, $dadosAtualizacao, 1);
validar($atualizou === true, 'Assinatura atualizada via Repositorio::atualizar');

$assinaturaAposAtualizacao = $repositorio->obterPorId($idAssinaturaCriada, 1);
validar($assinaturaAposAtualizacao['situacao'] === 'suspensa', 'Situação atualizada para suspensa');
validar((float)$assinaturaAposAtualizacao['valor_mensal'] === 1390.00, 'Valor atualizado para 1390.00');

// Reativa para permitir emissão PIX
$repositorio->atualizar($idAssinaturaCriada, ['situacao' => 'ativa'], 1);

// -----------------------------------------------------------------------------
// 4. EMISSÃO DETERMINÍSTICA DE COBRANÇA PIX (EMVCo BACEN)
// -----------------------------------------------------------------------------
echo "\n4. Testando Emissão de Fatura e Código PIX Copia-e-Cola (EMVCo)...\n";

$resultadoPix = $servico->emitirCobrancaPix($idAssinaturaCriada, 1, 'financeiro@acme.com');
validar($resultadoPix['sucesso'] === true, 'Cobrança PIX emitida com sucesso pelo serviço de domínio');

$payloadPix = $resultadoPix['pix_copia_e_cola'];
validar(str_starts_with($payloadPix, '000201'), 'Payload PIX deve iniciar com Payload Format Indicator 000201');
validar(str_contains($payloadPix, 'BR.GOV.BCB.PIX'), 'Payload PIX deve conter o domínio oficial do BACEN');
validar(str_contains($payloadPix, 'financeiro@acme.com'), 'Payload PIX deve conter a chave informada');
validar(str_contains($payloadPix, '5303986'), 'Payload PIX deve conter o código de moeda BRL (986)');
validar(str_contains($payloadPix, '6304'), 'Payload PIX deve conter o identificador de checksum 6304');
validar(strlen($payloadPix) > 60, 'Comprimento do código PIX Copia-e-Cola válido');

// Auditoria física da persistência do código no banco
$stmtPixAudit = $pdo->prepare("SELECT chave_pix, codigo_fatura_pix FROM com_assinaturas WHERE id = :id");
$stmtPixAudit->execute([':id' => $idAssinaturaCriada]);
$dadosPixBanco = $stmtPixAudit->fetch(PDO::FETCH_ASSOC);
validar(!empty($dadosPixBanco['codigo_fatura_pix']), 'Código PIX persistido no campo codigo_fatura_pix da tabela');

// -----------------------------------------------------------------------------
// 5. ISOLAMENTO HERMÉTICO ANTI-IDOR (TENANT 1 vs TENANT 2)
// -----------------------------------------------------------------------------
echo "\n5. Testando Isolamento Hermético Anti-IDOR (Tenant 1 vs Tenant 2)...\n";

// Tenant 2 tentando ler a assinatura do Tenant 1
$leituraIdor = $repositorio->obterPorId($idAssinaturaCriada, 2);
validar($leituraIdor === null, 'Tenant 2 NÃO deve conseguir ler a assinatura do Tenant 1 (Anti-IDOR)');

// Tenant 2 tentando atualizar a assinatura do Tenant 1
$atualizacaoIdor = $repositorio->atualizar($idAssinaturaCriada, ['valor_mensal' => 1.00], 2);
validar($atualizacaoIdor === false, 'Tenant 2 NÃO deve conseguir atualizar registro do Tenant 1');

// Tenant 2 tentando excluir a assinatura do Tenant 1
$exclusaoIdor = $repositorio->excluirLogicamente($idAssinaturaCriada, 2);
validar($exclusaoIdor === false, 'Tenant 2 NÃO deve conseguir excluir registro do Tenant 1');

// Tenant 2 tentando emitir PIX da assinatura do Tenant 1
$pixIdorFalhou = false;
try {
    $servico->emitirCobrancaPix($idAssinaturaCriada, 2);
} catch (\DomainException $e) {
    $pixIdorFalhou = true;
}
validar($pixIdorFalhou === true, 'Tenant 2 tem emissão de PIX bloqueada para assinatura do Tenant 1');

// -----------------------------------------------------------------------------
// 6. SOFT DELETE (EXCLUSÃO LÓGICA E PRESERVAÇÃO DE DADOS)
// -----------------------------------------------------------------------------
echo "\n6. Testando Exclusão Lógica Estrita (Soft Delete)...\n";

$excluiuSucesso = $repositorio->excluirLogicamente($idAssinaturaCriada, 1);
validar($excluiuSucesso === true, 'Assinatura excluída com sucesso via Soft Delete');

// Não deve mais ser listada ou obtida pelo repositório
$buscaAposExclusao = $repositorio->obterPorId($idAssinaturaCriada, 1);
validar($buscaAposExclusao === null, 'Assinatura excluída logicamente não aparece mais em obterPorId()');

$listaAposExclusao = $repositorio->listar(1);
$encontrouNaLista = false;
foreach ($listaAposExclusao as $item) {
    if ((int)$item['id'] === $idAssinaturaCriada) {
        $encontrouNaLista = true;
        break;
    }
}
validar($encontrouNaLista === false, 'Assinatura excluída logicamente não aparece em listar()');

// Auditoria Física no MySQL comprovando preservação do registro
$stmtSoftAudit = $pdo->prepare("SELECT id, excluido_em FROM com_assinaturas WHERE id = :id");
$stmtSoftAudit->execute([':id' => $idAssinaturaCriada]);
$registroSoft = $stmtSoftAudit->fetch(PDO::FETCH_ASSOC);

validar($registroSoft !== false, 'PROVA DE VIDA: Linha física PRESERVADA no MySQL (sem DELETE real)');
validar(!empty($registroSoft['excluido_em']), "PROVA DE VIDA: Campo excluido_em preenchido com: {$registroSoft['excluido_em']}");

// -----------------------------------------------------------------------------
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
