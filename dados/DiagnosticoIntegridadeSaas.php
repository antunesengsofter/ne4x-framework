<?php

declare(strict_types=1);

namespace Dados;

use PDO;

final class DiagnosticoIntegridadeSaas
{
    public function verificar(PDO $pdo): array
    {
        $consultas = [
            'vinculos_usuario_papel' => 'SELECT COUNT(*) FROM usuarios_papeis up
                LEFT JOIN usuarios u ON u.id = up.id_usuario
                LEFT JOIN papeis p ON p.id = up.id_papel AND p.id_tenant = u.id_tenant
                WHERE p.id IS NULL',
            'vinculos_papel_permissao' => 'SELECT COUNT(*) FROM papeis_permissoes pp
                LEFT JOIN papeis p ON p.id = pp.id_papel
                LEFT JOIN permissoes pm ON pm.id = pp.id_permissao
                WHERE p.id IS NULL OR pm.id IS NULL',
            'vinculos_tokens' => 'SELECT COUNT(*) FROM tokens_acesso tok
                LEFT JOIN usuarios u ON u.id = tok.id_usuario AND u.id_tenant = tok.id_tenant
                WHERE u.id IS NULL',
            'vinculos_proprietarios_conversas' => 'SELECT COUNT(*) FROM ia_conversas_proprietarios p
                LEFT JOIN usuarios u ON u.id = p.id_usuario AND u.id_tenant = p.id_tenant
                LEFT JOIN ia_sessoes_chat s ON s.id = p.id_conversa AND s.id_tenant = p.id_tenant
                WHERE u.id IS NULL OR s.id IS NULL',
        ];
        return $this->contar($pdo, $consultas);
    }

    public function verificarDominio(PDO $pdo): array
    {
        $relacoes = [
            'assinaturas_clientes' => ['com_assinaturas', 'id_cliente', 'crm_contatos'],
            'negocios_contatos' => ['crm_negocios', 'contato_id', 'crm_contatos'],
            'movimentacoes_produtos' => ['erp_movimentacoes_estoque', 'produto_id', 'erp_produtos'],
            'artigos_categorias' => ['cms_artigos', 'categoria_id', 'cms_categorias'],
            'mensagens_conversas' => ['ia_mensagens_chat', 'sessao_id', 'ia_sessoes_chat'],
            'candles_ativos' => ['trader_candles', 'ativo_id', 'trader_ativos'],
        ];
        $consultas = [];
        foreach ($relacoes as $nome => [$filho, $chave, $pai]) {
            $consultas[$nome] = "SELECT COUNT(*) FROM {$filho} f LEFT JOIN {$pai} p
                ON p.id = f.{$chave} AND p.id_tenant = f.id_tenant WHERE p.id IS NULL";
        }
        foreach (['usuarios', 'papeis', 'crm_contatos', 'erp_produtos', 'cms_categorias', 'ia_sessoes_chat', 'trader_ativos'] as $tabela) {
            $consultas[$tabela . '_empresa'] = "SELECT COUNT(*) FROM {$tabela} d
                LEFT JOIN saas_tenants t ON t.id = d.id_tenant WHERE t.id IS NULL";
        }

        return $this->contar($pdo, $consultas);
    }

    private function contar(PDO $pdo, array $consultas): array
    {
        $problemas = [];
        foreach ($consultas as $item => $sql) {
            $problemas[$item] = (int) $pdo->query($sql)->fetchColumn();
        }
        return $problemas;
    }
}
