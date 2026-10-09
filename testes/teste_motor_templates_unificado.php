<?php

declare(strict_types=1);

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Visao\CompiladorVisao;
use Nucleo\Visao\GerenciadorVisao;
use Nucleo\Visao\RepositorioFiltros;
use Nucleo\Visao\ContextoLoop;

echo "========================================================\n";
echo " TESTES: MOTOR DE TEMPLATES UNIFICADO (NE4X TEMPLATE)   \n";
echo " Inspirado em Blade, Latte, Twig, Plates, Lex & Smarty  \n";
echo "========================================================\n\n";

$passou = 0;
$total = 0;

function assercao(bool $condicao, string $mensagem): void
{
    global $passou, $total;
    $total++;
    if ($condicao) {
        $passou++;
        echo " [OK] {$mensagem}\n";
    } else {
        echo " [FALHA] {$mensagem}\n";
    }
}

$compilador = new CompiladorVisao();
$gerenciador = new GerenciadorVisao($compilador);
$filtros = RepositorioFiltros::instancia();

// Diretório temporário para visões de teste
$dirTemp = CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'TestesVisao' . DIRECTORY_SEPARATOR;
if (!is_dir($dirTemp)) {
    mkdir($dirTemp, 0755, true);
}

// 1. Teste de Interpolação Segura com Escape XSS
$templateXss = 'Olá, {{ $nome }}!';
$compiladoXss = $compilador->compilar($templateXss);
$arquivoXss = $dirTemp . 'teste_xss.visao.php';
file_put_contents($arquivoXss, $templateXss);

$gerenciador->registrarNamespace('teste', $dirTemp);
$saidaXss = $gerenciador->renderizar('teste::teste_xss', ['nome' => '<script>alert("xss")</script>']);
assercao(
    !str_contains($saidaXss, '<script>') && str_contains($saidaXss, '&lt;script&gt;'),
    "Escape contextual automático protege contra injeção XSS em {{ \$var }}"
);

// 2. Teste de Interpolação Crua {!! ... !!}
$templateRaw = 'Conteúdo: {!! $html !!}';
file_put_contents($dirTemp . 'teste_raw.visao.php', $templateRaw);
$saidaRaw = $gerenciador->renderizar('teste::teste_raw', ['html' => '<b>Negrito</b>']);
assercao(
    str_contains($saidaRaw, '<b>Negrito</b>'),
    "Interpolação bruta {!! \$html !!} renderiza tags sem escape"
);

// 3. Teste de Filtros de Texto
$templateFiltrosTexto = 'Texto: {{ $titulo | maiusculo }} | {{ $subtitulo | minusculo }} | {{ $longo | limitar:5 }} | {{ $vazio | padrao:"Padrao" }}';
file_put_contents($dirTemp . 'teste_filtros_texto.visao.php', $templateFiltrosTexto);
$saidaFiltrosTexto = $gerenciador->renderizar('teste::teste_filtros_texto', [
    'titulo' => 'ne4x',
    'subtitulo' => 'FRAMEWORK',
    'longo' => 'paralelepípedo',
    'vazio' => '',
]);
assercao(
    str_contains($saidaFiltrosTexto, 'NE4X') &&
    str_contains($saidaFiltrosTexto, 'framework') &&
    str_contains($saidaFiltrosTexto, 'paral...') &&
    str_contains($saidaFiltrosTexto, 'Padrao'),
    "Pipeline de filtros de texto (|maiusculo, |minusculo, |limitar, |padrao) funciona perfeitamente"
);

// 4. Teste de Filtros Financeiros e Numéricos
$templateFinanceiro = 'Valor: {{ $preco | moeda }} | Qtd: {{ $qtd | numero:0 }} | Meta: {{ $taxa | porcentagem:1 }}';
file_put_contents($dirTemp . 'teste_financeiro.visao.php', $templateFinanceiro);
$saidaFinanceiro = $gerenciador->renderizar('teste::teste_financeiro', [
    'preco' => 1500.50,
    'qtd' => 1250,
    'taxa' => 78.4,
]);
assercao(
    str_contains($saidaFinanceiro, 'R$ 1.500,50') &&
    str_contains($saidaFinanceiro, '1.250') &&
    str_contains($saidaFinanceiro, '78,4%'),
    "Filtros numéricos (|moeda, |numero, |porcentagem) formatam padrões brasileiros"
);

// 5. Teste de Filtro de Datas
$templateData = 'Data: {{ $data | data:"d/m/Y" }}';
file_put_contents($dirTemp . 'teste_data.visao.php', $templateData);
$saidaData = $gerenciador->renderizar('teste::teste_data', ['data' => '2026-10-09 15:30:00']);
assercao(
    str_contains($saidaData, '09/10/2026'),
    "Filtro |data formata datas e strings temporais corretamente"
);

