<?php

declare(strict_types=1);

namespace Dados;

use Backend\RegistradorHistoricoSistema;
use Nucleo\Banco\ConexaoBanco;
use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Repositório de Acesso a Dados para o Módulo de Contratos e Assinaturas Recorrentes.
 *
 * Implementa persistência estrita em MySQL 8.0+ InnoDB com Prepared Statements,
 * isolamento hermético por locatário (id_tenant) e exclusão lógica (Soft Delete).
 */
class RepositorioAssinaturas
{
    private ConexaoBanco $conexaoBanco;

    public function __construct(?ConexaoBanco $conexaoBanco = null)
    {
        $this->conexaoBanco = $conexaoBanco ?? ConexaoBanco::obterInstancia();
    }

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

    /**
     * Persiste uma nova assinatura recorrente para o locatário.
     *
     * @param array<string, mixed> $dados
     * @throws InvalidArgumentException
     */
    public function salvar(array $dados, int $idTenant): int
    {
        $idCliente = (int)($dados['id_cliente'] ?? 0);
        $tituloPlano = trim((string)($dados['titulo_plano'] ?? ''));
        $valorMensal = (float)($dados['valor_mensal'] ?? 0.0);
        $diaVencimento = (int)($dados['dia_vencimento'] ?? 1);
        $situacao = (string)($dados['situacao'] ?? 'ativa');
        $chavePix = isset($dados['chave_pix']) ? trim((string)$dados['chave_pix']) : null;
        $codigoFaturaPix = isset($dados['codigo_fatura_pix']) ? trim((string)$dados['codigo_fatura_pix']) : null;

        if ($idCliente <= 0) {
            throw new InvalidArgumentException('O cliente contratante é obrigatório.');
        }

        if ($tituloPlano === '') {
            throw new InvalidArgumentException('O título do plano é obrigatório.');
        }

        if ($valorMensal <= 0.0) {
            throw new InvalidArgumentException('O valor mensal deve ser maior que zero.');
        }

        if ($diaVencimento < 1 || $diaVencimento > 31) {
            throw new InvalidArgumentException('O dia de vencimento deve estar entre 1 e 31.');
        }

        if (!in_array($situacao, ['ativa', 'suspensa', 'cancelada'], true)) {
            $situacao = 'ativa';
        }

        $pdo = $this->conexaoBanco->obterPdo();

        $sql = 'INSERT INTO com_assinaturas (
                    id_tenant,
                    id_cliente,
                    titulo_plano,
                    valor_mensal,
                    dia_vencimento,
                    situacao,
                    chave_pix,
                    codigo_fatura_pix
                ) VALUES (
                    :id_tenant,
                    :id_cliente,
                    :titulo_plano,
                    :valor_mensal,
                    :dia_vencimento,
                    :situacao,
                    :chave_pix,
                    :codigo_fatura_pix
                )';

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
        $stmt->bindValue(':titulo_plano', $tituloPlano, PDO::PARAM_STR);
        $stmt->bindValue(':valor_mensal', $valorMensal);
        $stmt->bindValue(':dia_vencimento', $diaVencimento, PDO::PARAM_INT);
        $stmt->bindValue(':situacao', $situacao, PDO::PARAM_STR);
        $stmt->bindValue(':chave_pix', $chavePix, $chavePix !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':codigo_fatura_pix', $codigoFaturaPix, $codigoFaturaPix !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);

