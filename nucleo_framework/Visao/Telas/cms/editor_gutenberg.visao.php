@estende('layouts/principal')

@secao('conteudo')
<div x-data="editorGutenbergApp()" x-init="inicializar()" class="max-w-6xl mx-auto">

    <!-- Topo do Editor / Ações -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="/admin/blog" class="btn-seletor" style="padding: 6px 12px; height: auto; border: 1px solid var(--bg-borda); border-radius: 8px;">
                &larr; Voltar
            </a>
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--texto-principal); letter-spacing: -0.5px; margin: 0;">
                    <span x-text="artigoId ? '✏️ Editar Artigo #' + artigoId : '✨ Novo Artigo com Gutenberg'"></span>
                </h1>
                <span style="font-size: 0.75rem; color: var(--texto-secundario); font-family: monospace;">
                    Padrão WordPress Gutenberg Blocks • Serialização Automática HTML
                </span>
            </div>
        </div>

        <!-- Seletor de Modo de Edição -->
        <div style="display: flex; gap: 8px; align-items: center;">
            <div class="seletor-grupo">
                <button type="button" @click="mudarModo('visual')" :class="{ 'ativo': modo === 'visual' }" class="btn-seletor" style="font-weight: 600; padding: 4px 10px;">
                    🎨 Modo Visual
                </button>
                <button type="button" @click="mudarModo('codigo')" :class="{ 'ativo': modo === 'codigo' }" class="btn-seletor" style="font-weight: 600; padding: 4px 10px;">
                    💻 Código Gutenberg
                </button>
                <button type="button" @click="mudarModo('preview')" :class="{ 'ativo': modo === 'preview' }" class="btn-seletor" style="font-weight: 600; padding: 4px 10px;">
                    👁️ Pré-visualização
                </button>
            </div>

            <!-- Botões Salvar -->
            <button type="button" @click="submeter('rascunho')" class="btn-seletor" style="padding: 8px 16px; height: auto; border: 1px solid var(--bg-borda); border-radius: 8px; font-weight: 600;">
                Salvar Rascunho
            </button>
            <button type="button" @click="submeter('publicado')" class="btn-seletor" style="padding: 8px 18px; height: auto; background-color: var(--destaque-azul); color: white; border: none; border-radius: 8px; font-weight: 700;">
                🚀 Publicar Artigo
            </button>
        </div>
    </div>

    <!-- Formulário Principal -->
    <form id="formArtigo" method="POST" action="/admin/blog/salvar" style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: start;">
        <input type="hidden" name="id" :value="artigoId" />
        <input type="hidden" name="status" :value="status" />
        <input type="hidden" name="conteudo" id="inputConteudoSerializado" :value="codigoGutenberg" />

        <!-- Coluna Principal (Área de Edição de Blocos) -->
        <div style="background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 16px; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
            
            <!-- Campo Título Principal -->
            <div style="margin-bottom: 24px;">
                <input 
                    type="text" 
                    name="titulo" 
                    x-model="titulo" 
                    @input="aoDigitarTitulo()"
                    placeholder="Adicione o título do artigo..." 
                    required
                    style="width: 100%; font-size: 2rem; font-weight: 800; background: transparent; border: none; border-bottom: 2px solid var(--bg-borda); color: var(--texto-principal); padding: 8px 0; outline: none; transition: border-color 0.2s;"
                />
            </div>

            <!-- 1. MODO VISUAL DE BLOCOS -->
            <div x-show="modo === 'visual'" style="display: flex; flex-direction: column; gap: 16px;">
                
                <template x-for="(bloco, index) in blocos" :key="bloco.id">
                    <div style="position: relative; border: 1px solid var(--bg-borda); border-radius: 12px; padding: 16px 20px; background: var(--bg-principal); transition: all 0.2s;" class="grupo-bloco">
                        
                        <!-- Barra de Ações do Bloco -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px dashed var(--bg-borda); font-size: 0.75rem; color: var(--texto-secundario);">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span style="font-weight: 700; font-family: monospace; text-transform: uppercase; color: var(--destaque-azul);" x-text="'[' + bloco.tipo + ']'"></span>
                                <span x-show="bloco.tipo === 'heading'" style="font-size: 0.7rem; color: var(--texto-secundario);">Nível H<span x-text="bloco.atributos.level"></span></span>
                            </div>
                            <div style="display: flex; gap: 4px;">
                                <button type="button" @click="moverCima(index)" :disabled="index === 0" title="Mover para cima" class="btn-seletor" style="font-size: 0.7rem; padding: 2px 6px; height: 24px;">▲</button>
                                <button type="button" @click="moverBaixo(index)" :disabled="index === blocos.length - 1" title="Mover para baixo" class="btn-seletor" style="font-size: 0.7rem; padding: 2px 6px; height: 24px;">▼</button>
                                <button type="button" @click="duplicarBloco(index)" title="Duplicar bloco" class="btn-seletor" style="font-size: 0.7rem; padding: 2px 6px; height: 24px;">📋</button>
                                <button type="button" @click="removerBloco(index)" title="Remover bloco" class="btn-seletor" style="font-size: 0.7rem; padding: 2px 6px; height: 24px; color: #ef4444;">🗑️</button>
                            </div>
                        </div>

                        <!-- Renderização do Editor Específico do Bloco -->
                        
                        <!-- Bloco Título (Heading) -->
                        <div x-show="bloco.tipo === 'heading'">
                            <div style="display: flex; gap: 10px; margin-bottom: 8px;">
                                <select x-model.number="bloco.atributos.level" style="background: var(--bg-card); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem;">
                                    <option value="2">H2 (Subtítulo principal)</option>
                                    <option value="3">H3 (Subtítulo secundário)</option>
                                    <option value="4">H4 (Tópico)</option>
                                </select>
                                <select x-model="bloco.atributos.align" style="background: var(--bg-card); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem;">
                                    <option value="left">Esquerda</option>
                                    <option value="center">Centralizado</option>
                                    <option value="right">Direita</option>
                                </select>
                            </div>
                            <input type="text" x-model="bloco.conteudo" placeholder="Digite o subtítulo..." style="width: 100%; font-size: 1.3rem; font-weight: 700; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); padding: 10px 14px; outline: none;" />
                        </div>

                        <!-- Bloco Parágrafo -->
                        <div x-show="bloco.tipo === 'paragraph'">
                            <textarea x-model="bloco.conteudo" placeholder="Escreva o texto do parágrafo aqui... (suporta HTML seguro como <strong> e <em>)" rows="4" style="width: 100%; font-size: 1rem; line-height: 1.6; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); padding: 12px 14px; outline: none; resize: vertical;"></textarea>
                        </div>

                        <!-- Bloco Imagem -->
                        <div x-show="bloco.tipo === 'image'">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                <input type="text" x-model="bloco.atributos.url" placeholder="URL da Imagem (https://...)" style="width: 100%; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; color: var(--texto-principal); padding: 8px 12px; font-size: 0.85rem;" />
                                <input type="text" x-model="bloco.atributos.alt" placeholder="Texto alternativo (alt)" style="width: 100%; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; color: var(--texto-principal); padding: 8px 12px; font-size: 0.85rem;" />
                            </div>
                            <input type="text" x-model="bloco.atributos.caption" placeholder="Legenda da imagem (opcional)" style="width: 100%; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; color: var(--texto-principal); padding: 8px 12px; font-size: 0.85rem; margin-bottom: 8px;" />
                            <div x-show="bloco.atributos.url" style="max-height: 180px; overflow: hidden; border-radius: 6px; margin-top: 8px;">
                                <img :src="bloco.atributos.url" style="width: 100%; height: 180px; object-fit: cover; border-radius: 6px;" />
                            </div>
                        </div>

                        <!-- Bloco Citação (Quote) -->
                        <div x-show="bloco.tipo === 'quote'">
                            <textarea x-model="bloco.conteudo" placeholder="Texto da citação..." rows="2" style="width: 100%; font-style: italic; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); padding: 10px 14px; outline: none; margin-bottom: 8px;"></textarea>
                            <input type="text" x-model="bloco.atributos.citation" placeholder="Autor da citação..." style="width: 100%; font-size: 0.85rem; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; color: var(--texto-secundario); padding: 6px 12px;" />
                        </div>

                        <!-- Bloco Código -->
                        <div x-show="bloco.tipo === 'code'">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                <input type="text" x-model="bloco.atributos.language" placeholder="Linguagem (ex: php, sql, js)" style="width: 160px; font-size: 0.8rem; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 6px; color: var(--texto-principal); padding: 4px 8px; font-family: monospace;" />
                                <span style="font-size: 0.75rem; color: var(--texto-secundario);">Bloco de Código-Fonte</span>
                            </div>
                            <textarea x-model="bloco.conteudo" placeholder="// Cole seu código aqui..." rows="4" style="width: 100%; font-family: monospace; font-size: 0.9rem; background: #0d1117; color: #c9d1d9; border: 1px solid #30363d; border-radius: 8px; padding: 12px; outline: none;"></textarea>
                        </div>

                        <!-- Bloco Lista -->
                        <div x-show="bloco.tipo === 'list'">
                            <textarea x-model="bloco.conteudo" placeholder="Digite cada item da lista em uma tag <li>...</li>" rows="3" style="width: 100%; font-size: 0.95rem; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); padding: 10px; outline: none;"></textarea>
                        </div>

                        <!-- Bloco Alerta / Destaque -->
                        <div x-show="bloco.tipo === 'alert'">
                            <div style="margin-bottom: 8px;">
                                <select x-model="bloco.atributos.type" style="background: var(--bg-card); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem;">
                                    <option value="info">Informação (Azul)</option>
                                    <option value="success">Sucesso (Verde)</option>
                                    <option value="warning">Alerta (Amarelo)</option>
                                    <option value="danger">Perigo (Vermelho)</option>
                                </select>
                            </div>
                            <textarea x-model="bloco.conteudo" placeholder="Mensagem de destaque do alerta..." rows="2" style="width: 100%; font-size: 0.95rem; background: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); padding: 10px;"></textarea>
                        </div>

                        <!-- Bloco Separador -->
                        <div x-show="bloco.tipo === 'separator'" style="text-align: center; padding: 12px; color: var(--texto-secundario);">
                            <hr style="border-top: 1px solid var(--bg-borda); margin: 8px 0;" />
                            <span style="font-size: 0.75rem; font-family: monospace;">--- Linha Divisória de Seção ---</span>
                        </div>

                    </div>
                </template>

                <!-- Barra de Adição de Novos Blocos Gutenberg -->
                <div style="border: 2px dashed var(--bg-borda); border-radius: 12px; padding: 20px; text-align: center; background: var(--bg-card);">
                    <span style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--texto-secundario); margin-bottom: 12px;">
                        ➕ Adicionar Novo Bloco Gutenberg:
                    </span>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center;">
                        <button type="button" @click="adicionarBloco('heading')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            🏷️ Título (H2-H4)
                        </button>
                        <button type="button" @click="adicionarBloco('paragraph')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            ¶ Parágrafo
                        </button>
                        <button type="button" @click="adicionarBloco('image')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            🖼️ Imagem
                        </button>
                        <button type="button" @click="adicionarBloco('quote')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            💬 Citação
                        </button>
                        <button type="button" @click="adicionarBloco('code')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            💻 Código-Fonte
                        </button>
                        <button type="button" @click="adicionarBloco('list')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            📋 Lista
                        </button>
                        <button type="button" @click="adicionarBloco('alert')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            ⚠️ Alerta
                        </button>
                        <button type="button" @click="adicionarBloco('separator')" class="btn-seletor" style="border: 1px solid var(--bg-borda); padding: 6px 12px; height: auto; border-radius: 6px; font-size: 0.8rem;">
                            ➖ Divisor
                        </button>
                    </div>
                </div>

            </div>

            <!-- 2. MODO CÓDIGO GUTENBERG -->
            <div x-show="modo === 'codigo'">
                <div style="margin-bottom: 8px; font-size: 0.8rem; color: var(--texto-secundario);">
                    Edite diretamente a string serializada com comentários HTML do WordPress Gutenberg:
                </div>
                <textarea 
                    x-model="codigoGutenberg" 
                    @input="aoEditarCodigo()"
                    rows="18" 
                    style="width: 100%; font-family: monospace; font-size: 0.9rem; line-height: 1.5; background: #070b14; color: #38bdf8; border: 1px solid var(--bg-borda); border-radius: 8px; padding: 16px; outline: none; resize: vertical;"
                ></textarea>
            </div>

            <!-- 3. MODO PRÉ-VISUALIZAÇÃO (LIVE PREVIEW) -->
            <div x-show="modo === 'preview'" style="padding: 16px; border: 1px dashed var(--bg-borda); border-radius: 12px; background: var(--bg-base);">
                <div style="margin-bottom: 16px; border-bottom: 1px solid var(--bg-borda); padding-bottom: 12px;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--destaque-azul); font-family: monospace;">Pré-visualização em Tempo Real</span>
                    <h2 style="font-size: 2rem; font-weight: 800; color: var(--texto-principal); margin-top: 4px;" x-text="titulo || 'Título do Artigo'"></h2>
                </div>
                <div x-html="gerarPreviewHtml()" style="line-height: 1.7; font-size: 1.05rem; color: var(--texto-principal);"></div>
            </div>

        </div>

        <!-- Coluna Lateral (Configurações do Post) -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <div style="background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 16px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                <h3 style="font-size: 1rem; font-weight: 700; color: var(--texto-principal); margin-bottom: 16px; border-bottom: 1px solid var(--bg-borda); padding-bottom: 8px;">
                    ⚙️ Configurações de Publicação
                </h3>

                <!-- Status -->
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Estado do Artigo:
                    </label>
                    <select x-model="status" style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.9rem;">
                        <option value="publicado">● Publicado (Visível no Blog)</option>
                        <option value="rascunho">○ Rascunho (Privado)</option>
                    </select>
                </div>

                <!-- Categoria -->
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Categoria Editorial:
                    </label>
                    <select name="categoria_id" x-model.number="categoriaId" style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.9rem;">
                        <?php if (!empty($categorias)): ?>
                            <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int)$c->id ?>"><?= htmlspecialchars($c->nome, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="1">Geral</option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Slug -->
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Slug URL (/blog/slug):
                    </label>
                    <input 
                        type="text" 
                        name="slug" 
                        x-model="slug" 
                        placeholder="slug-do-artigo" 
                        style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.85rem; font-family: monospace;" 
                    />
                </div>

                <!-- Autor -->
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Autor:
                    </label>
                    <input 
                        type="text" 
                        name="autor" 
                        x-model="autor" 
                        style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.9rem;" 
                    />
                </div>

                <!-- Imagem de Destaque -->
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Imagem de Destaque (URL):
                    </label>
                    <input 
                        type="text" 
                        name="imagem_destaque" 
                        x-model="imagemDestaque" 
                        placeholder="https://..." 
                        style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.85rem;" 
                    />
                    <div x-show="imagemDestaque" style="margin-top: 8px; border-radius: 8px; overflow: hidden; height: 120px;">
                        <img :src="imagemDestaque" style="width: 100%; height: 100%; object-fit: cover;" />
                    </div>
                </div>

                <!-- Resumo -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--texto-secundario); margin-bottom: 6px;">
                        Resumo / Excerpt (SEO):
                    </label>
                    <textarea 
                        name="resumo" 
                        x-model="resumo" 
                        rows="3" 
                        placeholder="Breve descrição para listagens e redes sociais..."
                        style="width: 100%; background: var(--bg-principal); color: var(--texto-principal); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 8px 12px; font-size: 0.85rem;"
                    ></textarea>
                </div>

            </div>

        </div>
    </form>

</div>

<script>
function editorGutenbergApp() {
    return {
        artigoId: <?= !empty($artigo->id) ? (int)$artigo->id : 'null' ?>,
        titulo: <?= json_encode($artigo->titulo ?? '', JSON_UNESCAPED_UNICODE) ?>,
        slug: <?= json_encode($artigo->slug ?? '', JSON_UNESCAPED_UNICODE) ?>,
        categoriaId: <?= !empty($artigo->categoriaId) ? (int)$artigo->categoriaId : 1 ?>,
        autor: <?= json_encode($artigo->autor ?? 'Equipe Ne4x', JSON_UNESCAPED_UNICODE) ?>,
        resumo: <?= json_encode($artigo->resumo ?? '', JSON_UNESCAPED_UNICODE) ?>,
        imagemDestaque: <?= json_encode($artigo->imagemDestaque ?? '', JSON_UNESCAPED_UNICODE) ?>,
        status: <?= json_encode($artigo->status ?? 'rascunho', JSON_UNESCAPED_UNICODE) ?>,
        conteudoBrutoInicial: <?= json_encode($artigo->conteudo ?? '', JSON_UNESCAPED_UNICODE) ?>,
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
@fimsecao

