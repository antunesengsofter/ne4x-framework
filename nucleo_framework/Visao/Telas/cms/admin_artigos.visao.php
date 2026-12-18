@estende('layouts/principal')

@secao('conteudo')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--texto-principal); letter-spacing: -0.5px; margin-bottom: 4px;">
            📰 Gestão Editorial do Blog (Gutenberg CMS)
        </h1>
        <p style="color: var(--texto-secundario); font-size: 0.9rem;">
            Crie, edite e publique artigos com blocos visuais serializados no padrão oficial WordPress Gutenberg.
        </p>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="/blog" target="_blank" class="btn-seletor" style="padding: 8px 16px; height: auto; border: 1px solid var(--bg-borda); border-radius: 8px; font-weight: 600;">
            🌐 Ver Blog Público &rarr;
        </a>
        <a href="/admin/blog/criar" class="btn-seletor" style="padding: 8px 18px; height: auto; background-color: var(--destaque-azul); color: white; border: none; border-radius: 8px; font-weight: 700;">
            ➕ Novo Artigo com Gutenberg
        </a>
    </div>
</div>

<!-- Cards de Estatísticas -->
<div class="grid-cards" style="margin-bottom: 24px;">
    <div class="card-metrica">
        <span class="card-titulo">Total de Artigos</span>
        <span class="card-valor">{{ $estatisticas['total'] ?? 0 }}</span>
        <span class="card-info">Persistência MySQL InnoDB</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Artigos Publicados</span>
        <span class="card-valor" style="color: var(--destaque-verde);">{{ $estatisticas['publicados'] ?? 0 }}</span>
        <span class="card-info">Disponíveis publicamente em /blog</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Rascunhos em Edição</span>
        <span class="card-valor" style="color: var(--destaque-alerta);">{{ $estatisticas['rascunhos'] ?? 0 }}</span>
        <span class="card-info">Apenas visíveis para administradores</span>
    </div>
    <div class="card-metrica">
        <span class="card-titulo">Categorias Ativas</span>
        <span class="card-valor">{{ $estatisticas['total_categorias'] ?? 0 }}</span>
        <span class="card-info">Taxonomia editorial</span>
    </div>
</div>

<!-- Tabela de Artigos do Blog -->
<div class="secao-tabela">
    <div class="tabela-header">
        <h2>Catálogo de Artigos do Blog</h2>
        <span style="font-size: 0.8rem; color: var(--texto-secundario);">Isolamento Multi-Tenant estrito (Tenant ID: 1)</span>
    </div>

    <table class="tabela-dados">
        <thead>
            <tr>
                <th style="width: 50px;">ID</th>
                <th>Artigo / Título</th>
                <th>Categoria</th>
                <th>Autor</th>
                <th>Status</th>
                <th>Publicado em</th>
                <th style="text-align: right;">Ações</th>
            </tr>
        </thead>
        <tbody>
            @se(!empty($artigos))
                @paracada($artigos as $artigo)
                <tr>
                    <td><code>#{{ $artigo->id }}</code></td>
                    <td>
                        <div style="font-weight: 700; color: var(--texto-principal); font-size: 0.95rem; margin-bottom: 4px;">
                            {{ $artigo->titulo }}
                        </div>
                        <div style="font-size: 0.75rem; color: var(--texto-secundario); font-family: monospace;">
                            slug: /blog/{{ $artigo->slug }}
                        </div>
                    </td>
                    <td>
                        <span style="background: var(--bg-borda); color: var(--texto-principal); padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600;">
                            {{ $artigo->categoriaId }}
                        </span>
                    </td>
                    <td style="font-size: 0.85rem;">{{ $artigo->autor }}</td>
                    <td>
                        @se($artigo->estaPublicado())
                            <span style="color: var(--destaque-verde); font-weight: 700; font-size: 0.8rem; background: rgba(52, 211, 153, 0.1); padding: 4px 8px; border-radius: 9999px;">
                                ● Publicado
                            </span>
                        @senao
                            <span style="color: var(--destaque-alerta); font-weight: 700; font-size: 0.8rem; background: rgba(245, 158, 11, 0.1); padding: 4px 8px; border-radius: 9999px;">
                                ○ Rascunho
                            </span>
                        @fimse
                    </td>
                    <td style="font-size: 0.8rem; color: var(--texto-secundario);">
                        {{ $artigo->publicadoEm ? date('d/m/Y H:i', strtotime($artigo->publicadoEm)) : 'Não agendado' }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <a href="/blog/{{ $artigo->slug }}" target="_blank" title="Ver Artigo" style="padding: 4px 8px; background: var(--bg-borda); border-radius: 6px; color: var(--destaque-azul); text-decoration: none; font-size: 0.8rem; margin-right: 4px;">
                            👁️ Ver
                        </a>
                        <a href="/admin/blog/{{ $artigo->id }}/editar" title="Editar Artigo" style="padding: 4px 8px; background: var(--destaque-azul); border-radius: 6px; color: white; text-decoration: none; font-size: 0.8rem; margin-right: 4px; font-weight: 600;">
                            ✏️ Editar
                        </a>
                        <form method="POST" action="/admin/blog/{{ $artigo->id }}/excluir" style="display: inline-block;" onsubmit="return confirm('Deseja realmente excluir este artigo?');">
        <input type="hidden" name="_csrf" value="<?= \Nucleo\Seguranca\GerenciadorSessao::tokenCsrf() ?>">
                            <button type="submit" style="padding: 4px 8px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; color: #ef4444; cursor: pointer; font-size: 0.8rem; font-weight: 600;">
                                🗑️ Excluir
                            </button>
                        </form>
                    </td>
                </tr>
                @fimparacada
            @senao
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--texto-secundario); padding: 32px;">
                        Nenhum artigo cadastrado. <a href="/admin/blog/criar" style="color: var(--destaque-azul);">Criar o primeiro artigo agora</a>.
                    </td>
                </tr>
            @fimse
        </tbody>
    </table>
</div>
@fimsecao

