<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Repositorios;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Cms\Modelos\Categoria;
use PDO;
use Throwable;

/**
 * Repositório Multi-Tenant de Categorias do CMS (POO pt-BR).
 */
class RepositorioCategorias
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

    /**
     * Localiza uma categoria pelo slug dentro do tenant ativo.
     */
    public function buscarPorSlug(string $slug, int $idTenant = 1): ?Categoria
    {
        return $this->obterPorSlug($slug, $idTenant);
    }

    /**
     * Localiza uma categoria pelo slug dentro do tenant ativo.
     */
    public function obterPorSlug(string $slug, int $idTenant = 1): ?Categoria
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM cms_categorias WHERE slug = :slug AND id_tenant = :id_tenant AND excluido_em IS NULL LIMIT 1';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':slug', $slug);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $dados = $stmt->fetch(PDO::FETCH_ASSOC);
            return $dados !== false ? Categoria::deArray($dados) : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_CAT_SLUG', $e, ['slug' => $slug, 'tenant' => $idTenant]);
            return null;
        }
    }

    /**
     * Localiza uma categoria pelo ID.
     */
    public function obterPorId(int $id, int $idTenant = 1): ?Categoria
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM cms_categorias WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL LIMIT 1';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $dados = $stmt->fetch(PDO::FETCH_ASSOC);
            return $dados !== false ? Categoria::deArray($dados) : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_CAT_ID', $e, ['id' => $id, 'tenant' => $idTenant]);
            return null;
        }
    }

    /**
     * Lista todas as categorias pertencentes ao tenant ativo.
     *
     * @return list<Categoria>
     */
    public function listar(int $idTenant = 1): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM cms_categorias WHERE id_tenant = :id_tenant AND excluido_em IS NULL ORDER BY nome ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return array_map(static fn(array $l): Categoria => Categoria::deArray($l), $linhas);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_CAT_LISTAR', $e, ['tenant' => $idTenant]);
            return [];
        }
    }

    /**
     * Alias de compatibilidade com código existente.
     *
     * @return list<Categoria>
     */
    public function listarCategorias(int $idTenant = 1): array
    {
        return $this->listar($idTenant);
    }

    /**
     * Alias para salvar uma nova categoria (compatibilidade).
     *
     * @param array<string, mixed> $dados
     */
    public function inserir(array $dados, int $idTenant = 1): int
    {
        return $this->salvar($dados, $idTenant);
    }

    /**
     * Cria ou atualiza uma categoria.
     *
     * @param array<string, mixed> $dados
     */
    public function salvar(array $dados, int $idTenant = 1): int
    {
        $pdo = $this->conexaoBanco->obterPdo();

        $id = isset($dados['id']) && is_numeric($dados['id']) ? (int) $dados['id'] : 0;
        $nome = trim((string) ($dados['nome'] ?? ''));
        $slug = trim((string) ($dados['slug'] ?? ''));

        if ($slug === '' && $nome !== '') {
            $slug = mb_strtolower($nome, 'UTF-8');
            $slug = (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
            $slug = trim((string) preg_replace('/[^a-z0-9-]+/', '-', $slug), '-');
        }

        $descricao = (string) ($dados['descricao'] ?? '');

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE cms_categorias SET nome = :nome, slug = :slug, descricao = :descricao, atualizado_em = NOW() WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL');
            $stmt->execute([':id' => $id, ':id_tenant' => $idTenant, ':nome' => $nome, ':slug' => $slug, ':descricao' => $descricao]);
            return $id;
        }

        $stmt = $pdo->prepare('INSERT INTO cms_categorias (id_tenant, nome, slug, descricao, criado_em, atualizado_em) VALUES (:id_tenant, :nome, :slug, :descricao, NOW(), NOW())');
        $stmt->execute([':id_tenant' => $idTenant, ':nome' => $nome, ':slug' => $slug, ':descricao' => $descricao]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Exclusão lógica da categoria.
     */
    public function excluirLogicamente(int $id, int $idTenant = 1): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $stmt = $pdo->prepare('UPDATE cms_categorias SET excluido_em = NOW() WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL');
            return $stmt->execute([':id' => $id, ':id_tenant' => $idTenant]) && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_CAT_EXCLUIR', $e, ['id' => $id, 'tenant' => $idTenant]);
            return false;
        }
    }
}
