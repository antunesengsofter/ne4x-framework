<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Modulos\Saas\ExcecaoLimiteTenant;

final class RepositorioConsumoIa
{
    public function reservar(int $empresa, int $quantidade): int
    {
        if ($quantidade < 1) {
            throw new \InvalidArgumentException('Reserva de IA deve ser positiva.');
        }
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $mes = gmdate('Y-m-01');
        $pdo->beginTransaction();
        try {
            $criar = $pdo->prepare(
                'INSERT INTO ia_consumo_mensal (id_tenant, mes, tokens_reservados)
                 VALUES (:empresa, :mes, 0) ON DUPLICATE KEY UPDATE mes = VALUES(mes)'
            );
            $criar->execute(['empresa' => $empresa, 'mes' => $mes]);
            $reserva = $pdo->prepare(
                "UPDATE ia_consumo_mensal c
                 JOIN saas_tenants t ON t.id = c.id_tenant AND t.status = 'ativo'
                 JOIN saas_planos p ON p.id = t.plano_id
                 SET c.tokens_reservados = c.tokens_reservados + :quantidade
                 WHERE c.id_tenant = :empresa AND c.mes = :mes
                 AND JSON_CONTAINS(p.modulos_liberados, '\"ia\"')
                 AND (p.limite_tokens_ia = -1 OR c.tokens_reservados + :reserva <= p.limite_tokens_ia)"
            );
            $reserva->execute(['empresa' => $empresa, 'mes' => $mes, 'quantidade' => $quantidade, 'reserva' => $quantidade]);
            if ($reserva->rowCount() !== 1) {
                throw new ExcecaoLimiteTenant('Limite mensal de IA indisponível ou atingido.');
            }
            $registro = $pdo->prepare('INSERT INTO ia_reservas_consumo (id_tenant, mes, tokens_previstos) VALUES (:empresa, :mes, :tokens)');
            $registro->execute(['empresa' => $empresa, 'mes' => $mes, 'tokens' => $quantidade]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $id;
        } catch (\Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }

    public function conciliar(int $empresa, int $reserva, int $tokens): bool
    {
        if ($tokens < 0 || $tokens > 4294967295) {
            throw new \InvalidArgumentException('Consumo de IA inválido.');
        }
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare(
            'UPDATE ia_reservas_consumo r
             JOIN ia_consumo_mensal c ON c.id_tenant = r.id_tenant AND c.mes = r.mes
             SET c.tokens_reservados = c.tokens_reservados - r.tokens_previstos + :consumo,
                 r.tokens_confirmados = :confirmados
             WHERE r.id = :reserva AND r.id_tenant = :empresa AND r.tokens_confirmados IS NULL'
        );
        $stmt->execute(['consumo' => $tokens, 'confirmados' => $tokens, 'reserva' => $reserva, 'empresa' => $empresa]);
        return $stmt->rowCount() > 0;
    }
}
