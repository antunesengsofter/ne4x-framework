@estende('layouts/publico')

@secao('conteudo')
<section class="faixa">
    <div class="limite secao">
        <div class="blog-barra">
            <p class="chapeu">Blog do ne4x-framework</p>
            <?= $this->incluir('blog/idiomas', [
                'idiomaAtual' => $idiomaAtual,
                'parametros' => array_filter(['busca' => $buscaAtiva, 'categoria' => $categoriaAtiva]),
            ]) ?>
        </div>
        <h1>Engenharia para<br> <span>produtos SaaS.</span></h1>
        <p class="introducao">Artigos sobre PHP, arquitetura multi-tenant, gestão de acesso e integrações com IA e MCP.</p>

        <form method="get" action="/blog" class="blog-filtros" role="search">
            <input type="hidden" name="lang" value="{{ $idiomaAtual }}">
            <label>Buscar artigos
                <input type="search" name="busca" value="{{ $buscaAtiva ?? '' }}" placeholder="Título ou palavra-chave">
            </label>
            <label>Categoria
                <select name="categoria">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= (int) $categoria->id ?>" <?= $categoriaAtiva === (int) $categoria->id ? 'selected' : '' ?>>
                            {{ $categoria->nome }}
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="botao primario" type="submit">Filtrar</button>
        </form>
    </div>
</section>

<section class="limite secao" aria-labelledby="publicacoes">
    <div class="blog-barra">
        <h2 id="publicacoes"><?= $buscaAtiva !== null || $categoriaAtiva !== null ? 'Resultados' : 'Publicações recentes' ?></h2>
        <a href="/admin/blog/criar">Escrever artigo</a>
    </div>
    <?php if ($artigos !== []): ?>
        <div class="cartoes blog-cartoes">
            <?php foreach ($artigos as $artigo): ?>
                <article class="cartao blog-cartao">
                    <?php if (!empty($artigo->imagemDestaque)): ?>
                        <img class="blog-capa" src="{{ $artigo->imagemDestaque }}" alt="" loading="lazy">
                    <?php endif; ?>
                    <div class="blog-cartao-corpo">
                        <div class="blog-meta">
                            <?php if (!empty($artigo->publicadoEm)): ?>
                                <time datetime="<?= date('Y-m-d', strtotime($artigo->publicadoEm)) ?>"><?= date('d/m/Y', strtotime($artigo->publicadoEm)) ?></time>
                            <?php endif; ?>
                            <span><?= (int) $artigo->tempoLeituraMinutos ?> min de leitura</span>
                        </div>
                        <h3><a href="/blog/<?= rawurlencode($artigo->slug) ?>{{ '?lang=' . $idiomaAtual }}">{{ $artigo->titulo }}</a></h3>
                        <?php if (!empty($artigo->resumo)): ?><p>{{ $artigo->resumo }}</p><?php endif; ?>
                        <?php if (!empty($artigo->autor)): ?><small class="blog-autor">{{ $artigo->autor }}</small><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="introducao">Nenhum artigo encontrado.</p>
        <?php if ($buscaAtiva !== null || $categoriaAtiva !== null): ?>
            <a href="/blog?lang={{ $idiomaAtual }}">Limpar filtros</a>
        <?php endif; ?>
    <?php endif; ?>
</section>
@fimsecao