// 6. Teste de Filtro Customizado via API
$filtros->adicionarFiltro('reverso', fn(mixed $v) => strrev((string)$v));
$templateCustom = 'Reverso: {{ $palavra | reverso }}';
file_put_contents($dirTemp . 'teste_custom.visao.php', $templateCustom);
$saidaCustom = $gerenciador->renderizar('teste::teste_custom', ['palavra' => 'ne4x']);
assercao(
    str_contains($saidaCustom, 'x4en'),
    "API extensível adicionarFiltro() registra e executa novos filtros em runtime"
);

// 7. Teste de Estruturas Condicionais Bilíngues (@se / @if)
$templateCond = '@se($ativo) Ativo @senao Inativo @fimse | @if($admin) Admin @else User @endif';
file_put_contents($dirTemp . 'teste_cond.visao.php', $templateCond);
$saidaCond = $gerenciador->renderizar('teste::teste_cond', ['ativo' => true, 'admin' => false]);
assercao(
    str_contains($saidaCond, 'Ativo') && str_contains($saidaCond, 'User'),
    "Diretivas condicionais bilíngues (@se/@senao/@fimse e @if/@else/@endif) funcionam"
);

// 8. Teste de Repetição Bilíngue com Objeto $loop
$templateLoop = '@paracada($itens as $item)[#{{ $loop->iteracao }}:{{ $item }}{{-- --}}@se($loop->primeiro)(1º)@fimse{{-- --}}@se($loop->ultimo)(Fim)@fimse]@fimparacada';
file_put_contents($dirTemp . 'teste_loop.visao.php', $templateLoop);
$saidaLoop = $gerenciador->renderizar('teste::teste_loop', ['itens' => ['A', 'B', 'C']]);
assercao(
    str_contains($saidaLoop, '[#1:A(1º)]') &&
    str_contains($saidaLoop, '[#2:B]') &&
    str_contains($saidaLoop, '[#3:C(Fim)]'),
    "Objeto de repetição \$loop (\$loop->iteracao, \$loop->primeiro, \$loop->ultimo) opera corretamente"
);

// 9. Teste de Inclusão de Parciais (@inclui / @include)
$templateParcial = '<div class="card">{{ $titulo }}</div>';
file_put_contents($dirTemp . 'cartao.visao.php', $templateParcial);

$templatePrincipal = 'Inicio @inclui("teste::cartao", ["titulo" => "Meu Card"]) Fim';
file_put_contents($dirTemp . 'teste_inclui.visao.php', $templatePrincipal);
$saidaInclui = $gerenciador->renderizar('teste::teste_inclui');
assercao(
    str_contains($saidaInclui, '<div class="card">Meu Card</div>'),
    "Diretiva de inclusão parcial @inclui / @include renderiza templates filhos com dados"
);

// 10. Teste de Herança de Layouts (@estende / @secao / @renderiza)
$layoutMestre = '<header>Topo</header><main>@renderiza("conteudo")</main><footer>Rodape</footer>';
file_put_contents($dirTemp . 'mestre.visao.php', $layoutMestre);

$templateFilho = '@estende("teste::mestre") @secao("conteudo") Corpo da Pagina @fimsecao';
file_put_contents($dirTemp . 'teste_filho.visao.php', $templateFilho);
$saidaHeranca = $gerenciador->renderizar('teste::teste_filho');
assercao(
    str_contains($saidaHeranca, '<header>Topo</header>') &&
    str_contains($saidaHeranca, 'Corpo da Pagina') &&
    str_contains($saidaHeranca, '<footer>Rodape</footer>'),
    "Herança de layouts mestre (@estende, @secao, @renderiza) funciona perfeitamente"
);

// 11. Teste de Benchmarking de Desempenho e Memória
$inicioTempo = microtime(true);
for ($i = 0; $i < 50; $i++) {
    $gerenciador->renderizar('teste::teste_filtros_texto', [
        'titulo' => 'teste',
        'subtitulo' => 'bench',
        'longo' => 'texto longo',
        'vazio' => 'ok',
    ]);
}
$fimTempo = microtime(true);
$latenciaMediaMs = (($fimTempo - $inicioTempo) / 50) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assercao(
    $latenciaMediaMs < 5.0 && $memoriaMb < 2.5,
    sprintf("Performance extrema: %.2f ms por renderização, pico de RAM: %.2f MB", $latenciaMediaMs, $memoriaMb)
);

// Limpeza de arquivos temporários de teste
array_map('unlink', glob($dirTemp . '*.visao.php') ?: []);
@rmdir($dirTemp);

echo "\n--------------------------------------------------------\n";
echo " RESULTADO: {$passou} de {$total} testes passaram com sucesso!\n";
echo "--------------------------------------------------------\n";

if ($passou !== $total) {
    exit(1);
}
