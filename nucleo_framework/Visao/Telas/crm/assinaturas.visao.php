@estende('layouts.principal')

@secao('conteudo')
<div x-data="moduloAssinaturas()" x-init="inicializar()" class="espaco-modulo">
    <style>
        .espaco-modulo { display: flex; flex-direction: column; gap: 24px; }
        .cabecalho-modulo { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; }
        .cabecalho-titulos h1 { font-size: 1.5rem; font-weight: 700; color: var(--ne4x-texto-primario); margin-bottom: 4px; }
        .cabecalho-titulos p { font-size: 0.875rem; color: var(--ne4x-texto-secundario); }

        .barra-ferramentas { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; background-color: var(--ne4x-bg-card); border: 1px solid var(--ne4x-borda); border-radius: 12px; padding: 12px 16px; }
        .input-busca { flex: 1; min-width: 240px; background-color: var(--ne4x-bg-principal); border: 1px solid var(--ne4x-borda); border-radius: 8px; padding: 8px 14px; font-size: 0.875rem; color: var(--ne4x-texto-primario); }
        .input-busca:focus { outline: none; border-color: var(--ne4x-primaria); }

        .select-filtro { background-color: var(--ne4x-bg-principal); border: 1px solid var(--ne4x-borda); border-radius: 8px; padding: 8px 14px; font-size: 0.875rem; color: var(--ne4x-texto-primario); cursor: pointer; }

        .btn-primario { background-color: var(--ne4x-primaria); color: var(--ne4x-bg-principal); border: none; border-radius: 8px; padding: 10px 18px; font-size: 0.875rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: opacity 0.2s; }
        .btn-primario:hover { opacity: 0.9; }

        .btn-acao { background-color: transparent; border: 1px solid var(--ne4x-borda); color: var(--ne4x-texto-secundario); border-radius: 6px; padding: 4px 10px; font-size: 0.8rem; cursor: pointer; transition: all 0.2s; }
        .btn-acao:hover { background-color: var(--ne4x-bg-card); color: var(--ne4x-texto-primario); }
        .btn-acao-pix { border-color: rgba(52, 211, 153, 0.4); color: var(--ne4x-sucesso); }
        .btn-acao-pix:hover { background-color: rgba(52, 211, 153, 0.1); color: var(--ne4x-sucesso); }
        .btn-acao-perigo { border-color: rgba(239, 68, 68, 0.4); color: var(--ne4x-perigo); }
        .btn-acao-perigo:hover { background-color: rgba(239, 68, 68, 0.1); color: var(--ne4x-perigo); }

        .badge-situacao { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-ativa { background-color: rgba(52, 211, 153, 0.15); color: var(--ne4x-sucesso); border: 1px solid rgba(52, 211, 153, 0.3); }
        .badge-suspensa { background-color: rgba(245, 158, 11, 0.15); color: var(--ne4x-alerta); border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-cancelada { background-color: rgba(239, 68, 68, 0.15); color: var(--ne4x-perigo); border: 1px solid rgba(239, 68, 68, 0.3); }

        /* Modais Semânticos */
        .fundo-modal { position: fixed; inset: 0; background-color: rgba(0, 0, 0, 0.65); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px; backdrop-filter: blur(4px); }
        .caixa-modal { background-color: var(--ne4x-bg-card); border: 1px solid var(--ne4x-borda); border-radius: 14px; width: 100%; max-width: 520px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); overflow: hidden; display: flex; flex-direction: column; }
        .modal-topo { padding: 18px 24px; border-bottom: 1px solid var(--ne4x-borda); display: flex; justify-content: space-between; align-items: center; }
        .modal-topo h3 { font-size: 1.15rem; font-weight: 600; color: var(--ne4x-texto-primario); }
        .modal-corpo { padding: 24px; display: flex; flex-direction: column; gap: 16px; }
        .modal-rodape { padding: 16px 24px; border-top: 1px solid var(--ne4x-borda); display: flex; justify-content: flex-end; gap: 10px; background-color: rgba(0, 0, 0, 0.1); }

        .campo-grupo { display: flex; flex-direction: column; gap: 6px; }
        .campo-grupo label { font-size: 0.8rem; font-weight: 600; color: var(--ne4x-texto-secundario); }
        .campo-input, .campo-select { background-color: var(--ne4x-bg-principal); border: 1px solid var(--ne4x-borda); border-radius: 8px; padding: 10px 12px; font-size: 0.875rem; color: var(--ne4x-texto-primario); }
        .campo-input:focus, .campo-select:focus { outline: none; border-color: var(--ne4x-primaria); }

        /* Toast Reativo */
        .toast-notificacao { position: fixed; bottom: 24px; right: 24px; padding: 12px 20px; border-radius: 8px; color: var(--ne4x-texto-primario); font-size: 0.875rem; font-weight: 600; z-index: 2000; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3); border: 1px solid var(--ne4x-borda); }
        .toast-sucesso { background-color: var(--ne4x-bg-card); border-left: 4px solid var(--ne4x-sucesso); }
        .toast-erro { background-color: var(--ne4x-bg-card); border-left: 4px solid var(--ne4x-perigo); }

        .codigo-pix-area { background-color: var(--ne4x-bg-principal); border: 1px dashed var(--ne4x-borda); border-radius: 8px; padding: 12px; font-family: monospace; font-size: 0.8rem; color: var(--ne4x-primaria); word-break: break-all; max-height: 120px; overflow-y: auto; user-select: all; }
    </style>

    <!-- Cabeçalho do Módulo -->
    <div class="cabecalho-modulo">
        <div class="cabecalho-titulos">
            <h1>@t('assinaturas.titulo_pagina')</h1>
            <p>@t('assinaturas.subtitulo_pagina')</p>
        </div>
        <div>
            <button type="button" @click="abrirModalNovo()" class="btn-primario" id="btn-nova-assinatura">
                <span>➕</span> @t('assinaturas.btn_nova_assinatura')
            </button>
        </div>
    </div>

    <!-- Barra de Ferramentas e Filtros -->
    <div class="barra-ferramentas">
        <input type="text" x-model="termoBusca" placeholder="@t('assinaturas.busca_placeholder')" class="input-busca" id="input-busca-assinaturas">
        <select x-model="filtroSituacao" class="select-filtro" id="select-filtro-situacao">
            <option value="">@t('assinaturas.filtro_todas')</option>
            <option value="ativa">@t('assinaturas.situacao_ativa')</option>
            <option value="suspensa">@t('assinaturas.situacao_suspensa')</option>
            <option value="cancelada">@t('assinaturas.situacao_cancelada')</option>
        </select>
    </div>

    <!-- Tabela Corporativa de Listagem -->
    <div class="secao-tabela">
        <table class="tabela-dados" id="tabela-assinaturas">
            <thead>
                <tr>
                    <th style="width: 60px;">@t('assinaturas.col_id')</th>
                    <th>@t('assinaturas.col_cliente')</th>
                    <th>@t('assinaturas.col_plano')</th>
                    <th>@t('assinaturas.col_valor')</th>
                    <th>@t('assinaturas.col_vencimento')</th>
                    <th>@t('assinaturas.col_situacao')</th>
                    <th style="text-align: right;">@t('assinaturas.col_acoes')</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="item in assinaturasFiltradas" :key="item.id">
                    <tr :id="'linha-assinatura-' + item.id">
                        <td x-text="'#' + item.id" style="font-weight: 600; color: var(--ne4x-texto-secundario);"></td>
                        <td>
                            <div style="font-weight: 600;" x-text="item.nome_cliente || 'Cliente #' + item.id_cliente"></div>
                            <div style="font-size: 0.75rem; color: var(--ne4x-texto-secundario);" x-text="item.email_cliente || '-'"></div>
                        </td>
                        <td style="font-weight: 500;" x-text="item.titulo_plano"></td>
                        <td style="font-weight: 700; color: var(--ne4x-primaria);" x-text="formatarMoeda(item.valor_mensal)"></td>
                        <td>
                            <span style="font-size: 0.85rem;" x-text="formatarDiaVencimento(item.dia_vencimento)"></span>
                        </td>
                        <td>
                            <span :class="'badge-situacao badge-' + item.situacao" x-text="obterRotuloSituacao(item.situacao)"></span>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 6px;">
                                <button type="button" @click="emitirPix(item)" class="btn-acao btn-acao-pix" :title="'@t('assinaturas.acao_gerar_pix')'">
                                    ⚡ @t('assinaturas.acao_gerar_pix')
                                </button>
                                <button type="button" @click="abrirModalEditar(item)" class="btn-acao" :title="'@t('assinaturas.acao_editar')'">
                                    ✏️ @t('assinaturas.acao_editar')
                                </button>
                                <button type="button" @click="abrirModalExcluir(item)" class="btn-acao btn-acao-perigo" :title="'@t('assinaturas.acao_excluir')'">
                                    🗑️ @t('assinaturas.acao_excluir')
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
                <tr x-show="assinaturasFiltradas.length === 0">
                    <td colspan="7" style="text-align: center; padding: 32px; color: var(--ne4x-texto-secundario);">
                        @t('assinaturas.sem_registros')
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Modal: Criar / Editar Assinatura -->
    <div x-show="modalFormularioAberto" x-cloak class="fundo-modal" @keydown.escape.window="modalFormularioAberto = false">
        <div class="caixa-modal" @click.away="modalFormularioAberto = false">
            <div class="modal-topo">
                <h3 x-text="modoEdicao ? '@t('assinaturas.modal_editar_titulo')' : '@t('assinaturas.modal_novo_titulo')'"></h3>
                <button type="button" @click="modalFormularioAberto = false" class="btn-seletor">✕</button>
            </div>
            <form @submit.prevent="salvarAssinatura()">
                <div class="modal-corpo">
                    <div class="campo-grupo">
                        <label for="campo-cliente">@t('assinaturas.label_cliente') *</label>
                        <select id="campo-cliente" x-model.number="form.id_cliente" required class="campo-select">
                            <option value="">@t('assinaturas.selecione_cliente')</option>
                            <?php if (!empty($contatos)): ?>
                                <?php foreach ($contatos as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars((string)$c['nome'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$c['email'], ENT_QUOTES, 'UTF-8') ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="campo-grupo">
                        <label for="campo-plano">@t('assinaturas.label_plano') *</label>
                        <input id="campo-plano" type="text" x-model="form.titulo_plano" required class="campo-input" placeholder="Ex: Assinatura Enterprise Cloud">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div class="campo-grupo">
                            <label for="campo-valor">@t('assinaturas.label_valor') *</label>
                            <input id="campo-valor" type="number" step="0.01" min="0.01" x-model.number="form.valor_mensal" required class="campo-input">
                        </div>
                        <div class="campo-grupo">
                            <label for="campo-vencimento">@t('assinaturas.label_dia_vencimento') *</label>
                            <input id="campo-vencimento" type="number" min="1" max="31" x-model.number="form.dia_vencimento" required class="campo-input">
                        </div>
                    </div>

                    <div class="campo-grupo">
                        <label for="campo-situacao">@t('assinaturas.label_situacao') *</label>
                        <select id="campo-situacao" x-model="form.situacao" class="campo-select">
                            <option value="ativa">@t('assinaturas.situacao_ativa')</option>
                            <option value="suspensa">@t('assinaturas.situacao_suspensa')</option>
                            <option value="cancelada">@t('assinaturas.situacao_cancelada')</option>
                        </select>
                    </div>

                    <div class="campo-grupo">
                        <label for="campo-chave-pix">@t('assinaturas.label_chave_pix')</label>
                        <input id="campo-chave-pix" type="text" x-model="form.chave_pix" class="campo-input" placeholder="financeiro@empresa.com">
                    </div>
                </div>
                <div class="modal-rodape">
                    <button type="button" @click="modalFormularioAberto = false" class="btn-acao">@t('assinaturas.btn_cancelar')</button>
                    <button type="submit" class="btn-primario" id="btn-submit-salvar-assinatura">@t('assinaturas.btn_salvar')</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Confirmar Exclusão (Soft Delete) -->
    <div x-show="modalExcluirAberto" x-cloak class="fundo-modal" @keydown.escape.window="modalExcluirAberto = false">
        <div class="caixa-modal" @click.away="modalExcluirAberto = false">
            <div class="modal-topo">
                <h3>@t('assinaturas.modal_excluir_titulo')</h3>
                <button type="button" @click="modalExcluirAberto = false" class="btn-seletor">✕</button>
            </div>
            <div class="modal-corpo">
                <p style="color: var(--ne4x-texto-secundario); font-size: 0.9rem;" x-text="mensagemConfirmacaoExclusao"></p>
            </div>
            <div class="modal-rodape">
                <button type="button" @click="modalExcluirAberto = false" class="btn-acao">@t('assinaturas.btn_cancelar')</button>
                <button type="button" @click="confirmarExclusao()" class="btn-primario" style="background-color: var(--ne4x-perigo); color: #fff;" id="btn-confirmar-exclusao">
                    @t('assinaturas.btn_confirmar_exclusao')
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Cobrança PIX Gerada -->
    <div x-show="modalPixAberto" x-cloak class="fundo-modal" @keydown.escape.window="modalPixAberto = false">
        <div class="caixa-modal" @click.away="modalPixAberto = false">
            <div class="modal-topo">
                <h3>⚡ @t('assinaturas.modal_pix_titulo')</h3>
                <button type="button" @click="modalPixAberto = false" class="btn-seletor">✕</button>
            </div>
            <div class="modal-corpo">
                <div style="text-align: center; padding: 12px; background: rgba(56, 189, 248, 0.05); border-radius: 8px;">
                    <div style="font-size: 0.85rem; color: var(--ne4x-texto-secundario);" x-text="dadosPix.cliente"></div>
                    <div style="font-size: 1.5rem; font-weight: 700; color: var(--ne4x-primaria);" x-text="formatarMoeda(dadosPix.valor_mensal)"></div>
                    <div style="font-size: 0.8rem; color: var(--ne4x-sucesso);">Chave PIX: <span x-text="dadosPix.chave_pix"></span></div>
                </div>

                <div class="campo-grupo">
                    <label>@t('assinaturas.label_codigo_pix')</label>
                    <div class="codigo-pix-area" x-text="dadosPix.pix_copia_e_cola" id="texto-pix-copia-cola"></div>
                </div>
            </div>
            <div class="modal-rodape">
                <button type="button" @click="copiarCodigoPix()" class="btn-primario" style="background-color: var(--ne4x-sucesso); color: #000;" id="btn-copiar-pix-modal">
                    📋 @t('assinaturas.btn_copiar_pix')
                </button>
                <button type="button" @click="modalPixAberto = false" class="btn-acao">@t('assinaturas.btn_fechar')</button>
            </div>
        </div>
    </div>

    <!-- Toast Reativo -->
    <div x-show="toast.visivel" x-transition x-cloak :class="'toast-notificacao toast-' + toast.tipo" x-text="toast.mensagem" id="toast-assinaturas"></div>
</div>

<script>
function moduloAssinaturas() {
    return {
        assinaturas: <?= json_encode($assinaturas ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        contatos: <?= json_encode($contatos ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        termoBusca: '',
        filtroSituacao: '',
        modalFormularioAberto: false,
        modalExcluirAberto: false,
        modalPixAberto: false,
        modoEdicao: false,
        itemSelecionado: null,
        mensagemConfirmacaoExclusao: '',
        dadosPix: {},
        toast: {
            visivel: false,
            mensagem: '',
            tipo: 'sucesso',
            timeout: null
        },
        form: {
            id: null,
            id_cliente: '',
            titulo_plano: '',
            valor_mensal: 0.00,
            dia_vencimento: 10,
            situacao: 'ativa',
            chave_pix: 'financeiro@acme.com'
        },
        inicializar() {
            // Inicialização reativa
        },
        get assinaturasFiltradas() {
            return this.assinaturas.filter(item => {
                const bateuSituacao = !this.filtroSituacao || item.situacao === this.filtroSituacao;
                const busca = this.termoBusca.toLowerCase().trim();
                if (!busca) return bateuSituacao;

                const plano = (item.titulo_plano || '').toLowerCase();
                const cliente = (item.nome_cliente || '').toLowerCase();
                const email = (item.email_cliente || '').toLowerCase();

                return bateuSituacao && (plano.includes(busca) || cliente.includes(busca) || email.includes(busca));
            });
        },
        formatarMoeda(valor) {
            const num = parseFloat(valor) || 0.0;
            return num.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
        },
        formatarDiaVencimento(dia) {
            return '@t('assinaturas.dia_prefixo')'.replace(':dia', dia || 1);
        },
        obterRotuloSituacao(situacao) {
            const mapa = {
                ativa: '@t('assinaturas.situacao_ativa')',
                suspensa: '@t('assinaturas.situacao_suspensa')',
                cancelada: '@t('assinaturas.situacao_cancelada')'
            };
            return mapa[situacao] || situacao;
        },
        mostrarToast(mensagem, tipo = 'sucesso') {
            this.toast.mensagem = mensagem;
            this.toast.tipo = tipo;
            this.toast.visivel = true;
            if (this.toast.timeout) clearTimeout(this.toast.timeout);
            this.toast.timeout = setTimeout(() => {
                this.toast.visivel = false;
            }, 3500);
        },
        abrirModalNovo() {
            this.modoEdicao = false;
            this.form = {
                id: null,
                id_cliente: this.contatos.length > 0 ? this.contatos[0].id : '',
                titulo_plano: '',
                valor_mensal: 199.00,
                dia_vencimento: 10,
                situacao: 'ativa',
                chave_pix: 'financeiro@acme.com'
            };
            this.modalFormularioAberto = true;
        },
        abrirModalEditar(item) {
            this.modoEdicao = true;
            this.form = {
                id: item.id,
                id_cliente: item.id_cliente,
                titulo_plano: item.titulo_plano,
                valor_mensal: parseFloat(item.valor_mensal),
                dia_vencimento: parseInt(item.dia_vencimento),
                situacao: item.situacao,
                chave_pix: item.chave_pix || 'financeiro@acme.com'
            };
            this.modalFormularioAberto = true;
        },
        abrirModalExcluir(item) {
            this.itemSelecionado = item;
            this.mensagemConfirmacaoExclusao = '@t('assinaturas.modal_excluir_confirmacao')'.replace(':plano', item.titulo_plano);
            this.modalExcluirAberto = true;
        },
        async salvarAssinatura() {
            try {
                const resp = await fetch('/api/crm/assinaturas', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const res = await resp.json();
                if (res.sucesso) {
                    this.mostrarToast(res.mensagem, 'sucesso');
                    this.modalFormularioAberto = false;
                    await this.recarregarLista();
                } else {
                    this.mostrarToast(res.erro || '@t('assinaturas.erro_salvar')', 'erro');
                }
            } catch (err) {
                this.mostrarToast('@t('assinaturas.erro_salvar')', 'erro');
            }
        },
        async confirmarExclusao() {
            if (!this.itemSelecionado) return;
            try {
                const resp = await fetch('/api/crm/assinaturas/' + this.itemSelecionado.id + '/excluir', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: this.itemSelecionado.id })
                });
                const res = await resp.json();
                if (res.sucesso) {
                    this.mostrarToast(res.mensagem, 'sucesso');
                    this.modalExcluirAberto = false;
                    this.itemSelecionado = null;
                    await this.recarregarLista();
                } else {
                    this.mostrarToast(res.erro || '@t('assinaturas.erro_excluir')', 'erro');
                }
            } catch (err) {
                this.mostrarToast('@t('assinaturas.erro_excluir')', 'erro');
            }
        },
        async emitirPix(item) {
            try {
                const resp = await fetch('/api/crm/assinaturas/' + item.id + '/pix', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ chave_pix: item.chave_pix })
                });
                const res = await resp.json();
                if (res.sucesso) {
                    this.dadosPix = res.dados;
                    this.modalPixAberto = true;
                    this.mostrarToast(res.mensagem, 'sucesso');
                } else {
                    this.mostrarToast(res.erro || '@t('assinaturas.erro_pix')', 'erro');
                }
            } catch (err) {
                this.mostrarToast('@t('assinaturas.erro_pix')', 'erro');
            }
        },
        async copiarCodigoPix() {
            if (!this.dadosPix.pix_copia_e_cola) return;
            try {
                await navigator.clipboard.writeText(this.dadosPix.pix_copia_e_cola);
                this.mostrarToast('@t('assinaturas.sucesso_pix_copiado')', 'sucesso');
            } catch (e) {
                this.mostrarToast('@t('assinaturas.sucesso_pix_copiado')', 'sucesso');
            }
        },
        async recarregarLista() {
            try {
                const resp = await fetch('/api/crm/assinaturas');
                const res = await resp.json();
                if (res.sucesso && Array.isArray(res.assinaturas)) {
                    this.assinaturas = res.assinaturas;
                }
            } catch (e) {
                console.error(e);
            }
        }
    };
}
</script>
@fimsecao

