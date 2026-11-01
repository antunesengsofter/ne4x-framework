<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Repositorios;

use Dados\MigradorConhecimentoVetorial;
use InvalidArgumentException;
use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Ia\VetorBinario;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Busca Vetorial e RAG Híbrido (MySQL FULLTEXT + Vetor Binário).
 *
 * Delega o DDL InnoDB e a busca de deduplicação SHA-256 para Dados\MigradorConhecimentoVetorial.
 */
class RepositorioRagTenant extends RepositorioTenantBase
{
    protected string $tabela = 'ia_conhecimento_vetorial';
    protected string $colunaTenant = 'id_tenant';

    protected array $camposPermitidos = [
        'id_tenant',
        'modulo_origem',
        'referencia_id',
        'titulo',
        'conteudo',
        'hash_sha256',
        'dimensoes',
        'vetor_binario',
        'tokens_estimados',
    ];

    public function __construct(?ConexaoBanco $conexao = null)
    {
        parent::__construct($conexao);
    }

    public static function obterSqlMigracao(): string
    {
        return MigradorConhecimentoVetorial::obterSqlMigracao();
    }

    public function migrarTabela(): void
    {
        $this->pdo()->exec(self::obterSqlMigracao());
    }

    public function trechoJaIndexado(string $moduloOrigem, string $referenciaId, string $hashSha256): bool
    {
        $idExistente = MigradorConhecimentoVetorial::buscarIdPorHashTenant(
            $this->pdo(),
            $this->tabela,
            $this->colunaTenant,
            $this->obterIdTenantAtivo(),
            $moduloOrigem,
            $referenciaId,
            $hashSha256
        );

        return $idExistente !== null;
    }

    /**
     * @param array<int, float|int> $vetorEmbedding
     */
    public function indexarTrecho(
        string $moduloOrigem,
        string $referenciaId,
        string $titulo,
        string $conteudo,
        array $vetorEmbedding
    ): int {
        if ($vetorEmbedding === []) {
            throw new InvalidArgumentException('O vetor de embedding não pode estar vazio.');
        }

        $idTenant = $this->obterIdTenantAtivo();
        $hashSha256 = hash('sha256', $titulo . "\n" . $conteudo);

        $idExistente = MigradorConhecimentoVetorial::buscarIdPorHashTenant(
            $this->pdo(),
            $this->tabela,
            $this->colunaTenant,
            $idTenant,
            $moduloOrigem,
            $referenciaId,
            $hashSha256
        );

        if ($idExistente !== null) {
            return $idExistente;
        }

        $dimensoes = count($vetorEmbedding);
        $vetorBinario = VetorBinario::compactarNormalizado($vetorEmbedding);
        $tokensEstimados = (int) ceil(mb_strlen($titulo . ' ' . $conteudo, 'UTF-8') / 4);

        $sql = "INSERT INTO {$this->tabela}
                ({$this->colunaTenant}, modulo_origem, referencia_id, titulo, conteudo, hash_sha256, dimensoes, vetor_binario, tokens_estimados)
                VALUES (:tenant_id, :modulo, :ref, :titulo, :conteudo, :hash, :dimensoes, :vetor, :tokens)";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':modulo', $moduloOrigem);
        $stmt->bindValue(':ref', $referenciaId);
        $stmt->bindValue(':titulo', $titulo);
        $stmt->bindValue(':conteudo', $conteudo);
        $stmt->bindValue(':hash', $hashSha256);
        $stmt->bindValue(':dimensoes', $dimensoes, PDO::PARAM_INT);
        $stmt->bindValue(':vetor', $vetorBinario, PDO::PARAM_LOB);
        $stmt->bindValue(':tokens', $tokensEstimados, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * @param array<int, float|int> $vetorConsulta
     * @return array<int, array{id: int, modulo: string, referencia_id: string, titulo: string, conteudo: string, similaridade: float}>
     */
    public function buscarContextoHibrido(
        string $termoBusca,
        array $vetorConsulta,
        int $limiteFinal = 5,
        float $limiarCosseno = 0.5,
        ?string $moduloFiltro = null
    ): array {
        $idTenant = $this->obterIdTenantAtivo();
        $vetorConsultaNormalizado = VetorBinario::normalizarL2($vetorConsulta);

        $condicoes = ["{$this->colunaTenant} = :tenant_id"];
        $params = [':tenant_id' => $idTenant];

        if ($moduloFiltro !== null && trim($moduloFiltro) !== '') {
            $condicoes[] = 'modulo_origem = :modulo';
            $params[':modulo'] = $moduloFiltro;
        }

        $termoLimpo = trim(preg_replace('/[+\-><()~*\"@]+/', ' ', $termoBusca) ?? '');
        $temFulltext = mb_strlen($termoLimpo, 'UTF-8') >= 3;

        if ($temFulltext) {
            $sql = "SELECT id, modulo_origem, referencia_id, titulo, conteudo, vetor_binario,
                           MATCH(titulo, conteudo) AGAINST(:termo_score IN BOOLEAN MODE) AS score_ft
                    FROM {$this->tabela}
                    WHERE " . implode(' AND ', $condicoes) . "
                      AND MATCH(titulo, conteudo) AGAINST(:termo_where IN BOOLEAN MODE)
                    ORDER BY score_ft DESC LIMIT 40";
            $params[':termo_score'] = $termoLimpo;
            $params[':termo_where'] = $termoLimpo;
        } else {
            $sql = "SELECT id, modulo_origem, referencia_id, titulo, conteudo, vetor_binario
                    FROM {$this->tabela} WHERE " . implode(' AND ', $condicoes) . " LIMIT 50";
        }

        $stmt = $this->pdo()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $candidatos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($candidatos === [] && $temFulltext) {
            unset($params[':termo_score'], $params[':termo_where']);
            $sqlFallback = "SELECT id, modulo_origem, referencia_id, titulo, conteudo, vetor_binario
                            FROM {$this->tabela} WHERE " . implode(' AND ', $condicoes) . " ORDER BY id DESC LIMIT 50";
            $stmtFallback = $this->pdo()->prepare($sqlFallback);
            foreach ($params as $k => $v) {
                $stmtFallback->bindValue($k, $v);
            }
            $stmtFallback->execute();
            $candidatos = $stmtFallback->fetchAll(PDO::FETCH_ASSOC);
        }

        $resultados = [];
        foreach ($candidatos as $row) {
            $similaridade = VetorBinario::similaridadeRapidaBlob($vetorConsultaNormalizado, (string) $row['vetor_binario']);
            if ($similaridade >= $limiarCosseno) {
                $resultados[] = [
                    'id' => (int) $row['id'],
                    'modulo' => (string) $row['modulo_origem'],
                    'referencia_id' => (string) $row['referencia_id'],
                    'titulo' => (string) $row['titulo'],
                    'conteudo' => (string) $row['conteudo'],
                    'similaridade' => round($similaridade, 4),
                ];
            }
        }

        usort($resultados, static fn(array $a, array $b): int => $b['similaridade'] <=> $a['similaridade']);
        return array_slice($resultados, 0, $limiteFinal);
    }
}
