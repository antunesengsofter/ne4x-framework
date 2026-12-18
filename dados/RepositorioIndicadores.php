<?php

declare(strict_types=1);

namespace Dados;

use Nucleo\Banco\ConexaoBanco;

final class RepositorioIndicadores
{
    private const CONSULTAS = [
        'crm.assinaturas.visualizar' => ['assinaturas', 'com_assinaturas', ' AND excluido_em IS NULL'],
        'crm.contatos.visualizar' => ['contatos', 'crm_contatos', ''],
        'erp.produtos.visualizar' => ['produtos', 'erp_produtos', ''],
        'cms.artigos.visualizar' => ['artigos', 'cms_artigos', ' AND excluido_em IS NULL'],
        'trader.ativos.visualizar' => ['ativos', 'trader_ativos', ''],
    ];

    public function obter(int $empresa, array $modulos, array $permissoes): array
    {
        $sql = [];
        $parametros = [];
        foreach (self::CONSULTAS as $permissao => [$chave, $tabela, $filtro]) {
            if (!in_array(explode('.', $permissao, 2)[0], $modulos, true)
                || !in_array($permissao, $permissoes, true)) {
                continue;
            }
            $sql[] = "SELECT '{$chave}' AS indicador, COUNT(*) AS total FROM {$tabela} WHERE id_tenant = :{$chave}{$filtro}";
            $parametros[$chave] = $empresa;
        }
        if ($sql === []) {
            return [];
        }
        $consulta = ConexaoBanco::obterInstancia()->obterPdo()->prepare(implode(' UNION ALL ', $sql));
        $consulta->execute($parametros);
        return array_map('intval', $consulta->fetchAll(\PDO::FETCH_KEY_PAIR));
    }
}
