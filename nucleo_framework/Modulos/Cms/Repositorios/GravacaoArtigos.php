<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Repositorios;

use Backend\RegistradorHistoricoSistema;
use Throwable;

trait GravacaoArtigos
{
    /**
     * Cria ou atualiza um artigo do CMS.
     *
     * @param array<string, mixed> $dados
     */
    public function salvar(array $dados, int $idTenant = 1, bool $somenteRascunho = false): int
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
        if ($somenteRascunho && $status !== 'rascunho') {
            return 0;
        }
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

            if ($somenteRascunho) {
                $sql .= " AND status = 'rascunho'";
            }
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

            if ($stmt->rowCount() === 0) {
                $atual = $this->obterPorId($id, $idTenant);
                return $atual !== null && (!$somenteRascunho || $atual->status === 'rascunho') ? $id : 0;
            }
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

}
