@estende('layouts/principal')

@secao('conteudo')
<!-- Métricas de Infraestrutura em Tempo Real -->
<div class="grid-cards">
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.concorrencia')</span>
        <span class="card-valor">50+ req/s</span>
        <span class="card-info">@t('metricas.concorrencia_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.memoria')</span>
        <span class="card-valor">{{ $memoria_atual ?? '2.00' }} MB</span>
        <span class="card-info">@t('metricas.memoria_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.latencia')</span>
        <span class="card-valor">{{ $latencia_ms ?? '0.45' }} ms</span>
        <span class="card-info">@t('metricas.latencia_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.conexoes')</span>
        <span class="card-valor">@t('metricas.conexoes_valor', ['total' => 0])</span>
        <span class="card-info">@t('metricas.conexoes_sub')</span>
    </div>
</div>

<!-- Módulos de Domínio no MySQL (ne4x_banco) -->
<div class="grid-cards" style="margin-top: -12px;">
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-azul);">
        <span class="card-titulo">🏢 SaaS Multi-Tenant</span>
        <span class="card-valor">{{ $modulos['tenants'] ?? 0 }} Empresas</span>
        <span class="card-info"><a href="/api/saas/tenant?tenant=1" style="color: var(--destaque-azul); text-decoration: none;">Ver API Locatário &rarr;</a></span>
    </div>
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-verde);">
        <span class="card-titulo">👥 CRM & Funil</span>
        <span class="card-valor">{{ $modulos['contatos'] ?? 0 }} Contatos</span>
        <span class="card-info"><a href="/api/crm/contatos?tenant=1" style="color: var(--destaque-verde); text-decoration: none;">Ver Contatos &rarr;</a></span>
    </div>
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-roxo);">
        <span class="card-titulo">📦 ERP & Kardex</span>
        <span class="card-valor">{{ $modulos['produtos'] ?? 0 }} Produtos</span>
        <span class="card-info"><a href="/api/erp/produtos?tenant=1" style="color: var(--destaque-roxo); text-decoration: none;">Ver Catálogo &rarr;</a></span>
    </div>
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-alerta);">
        <span class="card-titulo">📰 CMS Conteúdo</span>
        <span class="card-valor">{{ $modulos['artigos'] ?? 0 }} Artigos</span>
        <span class="card-info"><a href="/api/cms/artigos?tenant=1" style="color: var(--destaque-alerta); text-decoration: none;">Ver Artigos &rarr;</a></span>
    </div>
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-azul);">
        <span class="card-titulo">🤖 IA & Agentes</span>
        <span class="card-valor">{{ $modulos['sessoes'] ?? 0 }} Sessões</span>
        <span class="card-info"><a href="/api/ia/sessoes?tenant=1" style="color: var(--destaque-azul); text-decoration: none;">Ver Sessões &rarr;</a></span>
    </div>
    <div class="card-metrica" style="border-left: 4px solid var(--destaque-verde);">
        <span class="card-titulo">📈 Trader & Mercado</span>
        <span class="card-valor">{{ $modulos['ativos'] ?? 0 }} Ativos</span>
        <span class="card-info"><a href="/api/trader/ativos?tenant=1" style="color: var(--destaque-verde); text-decoration: none;">Ver Ativos &rarr;</a></span>
    </div>
</div>

<!-- Tabela de Auditoria e Webhooks Reais -->
<div class="secao-tabela">
    <div class="tabela-header">
        <h2>@t('eventos.titulo')</h2>
        <span style="font-size: 0.8rem; color: var(--texto-secundario);">Persistência MySQL InnoDB (ne4x_banco)</span>
    </div>
    <table class="tabela-dados">
        <thead>
            <tr>
                <th>@t('eventos.origem')</th>
                <th>@t('eventos.tipo')</th>
                <th>@t('eventos.status')</th>
                <th>@t('eventos.cripto')</th>
                <th>@t('eventos.horario')</th>
            </tr>
        </thead>
        <tbody>
            @se(!empty($eventos))
                @paracada($eventos as $ev)
                <tr>
                    <td><strong>{{ $ev['origem'] }}</strong></td>
                    <td>{{ $ev['evento'] }}</td>
                    <td><span style="color: var(--destaque-verde);">● {{ $ev['status'] }}</span></td>
                    <td><code>{{ $ev['metodo_cripto'] }}</code></td>
                    <td>{{ $ev['data_hora'] }}</td>
                </tr>
                @fimparacada
            @senao
                <tr>
                    <td colspan="5" style="text-align: center; color: var(--texto-secundario); padding: 24px;">
                        @t('eventos.vazio')
                    </td>
                </tr>
            @fimse
        </tbody>
    </table>
</div>
@fimsecao
