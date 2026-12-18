<?php

declare(strict_types=1);

namespace Dados;

use DomainException;
use Nucleo\Banco\ConexaoBanco;
use PDO;
use Throwable;

final class RepositorioAdministracao
{
    private const PAPEL_ADMIN = 'administrador_empresa';

    public function usuarios(int $empresa, int $pagina = 1, string $busca = ''): array
    {
        $sql = 'SELECT id, nome, email, status, habilitado_2fa FROM usuarios';
        if ($busca === '') {
            // A paginação simples pode parar no limite sem ordenar todos os usuários da empresa.
            $sql .= ' FORCE INDEX (uk_usuario_empresa) WHERE id_tenant = :empresa';
        } else {
            $sql .= ' WHERE id_tenant = :empresa AND (LOCATE(:nome, nome) > 0 OR LOCATE(:email, email) > 0)';
        }
        $stmt = $this->pdo()->prepare($sql . ' ORDER BY id LIMIT 51 OFFSET :inicio');
        $stmt->bindValue(':empresa', $empresa, PDO::PARAM_INT);
        $stmt->bindValue(':inicio', ($pagina - 1) * 50, PDO::PARAM_INT);
        if ($busca !== '') {
            $stmt->bindValue(':nome', $busca);
            $stmt->bindValue(':email', $busca);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function papeis(int $empresa, int $pagina = 1): array
    {
        $consulta = $this->pdo()->prepare(
            'SELECT id, nome_papel, descricao FROM papeis WHERE id_tenant = :empresa ORDER BY id LIMIT 51 OFFSET :inicio'
        );
        $consulta->bindValue(':empresa', $empresa, PDO::PARAM_INT);
        $consulta->bindValue(':inicio', ($pagina - 1) * 50, PDO::PARAM_INT);
        $consulta->execute();
        return $consulta->fetchAll();
    }

    public function criarUsuario(int $empresa, string $nome, string $email, string $hash): int
    {
        return $this->transacaoEmpresa($empresa, fn (PDO $pdo, int $limite): int =>
            $this->inserirUsuario($pdo, $empresa, $nome, $email, $hash, $limite));
    }

    public function primeiroAdministrador(int $empresa, string $nome, string $email, string $hash): int
    {
        return $this->transacaoEmpresa($empresa, function (PDO $pdo, int $limite) use ($empresa, $nome, $email, $hash): int {
            $existe = $pdo->prepare('SELECT 1 FROM papeis WHERE id_tenant = :empresa AND nome_papel = :papel');
            $existe->execute(['empresa' => $empresa, 'papel' => self::PAPEL_ADMIN]);
            if ($existe->fetchColumn() !== false) {
                throw new DomainException('A empresa já tem um papel de administração inicial.');
            }

            $usuario = $this->inserirUsuario($pdo, $empresa, $nome, $email, $hash, $limite);
            $papel = $this->inserirPapel($pdo, $empresa, self::PAPEL_ADMIN);
            $permissoes = $pdo->prepare(
                "INSERT INTO papeis_permissoes (id_papel, id_permissao)
                 SELECT :papel, id FROM permissoes WHERE nome_permissao <> '*'"
            );
            $permissoes->execute(['papel' => $papel]);
            if ($permissoes->rowCount() === 0) {
                throw new DomainException('Aplique as migrações do catálogo de permissões antes de provisionar.');
            }
            $this->gravarAtribuicao($pdo, $empresa, $usuario, $papel);
            (new ModelosPapeisEmpresa())->criar($pdo, $empresa);
            return $usuario;
        });
    }

    public function criarPapeisIniciais(int $empresa): int
    {
        return $this->transacaoEmpresa($empresa,
            fn (PDO $pdo): int => (new ModelosPapeisEmpresa())->criar($pdo, $empresa));
    }

    public function atualizarUsuario(int $empresa, int $ator, int $usuario, ?string $nome, ?string $email, ?string $status): void
    {
        $this->transacaoEmpresa($empresa, function (PDO $pdo) use ($empresa, $ator, $usuario, $nome, $email, $status): void {
            $this->validarUsuarioComum($pdo, $empresa, $usuario);
            $this->validarDelegacao($empresa, $ator, 'sistema.usuarios.editar',
                $status === null ? [] : ['sistema.usuarios.bloquear']);
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nome = COALESCE(:nome, nome), email = COALESCE(:email, email), status = COALESCE(:status, status)
                 WHERE id = :usuario AND id_tenant = :empresa'
            );
            $stmt->execute(['nome' => $nome, 'email' => $email, 'status' => $status, 'usuario' => $usuario, 'empresa' => $empresa]);
        });
    }

    public function criarPapel(int $empresa, string $nome): int
    {
        if ($nome === self::PAPEL_ADMIN) {
            throw new DomainException('Nome reservado à administração da empresa.');
        }
        return $this->transacaoEmpresa($empresa, fn (PDO $pdo): int => $this->inserirPapel($pdo, $empresa, $nome));
    }

    public function renomearPapel(int $empresa, int $ator, int $papel, string $nome, ?string $nomeAnterior = null): void
    {
        if ($nome === self::PAPEL_ADMIN) {
            throw new DomainException('Nome reservado à administração da empresa.');
        }
        $this->transacaoEmpresa($empresa, function (PDO $pdo) use ($empresa, $ator, $papel, $nome, $nomeAnterior): void {
            $atual = $this->validarPapelComum($pdo, $empresa, $papel);
            $this->validarDelegacao($empresa, $ator, 'sistema.papeis.editar', $this->permissoesPapel($pdo, $papel));
            if ($nomeAnterior !== null && $atual !== $nomeAnterior) {
                throw new DomainException('O nome mudou desde a leitura. Recarregue a página para confirmar o nome atual.');
            }
            $stmt = $pdo->prepare('UPDATE papeis SET nome_papel = :nome WHERE id = :papel AND id_tenant = :empresa');
            $stmt->execute(['nome' => $nome, 'papel' => $papel, 'empresa' => $empresa]);
        });
    }

    public function definirPermissoes(int $empresa, int $ator, int $papel, array $permissoes, ?string $versao = null): array
    {
        return $this->transacaoEmpresa($empresa, function (PDO $pdo) use ($empresa, $ator, $papel, $permissoes, $versao): array {
            $this->validarPapelComum($pdo, $empresa, $papel);
            $concedidas = $this->permissoesPapel($pdo, $papel);
            ConsultaVinculosAcesso::conferirVersao($versao, $concedidas);
            $this->validarDelegacao($empresa, $ator, 'sistema.papeis.editar', array_merge($concedidas, $permissoes));
            $stmt = $pdo->prepare('DELETE FROM papeis_permissoes WHERE id_papel = :papel');
            $stmt->execute(['papel' => $papel]);
            $stmt = $pdo->prepare(
                'INSERT INTO papeis_permissoes (id_papel, id_permissao)
                 SELECT :papel, id FROM permissoes WHERE nome_permissao = :permissao'
            );
            foreach ($permissoes as $permissao) {
                $stmt->execute(['papel' => $papel, 'permissao' => $permissao]);
            }
            return $this->diferencas($concedidas, $permissoes);
        });
    }

    public function definirPapeis(int $empresa, int $ator, int $usuario, array $papeis, ?string $versao = null): array
    {
        return $this->transacaoEmpresa($empresa, function (PDO $pdo) use ($empresa, $ator, $usuario, $papeis, $versao): array {
            $this->validarUsuarioComum($pdo, $empresa, $usuario);
            $consulta = $pdo->prepare(
                'SELECT p.id FROM usuarios_papeis up JOIN papeis p ON p.id = up.id_papel
                 WHERE up.id_usuario = :usuario AND p.id_tenant = :empresa'
            );
            $consulta->execute(['usuario' => $usuario, 'empresa' => $empresa]);
            $atuais = $consulta->fetchAll(PDO::FETCH_COLUMN);
            ConsultaVinculosAcesso::conferirVersao($versao, $atuais);
            $permissoes = [];
            foreach (array_unique(array_merge($atuais, $papeis)) as $papel) {
                $this->validarPapelComum($pdo, $empresa, (int) $papel);
                array_push($permissoes, ...$this->permissoesPapel($pdo, (int) $papel));
            }
            $this->validarDelegacao($empresa, $ator, 'sistema.papeis.atribuir', $permissoes);
            foreach ($atuais as $papel) {
                $stmt = $pdo->prepare('DELETE FROM usuarios_papeis WHERE id_usuario = :usuario AND id_papel = :papel');
                $stmt->execute(['usuario' => $usuario, 'papel' => $papel]);
            }
            foreach ($papeis as $papel) {
                $this->gravarAtribuicao($pdo, $empresa, $usuario, $papel);
            }
            return $this->diferencas(array_map('intval', $atuais), $papeis);
        });
    }

    private function diferencas(array $anteriores, array $atuais): array
    {
        return [
            'adicionados' => array_values(array_diff($atuais, $anteriores)),
            'removidos' => array_values(array_diff($anteriores, $atuais)),
        ];
    }

    private function transacaoEmpresa(int $empresa, callable $operacao): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $consulta = $pdo->prepare(
                "SELECT pl.limite_usuarios FROM saas_tenants t JOIN saas_planos pl ON pl.id = t.plano_id
                 WHERE t.id = :empresa AND t.status = 'ativo' FOR UPDATE"
            );
            $consulta->execute(['empresa' => $empresa]);
            $limite = $consulta->fetchColumn();
            if ($limite === false) {
                throw new DomainException('Empresa ou plano indisponível.');
            }
            $resultado = $operacao($pdo, (int) $limite);
            $pdo->commit();
            return $resultado;
        } catch (Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }

