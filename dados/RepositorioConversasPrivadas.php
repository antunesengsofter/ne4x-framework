<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;
use PDO;
use Throwable;

final class RepositorioConversasPrivadas
{
    private function pdo(): PDO
    {
        return ConexaoBanco::obterInstancia()->obterPdo();
    }

    public function listar(int $empresa, int $usuario): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT s.id, s.titulo, s.modelo, s.temperatura FROM ia_conversas_proprietarios p
             JOIN ia_sessoes_chat s ON s.id = p.id_conversa AND s.id_tenant = p.id_tenant
             WHERE p.id_tenant = :empresa AND p.id_usuario = :usuario AND s.ativo = 1
             ORDER BY p.id_conversa DESC LIMIT 20'
        );
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario]);
        return $stmt->fetchAll();
    }

    public function possui(int $empresa, int $usuario, int $conversa): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1 FROM ia_conversas_proprietarios p
             JOIN ia_sessoes_chat s ON s.id = p.id_conversa AND s.id_tenant = p.id_tenant
             WHERE p.id_tenant = :empresa AND p.id_usuario = :usuario AND p.id_conversa = :conversa AND s.ativo = 1'
        );
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario, 'conversa' => $conversa]);
        return $stmt->fetchColumn() !== false;
    }

    public function criar(int $empresa, int $usuario, string $titulo): int
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $sessao = $pdo->prepare('INSERT INTO ia_sessoes_chat (id_tenant, titulo) VALUES (:empresa, :titulo)');
            $sessao->execute(['empresa' => $empresa, 'titulo' => $titulo]);
            $id = (int) $pdo->lastInsertId();
            if (!$this->atribuir($empresa, $usuario, $id)) {
                throw new \DomainException('Empresa ou usuário inválido.');
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }

    public function pendentes(int $empresa, int $depoisDe = 0): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT s.id, s.criado_em FROM ia_sessoes_chat s
             LEFT JOIN ia_conversas_proprietarios p ON p.id_conversa = s.id AND p.id_tenant = s.id_tenant
             WHERE s.id_tenant = :empresa AND s.id > :depois AND p.id_conversa IS NULL
             ORDER BY s.id LIMIT 51'
        );
        $stmt->execute(['empresa' => $empresa, 'depois' => $depoisDe]);
        $dados = $stmt->fetchAll();
        $mais = count($dados) > 50;
        $dados = array_slice($dados, 0, 50);
        return ['conversas' => $dados, 'proximo' => $mais ? (int) $dados[49]['id'] : null];
    }

    public function atribuir(int $empresa, int $usuario, int $conversa): bool
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO ia_conversas_proprietarios (id_tenant, id_conversa, id_usuario)
             SELECT s.id_tenant, s.id, u.id FROM ia_sessoes_chat s
             JOIN usuarios u ON u.id_tenant = s.id_tenant
             WHERE s.id_tenant = :empresa AND u.id = :usuario AND s.id = :conversa
             AND u.status = \'ativo\''
        );
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario, 'conversa' => $conversa]);
        return $stmt->rowCount() === 1;
    }
}
