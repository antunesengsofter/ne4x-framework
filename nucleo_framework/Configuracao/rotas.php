<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;

/**
 * Definição declarativa de rotas do ne4x-framework.
 */
return static function (Roteador $roteador): void {
    // Rota de status e verificação de saúde da infraestrutura
    $roteador->obter('/api/status', static function (Requisicao $req): array {
        return [
            'status' => 'operacional',
            'framework' => 'Framework Corporativo Ágil',
            'versao' => '1.0.0',
            'php' => PHP_VERSION,
            'memoria_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'tempo_servidor' => date('Y-m-d H:i:s'),
        ];
    });

    // Rota estática rápida O(1)
    $roteador->obter('/', static function (Requisicao $req): Resposta {
        return Resposta::html('<h1>Framework Corporativo Ágil — Operacional</h1><p>Núcleo HTTP em tempo constante O(1).</p>');
    });

    // Rota dinâmica com extração de parâmetros
    $roteador->obter('/api/usuarios/{id}', static function (Requisicao $req, array $params): array {
        return [
            'usuario_id' => $params['id'] ?? null,
            'solicitado_em' => date('Y-m-d H:i:s'),
        ];
    });

    // Rota POST com recepção de dados
    $roteador->postar('/api/eco', static function (Requisicao $req): array {
        return [
            'recebido' => $req->obterJson(),
            'dados_post' => $req->dadosPost,
            'sucesso' => true,
        ];
    });
};