        $stmt->execute();
        return (int)$pdo->lastInsertId();
    }

    /**
     * Atualiza dados de uma assinatura existente.
     *
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados, int $idTenant): bool
    {
        $registroExistente = $this->obterPorId($id, $idTenant);
        if ($registroExistente === null) {
            return false;
        }

        $idCliente = isset($dados['id_cliente']) ? (int)$dados['id_cliente'] : (int)$registroExistente['id_cliente'];
        $tituloPlano = isset($dados['titulo_plano']) ? trim((string)$dados['titulo_plano']) : (string)$registroExistente['titulo_plano'];
        $valorMensal = isset($dados['valor_mensal']) ? (float)$dados['valor_mensal'] : (float)$registroExistente['valor_mensal'];
        $diaVencimento = isset($dados['dia_vencimento']) ? (int)$dados['dia_vencimento'] : (int)$registroExistente['dia_vencimento'];
        $situacao = isset($dados['situacao']) ? (string)$dados['situacao'] : (string)$registroExistente['situacao'];
        $chavePix = array_key_exists('chave_pix', $dados) ? (is_string($dados['chave_pix']) ? trim($dados['chave_pix']) : null) : $registroExistente['chave_pix'];
        $codigoFaturaPix = array_key_exists('codigo_fatura_pix', $dados) ? (is_string($dados['codigo_fatura_pix']) ? trim($dados['codigo_fatura_pix']) : null) : $registroExistente['codigo_fatura_pix'];

        if (!in_array($situacao, ['ativa', 'suspensa', 'cancelada'], true)) {
            $situacao = $registroExistente['situacao'];
        }

        $pdo = $this->conexaoBanco->obterPdo();

        $sql = 'UPDATE com_assinaturas SET
                    id_cliente = :id_cliente,
                    titulo_plano = :titulo_plano,
                    valor_mensal = :valor_mensal,
                    dia_vencimento = :dia_vencimento,
                    situacao = :situacao,
                    chave_pix = :chave_pix,
                    codigo_fatura_pix = :codigo_fatura_pix
                WHERE id = :id
                  AND id_tenant = :id_tenant
                  AND excluido_em IS NULL';

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
        $stmt->bindValue(':titulo_plano', $tituloPlano, PDO::PARAM_STR);
        $stmt->bindValue(':valor_mensal', $valorMensal);
        $stmt->bindValue(':dia_vencimento', $diaVencimento, PDO::PARAM_INT);
        $stmt->bindValue(':situacao', $situacao, PDO::PARAM_STR);
        $stmt->bindValue(':chave_pix', $chavePix, $chavePix !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':codigo_fatura_pix', $codigoFaturaPix, $codigoFaturaPix !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Executa exclusão lógica (Soft Delete) marcando excluido_em = NOW().
     */
    public function excluirLogicamente(int $id, int $idTenant): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();

            $sql = 'UPDATE com_assinaturas 
                    SET excluido_em = CURRENT_TIMESTAMP 
                    WHERE id = :id 
                      AND id_tenant = :id_tenant 
                      AND excluido_em IS NULL';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, [
                'metodo' => 'excluirLogicamente',
                'id' => $id,
                'id_tenant' => $idTenant,
            ]);
            return false;
        }
    }

    /**
     * Atualiza os dados de faturamento PIX da assinatura.
     */
    public function atualizarDadosPix(int $id, string $chavePix, string $codigoPix, int $idTenant): bool
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();

            $sql = 'UPDATE com_assinaturas 
                    SET chave_pix = :chave_pix,
                        codigo_fatura_pix = :codigo_pix
                    WHERE id = :id 
                      AND id_tenant = :id_tenant 
                      AND excluido_em IS NULL';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':chave_pix', trim($chavePix), PDO::PARAM_STR);
            $stmt->bindValue(':codigo_pix', trim($codigoPix), PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, [
                'metodo' => 'atualizarDadosPix',
                'id' => $id,
                'id_tenant' => $idTenant,
            ]);
            return false;
        }
    }

    /**
     * Retorna a lista de contatos do CRM disponíveis para vinculação de novas assinaturas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarContatosDisponiveis(int $idTenant): array
    {
        try {
            $pdo = $this->conexaoBanco->obterPdo();
            $sql = 'SELECT id, nome, email, telefone 
                    FROM crm_contatos 
                    WHERE id_tenant = :id_tenant 
                    ORDER BY nome ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':id_tenant', $idTenant, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            RegistradorHistoricoSistema::registrarExcecao('DADOS', $e, [
                'metodo' => 'listarContatosDisponiveis',
                'id_tenant' => $idTenant,
            ]);
            return [];
        }
    }
}

