<?php

declare(strict_types=1);

namespace Backend;

use Nucleo\Http\NucleoHttp;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Mcp\ServidorMcp;
use Throwable;

/**
 * Orquestrador Central de Entrada (Camada main / backend).
 *
 * Exclusivo para inicialização da aplicação, injeção de dependências leve
 * e roteamento HTTP / MCP sem conter SQL ou regras de negócio.
 */
final class OrquestradorMain
{
    private NucleoHttp $nucleoHttp;

    public function __construct(?NucleoHttp $nucleoHttp = null)
    {
        $this->nucleoHttp = $nucleoHttp ?? new NucleoHttp();
    }

    /**
     * Despacha uma requisição HTTP capturada ou simulada com rede de proteção de logs.
     */
    public function despacharHttp(?Requisicao $requisicaoRecebida = null): Resposta
    {
        $requisicaoAtiva = $requisicaoRecebida ?? Requisicao::capturar();

        try {
            return $this->nucleoHttp->lidar($requisicaoAtiva);
        } catch (Throwable $erroCapturado) {
            RegistradorHistoricoSistema::registrarExcecao('BACKEND', $erroCapturado, [
                'metodo' => $requisicaoAtiva->metodo,
                'caminho' => $requisicaoAtiva->caminho,
            ]);

            return Resposta::json([
                'erro' => true,
                'mensagem' => 'Erro interno processado e registrado no histórico do sistema.',
            ], 500);
        }
    }

    /**
     * Cria uma instância configurada do ServidorMcp com injeção de dependências limpa.
     */
    public static function criarServidorMcp(int $identificadorTenant = 1): ServidorMcp
    {
        return new ServidorMcp(
            registro: null,
            tenantId: $identificadorTenant
        );
    }
}

