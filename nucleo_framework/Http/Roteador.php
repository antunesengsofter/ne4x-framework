<?php

declare(strict_types=1);

namespace Nucleo\Http;

use Closure;
use Nucleo\Comum\ExcecaoRotaNaoEncontrada;

/**
 * Roteador de Alta Performance do ne4x-framework.
 * 
 * Utiliza tabela hash para resolução direta O(1) de rotas estáticas
 * e fallback para expressões regulares compiladas em rotas dinâmicas.
 * Opera com ZERO uso de Reflection API para economizar ciclos de CPU.
 */
class Roteador
{
    /** @var array<string, array<string, callable|array>> */
    private array $rotasEstaticas = [
        'GET' => [],
        'POST' => [],
        'PUT' => [],
        'DELETE' => [],
        'PATCH' => [],
    ];

    /** @var array<string, array<int, array{padrao: string, nomesParametros: array<int, string>, acao: callable|array}>> */
    private array $rotasDinamicas = [
        'GET' => [],
        'POST' => [],
        'PUT' => [],
        'DELETE' => [],
        'PATCH' => [],
    ];

    private static ?self $instancia = null;

    /**
     * Retorna uma instância singleton ou reaproveitável do roteador.
     */
    public static function instancia(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }

        return self::$instancia;
    }

    /**
     * Registra uma rota com método GET (português).
     */
    public function obter(string $caminho, callable|array $acao): self
    {
        return $this->adicionar('GET', $caminho, $acao);
    }

    /**
     * Alias em inglês para obter (GET).
     */
    public function get(string $caminho, callable|array $acao): self
    {
        return $this->obter($caminho, $acao);
    }

    /**
     * Registra uma rota com método POST (português).
     */
    public function postar(string $caminho, callable|array $acao): self
    {
        return $this->adicionar('POST', $caminho, $acao);
    }

    /**
     * Alias em inglês para postar (POST).
     */
    public function post(string $caminho, callable|array $acao): self
    {
        return $this->postar($caminho, $acao);
    }

    /**
     * Registra uma rota com método PUT.
     */
    public function put(string $caminho, callable|array $acao): self
    {
        return $this->adicionar('PUT', $caminho, $acao);
    }

    /**
     * Registra uma rota com método DELETE.
     */
    public function delete(string $caminho, callable|array $acao): self
    {
        return $this->adicionar('DELETE', $caminho, $acao);
    }

    /**
     * Registra uma rota com método PATCH.
     */
    public function patch(string $caminho, callable|array $acao): self
    {
        return $this->adicionar('PATCH', $caminho, $acao);
    }

    /**
     * Retorna a lista de rotas estáticas cadastradas na tabela hash O(1).
     *
     * @return array<string, array<string, callable|array>>
     */
    public function obterRotasEstaticas(): array
    {
        return $this->rotasEstaticas;
    }

    /**
     * Retorna a lista de rotas dinâmicas compiladas.
     *
     * @return array<string, array<int, array{padrao: string, nomesParametros: array<int, string>, acao: callable|array}>>
     */
    public function obterRotasDinamicas(): array
    {
        return $this->rotasDinamicas;
    }

    /**
     * Retorna todas as rotas registradas em formato normalizado para inspeção e MCP.
     *
     * @return array<int, array{metodo: string, caminho: string, tipo: string, controlador: string}>
     */
    public function obterTodasRotas(): array
    {
        $lista = [];

        foreach ($this->rotasEstaticas as $metodo => $rotas) {
            foreach ($rotas as $caminho => $acao) {
                $controladorDesc = is_array($acao)
                    ? (is_object($acao[0]) ? get_class($acao[0]) : (string) $acao[0]) . '@' . (string) ($acao[1] ?? '')
                    : 'Closure/Callable';

                $lista[] = [
                    'metodo' => $metodo,
                    'caminho' => $caminho,
                    'tipo' => 'estatica',
                    'controlador' => $controladorDesc,
                ];
            }
        }

        foreach ($this->rotasDinamicas as $metodo => $rotas) {
            foreach ($rotas as $itemRota) {
                $acao = $itemRota['acao'];
                $controladorDesc = is_array($acao)
                    ? (is_object($acao[0]) ? get_class($acao[0]) : (string) $acao[0]) . '@' . (string) ($acao[1] ?? '')
                    : 'Closure/Callable';

                $lista[] = [
                    'metodo' => $metodo,
                    'caminho' => $itemRota['padrao'],
                    'tipo' => 'dinamica',
                    'controlador' => $controladorDesc,
                ];
            }
        }

        return $lista;
    }

    /**
     * Registra uma rota no roteador, segregando estáticas de dinâmicas.
     */
    public function adicionar(string $metodo, string $caminho, callable|array $acao): self
    {
        $metodo = strtoupper($metodo);
        $caminho = '/' . trim($caminho, '/');
        if ($caminho === '//') {
            $caminho = '/';
        }

        // Se contém chaves {parametro}, é uma rota dinâmica
        if (str_contains($caminho, '{')) {
            $nomesParametros = [];
            $padrao = preg_replace_callback('#\{([a-zA-Z0-9_]+)\}#', static function ($matches) use (&$nomesParametros) {
                $nomesParametros[] = $matches[1];
                return '([^/]+)';
            }, $caminho);

            $regexFinal = '#^' . $padrao . '$#u';

            $this->rotasDinamicas[$metodo][] = [
                'padrao' => $regexFinal,
                'nomesParametros' => $nomesParametros,
                'acao' => $acao,
            ];
        } else {
            // Rota estática pura: inserção direta na tabela hash O(1)
            $this->rotasEstaticas[$metodo][$caminho] = $acao;
        }

        return $this;
    }

    /**
     * Despacha a requisição para a ação correspondente sem reflexão.
     * 
     * @throws ExcecaoRotaNaoEncontrada Quando a rota não existir
     */
    public function despachar(Requisicao $requisicao): Resposta
    {
        $metodo = $requisicao->metodo;
        $caminho = $requisicao->caminho;

        // 1. Resolução em Tempo Constante O(1) para Rotas Estáticas
        if (isset($this->rotasEstaticas[$metodo][$caminho])) {
            return $this->executarAcao($this->rotasEstaticas[$metodo][$caminho], $requisicao, []);
        }

        // 2. Resolução Dinâmica com Regex Compilada
        if (!empty($this->rotasDinamicas[$metodo])) {
            foreach ($this->rotasDinamicas[$metodo] as $rota) {
                if (preg_match($rota['padrao'], $caminho, $correspondencias)) {
                    array_shift($correspondencias); // Remove match global
                    $parametros = [];
                    foreach ($rota['nomesParametros'] as $indice => $nome) {
                        $parametros[$nome] = $correspondencias[$indice] ?? '';
                    }

                    return $this->executarAcao($rota['acao'], $requisicao, $parametros);
                }
            }
        }

        throw new ExcecaoRotaNaoEncontrada("Rota [{$metodo}] {$caminho} não encontrada.", 404);
    }

    /**
     * Executa o manipulador da rota de forma direta e sem uso de ReflectionClass.
     */
    private function executarAcao(callable|array $acao, Requisicao $requisicao, array $parametros): Resposta
    {
        $retorno = null;

        if ($acao instanceof Closure || is_callable($acao)) {
            $retorno = $acao($requisicao, $parametros);
        } elseif (is_array($acao) && count($acao) === 2) {
            [$classeOuObjeto, $metodo] = $acao;
            $instancia = is_object($classeOuObjeto) ? $classeOuObjeto : new $classeOuObjeto();
            $retorno = $instancia->$metodo($requisicao, $parametros);
        }

        if ($retorno instanceof Resposta) {
            return $retorno;
        }

        if (is_array($retorno)) {
            return Resposta::json($retorno);
        }

        return Resposta::html((string)$retorno);
    }
}
