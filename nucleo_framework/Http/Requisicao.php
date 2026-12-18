<?php

declare(strict_types=1);

namespace Nucleo\Http;

/**
 * Objeto imutável de Requisição HTTP.
 * 
 * Captura e higieniza variáveis superglobais, com suporte a decodificação
 * sob demanda (lazy) de payloads JSON para preservar memória.
 */
class Requisicao
{
    private ?array $jsonDecodificado = null;

    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $parametros = [],
        public readonly array $dadosPost = [],
        public readonly array $cabecalhos = [],
        public readonly string $corpoBruto = ''
    ) {
    }

    /**
     * Captura a requisição atual a partir do ambiente global do servidor web.
     */
    public static function capturar(): self
    {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uriCompleta = $_SERVER['REQUEST_URI'] ?? '/';
        $caminho = parse_url($uriCompleta, PHP_URL_PATH) ?: '/';

        // Remoção de prefixos de subpastas comuns em hospedagem compartilhada (ex: /api_app)
        $caminho = preg_replace('#^/api_app(?=/|$)#', '', $caminho) ?: '/';
        if ($caminho === '') {
            $caminho = '/';
        }

        // Captura de cabeçalhos compatível com LiteSpeed e Apache
        $cabecalhos = [];
        if (function_exists('getallheaders')) {
            $todosCabecalhos = getallheaders();
            if (is_array($todosCabecalhos)) {
                foreach ($todosCabecalhos as $chave => $valor) {
                    $cabecalhos[strtolower((string)$chave)] = (string)$valor;
                }
            }
        } else {
            foreach ($_SERVER as $chave => $valor) {
                if (str_starts_with($chave, 'HTTP_')) {
                    $nomeCabecalho = strtolower(str_replace('_', '-', substr($chave, 5)));
                    $cabecalhos[$nomeCabecalho] = (string)$valor;
                }
            }
        }

        $corpoBruto = (string)file_get_contents('php://input');

        return new self(
            metodo: $metodo,
            caminho: $caminho,
            parametros: $_GET,
            dadosPost: $_POST,
            cabecalhos: $cabecalhos,
            corpoBruto: $corpoBruto
        );
    }

    /**
     * Cria uma requisição simulada para testes automatizados e chamadas internas.
     */
    public static function criarSimulada(
        string $metodo,
        string $caminho,
        array $parametros = [],
        array $dadosPost = [],
        array $cabecalhos = [],
        string $corpoBruto = ''
    ): self {
        $cabecalhosNormalizados = [];
        foreach ($cabecalhos as $chave => $valor) {
            $cabecalhosNormalizados[strtolower((string)$chave)] = (string)$valor;
        }

        return new self(
            metodo: strtoupper($metodo),
            caminho: '/' . ltrim($caminho, '/'),
            parametros: $parametros,
            dadosPost: $dadosPost,
            cabecalhos: $cabecalhosNormalizados,
            corpoBruto: $corpoBruto
        );
    }

    /**
     * Decodifica sob demanda (lazy) o corpo em formato JSON.
     */
    public function obterJson(): array
    {
        if ($this->jsonDecodificado !== null) {
            return $this->jsonDecodificado;
        }

        if (trim($this->corpoBruto) === '') {
            $this->jsonDecodificado = [];
            return $this->jsonDecodificado;
        }

        $dados = json_decode($this->corpoBruto, true);
        $this->jsonDecodificado = is_array($dados) ? $dados : [];

        return $this->jsonDecodificado;
    }

    /**
     * Obtém um parâmetro da URL ($_GET) com fallback.
     */
    public function obterParametro(string $chave, mixed $padrao = null): mixed
    {
        return $this->parametros[$chave] ?? $padrao;
    }

    /**
     * Obtém um campo enviado via POST ou JSON com fallback.
     */
    public function obterDado(string $chave, mixed $padrao = null): mixed
    {
        if (isset($this->dadosPost[$chave])) {
            return $this->dadosPost[$chave];
        }

        $json = $this->obterJson();
        return $json[$chave] ?? $padrao;
    }

    /**
     * Obtém o valor de um cabeçalho HTTP sanitizado.
     */
    public function obterCabecalho(string $nome): ?string
    {
        return $this->cabecalhos[strtolower($nome)] ?? null;
    }

    /**
     * Detecta o idioma preferido a partir de query params (?lang=), cookies, headers ou padrão pt-BR.
     */
    public function obterIdiomaPreferido(): string
    {
        $tradutor = \Nucleo\I18n\Tradutor::instancia();

        // 1. Parâmetro explícito na URL (?lang=en-US)
        $parametro = $this->obterParametro('lang');
        if (is_string($parametro) && trim($parametro) !== '') {
            return $tradutor->normalizarIdioma($parametro);
        }

        // 2. Cookie de preferência ne4x_idioma ou ne4x_lang
        $cookieIdioma = $_COOKIE['ne4x_idioma'] ?? $_COOKIE['ne4x_lang'] ?? null;
        if (is_string($cookieIdioma) && trim($cookieIdioma) !== '') {
            return $tradutor->normalizarIdioma($cookieIdioma);
        }
        $cabecalhoCookie = $this->obterCabecalho('cookie');
        if ($cabecalhoCookie !== null && preg_match('/(?:^|;\s*)(?:ne4x_idioma|ne4x_lang)=([^;]+)/', $cabecalhoCookie, $matches)) {
            return $tradutor->normalizarIdioma(urldecode($matches[1]));
        }

        // 3. Cabeçalho Accept-Language enviado pelo navegador
        $acceptLang = $this->obterCabecalho('accept-language');
        if ($acceptLang !== null && trim($acceptLang) !== '') {
            $itens = explode(',', $acceptLang);
            foreach ($itens as $item) {
                $partes = explode(';', trim($item));
                $codigo = trim($partes[0]);
                if ($codigo !== '') {
                    $normalizado = $tradutor->normalizarIdioma($codigo);
                    if (in_array($normalizado, ['pt-BR', 'en-US', 'es-ES'], true)) {
                        return $normalizado;
                    }
                }
            }
        }

        return \Nucleo\I18n\Tradutor::IDIOMA_PADRAO;
    }
}
