<?php

declare(strict_types=1);

namespace Nucleo\I18n;

/**
 * Motor Central de Internacionalização (i18n) em O(1).
 * 
 * Implementa carregamento sob demanda em memória de dicionários PHP puros,
 * normalização de códigos ISO, interpolação de tokens e fallback automático.
 */
class Tradutor
{
    public const IDIOMA_PADRAO = 'pt-BR';

    private static ?self $instancia = null;

    private string $idiomaAtual;

    /**
     * @var array<string, array<string, string>>
     */
    private array $dicionarios = [];

    private string $caminhoDicionarios;

    public function __construct(?string $caminhoDicionarios = null)
    {
        $this->idiomaAtual = self::IDIOMA_PADRAO;
        $this->caminhoDicionarios = $caminhoDicionarios ?? (__DIR__ . DIRECTORY_SEPARATOR . 'Dicionarios' . DIRECTORY_SEPARATOR);
    }

    public static function instancia(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }

        return self::$instancia;
    }

    public function obterIdioma(): string
    {
        return $this->idiomaAtual;
    }

    public function definirIdioma(string $idioma): void
    {
        $this->idiomaAtual = $this->normalizarIdioma($idioma);
    }

    public function normalizarIdioma(string $idioma): string
    {
        $limpo = strtolower(str_replace('_', '-', trim($idioma)));

        if (str_starts_with($limpo, 'pt')) {
            return 'pt-BR';
        }

        if (str_starts_with($limpo, 'en')) {
            return 'en-US';
        }

        if (str_starts_with($limpo, 'es')) {
            return 'es-ES';
        }

        return self::IDIOMA_PADRAO;
    }

    public function injetarTraducao(string $idioma, string $chave, string $valor): void
    {
        $codigoNormalizado = $this->normalizarIdioma($idioma);
        $this->carregarDicionario($codigoNormalizado);
        $this->dicionarios[$codigoNormalizado][$chave] = $valor;
    }

    /**
     * Traduz uma chave com suporte a interpolação e fallback automático.
     * 
     * @param string $chave Chave da tradução (ex: 'menu.painel')
     * @param array<string, mixed> $substituicoes Variáveis para interpolação (:param)
     * @param string|null $idioma Idioma específico opcional
     */
    public function traduzir(string $chave, array $substituicoes = [], ?string $idioma = null): string
    {
        $idiomaAlvo = $idioma !== null ? $this->normalizarIdioma($idioma) : $this->idiomaAtual;

        $this->carregarDicionario($idiomaAlvo);

        // 1. Busca no idioma solicitado
        if (isset($this->dicionarios[$idiomaAlvo][$chave])) {
            return $this->interpolar($this->dicionarios[$idiomaAlvo][$chave], $substituicoes);
        }

        // 2. Fallback para idioma padrão (pt-BR) se diferente do solicitado
        if ($idiomaAlvo !== self::IDIOMA_PADRAO) {
            $this->carregarDicionario(self::IDIOMA_PADRAO);
            if (isset($this->dicionarios[self::IDIOMA_PADRAO][$chave])) {
                return $this->interpolar($this->dicionarios[self::IDIOMA_PADRAO][$chave], $substituicoes);
            }
        }

        // 3. Chave inexistente retorna a própria chave
        return $this->interpolar($chave, $substituicoes);
    }

    private function carregarDicionario(string $idioma): void
    {
        if (isset($this->dicionarios[$idioma])) {
            return;
        }

        $arquivo = $this->caminhoDicionarios . $idioma . '.php';

        if (is_file($arquivo)) {
            $conteudo = require $arquivo;
            if (is_array($conteudo)) {
                $this->dicionarios[$idioma] = $this->achatarDicionario($conteudo);
                return;
            }
        }

        $this->dicionarios[$idioma] = [];
    }

    /**
     * @param array<string, mixed> $array
     * @return array<string, string>
     */
    private function achatarDicionario(array $array, string $prefixo = ''): array
    {
        $resultado = [];

        foreach ($array as $chave => $valor) {
            $chaveCompleta = $prefixo === '' ? (string)$chave : "{$prefixo}.{$chave}";

            if (is_array($valor)) {
                $resultado += $this->achatarDicionario($valor, $chaveCompleta);
            } else {
                $resultado[$chaveCompleta] = (string)$valor;
            }
        }

        return $resultado;
    }

    /**
     * @param array<string, mixed> $substituicoes
     */
    private function interpolar(string $texto, array $substituicoes): string
    {
        if (empty($substituicoes)) {
            return $texto;
        }

        foreach ($substituicoes as $parametro => $valor) {
            $texto = str_replace(':' . $parametro, (string)$valor, $texto);
        }

        return $texto;
    }
}
