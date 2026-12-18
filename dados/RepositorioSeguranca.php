<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use PDO;
use Throwable;

/**
 * Repositório PDO para Autenticação, Usuários, Tokens e RBAC.
 */
class RepositorioSeguranca
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

    public function carregarAcesso(int $usuario, int $empresa, ?string $hashJwt = null): ?array
    {
        return $this->consultarAcesso($usuario, $empresa, $hashJwt, null);
    }

    public function carregarAcessoNoHost(int $usuario, int $empresa, ?string $hashJwt, string $host): ?array
    {
        return $this->consultarAcesso($usuario, $empresa, $hashJwt, $host);
    }

    private function consultarAcesso(int $usuario, int $empresa, ?string $hashJwt, ?string $host): ?array
    {
        $sql = 'SELECT t.slug, t.razao_social, t.plano_id, pl.modulos_liberados, pm.nome_permissao
             FROM usuarios u
             JOIN saas_tenants t ON t.id = u.id_tenant
             JOIN saas_planos pl ON pl.id = t.plano_id
             LEFT JOIN usuarios_papeis up ON up.id_usuario = u.id
             LEFT JOIN papeis p ON p.id = up.id_papel AND p.id_tenant = u.id_tenant
             LEFT JOIN papeis_permissoes pp ON pp.id_papel = p.id
             LEFT JOIN permissoes pm ON pm.id = pp.id_permissao
             WHERE u.id = :usuario AND u.id_tenant = :empresa AND u.status = \'ativo\' AND t.status = \'ativo\'
             AND NOT EXISTS (SELECT 1 FROM jwt_revogados r WHERE r.hash_token = UNHEX(:jwt))';
        $parametros = ['usuario' => $usuario, 'empresa' => $empresa, 'jwt' => $hashJwt];
        if ($host !== null) {
            $sql .= ' AND NOT EXISTS (
                SELECT 1 FROM saas_dominios d WHERE d.host = :host AND d.id_tenant <> u.id_tenant
            )';
            $parametros['host'] = $host;
        }
        $stmt = $this->conexaoBanco->obterPdo()->prepare($sql);
        $stmt->execute($parametros);
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($linhas === []) {
            return null;
        }
        return $linhas[0] + [
            'modulos' => (array) json_decode($linhas[0]['modulos_liberados'] ?? '[]', true),
            'permissoes' => array_values(array_unique(array_filter(array_column($linhas, 'nome_permissao')))),
        ];
    }

    public function buscarUsuarioPorEmail(string $email, int $idTenant = 1): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM usuarios WHERE email = :email AND id_tenant = :id_tenant LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($registro) ? $registro : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'buscarUsuarioPorEmail']);
            return null;
        }
    }

    public function buscarUsuarioPorId(int $idUsuario, int $idTenant = 1): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT id, id_tenant, nome, email, segredo_2fa, habilitado_2fa, status, criado_em 
                    FROM usuarios WHERE id = :id AND id_tenant = :id_tenant LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($registro) ? $registro : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'buscarUsuarioPorId']);
            return null;
        }
    }

    public function criarUsuario(array $dados): int
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'INSERT INTO usuarios (id_tenant, nome, email, hash_senha, segredo_2fa, habilitado_2fa, status)
                    VALUES (:id_tenant, :nome, :email, :hash_senha, :segredo_2fa, :habilitado_2fa, :status)';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $dados['id_tenant'] ?? 1, PDO::PARAM_INT);
            $stmt->bindValue(':nome', $dados['nome'], PDO::PARAM_STR);
            $stmt->bindValue(':email', $dados['email'], PDO::PARAM_STR);
            $stmt->bindValue(':hash_senha', $dados['hash_senha'], PDO::PARAM_STR);
            $stmt->bindValue(':segredo_2fa', $dados['segredo_2fa'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':habilitado_2fa', (int) ($dados['habilitado_2fa'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':status', $dados['status'] ?? 'ativo', PDO::PARAM_STR);
            $stmt->execute();

            return (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'criarUsuario']);
            return 0;
        }
    }

    public function atualizarSegredo2Fa(int $idUsuario, ?string $segredoBase32, bool $habilitado, int $idTenant = 1): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'UPDATE usuarios SET segredo_2fa = :segredo, habilitado_2fa = :habilitado 
                    WHERE id = :id AND id_tenant = :id_tenant';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':segredo', $segredoBase32, PDO::PARAM_STR);
            $stmt->bindValue(':habilitado', $habilitado ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'atualizarSegredo2Fa']);
            return false;
        }
    }

    public function criarTokenAcesso(int $idUsuario, string $nomeToken, string $hashToken, ?string $escopos, ?string $expiracao, int $idTenant = 1): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'INSERT INTO tokens_acesso (id_tenant, id_usuario, nome_token, hash_token, escopos, expiracao)
                    VALUES (:id_tenant, :id_usuario, :nome_token, :hash_token, :escopos, :expiracao)';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':nome_token', $nomeToken, PDO::PARAM_STR);
            $stmt->bindValue(':hash_token', $hashToken, PDO::PARAM_STR);
            $stmt->bindValue(':escopos', $escopos, PDO::PARAM_STR);
            $stmt->bindValue(':expiracao', $expiracao, PDO::PARAM_STR);

            return $stmt->execute();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'criarTokenAcesso']);
            return false;
        }
    }

    public function buscarTokenAcesso(string $hashToken): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM tokens_acesso WHERE hash_token = :hash_token AND revogado_em IS NULL LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':hash_token', $hashToken, PDO::PARAM_STR);
            $stmt->execute();
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($registro) ? $registro : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'buscarTokenAcesso']);
            return null;
        }
    }

    public function buscarPermissoesUsuario(int $idUsuario, int $idTenant = 1): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT DISTINCT p.nome_permissao 
                    FROM permissoes p
                    INNER JOIN papeis_permissoes pp ON pp.id_permissao = p.id
                    INNER JOIN usuarios_papeis up ON up.id_papel = pp.id_papel
                    INNER JOIN papeis pap ON pap.id = pp.id_papel
                    WHERE up.id_usuario = :id_usuario AND pap.id_tenant = :id_tenant';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'buscarPermissoesUsuario']);
            return [];
        }
    }

    public function buscarPapeisUsuario(int $idUsuario, int $idTenant = 1): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT pap.nome_papel 
                    FROM papeis pap
                    INNER JOIN usuarios_papeis up ON up.id_papel = pap.id
                    WHERE up.id_usuario = :id_usuario AND pap.id_tenant = :id_tenant';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, ['acao' => 'buscarPapeisUsuario']);
            return [];
        }
    }
}

