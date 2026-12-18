<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;
use PDOException;

final class RepositorioEventosEmpresa
{
    public function registrar(int $empresa, string $origem, string $evento, array $dados, string $digest): bool
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'INSERT INTO cms_eventos_empresa (id_tenant, origem, evento, dados, digest)
             VALUES (:empresa, :origem, :evento, :dados, UNHEX(:digest))'
        );
        try {
            $stmt->execute([
                'empresa' => $empresa, 'origem' => $origem, 'evento' => $evento,
                'dados' => json_encode($dados, JSON_THROW_ON_ERROR), 'digest' => $digest,
            ]);
        } catch (PDOException $erro) {
            if ((int) ($erro->errorInfo[1] ?? 0) !== 1062) {
                throw $erro;
            }
            return false;
        }
        return true;
    }

    public function listar(int $empresa): array
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'SELECT id, origem, evento, recebido_em FROM cms_eventos_empresa
             WHERE id_tenant = :empresa ORDER BY id DESC LIMIT 20'
        );
        $stmt->execute(['empresa' => $empresa]);
        return $stmt->fetchAll();
    }
}
