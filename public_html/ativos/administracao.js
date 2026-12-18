const operacaoSalva = history.state?.ne4xOperacaoSalva;
if (operacaoSalva) {
    const estado = { ...history.state };
    delete estado.ne4xOperacaoSalva;
    history.replaceState(estado, '');
}

function prepararVinculos(formulario) {
    const seletor = formulario.elements.namedItem('_id');
    const opcoes = formulario.querySelector('[data-opcoes]');
    const lista = formulario.querySelector('[data-lista]');
    const estado = formulario.querySelector('[data-status]');
    const botao = formulario.querySelector('button[type="submit"]');
    let leitura;
    let versao;

    seletor.addEventListener('change', async () => {
        leitura?.abort();
        versao = undefined;
        botao.disabled = true;
        opcoes.disabled = true;
        lista.replaceChildren();
        estado.textContent = 'Selecione o registro para carregar as atribuições atuais.';
        if (seletor.value === '') return;
        leitura = new AbortController();
        const { signal } = leitura;
        estado.textContent = 'Carregando atribuições…';
        const url = formulario.dataset.api.replace('{id}', encodeURIComponent(seletor.value));
        try {
            const resposta = await fetch(url, { signal });
            const dados = await resposta.json();
            if (signal.aborted) return;
            if (!resposta.ok) {
                estado.textContent = dados.erro || 'Não foi possível carregar as atribuições.';
                return;
            }
            for (const opcao of dados.opcoes) {
                const rotulo = document.createElement('label');
                const caixa = document.createElement('input');
                caixa.type = 'checkbox';
                caixa.name = formulario.dataset.vinculos;
                caixa.value = opcao.valor;
                caixa.checked = opcao.marcado;
                rotulo.append(caixa, opcao.rotulo);
                lista.append(rotulo);
            }
            versao = dados.editavel ? dados.versao : undefined;
            opcoes.disabled = !dados.editavel;
            botao.disabled = !dados.editavel;
            estado.textContent = dados.editavel
                ? (dados.opcoes.length === 0 ? 'Nenhuma opção disponível.' : 'Atribuições carregadas.')
                : 'O papel contém permissões que você não pode gerenciar.';
        } catch {
            if (!signal.aborted) estado.textContent = 'Não foi possível carregar as atribuições.';
        }
    });
    return () => versao;
}

for (const formulario of document.querySelectorAll('form[data-api]')) {
    const versaoAtual = formulario.dataset.vinculos ? prepararVinculos(formulario) : null;
    const seletor = formulario.elements.namedItem('_id');
    const renomear = formulario.hasAttribute('data-renomear');
    const retorno = formulario.querySelector('[data-retorno]');
    if (operacaoSalva === formulario.dataset.api) {
        retorno.textContent = 'Alteração salva.';
        retorno.focus();
    }
    if (renomear) {
        seletor.addEventListener('change', () => {
            formulario.elements.namedItem('nome').value = seletor.value ? seletor.selectedOptions[0].text : '';
            retorno.textContent = '';
        });
    }
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const botao = formulario.querySelector('button[type="submit"]');
        const versao = versaoAtual?.();
        if (versaoAtual && !versao) return;
        const envioComFoco = document.activeElement === botao;
        botao.disabled = true;
        retorno.textContent = '';
        const valores = new FormData(formulario);
        const url = formulario.dataset.api.replace('{id}', encodeURIComponent(valores.get('_id') ?? ''));
        const dados = Object.fromEntries(valores);
        delete dados._id;
        if (renomear) dados.nome_anterior = seletor.selectedOptions[0].text;
        if (versao) dados.versao = versao;
        if (seletor) seletor.disabled = true;
        if (formulario.dataset.method === 'PATCH') {
            for (const campo of Object.keys(dados)) {
                if (dados[campo] === '') delete dados[campo];
            }
        }
        if (url.endsWith('/papeis') && formulario.dataset.method === 'PUT') {
            dados.papeis = valores.getAll('papeis').map(Number);
        }
        if (url.endsWith('/permissoes')) {
            dados.permissoes = valores.getAll('permissoes');
        }
        try {
            const resposta = await fetch(url, {
                method: formulario.dataset.method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(dados),
            });
            const resultado = await resposta.json();
            if (!resposta.ok) {
                retorno.textContent = resultado.erro || 'Não foi possível salvar.';
                if (versao && resposta.status === 409) seletor.dispatchEvent(new Event('change'));
                return;
            }
            history.replaceState({ ...history.state, ne4xOperacaoSalva: formulario.dataset.api }, '');
            window.location.reload();
        } catch {
            retorno.textContent = 'Não foi possível conectar ao servidor.';
        } finally {
            if (seletor) seletor.disabled = false;
            botao.disabled = versaoAtual !== null && !versaoAtual();
            if (retorno.textContent && envioComFoco && document.activeElement === document.body) {
                (botao.disabled ? seletor : botao).focus();
            }
        }
    });
}
