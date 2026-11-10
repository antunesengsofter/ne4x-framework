<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Servicos;

/**
 * Renderizador e Analisador de Blocos Gutenberg do CMS (Camada de Serviços / POO pt-BR).
 *
 * Responsável por tokenizar e renderizar o formato oficial de blocos do WordPress Gutenberg
 * (<!-- wp:tipo {"atributos":...} --> ... <!-- /wp:tipo -->) em HTML semântico e seguro,
 * com suporte a classes de estilização CSS nativas e cálculo automático de métricas de leitura.
 */
class RenderizadorGutenberg
{
    /**
     * Analisa uma string contendo blocos Gutenberg e retorna a lista estruturada de blocos.
     *
     * @return array<int, array{nome: string, atributos: array<string, mixed>, conteudo_interno: string, html_bruto: string}>
     */
    public function analisarBlocos(string $documento): array
    {
        $documento = trim($documento);
        if ($documento === '') {
            return [];
        }

        $blocos = [];

        // Padrão regex para blocos com fechamento: <!-- wp:nome {"attrs"} -->conteudo<!-- /wp:nome -->
        // E blocos autocontidos: <!-- wp:nome {"attrs"} /-->
        $padraoBlocos = '/<!--\s+wp:([a-z0-9\/-]+)(?:\s+(\{.*?\}))?\s*(?:\/-->|-->(.*?)<!--\s+\/wp:\1\s*-->)/s';

        if (preg_match_all($padraoBlocos, $documento, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $nomeBloco = (string) $match[1];
                $jsonAtributos = isset($match[2]) && trim((string) $match[2]) !== '' ? (string) $match[2] : '{}';
                $conteudoInterno = isset($match[3]) ? trim((string) $match[3]) : '';
                $htmlBruto = (string) $match[0];

                $atributos = json_decode($jsonAtributos, true);
                if (!is_array($atributos)) {
                    $atributos = [];
                }

                $blocos[] = [
                    'nome' => $nomeBloco,
                    'atributos' => $atributos,
                    'conteudo_interno' => $conteudoInterno,
                    'html_bruto' => $htmlBruto,
                ];
            }
        } else {
            // Se não contiver marcação formal de blocos, encapsula todo o texto como bloco de parágrafo clássico
            $blocos[] = [
                'nome' => 'core/paragraph',
                'atributos' => [],
                'conteudo_interno' => $documento,
                'html_bruto' => $documento,
            ];
        }

        return $blocos;
    }

    /**
     * Renderiza o conteúdo serializado em blocos Gutenberg para HTML seguro e responsivo.
     */
    public function renderizarBlocos(string $documento): string
    {
        if (trim($documento) === '') {
            return '';
        }

        $blocos = $this->analisarBlocos($documento);
        $htmlSaida = [];

        foreach ($blocos as $bloco) {
            $htmlSaida[] = $this->renderizarBlocoIndividual($bloco);
        }

        return implode("\n\n", array_filter($htmlSaida));
    }