    private function inserirUsuario(PDO $pdo, int $empresa, string $nome, string $email, string $hash, int $limite): int
    {
        $contagem = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE id_tenant = :empresa');
        $contagem->execute(['empresa' => $empresa]);
        if ($limite !== -1 && (int) $contagem->fetchColumn() >= $limite) {
            throw new DomainException('Limite de usuários do plano atingido.');
        }
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (id_tenant, nome, email, hash_senha) VALUES (:empresa, :nome, :email, :hash)'
        );
        $stmt->execute(['empresa' => $empresa, 'nome' => $nome, 'email' => $email, 'hash' => $hash]);
        return (int) $pdo->lastInsertId();
    }

    private function inserirPapel(PDO $pdo, int $empresa, string $nome): int
    {
        $stmt = $pdo->prepare('INSERT INTO papeis (id_tenant, nome_papel) VALUES (:empresa, :nome)');
        $stmt->execute(['empresa' => $empresa, 'nome' => $nome]);
        return (int) $pdo->lastInsertId();
    }

    private function gravarAtribuicao(PDO $pdo, int $empresa, int $usuario, int $papel): void
    {
        $stmt = $pdo->prepare('INSERT INTO usuarios_papeis (id_tenant, id_usuario, id_papel) VALUES (:empresa, :usuario, :papel)');
        $stmt->execute(['empresa' => $empresa, 'usuario' => $usuario, 'papel' => $papel]);
    }

    private function permissoesPapel(PDO $pdo, int $papel): array
    {
        $stmt = $pdo->prepare(
            'SELECT p.nome_permissao FROM papeis_permissoes pp
             JOIN permissoes p ON p.id = pp.id_permissao WHERE pp.id_papel = :papel'
        );
        $stmt->execute(['papel' => $papel]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private function validarDelegacao(int $empresa, int $ator, string $acao, array $permissoes): void
    {
        $acesso = (new RepositorioSeguranca())->carregarAcesso($ator, $empresa);
        $concedidas = $acesso['permissoes'] ?? [];
        if (!in_array($acao, $concedidas, true) || in_array('*', $permissoes, true) || array_diff($permissoes, $concedidas) !== []) {
            throw new \Nucleo\Comum\ExcecaoSeguranca('A delegação excede as permissões do responsável.');
        }
    }

    private function validarPapelComum(PDO $pdo, int $empresa, int $papel): string
    {
        $stmt = $pdo->prepare('SELECT nome_papel FROM papeis WHERE id_tenant = :empresa AND id = :papel');
        $stmt->execute(['empresa' => $empresa, 'papel' => $papel]);
        $nome = $stmt->fetchColumn();
        if ($nome === false || $nome === self::PAPEL_ADMIN) {
            throw new DomainException('Papel indisponível para alteração.');
        }
        return $nome;
    }

    private function validarUsuarioComum(PDO $pdo, int $empresa, int $usuario): void
    {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM usuarios u WHERE u.id = :usuario AND u.id_tenant = :empresa
             AND NOT EXISTS (
                SELECT 1 FROM usuarios_papeis up JOIN papeis p ON p.id = up.id_papel
                WHERE up.id_usuario = u.id AND p.id_tenant = u.id_tenant AND p.nome_papel = :papel
             )'
        );
        $stmt->execute(['usuario' => $usuario, 'empresa' => $empresa, 'papel' => self::PAPEL_ADMIN]);
        if ($stmt->fetchColumn() === false) {
            throw new DomainException('Usuário indisponível para alteração.');
        }
    }

    private function pdo(): PDO
    {
        return ConexaoBanco::obterInstancia()->obterPdo();
    }
}
