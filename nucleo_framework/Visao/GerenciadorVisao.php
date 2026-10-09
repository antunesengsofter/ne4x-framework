<?php

declare(strict_types=1);

namespace Nucleo\Visao;

use Nucleo\Comum\ExcecaoFramework;

/**
 * Gerenciador de Ciclo de Vida e Cache de Templates.
 * 
 * Executa compilação inteligente baseada em timestamp (filemtime)
 * e herança de layouts com renderização limpa e isolamento de escopo.
 */
class GerenciadorVisao
{
    private CompiladorVisao $compilador;
    private ?string $layoutPai = null;
    private array $secoes = [];
    private ?string $secaoAtual = null;

    public function __construct(?CompiladorVisao $compilador = null)
    {
        $this->compilador = $compilador ?? new CompiladorVisao();
    }

    /**
     * Renderiza um template a partir de seu identificador de ponto ou barra.
     * Exemplo: 'dashboard.inicio' ou 'dashboard/inicio'.
     */
    public function renderizar(string $identificadorVisao, array $dados = []): string
    {
        $caminhoArquivo = $this->resolverCaminhoArquivo($identificadorVisao);
        if (!is_file($caminhoArquivo)) {
            throw new ExcecaoFramework("Template de visão [{$identificadorVisao}] não encontrado em: {$caminhoArquivo}");
        }

        $caminhoCache = $this->obterCaminhoCache($caminhoArquivo);

        // Compilação disparada apenas se o arquivo fonte tiver sido alterado
        if (!is_file($caminhoCache) || filemtime($caminhoArquivo) > filemtime($caminhoCache)) {
            $codigoFonte = (string)file_get_contents($caminhoArquivo);
            $codigoCompilado = $this->compilador->compilar($codigoFonte);
            file_put_contents($caminhoCache, $codigoCompilado, LOCK_EX);
        }

        // Variáveis utilitárias globais para os templates
        $dados['tradutor'] ??= \Nucleo\I18n\Tradutor::instancia();
        $dados['idiomaAtual'] ??= $dados['tradutor']->obterIdioma();

        // Execução do template com extração de variáveis isolada
        $conteudoFilho = (function () use ($caminhoCache, $dados): string {
            extract($dados, EXTR_SKIP);
            ob_start();
            include $caminhoCache;
            return (string)ob_get_clean();
        })();

        // Se houver herança de tela definida via @estende(...)
        if ($this->layoutPai !== null) {
            $layoutParaRenderizar = $this->layoutPai;
            $this->layoutPai = null; // Previne recursão infinita

            // Se o conteúdo principal não foi envolvido explicitamente em @secao, atribui a 'conteudo'
            if (!isset($this->secoes['conteudo']) && trim($conteudoFilho) !== '') {
                $this->secoes['conteudo'] = $conteudoFilho;
            }

            return $this->renderizar($layoutParaRenderizar, $dados);
        }

        return $conteudoFilho;
    }

    /**
     * Define o layout mestre que o template atual estende.
     */
    public function definirLayout(string $nomeLayout): void
    {
        $this->layoutPai = trim($nomeLayout, "'\"");
    }

    /**
     * Inicia o buffer para captura de uma seção nomeada.
     */
    public function iniciarSecao(string $nomeSecao): void
    {
        $this->secaoAtual = trim($nomeSecao, "'\"");
        ob_start();
    }

    /**
     * Finaliza a captura da seção atual e armazena seu conteúdo.
     */
    public function finalizarSecao(): void
    {
        if ($this->secaoAtual !== null) {
            $this->secoes[$this->secaoAtual] = (string)ob_get_clean();
            $this->secaoAtual = null;
        }
    }

    /**
     * Obtém o conteúdo de uma seção capturada para inserção no layout.
     */
    public function obterSecao(string $nomeSecao, string $padrao = ''): string
    {
        $chave = trim($nomeSecao, "'\"");
        return $this->secoes[$chave] ?? $padrao;
    }

    /**
     * Resolve o caminho físico do arquivo .visao.php.
     */
    private function resolverCaminhoArquivo(string $identificador): string
    {
        $caminhoNormalizado = str_replace(['.', '/'], DIRECTORY_SEPARATOR, trim($identificador, '/'));
        return CAMINHO_NUCLEO . 'Visao' . DIRECTORY_SEPARATOR . 'Telas' . DIRECTORY_SEPARATOR . $caminhoNormalizado . '.visao.php';
    }

    /**
     * Gera o caminho de armazenamento do cache PHP compilado.
     */
    private function obterCaminhoCache(string $caminhoArquivo): string
    {
        $diretorioCache = CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'Visoes' . DIRECTORY_SEPARATOR;
        if (!is_dir($diretorioCache)) {
            mkdir($diretorioCache, 0755, true);
        }

        return $diretorioCache . md5($caminhoArquivo) . '.php';
    }
}