    /**
     * Renderiza um bloco específico conforme seu nome e atributos.
     *
     * @param array{nome: string, atributos: array<string, mixed>, conteudo_interno: string, html_bruto: string} $bloco
     */
    private function renderizarBlocoIndividual(array $bloco): string
    {
        $nome = str_replace('core/', '', $bloco['nome']);
        $attrs = $bloco['atributos'];
        $conteudo = $bloco['conteudo_interno'];

        return match ($nome) {
            'heading' => $this->renderizarTitulo($conteudo, $attrs),
            'paragraph' => $this->renderizarParagrafo($conteudo, $attrs),
            'quote' => $this->renderizarCitacao($conteudo, $attrs),
            'image' => $this->renderizarImagem($conteudo, $attrs),
            'code' => $this->renderizarCodigo($conteudo, $attrs),
            'list' => $this->renderizarLista($conteudo, $attrs),
            'separator' => '<hr class="wp-block-separator has-alpha-channel-opacity my-8 border-t border-[var(--ne4x-borda,#e2e8f0)]" />',
            'columns' => $this->renderizarColunas($conteudo, $attrs),
            'alert' => $this->renderizarAlerta($conteudo, $attrs),
            default => !empty($conteudo) ? $conteudo : $bloco['html_bruto'],
        };
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarTitulo(string $conteudo, array $attrs): string
    {
        $nivel = (int) ($attrs['level'] ?? 2);
        if ($nivel < 1 || $nivel > 6) {
            $nivel = 2;
        }

        $alinhamento = (string) ($attrs['align'] ?? '');
        $classeAlinhamento = match ($alinhamento) {
            'center' => 'text-center',
            'right' => 'text-right',
            default => 'text-left',
        };

        $textoLimpo = strip_tags($conteudo, '<strong><em><a><code>');
        return "<h{$nivel} class=\"wp-block-heading {$classeAlinhamento} font-bold tracking-tight text-[var(--ne4x-texto-primario,#0f172a)] my-4\">{$textoLimpo}</h{$nivel}>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarParagrafo(string $conteudo, array $attrs): string
    {
        $alinhamento = (string) ($attrs['align'] ?? '');
        $classeAlinhamento = match ($alinhamento) {
            'center' => 'text-center',
            'right' => 'text-right',
            default => 'text-left',
        };

        // Preserva tags de formatação segura
        $textoFormatado = strip_tags($conteudo, '<p><a><strong><em><code><span><br><mark>');
        if (!str_starts_with($textoFormatado, '<p')) {
            $textoFormatado = "<p>{$textoFormatado}</p>";
        }

        return "<div class=\"wp-block-paragraph {$classeAlinhamento} text-[var(--ne4x-texto-secundario,#334155)] leading-relaxed my-3 text-lg\">{$textoFormatado}</div>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarCitacao(string $conteudo, array $attrs): string
    {
        return "<blockquote class=\"wp-block-quote border-l-4 border-[var(--ne4x-primaria,#0284c7)] pl-4 py-2 my-6 italic text-[var(--ne4x-texto-primario,#0f172a)] bg-[var(--ne4x-bg-card,#f8fafc)] rounded-r-lg\">"
            . strip_tags($conteudo, '<p><cite><br><strong><em>')
            . "</blockquote>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarImagem(string $conteudo, array $attrs): string
    {
        $url = (string) ($attrs['url'] ?? '');
        $alt = htmlspecialchars((string) ($attrs['alt'] ?? 'Imagem do Artigo'), ENT_QUOTES, 'UTF-8');
        $legenda = (string) ($attrs['caption'] ?? '');

        if ($url === '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $conteudo, $m)) {
            $url = $m[1];
        }

        if ($url === '') {
            return $conteudo;
        }

        $urlSegura = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $htmlLegenda = $legenda !== '' ? "<figcaption class=\"text-center text-sm text-[var(--ne4x-texto-secundario,#64748b)] mt-2\">" . htmlspecialchars($legenda, ENT_QUOTES, 'UTF-8') . "</figcaption>" : '';

        return "<figure class=\"wp-block-image my-6 rounded-xl overflow-hidden shadow-sm border border-[var(--ne4x-borda,#e2e8f0)]\">
            <img src=\"{$urlSegura}\" alt=\"{$alt}\" class=\"w-full h-auto max-h-[500px] object-cover\" loading=\"lazy\" />
            {$htmlLegenda}
        </figure>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarCodigo(string $conteudo, array $attrs): string
    {
        $linguagem = htmlspecialchars((string) ($attrs['language'] ?? 'php'), ENT_QUOTES, 'UTF-8');
        $codigoLimpo = strip_tags($conteudo);

        return "<div class=\"wp-block-code my-6 rounded-xl overflow-hidden bg-[#0d1117] text-[#c9d1d9] border border-[#30363d] shadow-md\">
            <div class=\"flex items-center justify-between px-4 py-2 bg-[#161b22] border-b border-[#30363d] text-xs font-mono text-[#8b949e]\">
                <span>{$linguagem}</span>
                <span>código</span>
            </div>
            <pre class=\"p-4 overflow-x-auto text-sm font-mono\"><code>" . htmlspecialchars($codigoLimpo, ENT_QUOTES, 'UTF-8') . "</code></pre>
        </div>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarLista(string $conteudo, array $attrs): string
    {
        $ordenada = (bool) ($attrs['ordered'] ?? false);
        $tag = $ordenada ? 'ol' : 'ul';
        $classeLista = $ordenada ? 'list-decimal' : 'list-disc';

        return "<{$tag} class=\"wp-block-list {$classeLista} pl-6 my-4 space-y-2 text-[var(--ne4x-texto-secundario,#334155)] text-lg\">"
            . strip_tags($conteudo, '<li><strong><em><a><code>')
            . "</{$tag}>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarColunas(string $conteudo, array $attrs): string
    {
        return "<div class=\"wp-block-columns grid grid-cols-1 md:grid-cols-2 gap-6 my-6\">"
            . $conteudo
            . "</div>";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function renderizarAlerta(string $conteudo, array $attrs): string
    {
        $tipo = (string) ($attrs['type'] ?? 'info');
        $bordaCor = match ($tipo) {
            'sucesso', 'success' => 'border-green-500 bg-green-50 text-green-900',
            'alerta', 'warning' => 'border-amber-500 bg-amber-50 text-amber-900',
            'perigo', 'danger' => 'border-red-500 bg-red-50 text-red-900',
            default => 'border-sky-500 bg-sky-50 text-sky-900',
        };

        return "<div class=\"wp-block-alert p-4 my-6 rounded-lg border-l-4 {$bordaCor} shadow-sm\">"
            . strip_tags($conteudo, '<p><strong><em><a><code>')
            . "</div>";
    }

    /**
     * Calcula o tempo estimado de leitura em minutos com base na contagem de palavras.
     */
    public function calcularTempoLeitura(string $conteudo, int $palavrasPorMinuto = 200): int
    {
        $textoPuro = strip_tags($conteudo);
        // Remove comentários do Gutenberg
        $textoPuro = (string) preg_replace('/<!--\s*\/?[a-z0-9_-]+.*?-->/s', '', $textoPuro);
        $totalPalavras = str_word_count($textoPuro);

        return max(1, (int) ceil($totalPalavras / max(1, $palavrasPorMinuto)));
    }

    /**
     * Extrai um resumo conciso sem tags ou marcações para SEO e listagens.
     */
    public function extrairResumo(string $conteudo, int $limite = 160): string
    {
        $textoPuro = strip_tags($conteudo);
        $textoPuro = (string) preg_replace('/<!--\s*\/?[a-z0-9_-]+.*?-->/s', '', $textoPuro);
        $textoPuro = trim((string) preg_replace('/\s+/', ' ', $textoPuro));

        if (mb_strlen($textoPuro, 'UTF-8') <= $limite) {
            return $textoPuro;
        }

        return mb_substr($textoPuro, 0, $limite, 'UTF-8') . '...';
    }
}

