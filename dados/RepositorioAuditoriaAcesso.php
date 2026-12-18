<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;

final class RepositorioAuditoriaAcesso
{
    public function registrar(array $evento): void
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'INSERT INTO auditoria_acesso (correlacao, evento, status_http, id_tenant, id_usuario, detalhes)
             VALUES (:correlacao, :evento, :status, :empresa, :usuario, :detalhes)'
        );
        $evento['detalhes'] = isset($evento['detalhes']) ? json_encode($evento['detalhes'], JSON_THROW_ON_ERROR) : null;
        $stmt->execute($evento);
    }

    public function listar(int $empresa): array
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'SELECT correlacao, evento, status_http, id_usuario, criado_em, detalhes FROM auditoria_acesso
             WHERE id_tenant = :empresa ORDER BY id DESC LIMIT 100'
        );
        $stmt->execute(['empresa' => $empresa]);
        $eventos = $stmt->fetchAll();
        foreach ($eventos as $indice => $evento) {
            if ($evento['detalhes'] !== null) {
                $eventos[$indice]['detalhes'] = json_decode($evento['detalhes'], true, flags: JSON_THROW_ON_ERROR);
            }
        }
        return $eventos;
    }
}
