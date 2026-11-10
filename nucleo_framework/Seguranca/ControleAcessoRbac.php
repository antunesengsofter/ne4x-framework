<?php

declare(strict_types=1);

namespace Nucleo\Seguranca;

/**
 * Controle de Acesso Baseado em Papéis e Permissões (RBAC).
 * 
 * Resolução com indexação O(1) e cache em tempo de execução.
 */
class ControleAcessoRbac
{
    /**
     * @var array<int, array<string, bool>> Mapeamento: [idUsuario => [permissao => true]]
     */
    private array $mapaPermissoesUsuario = [];

    /**
     * @var array<int, array<string, bool>> Mapeamento: [idUsuario => [papel => true]]
     */
    private array $mapaPapeisUsuario = [];

    /**
     * Verifica se um usuário possui determinada permissão granular.
     */
    public function pode(int $idUsuario, string $permissao): bool
    {
        if (isset($this->mapaPermissoesUsuario[$idUsuario]['*'])) {
            return true; // Superadministrador possui todas as permissões
        }

        return !empty($this->mapaPermissoesUsuario[$idUsuario][$permissao]);
    }

    /**
     * Verifica se o usuário desempenha um papel específico.
     */
    public function temPapel(int $idUsuario, string $papel): bool
    {
        return !empty($this->mapaPapeisUsuario[$idUsuario][$papel]);
    }

    /**
     * Define o conjunto de permissões ativas de um usuário em tempo de execução.
     * 
     * @param array<string> $permissoes
     */
    public function definirPermissoes(int $idUsuario, array $permissoes): void
    {
        $this->mapaPermissoesUsuario[$idUsuario] = [];
        foreach ($permissoes as $permissao) {
            $this->mapaPermissoesUsuario[$idUsuario][$permissao] = true;
        }
    }

    /**
     * Define os papéis atribuídos ao usuário.
     * 
     * @param array<string> $papeis
     */
    public function definirPapeis(int $idUsuario, array $papeis): void
    {
        $this->mapaPapeisUsuario[$idUsuario] = [];
        foreach ($papeis as $papel) {
            $this->mapaPapeisUsuario[$idUsuario][$papel] = true;
        }
    }

    /**
     * Retorna a lista de todas as permissões carregadas para o usuário.
     * 
     * @return array<string>
     */
    public function obterPermissoes(int $idUsuario): array
    {
        return array_keys($this->mapaPermissoesUsuario[$idUsuario] ?? []);
    }

    /**
     * Limpa o cache de RBAC para um usuário ou todos.
     */
    public function limpar(?int $idUsuario = null): void
    {
        if ($idUsuario !== null) {
            unset($this->mapaPermissoesUsuario[$idUsuario], $this->mapaPapeisUsuario[$idUsuario]);
            return;
        }

        $this->mapaPermissoesUsuario = [];
        $this->mapaPapeisUsuario = [];
    }
}

