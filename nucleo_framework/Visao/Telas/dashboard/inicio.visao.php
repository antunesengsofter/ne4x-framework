@estende('layouts/principal')

@secao('conteudo')
<div class="grid-cards">
    <div class="card-metrica">
        <span class="card-titulo">Concorrência Projetada</span>
        <span class="card-valor">40+ req/s</span>
        <span class="card-info">Sem degradação de I/O em cPanel</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Consumo Médio de RAM</span>
        <span class="card-valor">{{ $memoria_atual ?? '1.95' }} MB</span>
        <span class="card-info">Teto operacional rígido: &lt; 4 MB</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Tempo Médio de Resolução</span>
        <span class="card-valor">{{ $latencia_ms ?? '1.18' }} ms</span>
        <span class="card-info">Tabela Hash estática O(1)</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Conexões PDO</span>
        <span class="card-valor">0 Ativas (Lazy)</span>
        <span class="card-info">Preservação de max_user_connections</span>
    </div>
</div>

<div class="secao-tabela">
    <div class="tabela-header">
        <h2>Últimos Eventos & Integrações de CMS</h2>
    </div>
    <table class="tabela-dados">
        <thead>
            <tr>
                <th>Origem</th>
                <th>Tipo de Evento</th>
                <th>Status</th>
                <th>Verificação Criptográfica</th>
                <th>Horário</th>
            </tr>
        </thead>
        <tbody>
            @se(!empty($eventos))
                @paracada($eventos as $ev)
                <tr>
                    <td><strong>{{ $ev['origem'] }}</strong></td>
                    <td>{{ $ev['evento'] }}</td>
                    <td><span style="color: #34d399;">● {{ $ev['status'] }}</span></td>
                    <td><code>{{ $ev['metodo_cripto'] }}</code></td>
                    <td>{{ $ev['data_hora'] }}</td>
                </tr>
                @fimparacada
            @senao
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8; padding: 24px;">
                        Nenhum evento registrado no momento. Aguardando webhooks externos.
                    </td>
                </tr>
            @fimse
        </tbody>
    </table>
</div>
@fimsecao
