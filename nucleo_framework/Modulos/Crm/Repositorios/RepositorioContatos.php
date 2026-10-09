<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Crm\Repositorios;

use Nucleo\Modulos\Crm\Modelos\Contato;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Contatos e Clientes do CRM.
 */
class RepositorioContatos extends RepositorioTenantBase
{
    protected string $tabela = 'crm_contatos';

    protected array $camposPermitidos = [
        'nome',
        'email',
        'telefone',
        'cargo',
        'empresa_nome',
        'status',
    ];

    /**
     * Localiza um contato pelo e-mail dentro do tenant ativo.
     */
    public function buscarPorEmail(string $email): ?Contato
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM {$this->tabela} WHERE email = :email AND {$this->colunaTenant} = :tenant_id LIMIT 1";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->execute();

        $dados = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dados !== false ? Contato::deArray($dados) : null;
    }

    /**
     * Retorna a lista de contatos do tenant convertidos em entidades de domínio.
     * 
     * @return list<Contato>
     */
    public function listarContatos(int $limite = 50, int $deslocamento = 0): array
    {
        $linhas = $this->buscarTodos([], $limite, $deslocamento);
        return array_map(static fn(array $linha): Contato => Contato::deArray($linha), $linhas);
    }
}
