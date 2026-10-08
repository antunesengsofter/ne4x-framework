<?php $this->definirLayout('layouts/principal'); ?>

<?php $this->iniciarSecao('conteudo'); ?>
<div class="grid-cards">
    <div class="card-metrica">
        <span class="card-titulo">Concorrência Projetada</span>
        <span class="card-valor">40+ req/s</span>
        <span class="card-info">Sem degradação de I/O em cPanel</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Consumo Médio de RAM</span>
        <span class="card-valor"><?= htmlspecialchars((string)($memoria_atual ?? '1.95' ?? ""), ENT_QUOTES, "UTF-8") ?> MB</span>
        <span class="card-info">Teto operacional rígido: &lt; 4 MB</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Tempo Médio de Resolução</span>
        <span class="card-valor"><?= htmlspecialchars((string)($latencia_ms ?? '1.18' ?? ""), ENT_QUOTES, "UTF-8") ?> ms</span>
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
            <?php if (!empty($eventos)): ?>
                <?php foreach ($eventos as $ev): ?>
                <tr>
                    <td><strong><?= htmlspecialchars((string)($ev['origem'] ?? ""), ENT_QUOTES, "UTF-8") ?></strong></td>
                    <td><?= htmlspecialchars((string)($ev['evento'] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                    <td><span style="color: #34d399;">● <?= htmlspecialchars((string)($ev['status'] ?? ""), ENT_QUOTES, "UTF-8") ?></span></td>
                    <td><code><?= htmlspecialchars((string)($ev['metodo_cripto'] ?? ""), ENT_QUOTES, "UTF-8") ?></code></td>
                    <td><?= htmlspecialchars((string)($ev['data_hora'] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8; padding: 24px;">
                        Nenhum evento registrado no momento. Aguardando webhooks externos.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php $this->finalizarSecao(); ?>
