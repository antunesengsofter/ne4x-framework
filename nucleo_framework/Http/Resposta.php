<?php

declare(strict_types=1);

namespace Nucleo\Http;

/**
 * Gerenciador e transmissor de Resposta HTTP.
 * 
 * Limpa buffers residuais, injeta cabeçalhos de proteção e despacha
 * saídas em JSON ou HTML sem vazamento de dados.
 */
class Resposta
{
    public function __construct(
        public readonly string $conteudo,
        public readonly int $status = 200,
        public readonly array $cabecalhos = []
    ) {
    }

    /**
     * Cria uma resposta JSON formatada.
     */
    public static function json(array $dados, int $status = 200, array $cabecalhosAdicionais = []): self
    {
        $corpo = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cabecalhos = array_merge([
            'Content-Type' => 'application/json; charset=utf-8',
        ], $cabecalhosAdicionais);

        return new self(
            conteudo: $corpo !== false ? $corpo : '{}',
            status: $status,
            cabecalhos: $cabecalhos
        );
    }

    /**
     * Cria uma resposta HTML.
     */
    public static function html(string $conteudo, int $status = 200, array $cabecalhosAdicionais = []): self
    {
        $cabecalhos = array_merge([
            'Content-Type' => 'text/html; charset=utf-8',
        ], $cabecalhosAdicionais);

        return new self(
            conteudo: $conteudo,
            status: $status,
            cabecalhos: $cabecalhos
        );
    }

    /**
     * Cria uma resposta de redirecionamento HTTP (301/302).
     */
    public static function redirecionar(string $url, int $status = 302): self
    {
        return new self(
            conteudo: '',
            status: $status,
            cabecalhos: ['Location' => $url]
        );
    }

    public function obterCodigoStatus(): int
    {
        return $this->status;
    }

    public function obterCorpo(): string
    {
        return $this->conteudo;
    }

    /**
     * Envia os cabeçalhos e o corpo da resposta para o cliente.
     */
    public function enviar(): void
    {
        // Limpeza de saídas ou warnings acidentais prévios sem destruir o nível do buffer
        if (ob_get_level() > 0) {
            ob_clean();
        }

        if (!headers_sent()) {
            http_response_code($this->status);

            // Cabeçalhos de Segurança Mandatórios
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('X-XSS-Protection: 1; mode=block');

            foreach ($this->cabecalhos as $chave => $valor) {
                header("{$chave}: {$valor}");
            }
        }

        echo $this->conteudo;
    }
}
