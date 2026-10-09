<?php

declare(strict_types=1);

namespace Nucleo\Integracao;

/**
 * Objeto de Retorno Estruturado para Requisições HTTP.
 */
class ResultadoHttp
{
    public function __construct(
        public readonly bool $sucesso,
        public readonly int $status,
        public readonly string $corpo,
        public readonly array $cabecalhos = [],
        public readonly ?string $erro = null,
        public readonly float $tempoRespostaMs = 0.0
    ) {
    }

    /**
     * Decodifica a resposta JSON com segurança.
     */
    public function obterJson(): array
    {
        if (trim($this->corpo) === '') {
            return [];
        }
        $dados = json_decode($this->corpo, true);
        return is_array($dados) ? $dados : [];
    }
}

/**
 * Cliente cURL Nativo de Baixa Latência para Consumo de CMSs Externos.
 * 
 * Implementa timeouts restritos de 2 a 3 segundos para proteger o pool
 * de processos do LiteSpeed/PHP-FPM contra travamentos causados por lentidão externa.
 */
class ClienteCmsHttp
{
    private int $timeoutConexao;
    private int $timeoutTotal;

    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $caminhoConfig = CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'cms.php';
            $config = is_file($caminhoConfig) ? require $caminhoConfig : [];
        }

        $this->timeoutConexao = (int)($config['timeout_conexao_s'] ?? 2);
        $this->timeoutTotal = (int)($config['timeout_total_s'] ?? 3);
    }

    /**
     * Executa uma requisição GET rápida para endpoints de CMS.
     */
    public function obter(string $url, array $parametros = [], array $cabecalhos = []): ResultadoHttp
    {
        if (!empty($parametros)) {
            $separador = str_contains($url, '?') ? '&' : '?';
            $url .= $separador . http_build_query($parametros);
        }

        return $this->requisitar('GET', $url, [], $cabecalhos);
    }

    /**
     * Executa uma requisição POST com payload JSON.
     */
    public function postar(string $url, array $dados = [], array $cabecalhos = []): ResultadoHttp
    {
        return $this->requisitar('POST', $url, $dados, $cabecalhos);
    }

    /**
     * Método de conveniência com retorno em array associativo para facilidade de uso em tutoriais.
     * 
     * @return array{sucesso: bool, codigo_http: int, dados: array|string, erro: ?string, tempo_ms: float}
     */
    public function solicitar(string $metodo, string $url, array $parametrosOuDados = [], array $cabecalhos = []): array
    {
        $metodoUpper = strtoupper($metodo);
        $resultado = ($metodoUpper === 'GET') 
            ? $this->obter($url, $parametrosOuDados, $cabecalhos)
            : $this->requisitar($metodoUpper, $url, $parametrosOuDados, $cabecalhos);

        return [
            'sucesso' => $resultado->sucesso,
            'codigo_http' => $resultado->status,
            'dados' => $resultado->obterJson() ?: $resultado->corpo,
            'erro' => $resultado->erro,
            'tempo_ms' => $resultado->tempoRespostaMs,
        ];
    }

    /**
     * Executa a requisição cURL com tratamento gracioso de falha e proteção de timeouts.
     */
    public function requisitar(string $metodo, string $url, array $dados = [], array $cabecalhos = []): ResultadoHttp
    {
        $inicio = microtime(true);
        $metodo = strtoupper($metodo);

        $ch = curl_init();
        if ($ch === false) {
            return new ResultadoHttp(
                sucesso: false,
                status: 0,
                corpo: '',
                erro: 'Não foi possível inicializar o manipulador cURL.'
            );
        }

        $cabecalhosFormatados = ['User-Agent: ne4x-framework/1.0 (LiteSpeed/cPanel)'];
        foreach ($cabecalhos as $chave => $valor) {
            $cabecalhosFormatados[] = "{$chave}: {$valor}";
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->timeoutConexao);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutTotal);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if ($metodo === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $payload = json_encode($dados, JSON_UNESCAPED_UNICODE);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload !== false ? $payload : '{}');
            $cabecalhosFormatados[] = 'Content-Type: application/json; charset=utf-8';
        } elseif ($metodo !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $cabecalhosFormatados);

        $resposta = curl_exec($ch);
        $tempoMs = round((microtime(true) - $inicio) * 1000, 2);

        if ($resposta === false) {
            $erroCurl = curl_error($ch);
            curl_close($ch);

            return new ResultadoHttp(
                sucesso: false,
                status: 0,
                corpo: '',
                erro: "Falha de conectividade com CMS ({$erroCurl})",
                tempoRespostaMs: $tempoMs
            );
        }

        $codigoStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $sucesso = $codigoStatus >= 200 && $codigoStatus < 300;

        return new ResultadoHttp(
            sucesso: $sucesso,
            status: $codigoStatus,
            corpo: (string)$resposta,
            erro: $sucesso ? null : "Resposta de status HTTP {$codigoStatus}",
            tempoRespostaMs: $tempoMs
        );
    }
}
