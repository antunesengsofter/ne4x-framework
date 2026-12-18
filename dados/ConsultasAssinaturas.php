<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use PDO;
use Throwable;

trait ConsultasAssinaturas
{
    /**
     * Retorna a lista de assinaturas ativas do locatário com dados do cliente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $idTenant, ?string $situacao = null): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();

            $sql = 'SELECT
                        a.id,
                        a.id_tenant,
                        a.id_cliente,
                        c.nome AS nome_cliente,
                        c.email AS email_cliente,
                        a.titulo_plano,
                        a.valor_mensal,
                        a.dia_vencimento,
                        a.situacao,
                        a.chave_pix,
                        a.codigo_fatura_pix,
                        a.criado_em,
                        a.atualizado_em
                    FROM com_assinaturas a
                    LEFT JOIN crm_contatos c ON c.id = a.id_cliente AND c.id_tenant = a.id_tenant
                    WHERE a.id_tenant = :id_tenant
                      AND a.excluido_em IS NULL';

            if ($situacao !== null && trim($situacao) !== '') {
                $sql .= ' AND a.situacao = :situacao';
            }

            $sql .= ' ORDER BY a.id DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);

            if ($situacao !== null && trim($situacao) !== '') {
                $stmt->bindValue(':situacao', trim($situacao), PDO::PARAM_STR);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, [
                'metodo' => 'listar',
                'id_tenant' => $idTenant,
            ]);
            return [];
        }
    }

    /**
     * Obtém uma assinatura por seu identificador único respeitando o locatário.
     *
     * @return array<string, mixed>|null
     */
    public function obterPorId(int $id, int $idTenant): ?array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();

            $sql = 'SELECT
                        a.id,
                        a.id_tenant,
                        a.id_cliente,
                        c.nome AS nome_cliente,
                        c.email AS email_cliente,
                        a.titulo_plano,
                        a.valor_mensal,
                        a.dia_vencimento,
                        a.situacao,
                        a.chave_pix,
                        a.codigo_fatura_pix,
                        a.criado_em,
                        a.atualizado_em
                    FROM com_assinaturas a
                    LEFT JOIN crm_contatos c ON c.id = a.id_cliente AND c.id_tenant = a.id_tenant
                    WHERE a.id = :id
                      AND a.id_tenant = :id_tenant
                      AND a.excluido_em IS NULL
                    LIMIT 1';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return is_array($resultado) ? $resultado : null;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, [
                'metodo' => 'obterPorId',
                'id' => $id,
                'id_tenant' => $idTenant,
            ]);
            return null;
        }
    }

}
