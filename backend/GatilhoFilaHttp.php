<?php

declare(strict_types=1);

namespace Backend;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Regras\ServicoExecutorFila;

/**
 * Gatilho HTTP Protegido para Processamento de Filas via Web-Cron (cPanel/CloudLinux).
 */
class GatilhoFilaHttp
{
    private ServicoExecutorFila $executor;
    private string $caminhoLock;

    public function __construct(?ServicoExecutorFila $executor = null)
    {
        $this->executor = $executor ?? new ServicoExecutorFila();
        $this->caminhoLock = CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'cron_filas.lock';
    }

    public function processar(Requisicao $requisicao): Resposta
    {
        // 1. Autenticação via segredo de cron em tempo constante
        $tokenEsperado = $_ENV['CRON_SECRET_TOKEN'] ?? 'ne4x_segredo_cron_2026';
        $tokenRecebido = $requisicao->obterCabecalho('x-token-cron') ?? $requisicao->obterParametro('token', '');

        if (!hash_equals($tokenEsperado, (string) $tokenRecebido)) {
            return Resposta::json(['erro' => 'Acesso negado: token de cron inválido.'], 403);
        }

        // 2. Trava atômica (mutex) para prevenir concorrência
        $ponteiroLock = @fopen($this->caminhoLock, 'c+');
        if (!$ponteiroLock || !flock($ponteiroLock, LOCK_EX | LOCK_NB)) {
            return Resposta::json([
                'status' => 'ignorado',
                'mensagem' => 'Outro processo de fila já está em execução no momento.',
            ], 429);
        }

        try {
            $limite = (int) $requisicao->obterParametro('limite', 20);
            $canal = (string) $requisicao->obterParametro('canal', 'padrao');

            $inicio = microtime(true);
            $metricas = $this->executor->processarLote(min(100, max(1, $limite)), $canal);
            $tempoMs = (microtime(true) - $inicio) * 1000;

            return Resposta::json([
                'status' => 'sucesso',
                'canal' => $canal,
                'metricas' => $metricas,
                'tempo_ms' => round($tempoMs, 2),
                'memoria_ram_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            ]);
        } finally {
            flock($ponteiroLock, LOCK_UN);
            fclose($ponteiroLock);
        }
    }
}
