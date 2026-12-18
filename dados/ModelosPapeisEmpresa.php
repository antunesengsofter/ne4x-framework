<?php

declare(strict_types=1);

namespace Dados;

use PDO;

final class ModelosPapeisEmpresa
{
    private const MODELOS = [
        'gestor' => [
            'crm.contatos.visualizar', 'crm.negocios.visualizar', 'crm.assinaturas.visualizar',
            'crm.assinaturas.criar', 'crm.assinaturas.editar', 'erp.produtos.visualizar',
            'erp.estoque.visualizar', 'cms.artigos.visualizar', 'trader.ativos.visualizar', 'trader.resumo.visualizar',
        ],
        'financeiro' => [
            'crm.contatos.visualizar', 'crm.assinaturas.visualizar', 'crm.assinaturas.gerar_pix',
        ],
        'comercial' => ['crm.contatos.visualizar', 'crm.negocios.visualizar', 'crm.assinaturas.visualizar'],
        'editor_cms' => ['cms.artigos.visualizar', 'cms.artigos.criar', 'cms.artigos.editar', 'cms.categorias.visualizar'],
        'publicador_cms' => ['cms.artigos.visualizar', 'cms.artigos.editar', 'cms.artigos.publicar', 'cms.categorias.visualizar'],
        'operador' => [],
        'leitor' => ['crm.contatos.visualizar', 'erp.produtos.visualizar', 'cms.artigos.visualizar', 'trader.ativos.visualizar'],
    ];

    public function criar(PDO $pdo, int $empresa): int
    {
        $buscar = $pdo->prepare('SELECT id FROM papeis WHERE id_tenant = :empresa AND nome_papel = :papel');
        $inserir = $pdo->prepare('INSERT INTO papeis (id_tenant, nome_papel) VALUES (:empresa, :papel)');
        $conceder = $pdo->prepare(
            'INSERT INTO papeis_permissoes (id_papel, id_permissao)
             SELECT :papel, id FROM permissoes WHERE nome_permissao = :permissao'
        );

        $novos = 0;
        foreach (self::MODELOS as $nome => $permissoes) {
            $identidade = ['empresa' => $empresa, 'papel' => $nome];
            $buscar->execute($identidade);
            if ($buscar->fetchColumn() !== false) {
                continue;
            }
            $inserir->execute($identidade);
            $id = (int) $pdo->lastInsertId();
            foreach ($permissoes as $permissao) {
                $conceder->execute(['papel' => $id, 'permissao' => $permissao]);
                if ($conceder->rowCount() !== 1) {
                    throw new \DomainException('Atualize o catálogo de permissões antes de criar modelos de papéis.');
                }
            }
            $novos++;
        }
        return $novos;
    }
}
