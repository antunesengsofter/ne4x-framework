@estende('layouts/principal')

@secao('conteudo')
<div class="header-galeria mb-8">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 1.8rem; font-weight: 800; color: var(--texto-principal); letter-spacing: -0.5px; margin-bottom: 8px;">
                🎨 Galeria de Templates para Desenvolvedores
            </h1>
            <p style="color: var(--texto-secundario); font-size: 0.95rem; max-width: 800px; line-height: 1.6;">
                Templates pré-configurados em HTML5, Tailwind CSS e tipografias de ponta, prontos para compilar no motor de templates nativo do <code>ne4x-framework</code>. Desenvolvidos para agilizar o lançamento de novos produtos SaaS e portais de conteúdo.
            </p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="/" class="btn-seletor" style="padding: 8px 16px; height: auto; background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 8px; color: var(--texto-principal); font-weight: 600;">
                🏠 Início do Framework
            </a>
            <a href="/blog" class="btn-seletor" style="padding: 8px 16px; height: auto; background-color: var(--destaque-azul); border: none; border-radius: 8px; color: #fff; font-weight: 600;">
                📰 Ver Blog Oficial
            </a>
        </div>
    </div>
</div>

<!-- Grid de Templates -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 28px; margin-bottom: 40px;">
    
    <!-- Card Modelo 01 -->
    <div style="background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);">
        <div style="background: linear-gradient(135deg, #070F2B 0%, #1672B8 100%); padding: 32px 24px; color: white; position: relative;">
            <span style="background: rgba(255,255,255,0.15); backdrop-filter: blur(4px); font-size: 0.75rem; font-family: monospace; padding: 4px 10px; border-radius: 9999px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                Modelo 01 • Mais Usado
            </span>
            <h2 style="font-size: 1.6rem; font-weight: 800; margin: 16px 0 6px; font-family: 'Ubuntu Sans Mono', monospace;">
                Ne4x Tech & SaaS B2B
            </h2>
            <p style="opacity: 0.85; font-size: 0.9rem; line-height: 1.5;">
                Landing Page Corporativa de Alta Tecnologia para Empresas SaaS, Agências e BPO Financeiro.
            </p>
        </div>
        <div style="padding: 24px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--texto-secundario); font-weight: 700; margin-bottom: 12px;">
                    Stack & Recursos Inclusos:
                </h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px;">
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Tailwind CSS</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Phosphor Icons</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Google Fonts Ubuntu & Economica</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Marquee Animado</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Linha do Tempo 3 Passos</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Cards de Depoimentos</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-azul); padding: 4px 8px; border-radius: 6px; font-weight: 600;">CTA WhatsApp Direto</span>
                </div>
                <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 12px; margin-bottom: 20px;">
                    <span style="font-size: 0.75rem; color: var(--texto-secundario); font-family: monospace; display: block; margin-bottom: 4px;">// Como renderizar no Controlador:</span>
                    <code style="font-size: 0.8rem; color: var(--destaque-verde); font-family: monospace;">return Resposta::html($visao->renderizar('templates/modelo_01'));</code>
                </div>
            </div>
            <div style="display: flex; gap: 12px; margin-top: 12px;">
                <a href="/templates/modelo-01" target="_blank" style="flex: 1; text-align: center; background: var(--destaque-azul); color: white; padding: 12px 18px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.9rem; transition: opacity 0.2s;">
                    🚀 Visualizar Template Completo &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Card Modelo 02 -->
    <div style="background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);">
        <div style="background: linear-gradient(135deg, #3c4459 0%, #a88350 100%); padding: 32px 24px; color: #f5e6c7; position: relative;">
            <span style="background: rgba(0,0,0,0.25); backdrop-filter: blur(4px); font-size: 0.75rem; font-family: monospace; padding: 4px 10px; border-radius: 9999px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                Modelo 02 • Editorial & Blog
            </span>
            <h2 style="font-size: 1.6rem; font-weight: 800; margin: 16px 0 6px; font-family: 'Jura', sans-serif;">
                Professor Bob (Editorial & Cursos)
            </h2>
            <p style="opacity: 0.9; font-size: 0.9rem; line-height: 1.5;">
                Template Clássico e Focado em Leitura para Autores, Cursos, Economistas, Finanças e Artigos Acadêmicos.
            </p>
        </div>
        <div style="padding: 24px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--texto-secundario); font-weight: 700; margin-bottom: 12px;">
                    Stack & Recursos Inclusos:
                </h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px;">
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Jura Google Font</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Paleta Retro-Warm (#f5e6c7)</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Navegação Flutuante</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Grade de Experiência</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Seção de Cursos & Livros</span>
                    <span style="font-size: 0.75rem; background: var(--bg-borda); color: var(--destaque-verde); padding: 4px 8px; border-radius: 6px; font-weight: 600;">Zero Dependências JS</span>
                </div>
                <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--bg-borda); border-radius: 8px; padding: 12px; margin-bottom: 20px;">
                    <span style="font-size: 0.75rem; color: var(--texto-secundario); font-family: monospace; display: block; margin-bottom: 4px;">// Como renderizar no Controlador:</span>
                    <code style="font-size: 0.8rem; color: var(--destaque-verde); font-family: monospace;">return Resposta::html($visao->renderizar('templates/modelo_02'));</code>
                </div>
            </div>
            <div style="display: flex; gap: 12px; margin-top: 12px;">
                <a href="/templates/modelo-02" target="_blank" style="flex: 1; text-align: center; background: #3c4459; color: #f5e6c7; padding: 12px 18px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.9rem; transition: opacity 0.2s;">
                    📖 Visualizar Template Completo &rarr;
                </a>
            </div>
        </div>
    </div>

