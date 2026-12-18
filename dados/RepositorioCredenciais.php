<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;
use PDO;

final class RepositorioCredenciais
{
    private function pdo(): PDO
    {
        return ConexaoBanco::obterInstancia()->obterPdo();
    }

    public function listar(int $empresa, int $usuario): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, nome_token, escopos, expiracao, revogado_em FROM tokens_acesso
             WHERE id_tenant = :empresa AND id_usuario = :usuario ORDER BY id DESC LIMIT 50'
        );
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario]);
        return $stmt->fetchAll();
    }

    public function revogarPat(int $empresa, int $usuario, int $id): bool
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE tokens_acesso SET revogado_em = NOW()
             WHERE id_tenant = :empresa AND id_usuario = :usuario AND id = :id AND revogado_em IS NULL'
        );
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function revogarJwt(string $jwt, int $expira): void
    {
        $pdo = $this->pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO jwt_revogados (hash_token, expira_epoch) VALUES (UNHEX(:hash), :expira)
             ON DUPLICATE KEY UPDATE expira_epoch = VALUES(expira_epoch)'
        );
        $stmt->execute(['hash' => hash('sha256', $jwt), 'expira' => $expira]);
        $limpeza = $pdo->prepare('DELETE FROM jwt_revogados WHERE expira_epoch <= :agora ORDER BY expira_epoch LIMIT 100');
        $limpeza->execute(['agora' => time()]);
    }
}
