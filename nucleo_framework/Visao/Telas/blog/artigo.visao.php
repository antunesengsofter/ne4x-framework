@estende('layouts/publico')

@secao('conteudo')
<article class="limite secao blog-artigo">
    <header>
        <div class="blog-barra">
            <a href="/blog?lang={{ $idiomaAtual }}"><span aria-hidden="true">←</span> Todos os artigos</a>
            <?= $this->incluir('blog/idiomas', ['idiomaAtual' => $idiomaAtual]) ?>
        </div>

        <div class="blog-meta">
            <?php if (!empty($artigo->publicadoEm)): ?>
                <time datetime="<?= date('Y-m-d', strtotime($artigo->publicadoEm)) ?>"><?= date('d/m/Y', strtotime($artigo->publicadoEm)) ?></time>
            <?php endif; ?>
            <span><?= (int) $artigo->tempoLeituraMinutos ?> min de leitura</span>
            <?php if (!empty($artigo->autor)): ?><span>{{ $artigo->autor }}</span><?php endif; ?>
        </div>

        <h1>{{ $artigo->titulo }}</h1>
        <?php if (!empty($artigo->resumo)): ?><p class="introducao">{{ $artigo->resumo }}</p><?php endif; ?>
    </header>

    <?php if (!empty($artigo->imagemDestaque)): ?>
        <img class="blog-artigo-capa" src="{{ $artigo->imagemDestaque }}" alt="">
    <?php endif; ?>

    <div class="conteudo-gutenberg">
        <?= $conteudoHtmlFormatado ?>
    </div>

    <footer class="blog-barra blog-artigo-rodape">
        <a href="/blog?lang={{ $idiomaAtual }}"><span aria-hidden="true">←</span> Voltar ao blog</a>
        <a href="/admin/blog/<?= (int) $artigo->id ?>/editar">Editar artigo</a>
    </footer>
</article>
@fimsecao
