<?php

declare(strict_types=1);

namespace Frontend;

/**
 * Componente de Apresentação Visual da Governança Arquitetural (Camada frontend/).
 *
 * Exclusivo para renderização de componentes de interface (UI) com escape anti-XSS
 * automático via htmlspecialchars, sem acesso a banco de dados ou regras de negócio.
 */
final class PainelGovernancaVisao
{
    /**
     * Renderiza o cartão HTML semântico de status das camadas e métricas de LOC.
     *
     * @param array{
     *   camadas_ativas: array<int, string>,
     *   total_arquivos_auditados: int,
     *   limite_maximo_linhas: int,
     *   status_auditoria: string
     * } $resumoGovernanca
     */
    public static function renderizarCartaoStatus(array $resumoGovernanca): string
    {
        $statusSeguranca = htmlspecialchars(
            (string) ($resumoGovernanca['status_auditoria'] ?? 'APROVADO'),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $totalArquivos = (int) ($resumoGovernanca['total_arquivos_auditados'] ?? 0);
        $tetoLinhas = (int) ($resumoGovernanca['limite_maximo_linhas'] ?? 300);

        $itensCamadasHtml = '';
        foreach ($resumoGovernanca['camadas_ativas'] ?? [] as $nomeCamada) {
            $camadaSegura = htmlspecialchars((string) $nomeCamada, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $itensCamadasHtml .= "<li class=\"ne4x-camada-item\">{$camadaSegura}</li>";
        }

        return <<<HTML
        <section class="ne4x-painel-governanca" data-status="{$statusSeguranca}">
            <header class="ne4x-painel-cabecalho">
                <h2>Governança Arquitetural Determinística</h2>
                <span class="ne4x-badge-status">{$statusSeguranca}</span>
            </header>
            <div class="ne4x-painel-metricas">
                <p>Arquivos Auditados: <strong>{$totalArquivos}</strong> | Teto LOC: <strong>{$tetoLinhas}</strong></p>
                <ul class="ne4x-lista-camadas">{$itensCamadasHtml}</ul>
            </div>
        </section>
        HTML;
    }
}

