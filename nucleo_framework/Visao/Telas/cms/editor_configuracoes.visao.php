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
