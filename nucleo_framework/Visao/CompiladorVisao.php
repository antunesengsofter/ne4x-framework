<?php

declare(strict_types=1);

namespace Nucleo\Visao;

/**
 * Compilador de Sintaxe do Motor de Templates Unificado do ne4x-framework.
 * 
 * Unifica as melhores características do Blade, Latte, Twig, Plates, Lex e Smarty:
 * - Diretivas bilíngues expressivas (@se/@if, @paracada/@foreach, @estende/@extends, etc.)
 * - Pipeline de filtros encadeáveis com operador pipe (|) estilo Twig e Latte
 * - Objeto de iteração contextual ($loop) com suporte a loops aninhados estilo Blade
 * - Escape contextual automático contra vulnerabilidades XSS
 */
class CompiladorVisao
{
    /**
     * Compila o código fonte do template em PHP nativo executável com cache.
     */
    public function compilar(string $conteudo): string
    {
        // 1. Comentários {{-- comentário --}}
        $conteudo = preg_replace('/\{\{--(.*?)--\}\}/s', '<?php /* $1 */ ?>', $conteudo) ?? $conteudo;

        // 2. Saída bruta sem escape {!! $expressao !!}
        $conteudo = preg_replace('/\{!!\s*(.+?)\s*!!\}/s', '<?= $1 ?>', $conteudo) ?? $conteudo;

        // 3. Interpolação Segura com Pipeline de Filtros {{ $expressao | filtro1 | filtro2 }}
        $conteudo = preg_replace_callback('/\{\{\s*(.+?)\s*\}\}/s', function (array $matches): string {
            return $this->compilarExpressaoComFiltros($matches[1]);
        }, $conteudo) ?? $conteudo;

        // Padrão PCRE com recursão nomeada para capturar parênteses aninhados perfeitamente
        $padraoParenteses = '(?<expr>\((?:[^()]++|(?&expr))*\))';

        // 4. Diretiva de Tradução e Internacionalização @t(...)
        $conteudo = preg_replace('/@t\s*' . $padraoParenteses . '/', '<?= \Nucleo\I18n\Tradutor::instancia()->traduzir$1 ?>', $conteudo) ?? $conteudo;

        // 5. Inclusão de Parciais @inclui(...) e @include(...)
        $conteudo = preg_replace('/@(inclui|include)\s*' . $padraoParenteses . '/', '<?= $this->incluir$2 ?>', $conteudo) ?? $conteudo;

        // 6. Estruturas de Layout e Seções (Bilíngue)
        $conteudo = preg_replace('/@(estende|extends)\s*' . $padraoParenteses . '/', '<?php $this->definirLayout$2; ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(secao|section)\s*' . $padraoParenteses . '/', '<?php $this->iniciarSecao$2; ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(fimsecao|endsection)/', '<?php $this->finalizarSecao(); ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(renderiza|yield)\s*' . $padraoParenteses . '/', '<?= $this->obterSecao$2 ?>', $conteudo) ?? $conteudo;

        // 7. Estruturas Condicionais (Bilíngue)
        $conteudo = preg_replace('/@(se|if)\s*' . $padraoParenteses . '/', '<?php if $2: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(senaose|elseif)\s*' . $padraoParenteses . '/', '<?php elseif $2: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(senao|else)/', '<?php else: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@(fimse|endif)/', '<?php endif; ?>', $conteudo) ?? $conteudo;

        // 8. Estruturas de Repetição com Injeção Automática de $loop (Bilíngue)
        $conteudo = preg_replace_callback(
            '/@(paracada|foreach)\s*\(\s*(.+?)\s+as\s+(.+?)\s*\)/',
            function (array $m): string {
                $colecao = trim($m[2]);
                $iterador = trim($m[3]);
                return "<?php \$_loop_anterior = \$loop ?? null; \$loop = new \\Nucleo\\Visao\\ContextoLoop({$colecao}, \$_loop_anterior); ?><?php foreach ({$colecao} as {$iterador}): ?>";
            },
            $conteudo
        ) ?? $conteudo;

        $conteudo = preg_replace(
            '/@(fimparacada|endforeach)/',
            '<?php if (isset($loop)) { $loop->avancar(); } endforeach; $loop = $_loop_anterior ?? null; ?>',
            $conteudo
        ) ?? $conteudo;

        return $conteudo;
    }

    /**
     * Transpila uma expressão interna de {{ ... }}, analisando filtros de pipeline (|).
     */
    private function compilarExpressaoComFiltros(string $expressaoBruta): string
    {
        // Se contiver pipes (|), dividimos em expressão e filtros respeitando strings
        $segmentos = $this->dividirFiltros($expressaoBruta);
        $expressaoBase = array_shift($segmentos);
        $possuiEscape = true;

        $codigo = "({$expressaoBase} ?? '')";

        foreach ($segmentos as $segmentoFiltro) {
            $segmentoFiltro = trim($segmentoFiltro);
            if ($segmentoFiltro === '') {
                continue;
            }

            // Filtros de saída crua sem escape
            if (in_array(strtolower($segmentoFiltro), ['cru', 'raw'], true)) {
                $possuiEscape = false;
                continue;
            }

            // Extrai nome do filtro e argumentos separados por dois pontos (:)
            // Ex: limitar:50 ou data:'d/m/Y' ou padrao:'Sem valor'
            if (str_contains($segmentoFiltro, ':')) {
                [$nomeFiltro, $argumentosString] = explode(':', $segmentoFiltro, 2);
                $nomeFiltro = trim($nomeFiltro);
                $argsArrayString = '[' . trim($argumentosString) . ']';
            } else {
                $nomeFiltro = trim($segmentoFiltro);
                $argsArrayString = '[]';
            }

            $codigo = "\\Nucleo\\Visao\\RepositorioFiltros::instancia()->aplicar({$codigo}, '{$nomeFiltro}', {$argsArrayString})";
        }

        if ($possuiEscape) {
            return "<?= htmlspecialchars((string)({$codigo}), ENT_QUOTES, 'UTF-8') ?>";
        }

        return "<?= (string)({$codigo}) ?>";
    }

    /**
     * Divide a expressão em tokens de filtro respeitando strings entre aspas.
     * 
     * @return string[]
     */
    private function dividirFiltros(string $expressao): array
    {
        $segmentos = [];
        $buffer = '';
        $tamanho = strlen($expressao);
        $emAspas = null;

        for ($i = 0; $i < $tamanho; $i++) {
            $char = $expressao[$i];

            if ($char === "'" || $char === '"') {
                if ($emAspas === $char) {
                    $emAspas = null;
                } elseif ($emAspas === null) {
                    $emAspas = $char;
                }
            }

            if ($char === '|' && $emAspas === null) {
                $segmentos[] = trim($buffer);
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $segmentos[] = trim($buffer);
        }

        return $segmentos;
    }
}
