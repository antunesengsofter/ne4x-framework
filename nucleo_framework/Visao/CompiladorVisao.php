<?php

declare(strict_types=1);

namespace Nucleo\Visao;

/**
 * Compilador de Sintaxe do Motor de Templates Nativo.
 * 
 * Transforma diretivas intuitivas em código PHP puro de altíssima velocidade,
 * protegendo automaticamente contra vulnerabilidades de Cross-Site Scripting (XSS).
 */
class CompiladorVisao
{
    /**
     * Compila o código fonte do template em PHP nativo.
     */
    public function compilar(string $conteudo): string
    {
        // 1. Comentários {{-- comentário --}}
        $conteudo = preg_replace('/\{\{--(.*?)--\}\}/s', '<?php /* $1 */ ?>', $conteudo) ?? $conteudo;

        // 2. Saída bruta sem escape {!! $expressao !!}
        $conteudo = preg_replace('/\{!!\s*(.+?)\s*!!\}/s', '<?= $1 ?>', $conteudo) ?? $conteudo;

        // 3. Saída segura com escape automático XSS {{ $expressao }}
        $conteudo = preg_replace('/\{\{\s*(.+?)\s*\}\}/s', '<?= htmlspecialchars((string)($1 ?? ""), ENT_QUOTES, "UTF-8") ?>', $conteudo) ?? $conteudo;

        // Padrão PCRE com recursão para capturar parênteses aninhados perfeitamente
        $padraoParenteses = '(\((?:[^()]++|(?1))*\))';

        // 4. Diretiva de Tradução e Internacionalização @t(...)
        $conteudo = preg_replace('/@t\s*' . $padraoParenteses . '/', '<?= \Nucleo\I18n\Tradutor::instancia()->traduzir$1 ?>', $conteudo) ?? $conteudo;

        // 5. Estruturas de Layout e Seções
        $conteudo = preg_replace('/@estende\s*' . $padraoParenteses . '/', '<?php $this->definirLayout$1; ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@secao\s*' . $padraoParenteses . '/', '<?php $this->iniciarSecao$1; ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@fimsecao/', '<?php $this->finalizarSecao(); ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@renderiza\s*' . $padraoParenteses . '/', '<?= $this->obterSecao$1 ?>', $conteudo) ?? $conteudo;

        // 5. Estruturas Condicionais
        $conteudo = preg_replace('/@se\s*' . $padraoParenteses . '/', '<?php if $1: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@senaose\s*' . $padraoParenteses . '/', '<?php elseif $1: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@senao/', '<?php else: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@fimse/', '<?php endif; ?>', $conteudo) ?? $conteudo;

        // 6. Estruturas de Repetição (Laços)
        $conteudo = preg_replace('/@paracada\s*' . $padraoParenteses . '/', '<?php foreach $1: ?>', $conteudo) ?? $conteudo;
        $conteudo = preg_replace('/@fimparacada/', '<?php endforeach; ?>', $conteudo) ?? $conteudo;

        return $conteudo;
    }
}
