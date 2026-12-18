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
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf() ?>' },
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
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf() ?>' },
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
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf() ?>' },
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
