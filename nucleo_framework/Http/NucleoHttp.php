<?php

declare(strict_types=1);

namespace Nucleo\Http;

use Throwable;
use Nucleo\Comum\ExcecaoRotaNaoEncontrada;
use Nucleo\Comum\ExcecaoSeguranca;
use Backend\Middlewares\AutorizarRota;
use Nucleo\Modulos\Saas\ContextoTenant;

/**
 * Kernel HTTP do ne4x-framework.
 * 
 * Gerencia o ciclo de vida completo da requisição, medição de métricas
 * de infraestrutura (RAM e tempo) e tratamento unificado de falhas.
 */
class NucleoHttp
{
    private Roteador $roteador;
    private array $configApp;

    public function __construct(?Roteador $roteador = null, private ?AutorizarRota $autorizador = null)
    {
        $this->roteador = $roteador ?? new Roteador();
        $this->carregarRotasPadrao();
        
        $caminhoConfig = CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'app.php';
        $this->configApp = is_file($caminhoConfig) ? require $caminhoConfig : [];
    }

    /**
     * Processa a requisição e retorna a resposta encapsulada.
     */
    public function lidar(Requisicao $requisicao): Resposta
    {
        $inicio = microtime(true);
        $correlacao = bin2hex(random_bytes(16));

        try {
            ContextoTenant::limpar();
            $this->autorizador ??= new AutorizarRota();
            $resposta = $this->roteador->despachar($requisicao, $this->autorizador);
            if (ContextoTenant::temTenantAtivo() && !isset($resposta->cabecalhos['Cache-Control'])) {
                $resposta = $resposta->comCabecalhos(['Cache-Control' => 'private, no-store']);
            }
        } catch (ExcecaoRotaNaoEncontrada $e) {
            $resposta = Resposta::json([
                'sucesso' => false,
                'erro' => 'Recurso não encontrado',
                'mensagem' => $e->getMessage(),
                'codigo' => 404,
            ], 404);
        } catch (ExcecaoSeguranca $e) {
            $resposta = Resposta::json([
                'sucesso' => false,
                'erro' => 'Acesso negado',
                'mensagem' => $e->getMessage(),
                'codigo' => 403,
            ], 403);
        } catch (Throwable $e) {
            \Backend\RegistradorHistoricoSistema::registrarEvento('BACKEND', 'ERRO', 'Falha ao processar requisição.', [
                'correlacao' => $correlacao, 'excecao' => $e::class,
            ]);
            $debug = (bool)($this->configApp['debug'] ?? false);

            $resposta = Resposta::json([
                'sucesso' => false,
                'erro' => 'Erro interno do servidor',
                'mensagem' => $debug ? $e->getMessage() : 'Ocorreu um erro ao processar sua solicitação.',
                'detalhes' => $debug ? [
                    'arquivo' => $e->getFile(),
                    'linha' => $e->getLine(),
                ] : null,
                'codigo' => 500,
            ], 500);
        } finally {
            try {
                if (isset($resposta)) {
                    (new \Backend\AuditoriaHttp())->registrar($requisicao, $resposta, $correlacao);
                }
            } finally {
                ContextoTenant::limpar();
            }
        }

        // Telemetria do kernel
        $tempoMs = round((microtime(true) - $inicio) * 1000, 2);
        $memoriaMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        $cabecalhosAdicionais = [
            'X-Request-Id' => $correlacao,
            'X-Tempo-Execucao-Ms' => (string)$tempoMs,
            'X-Memoria-Pico-Mb' => (string)$memoriaMb,
        ];

        return $resposta->comCabecalhos($cabecalhosAdicionais);
    }

    /**
     * Obtém o roteador interno para registro de rotas programáticas.
     */
    public function obterRoteador(): Roteador
    {
        return $this->roteador;
    }

    /**
     * Carrega as rotas declarativas do arquivo de configuração se existir.
     */
    private function carregarRotasPadrao(): void
    {
        $caminhoRotas = CAMINHO_NUCLEO . 'Configuracao' . DIRECTORY_SEPARATOR . 'rotas.php';
        if (is_file($caminhoRotas)) {
            $definidor = require $caminhoRotas;
            if (is_callable($definidor)) {
                $definidor($this->roteador);
            }
        }
    }

}
