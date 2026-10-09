<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia\Repositorios;

use Nucleo\Modulos\Ia\Modelos\MensagemChat;
use Nucleo\Modulos\Ia\Modelos\SessaoChat;
use Nucleo\Modulos\Saas\RepositorioTenantBase;
use PDO;

/**
 * Repositório Multi-Tenant de Sessões e Histórico de Mensagens de IA.
 */
class RepositorioChat extends RepositorioTenantBase
{
    protected string $tabela = 'ia_sessoes_chat';

    protected array $camposPermitidos = [
        'titulo',
        'modelo',
        'temperatura',
        'ativo',
    ];

    /**
     * Cria uma nova sessão de chat isolada para o tenant ativo.
     */
    public function criarSessao(string $titulo, string $modelo = 'gemini-2.5-pro', float $temperatura = 0.7): int
    {
        return (int) $this->inserir([
            'titulo' => $titulo,
            'modelo' => $modelo,
            'temperatura' => $temperatura,
            'ativo' => 1,
        ]);
    }

    /**
     * Lista todas as sessões ativas do tenant.
     * 
     * @return list<SessaoChat>
     */
    public function listarSessoes(int $limite = 20): array
    {
        $linhas = $this->buscarTodos([], $limite, 0);
        return array_map(static fn(array $l): SessaoChat => SessaoChat::deArray($l), $linhas);
    }

    /**
     * Adiciona uma mensagem ao histórico da sessão.
     */
    public function adicionarMensagem(int $sessaoId, string $papel, string $conteudo, int $tokensEstimados = 0): int
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "INSERT INTO ia_mensagens_chat (id_tenant, sessao_id, papel, conteudo, tokens_estimados) 
                VALUES (:tenant_id, :sessao_id, :papel, :conteudo, :tokens)";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':sessao_id', $sessaoId, PDO::PARAM_INT);
        $stmt->bindValue(':papel', $papel);
        $stmt->bindValue(':conteudo', $conteudo);
        $stmt->bindValue(':tokens', $tokensEstimados, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * Lista mensagens da sessão respeitando o isolamento do tenant.
     * 
     * @return list<MensagemChat>
     */
    public function listarMensagens(int $sessaoId, int $limite = 50): array
    {
        $idTenant = $this->obterIdTenantAtivo();
        $sql = "SELECT * FROM ia_mensagens_chat WHERE sessao_id = :sessao_id AND id_tenant = :tenant_id ORDER BY id ASC LIMIT :limite";

        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':sessao_id', $sessaoId, PDO::PARAM_INT);
        $stmt->bindValue(':tenant_id', $idTenant, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $l): MensagemChat => MensagemChat::deArray($l), $linhas);
    }
}
