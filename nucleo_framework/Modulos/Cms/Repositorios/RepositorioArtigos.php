<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Repositorios;

use Nucleo\Modulos\Cms\Modelos\Artigo;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Artigos do CMS.
 */
class RepositorioArtigos extends RepositorioTenantBase
{
    protected string $tabela = 'cms_artigos';

    protected array $camposPermitidos = [
        'categoria_id',
        'titulo',
        'slug',
        'resumo',
        'conteudo',
        'status',
        'publicado_em',
    ];

    /**
     * Localiza um artigo pelo slug dentro do tenant ativo.
     */
    public function buscarPorSlug(string $slug): ?Artigo
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE slug = :slug AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':slug', $slug);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Artigo::deArray($dados) : null;
    }

    /**
     * Lista apenas os artigos com status 'publicado'.
     * 
     * @return list<Artigo>
     */
    public function listarPublicados(int $limite = 20, int $deslocamento = 0): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE status = 'publicado' AND {$this->colunaTenant} = :tenant_id ORDER BY id DESC LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $deslocamento, PDO::PARAM_INT);
        $stmt->execute();

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $l): Artigo => Artigo::deArray($l), $linhas);
    }

    /**
     * Atualiza o status do artigo para publicado e define o timestamp de publicação.
     */
    public function definirPublicado(int $artigoId, string $dataHora): bool
    {
        return $this->atualizar($artigoId, [
            'status' => 'publicado',
            'publicado_em' => $dataHora,
        ]);
    }
}
