<?php

declare(strict_types=1);

namespace Nucleo\Http;

use Throwable;
use Nucleo\Comum\ExcecaoRotaNaoEncontrada;
use Nucleo\Comum\ExcecaoSeguranca;
use Nucleo\Comum\ExcecaoFramework;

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

    public function __construct(?Roteador $roteador = null)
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

        try {
            $this->inicializarContextoTenant($requisicao);
            $resposta = $this->roteador->despachar($requisicao);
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
        }

        // Medição e cabeçalhos de telemetria corporativa
        $tempoMs = round((microtime(true) - $inicio) * 1000, 2);
        $memoriaMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        $cabecalhosAdicionais = [
            'X-Tempo-Execucao-Ms' => (string)$tempoMs,
            'X-Memoria-Pico-Mb' => (string)$memoriaMb,
        ];

        return new Resposta(
            conteudo: $resposta->conteudo,
            status: $resposta->status,
            cabecalhos: array_merge($resposta->cabecalhos, $cabecalhosAdicionais)
        );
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

    /**
     * Inicializa o contexto de multi-tenancy se um locatário for identificado na requisição.
     */
    private function inicializarContextoTenant(Requisicao $requisicao): void
     {
         if (!class_exists(\Nucleo\Modulos\Saas\ResolvedorTenant::class) || !class_exists(\Nucleo\Modulos\Saas\ContextoTenant::class)) {
             return;
         }

         try {
             $resolvedor = new \Nucleo\Modulos\Saas\ResolvedorTenant();
             $identificador = $resolvedor->resolverIdentificador($requisicao, true);

             if ($identificador !== null && trim($identificador) !== '') {
                 $repo = new \Nucleo\Modulos\Saas\Repositorios\RepositorioTenants();
                 $tenant = is_numeric($identificador) 
                     ? $repo->buscarEntidadePorId((int)$identificador) 
                     : $repo->buscarPorSlug($identificador);

                 if ($tenant !== null) {
                     \Nucleo\Modulos\Saas\ContextoTenant::definirAtivo(
                         new \Nucleo\Modulos\Saas\ContextoTenant(
                             id: $tenant->id,
                             slug: $tenant->slug,
                             razaoSocial: $tenant->razaoSocial,
                             status: $tenant->status,
                             planoId: $tenant->planoId
                         )
                     );
                 }
             }
         } catch (Throwable) {
             // Ignora falhas de resolução de tenant silenciosamente para rotas públicas
         }
     }
}

