<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

use Nucleo\Armazenamento\Cache\GerenciadorCache;

/**
 * Limitador de Taxa de Requisições (Rate Limiter / Anti-Brute-Force).
 */
class LimitadorRequisicoes
{
    private GerenciadorCache $cache;

    public function __construct(?GerenciadorCache $cache = null)
    {
        $this->cache = $cache ?? GerenciadorCache::instancia();
    }

    /**
     * Verifica se um identificador excedeu o limite de tentativas.
     */
    public function atingiuLimite(string $identificador, int $maximoTentativas = 5, int $janelaSegundos = 60): bool
    {
        $chave = 'throttle_' . hash('sha256', $identificador);
        $dados = $this->cache->obter($chave);

        if (!is_array($dados)) {
            return false;
        }

        return ($dados['tentativas'] ?? 0) >= $maximoTentativas;
    }

    /**
     * Registra uma nova tentativa para o identificador.
     */
    public function registrarTentativa(string $identificador, int $janelaSegundos = 60): int
    {
        $chave = 'throttle_' . hash('sha256', $identificador);
        $dados = $this->cache->obter($chave);

        $agora = time();
        if (!is_array($dados) || $agora > ($dados['expira_em'] ?? 0)) {
            $novosDados = [
                'tentativas' => 1,
                'expira_em' => $agora + $janelaSegundos,
            ];
            $this->cache->definir($chave, $novosDados, $janelaSegundos);
            return 1;
        }

        $dados['tentativas'] = (int) ($dados['tentativas'] ?? 0) + 1;
        $tempoRestante = max(1, $dados['expira_em'] - $agora);
        $this->cache->definir($chave, $dados, $tempoRestante);

        return $dados['tentativas'];
    }

    /**
     * Limpa o contador de tentativas (ex: após login bem-sucedido).
     */
    public function limparTentativas(string $identificador): void
    {
        $chave = 'throttle_' . hash('sha256', $identificador);
        $this->cache->excluir($chave);
    }

    /**
     * Retorna quantos segundos restam até o desbloqueio.
     */
    public function segundosRestantes(string $identificador): int
    {
        $chave = 'throttle_' . hash('sha256', $identificador);
        $dados = $this->cache->obter($chave);

        if (!is_array($dados) || !isset($dados['expira_em'])) {
            return 0;
        }

        return max(0, (int) $dados['expira_em'] - time());
    }
}