</div>

<!-- Guia de Extensão para o Desenvolvedor -->
<div style="background-color: var(--bg-card); border: 1px solid var(--bg-borda); border-radius: 16px; padding: 32px;">
    <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--texto-principal); margin-bottom: 12px;">
        🛠️ Como Criar Novos Templates no ne4x-framework
    </h3>
    <p style="color: var(--texto-secundario); font-size: 0.9rem; line-height: 1.6; margin-bottom: 16px;">
        O compilador de visões do framework suporta herança de layouts mestre (<code>&#64;estende('layouts/principal')</code>), injeção de seções (<code>&#64;secao('conteudo') ... &#64;fimsecao</code>), condicionais bilíngues (<code>&#64;se / &#64;senao / &#64;fimse</code>), repetições com métricas de loop (<code>&#64;paracada / &#64;fimparacada</code>), escape automático contra injeção XSS e internacionalização nativa com <code>&#64;t('chave')</code>.
    </p>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
        <div style="background: var(--bg-principal); padding: 16px; border-radius: 8px; border: 1px solid var(--bg-borda);">
            <strong style="color: var(--destaque-azul); display: block; margin-bottom: 6px;">1. Crie o arquivo de Visão</strong>
            <span style="font-size: 0.85rem; color: var(--texto-secundario);">Salve em <code>nucleo_framework/Visao/Telas/meu_template.visao.php</code></span>
        </div>
        <div style="background: var(--bg-principal); padding: 16px; border-radius: 8px; border: 1px solid var(--bg-borda);">
            <strong style="color: var(--destaque-verde); display: block; margin-bottom: 6px;">2. Registre a Rota no Kernel</strong>
            <span style="font-size: 0.85rem; color: var(--texto-secundario);">Em <code>rotas.php</code>: <code>$roteador->obter('/minha-tela', [MeuControlador::class, 'tela']);</code></span>
        </div>
        <div style="background: var(--bg-principal); padding: 16px; border-radius: 8px; border: 1px solid var(--bg-borda);">
            <strong style="color: var(--destaque-roxo); display: block; margin-bottom: 6px;">3. Retorne a Resposta HTML</strong>
            <span style="font-size: 0.85rem; color: var(--texto-secundario);">No método: <code>return Resposta::html($this->visao->renderizar('meu_template', $dados));</code></span>
        </div>
    </div>
</div>
@fimsecao
