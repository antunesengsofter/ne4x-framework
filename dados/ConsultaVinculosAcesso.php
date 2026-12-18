<?php

declare(strict_types=1);

namespace Dados;

use DomainException;
use Nucleo\Banco\ConexaoBanco;
use PDO;

final class ConsultaVinculosAcesso
{
    public function papeis(int $empresa, int $usuario): ?array
    {
        $sql = "SELECT u.id AS alvo, p.id AS valor, p.nome_papel AS rotulo, up.id_papel IS NOT NULL AS marcado
                FROM usuarios u
                LEFT JOIN papeis p ON p.id_tenant = u.id_tenant AND p.nome_papel <> 'administrador_empresa'
                LEFT JOIN usuarios_papeis up ON up.id_papel = p.id AND up.id_usuario = u.id AND up.id_tenant = u.id_tenant
                WHERE u.id = :alvo AND u.id_tenant = :empresa
                AND NOT EXISTS (
                    SELECT 1 FROM usuarios_papeis a JOIN papeis admin ON admin.id = a.id_papel
                    WHERE a.id_usuario = u.id AND admin.id_tenant = u.id_tenant AND admin.nome_papel = 'administrador_empresa'
                )
                ORDER BY p.nome_papel, p.id";

        return $this->consultar($sql, $empresa, $usuario);
    }

    public function permissoes(int $empresa, int $papel, array $concediveis): ?array
    {
        $sql = "SELECT p.id AS alvo, pm.nome_permissao AS valor, pm.nome_permissao AS rotulo, pp.id_permissao IS NOT NULL AS marcado
                FROM papeis p LEFT JOIN permissoes pm ON 1 = 1
                LEFT JOIN papeis_permissoes pp ON pp.id_papel = p.id AND pp.id_permissao = pm.id
                WHERE p.id = :alvo AND p.id_tenant = :empresa AND p.nome_papel <> 'administrador_empresa'
                ORDER BY pm.nome_permissao";

        return $this->consultar($sql, $empresa, $papel, $concediveis);
    }

    public static function versao(array $valores): string
    {
        $valores = array_map('strval', $valores);
        sort($valores, SORT_STRING);
        return hash('sha256', json_encode($valores, JSON_THROW_ON_ERROR));
    }

    public static function conferirVersao(?string $esperada, array $atuais): void
    {
        if ($esperada !== null && !hash_equals(self::versao($atuais), $esperada)) {
            throw new DomainException('Os vínculos mudaram desde a leitura. Selecione o registro novamente antes de salvar.');
        }
    }

    private function consultar(string $sql, int $empresa, int $alvo, ?array $concediveis = null): ?array
    {
        $pdo = ConexaoBanco::obterInstancia()->obterPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['empresa' => $empresa, 'alvo' => $alvo]);
        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($linhas === []) {
            return null;
        }

        $atuais = [];
        $opcoes = [];
        $editavel = true;
        foreach ($linhas as $linha) {
            $valor = $linha['valor'];
            if ($valor === null) {
                continue;
            }
            $marcado = (bool) $linha['marcado'];
            if ($marcado) {
                $atuais[] = $valor;
            }
            if ($concediveis !== null && ($valor === '*' || !in_array($valor, $concediveis, true))) {
                $editavel = $editavel && !$marcado;
                continue;
            }
            $opcoes[] = ['valor' => $valor, 'rotulo' => $linha['rotulo'], 'marcado' => $marcado];
        }
        return ['opcoes' => $opcoes, 'versao' => self::versao($atuais), 'editavel' => $editavel];
    }
}
