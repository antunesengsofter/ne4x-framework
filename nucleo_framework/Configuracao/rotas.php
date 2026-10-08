<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Aplicacao\Controladores\ControladorApiStatus;
use Nucleo\Aplicacao\Controladores\ControladorWebhookCms;

/**
 * Definição Declarativa de Rotas do ne4x-framework.
 * 
 * Rotas estáticas são resolvidas diretamente via tabela hash em O(1),
 * enquanto rotas dinâmicas utilizam padrões pré-compilados.
 */
return static function (Roteador $roteador): void {
    // 1. Rotas Corporativas de Apresentação (Views Server-Driven)
    $roteador->obter('/', [ControladorDashboard::class, 'inicio']);
    $roteador->obter('/painel', [ControladorDashboard::class, 'inicio']);

    // 2. Endpoints de Telemetria e Monitoramento de API
    $roteador->obter('/api/status', [ControladorApiStatus::class, 'status']);

    // 3. Endpoint de Ingestão Desacoplada de Webhooks de CMSs Externos
    $roteador->postar('/api/webhooks/cms', [ControladorWebhookCms::class, 'receber']);

    // 4. Rota Dinâmica com Parâmetros Nomeados
    $roteador->obter('/api/usuarios/{id}', static function (Requisicao $req, array $params): array {
        return [
            'usuario_id' => $params['id'] ?? null,
            'sucesso' => true,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    });

    // 5. Rota POST de eco e testes rápidos
    $roteador->postar('/api/eco', static function (Requisicao $req): array {
        return [
            'recebido' => $req->obterJson(),
            'dados_post' => $req->dadosPost,
            'sucesso' => true,
        ];
    });
};
