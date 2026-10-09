@estende('layouts/principal')

@secao('conteudo')
<div class="grid-cards">
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.concorrencia')</span>
        <span class="card-valor">40+ req/s</span>
        <span class="card-info">@t('metricas.concorrencia_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.memoria')</span>
        <span class="card-valor">{{ $memoria_atual ?? '1.95' }} MB</span>
        <span class="card-info">@t('metricas.memoria_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.latencia')</span>
        <span class="card-valor">{{ $latencia_ms ?? '1.18' }} ms</span>
        <span class="card-info">@t('metricas.latencia_sub')</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">@t('metricas.conexoes')</span>
        <span class="card-valor">@t('metricas.conexoes_valor', ['total' => 0])</span>
        <span class="card-info">@t('metricas.conexoes_sub')</span>
    </div>
</div>

<div class="secao-tabela">
    <div class="tabela-header">
        <h2>@t('eventos.titulo')</h2>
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
