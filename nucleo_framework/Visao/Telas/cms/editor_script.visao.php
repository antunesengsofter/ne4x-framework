<script>
function editorGutenbergApp() {
    return {
        artigoId: <?= !empty($artigo->id) ? (int)$artigo->id : 'null' ?>,
        titulo: <?= json_encode($artigo->titulo ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        slug: <?= json_encode($artigo->slug ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        categoriaId: <?= !empty($artigo->categoriaId) ? (int)$artigo->categoriaId : 1 ?>,
        autor: <?= json_encode($artigo->autor ?? 'Equipe Ne4x', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        resumo: <?= json_encode($artigo->resumo ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        imagemDestaque: <?= json_encode($artigo->imagemDestaque ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        status: <?= json_encode($artigo->status ?? 'rascunho', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        conteudoBrutoInicial: <?= json_encode($artigo->conteudo ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        modo: 'visual',
        codigoGutenberg: '',
        blocos: [],

        inicializar() {
            if (this.conteudoBrutoInicial && this.conteudoBrutoInicial.trim() !== '') {
                this.codigoGutenberg = this.conteudoBrutoInicial;
                this.desserializarDeGutenberg(this.conteudoBrutoInicial);
            } else {
                // Blocos padrão iniciais
                this.blocos = [
                    { id: Date.now() + 1, tipo: 'heading', atributos: { level: 2, align: 'left' }, conteudo: 'Primeiro Tópico do Artigo' },
                    { id: Date.now() + 2, tipo: 'paragraph', atributos: { align: 'left' }, conteudo: 'Escreva a introdução do seu conteúdo com clareza e autoridade.' }
                ];
                this.codigoGutenberg = this.serializarParaGutenberg();
            }
        },

        aoDigitarTitulo() {
            if (!this.artigoId && (!this.slug || this.slug === '')) {
                this.slug = this.gerarSlug(this.titulo);
            }
        },

        gerarSlug(texto) {
            return texto.toString().toLowerCase().trim()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9 -]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        },

        adicionarBloco(tipo) {
            const novo = {
                id: Date.now() + Math.random(),
                tipo: tipo,
                atributos: {},
                conteudo: ''
            };

            if (tipo === 'heading') {
                novo.atributos = { level: 2, align: 'left' };
                novo.conteudo = 'Novo Subtítulo';
            } else if (tipo === 'paragraph') {
                novo.atributos = { align: 'left' };
                novo.conteudo = 'Parágrafo explicativo...';
            } else if (tipo === 'image') {
                novo.atributos = { url: '', alt: '', caption: '' };
            } else if (tipo === 'quote') {
                novo.atributos = { citation: '' };
                novo.conteudo = 'Citação marcante...';
            } else if (tipo === 'code') {
                novo.atributos = { language: 'php' };
                novo.conteudo = '// Código de exemplo\n';
            } else if (tipo === 'list') {
                novo.atributos = { ordered: false };
                novo.conteudo = '<li>Primeiro ponto</li>\n<li>Segundo ponto</li>';
            } else if (tipo === 'alert') {
                novo.atributos = { type: 'info' };
                novo.conteudo = 'Aviso importante sobre este tópico.';
            }

            this.blocos.push(novo);
            this.codigoGutenberg = this.serializarParaGutenberg();
        },

        moverCima(index) {
            if (index > 0) {
                const el = this.blocos.splice(index, 1)[0];
                this.blocos.splice(index - 1, 0, el);
                this.codigoGutenberg = this.serializarParaGutenberg();
            }
        },

        moverBaixo(index) {
            if (index < this.blocos.length - 1) {
                const el = this.blocos.splice(index, 1)[0];
                this.blocos.splice(index + 1, 0, el);
                this.codigoGutenberg = this.serializarParaGutenberg();
            }
        },

        duplicarBloco(index) {
            const original = this.blocos[index];
            const clone = JSON.parse(JSON.stringify(original));
            clone.id = Date.now() + Math.random();
            this.blocos.splice(index + 1, 0, clone);
            this.codigoGutenberg = this.serializarParaGutenberg();
        },

        removerBloco(index) {
            if (confirm('Deseja remover este bloco?')) {
                this.blocos.splice(index, 1);
                this.codigoGutenberg = this.serializarParaGutenberg();
            }
        },

        mudarModo(novoModo) {
            if (this.modo === 'visual' && novoModo === 'codigo') {
                this.codigoGutenberg = this.serializarParaGutenberg();
            } else if (this.modo === 'codigo' && novoModo === 'visual') {
                this.desserializarDeGutenberg(this.codigoGutenberg);
            }
            this.modo = novoModo;
        },

        aoEditarCodigo() {
            // Em tempo real mantém atualizado
        },

        serializarParaGutenberg() {
            let resultado = '';
            for (const b of this.blocos) {
                const attrsJson = Object.keys(b.atributos).length > 0 ? ' ' + JSON.stringify(b.atributos) : '';
                if (b.tipo === 'separator') {
                    resultado += `<!-- wp:separator${attrsJson} /-->\n\n`;
                    continue;
                }
                resultado += `<!-- wp:${b.tipo}${attrsJson} -->\n`;
                if (b.tipo === 'heading') {
                    const h = b.atributos.level || 2;
                    resultado += `<h${h} class="wp-block-heading">${b.conteudo}</h${h}>\n`;
                } else if (b.tipo === 'paragraph') {
                    resultado += `<p>${b.conteudo}</p>\n`;
                } else if (b.tipo === 'quote') {
                    resultado += `<blockquote class="wp-block-quote"><p>${b.conteudo}</p>${b.atributos.citation ? `<cite>${b.atributos.citation}</cite>` : ''}</blockquote>\n`;
                } else if (b.tipo === 'code') {
                    resultado += `<pre class="wp-block-code"><code>${b.conteudo}</code></pre>\n`;
                } else if (b.tipo === 'list') {
                    resultado += `<ul>${b.conteudo}</ul>\n`;
                } else if (b.tipo === 'image') {
                    resultado += `<figure class="wp-block-image"><img src="${b.atributos.url || ''}" alt="${b.atributos.alt || ''}"/>${b.atributos.caption ? `<figcaption>${b.atributos.caption}</figcaption>` : ''}</figure>\n`;
                } else if (b.tipo === 'alert') {
                    resultado += `<div class="wp-block-alert alert-${b.atributos.type || 'info'}"><p>${b.conteudo}</p></div>\n`;
                } else {
                    resultado += b.conteudo + '\n';
                }
                resultado += `<!-- /wp:${b.tipo} -->\n\n`;
            }
            return resultado.trim();
        },

        desserializarDeGutenberg(documento) {
            const regex = /<!--\s+wp:([a-z0-9\/-]+)(?:\s+(\{.*?\}))?\s*(?:\/-->|-->(.*?)<!--\s+\/wp:\1\s*-->)/gs;
            const novosBlocos = [];
            let match;
            while ((match = regex.exec(documento)) !== null) {
                const tipoPuro = match[1].replace('core/', '');
                let attrs = {};
                try {
                    if (match[2]) attrs = JSON.parse(match[2]);
                } catch(e) {}
                let conteudo = (match[3] || '').trim();

                // Limpeza de tags envoltórias para o editor visual
                if (tipoPuro === 'heading') {
                    conteudo = conteudo.replace(/<\/?h[1-6][^>]*>/gi, '');
                } else if (tipoPuro === 'paragraph') {
                    conteudo = conteudo.replace(/<\/?p[^>]*>/gi, '');
                }

                novosBlocos.push({
                    id: Date.now() + Math.random(),
                    tipo: tipoPuro,
                    atributos: attrs,
                    conteudo: conteudo
                });
            }

            if (novosBlocos.length > 0) {
                this.blocos = novosBlocos;
            }
        },

        gerarPreviewHtml() {
            if (this.modo === 'codigo') {
                return this.codigoGutenberg.replace(/<!--.*?-->/g, '');
            }
            let html = '';
            for (const b of this.blocos) {
                if (b.tipo === 'heading') {
                    const h = b.atributos.level || 2;
                    html += `<h${h} style="font-weight: 800; margin: 16px 0 8px;">${b.conteudo}</h${h}>`;
                } else if (b.tipo === 'paragraph') {
                    html += `<p style="margin: 12px 0;">${b.conteudo}</p>`;
                } else if (b.tipo === 'quote') {
                    html += `<blockquote style="border-left: 4px solid var(--destaque-azul); padding-left: 12px; font-style: italic; margin: 16px 0;"><p>${b.conteudo}</p></blockquote>`;
                } else if (b.tipo === 'code') {
                    html += `<pre style="background: #0d1117; color: #c9d1d9; padding: 12px; border-radius: 6px; font-family: monospace;"><code>${b.conteudo}</code></pre>`;
                } else if (b.tipo === 'image' && b.atributos.url) {
                    html += `<figure style="margin: 16px 0;"><img src="${b.atributos.url}" style="max-width: 100%; border-radius: 8px;" /></figure>`;
                } else if (b.tipo === 'list') {
                    html += `<ul style="margin: 12px 0; padding-left: 20px;">${b.conteudo}</ul>`;
                } else if (b.tipo === 'separator') {
                    html += `<hr style="margin: 20px 0; border: none; border-top: 1px solid var(--bg-borda);" />`;
                }
            }
            return html;
        },

        submeter(novoStatus) {
            if (!this.titulo || this.titulo.trim() === '') {
                alert('Por favor, informe o título do artigo.');
                return;
            }
            this.status = novoStatus;
            this.codigoGutenberg = this.serializarParaGutenberg();
            document.getElementById('inputConteudoSerializado').value = this.codigoGutenberg;
            document.getElementById('formArtigo').submit();
        }
    };
}
</script>
