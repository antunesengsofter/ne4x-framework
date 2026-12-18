<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;

final class RepositorioIntegracoes
{
    public function autenticar(string $token, string $escopo): ?array
    {
        if (preg_match('/^ne4x_serv_[a-f0-9]{64}$/D', $token) !== 1) {
            return null;
        }

        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            "SELECT t.id, t.slug, t.razao_social, t.plano_id, p.modulos_liberados
             FROM credenciais_integracao c
             JOIN saas_tenants t ON t.id = c.id_tenant
             JOIN saas_planos p ON p.id = t.plano_id
             WHERE c.hash_token = UNHEX(:hash) AND c.escopo = :escopo
             AND c.revogado_em IS NULL AND c.expira_em > UTC_TIMESTAMP() AND t.status = 'ativo'"
        );
        $stmt->execute(['hash' => hash('sha256', $token), 'escopo' => $escopo]);
        $linha = $stmt->fetch();
        return is_array($linha) ? $linha : null;
    }

    public function criar(int $empresa, string $escopo): array
    {
        $token = 'ne4x_serv_' . bin2hex(random_bytes(32));
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'INSERT INTO credenciais_integracao (id_tenant, escopo, hash_token, expira_em)
             VALUES (:empresa, :escopo, UNHEX(:hash), UTC_TIMESTAMP() + INTERVAL 90 DAY)'
        );
        $stmt->execute(['empresa' => $empresa, 'escopo' => $escopo, 'hash' => hash('sha256', $token)]);
        return ['id' => (int) $pdo->lastInsertId(), 'token' => $token];
    }

    public function revogar(int $empresa, int $id): bool
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'UPDATE credenciais_integracao SET revogado_em = UTC_TIMESTAMP()
             WHERE id_tenant = :empresa AND id = :id AND revogado_em IS NULL'
        );
        $stmt->execute(['empresa' => $empresa, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }
}
