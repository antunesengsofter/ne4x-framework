<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Repositorios;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Cms\Modelos\Artigo;
use PDO;
use Throwable;

/**
 * Repositório Multi-Tenant de Acesso a Dados de Artigos do CMS (POO pt-BR).
 *
 * Implementa isolamento hermético por id_tenant e exclusão lógica (Soft Delete)
 * através de excluido_em IS NULL.
 */
class RepositorioArtigos
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

    /**
     * Localiza um artigo publicado pelo seu slug dentro do tenant ativo.
     */
    public function buscarPorSlug(string $slug, int $idTenant = 1): ?Artigo
    {
        return $this->obterPorSlug($slug, $idTenant);
    }

    /**
     * Localiza um artigo pelo slug dentro do tenant ativo.
     */
    public function obterPorSlug(string $slug, int $idTenant = 1): ?Artigo
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT a.*, c.nome AS nome_categoria 
                    FROM cms_artigos a
                    LEFT JOIN cms_categorias c ON c.id = a.categoria_id AND c.id_tenant = a.id_tenant
                    WHERE a.slug = :slug 
                      AND a.id_tenant = :id_tenant 
                      AND a.excluido_em IS NULL 
                    LIMIT 1';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':slug', $slug);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $dados = $stmt->fetch(PDO::FETCH_ASSOC);
            return $dados !== false ? Artigo::deArray($dados) : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGO_SLUG', $e, ['slug' => $slug, 'tenant' => $idTenant]);
            return null;
        }
    }

    /**
     * Localiza um artigo pelo ID dentro do tenant ativo.
     */
    public function obterPorId(int $id, int $idTenant = 1): ?Artigo
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM cms_artigos 
                    WHERE id = :id 
                      AND id_tenant = :id_tenant 
                      AND excluido_em IS NULL 
                    LIMIT 1';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $dados = $stmt->fetch(PDO::FETCH_ASSOC);
            return $dados !== false ? Artigo::deArray($dados) : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGO_ID', $e, ['id' => $id, 'tenant' => $idTenant]);
            return null;
        }
    }

    /**
     * Busca artigo por ID retornando array associativo (compatibilidade com suítes legado).
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id, int $idTenant = 1): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT * FROM cms_artigos WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();
            $dados = $stmt->fetch(PDO::FETCH_ASSOC);
            return $dados !== false ? $dados : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGO_BUSCAR_ID', $e, ['id' => $id, 'tenant' => $idTenant]);
            return null;
        }
    }

    /**
     * Alias para inserir um novo artigo (compatibilidade).
     *
     * @param array<string, mixed> $dados
     */
    public function inserir(array $dados, int $idTenant = 1): int
    {
        return $this->salvar($dados, $idTenant);
    }

    /**
     * Define o status do artigo como publicado e atualiza a data de publicação.
     */
    public function definirPublicado(int $artigoId, string $publicadoEm, int $idTenant = 1): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $stmt = $pdo->prepare("UPDATE cms_artigos SET status = 'publicado', publicado_em = :publicado_em, atualizado_em = NOW() WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL");
            return $stmt->execute([
                ':id' => $artigoId,
                ':publicado_em' => $publicadoEm,
                ':id_tenant' => $idTenant,
            ]);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGO_PUBLICAR', $e, ['id' => $artigoId, 'tenant' => $idTenant]);
            return false;
        }
    }

    /**
     * Lista apenas os artigos com status 'publicado'.
     *
     * @return list<Artigo>
     */
    public function listarPublicados(int $idTenant = 1, ?int $categoriaId = null, ?string $termoBusca = null, int $limite = 20, int $offset = 0): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = "SELECT a.* 
                    FROM cms_artigos a
                    WHERE a.status = 'publicado' 
                      AND a.id_tenant = :id_tenant 
                      AND a.excluido_em IS NULL";

            if ($categoriaId !== null && $categoriaId > 0) {
                $sql .= ' AND a.categoria_id = :categoria_id';
            }

            if ($termoBusca !== null && trim($termoBusca) !== '') {
                $sql .= ' AND (a.titulo LIKE :busca OR a.resumo LIKE :busca OR a.conteudo LIKE :busca)';
            }

            $sql .= ' ORDER BY a.publicado_em DESC, a.id DESC LIMIT :limite OFFSET :offset';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            if ($categoriaId !== null && $categoriaId > 0) {
                $stmt->bindValue(':categoria_id', $categoriaId, PDO::PARAM_INT);
            }

            if ($termoBusca !== null && trim($termoBusca) !== '') {
                $stmt->bindValue(':busca', '%' . trim($termoBusca) . '%');
            }

            $stmt->execute();
            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map(static fn(array $l): Artigo => Artigo::deArray($l), $linhas);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGOS_LISTAR', $e, ['tenant' => $idTenant]);
            return [];
        }
    }

    /**
     * Lista todos os artigos para o painel administrativo (incluindo rascunhos).
     *
     * @return list<Artigo>
     */
    public function listarTodosAdmin(int $idTenant = 1, ?string $filtroStatus = null, int $limite = 50, int $offset = 0): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT a.* 
                    FROM cms_artigos a
                    WHERE a.id_tenant = :id_tenant 
                      AND a.excluido_em IS NULL';

            if ($filtroStatus !== null && trim($filtroStatus) !== '') {
                $sql .= ' AND a.status = :status';
            }

            $sql .= ' ORDER BY a.id DESC LIMIT :limite OFFSET :offset';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            if ($filtroStatus !== null && trim($filtroStatus) !== '') {
                $stmt->bindValue(':status', trim($filtroStatus));
            }

            $stmt->execute();
            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map(static fn(array $l): Artigo => Artigo::deArray($l), $linhas);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGOS_ADMIN', $e, ['tenant' => $idTenant]);
            return [];
        }
    }

    /**
     * Cria ou atualiza um artigo do CMS.
     *
     * @param array<string, mixed> $dados
     */
    public function salvar(array $dados, int $idTenant = 1): int
    {
        $pdo = $this->conexaoBanco->obterPdo();

        $id = isset($dados['id']) && is_numeric($dados['id']) ? (int) $dados['id'] : 0;
        $categoriaId = (int) ($dados['categoria_id'] ?? 1);
        $titulo = trim((string) ($dados['titulo'] ?? ''));
        $slug = trim((string) ($dados['slug'] ?? ''));

        if ($slug === '' && $titulo !== '') {
            $slug = $this->gerarSlug($titulo);
        }

        $resumo = (string) ($dados['resumo'] ?? '');
        $imagemDestaque = isset($dados['imagem_destaque']) && trim((string)$dados['imagem_destaque']) !== '' ? trim((string)$dados['imagem_destaque']) : null;
        $autor = trim((string) ($dados['autor'] ?? 'Equipe Ne4x'));
        $tempoLeitura = (int) ($dados['tempo_leitura_minutos'] ?? 3);
        $conteudo = (string) ($dados['conteudo'] ?? '');
        $status = in_array($dados['status'] ?? '', ['rascunho', 'publicado'], true) ? (string) $dados['status'] : 'rascunho';
        $publicadoEm = $status === 'publicado' ? date('Y-m-d H:i:s') : null;

        if ($id > 0) {
            $sql = 'UPDATE cms_artigos SET
                        categoria_id = :categoria_id,
                        titulo = :titulo,
                        slug = :slug,
                        resumo = :resumo,
                        imagem_destaque = :imagem_destaque,
                        autor = :autor,
                        tempo_leitura_minutos = :tempo_leitura_minutos,
                        conteudo = :conteudo,
                        status = :status,
                        publicado_em = COALESCE(:publicado_em, publicado_em),
                        atualizado_em = NOW()
                    WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':id_tenant' => $idTenant,
                ':categoria_id' => $categoriaId,
                ':titulo' => $titulo,
                ':slug' => $slug,
                ':resumo' => $resumo,
                ':imagem_destaque' => $imagemDestaque,
                ':autor' => $autor,
                ':tempo_leitura_minutos' => $tempoLeitura,
                ':conteudo' => $conteudo,
                ':status' => $status,
                ':publicado_em' => $publicadoEm,
            ]);

            return $id;
        }

        $sql = 'INSERT INTO cms_artigos 
                    (id_tenant, categoria_id, titulo, slug, resumo, imagem_destaque, autor, tempo_leitura_minutos, conteudo, status, publicado_em, criado_em, atualizado_em)
                VALUES
                    (:id_tenant, :categoria_id, :titulo, :slug, :resumo, :imagem_destaque, :autor, :tempo_leitura_minutos, :conteudo, :status, :publicado_em, NOW(), NOW())';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_tenant' => $idTenant,
            ':categoria_id' => $categoriaId,
            ':titulo' => $titulo,
            ':slug' => $slug,
            ':resumo' => $resumo,
            ':imagem_destaque' => $imagemDestaque,
            ':autor' => $autor,
            ':tempo_leitura_minutos' => $tempoLeitura,
            ':conteudo' => $conteudo,
            ':status' => $status,
            ':publicado_em' => $publicadoEm,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Realiza a exclusão lógica (Soft Delete) do artigo.
     */
    public function excluirLogicamente(int $id, int $idTenant = 1): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $stmt = $pdo->prepare('UPDATE cms_artigos SET excluido_em = NOW() WHERE id = :id AND id_tenant = :id_tenant AND excluido_em IS NULL');
            return $stmt->execute([':id' => $id, ':id_tenant' => $idTenant]) && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('CMS_ARTIGO_EXCLUIR', $e, ['id' => $id, 'tenant' => $idTenant]);
            return false;
        }
    }

    /**
     * Conta a quantidade de artigos do tenant.
     */
    public function contarArtigos(int $idTenant = 1, ?string $status = null): int
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT COUNT(*) FROM cms_artigos WHERE id_tenant = :id_tenant AND excluido_em IS NULL';
            if ($status !== null && trim($status) !== '') {
                $sql .= ' AND status = :status';
            }

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            if ($status !== null && trim($status) !== '') {
                $stmt->bindValue(':status', trim($status));
            }

            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Gera slug URL-friendly em pt-BR.
     */
    public function gerarSlug(string $texto): string
    {
        $slug = mb_strtolower(trim($texto), 'UTF-8');
        // Remove acentos
        $slug = (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
        $slug = (string) preg_replace('/[^a-z0-9-]+/', '-', $slug);
        return trim($slug, '-');
    }
}
