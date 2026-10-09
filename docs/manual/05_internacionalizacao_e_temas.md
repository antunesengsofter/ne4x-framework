# Módulo 05: Internacionalização (i18n) e Temas CSS Semânticos 🌐🎨

> **Objetivo deste módulo:** Compreender o funcionamento do motor de tradução em tempo constante $O(1)$ (`Tradutor`), aprender a adicionar novas traduções em múltiplos idiomas e dominar o sistema de temas visuais (Dark, Light, Sistema) sem frameworks CSS externos e livre de FOUC.

---

## 1. Por que Criamos um Motor de i18n Próprio?

A maioria dos desenvolvedores PHP iniciantes tenta usar o `gettext` nativo do PHP com arquivos `.mo` e `.po`. O grande problema é que o `gettext` depende dos pacotes de idiomas estarem instalados no Sistema Operacional do servidor Linux/Windows, trava os arquivos em memória no Apache e falha silenciosamente em hospedagens compartilhadas.

Outros frameworks usam arquivos JSON ou YAML que precisam ser lidos e decodificados do disco em toda requisição, consumindo milissegundos preciosos e memória RAM.

### A Solução do ne4x-framework:
Nossos dicionários residem em **matrizes PHP puras protegidas por OPcache** dentro de `nucleo_framework/I18n/Dicionarios/`:
- `pt-BR.php` — Português do Brasil (**Idioma Primário e Padrão**)
- `en-US.php` — Inglês dos Estados Unidos
- `es-ES.php` — Espanhol da Espanha

Quando a aplicação inicia, o array PHP é mantido na memória do processo e as chaves são indexadas como uma tabela hash plana:
$$O(1) \implies \text{Tempo de tradução por chave } < 0.001\text{ ms!}$$

---

## 2. A Estrutura dos Dicionários

Os dicionários utilizam arrays associativos agrupados por contexto (módulo/tela):

**Exemplo: `nucleo_framework/I18n/Dicionarios/pt-BR.php`**
```php
<?php

declare(strict_types=1);

return [
    'comum' => [
        'titulo_painel' => 'Painel Corporativo',
        'rodape'        => 'Framework Corporativo Ágil',
    ],
    'menu' => [
        'painel'   => 'Painel Principal',
        'clientes' => 'Gestão de Clientes',
    ],
    'metricas' => [
        'conexoes_valor' => ':total Ativas (Lazy)',
    ],
];
```

**Exemplo: `nucleo_framework/I18n/Dicionarios/en-US.php`**
```php
<?php

declare(strict_types=1);

return [
    'comum' => [
        'titulo_painel' => 'Corporate Dashboard',
        'rodape'        => 'Agile Corporate Framework',
    ],
    'menu' => [
        'painel'   => 'Main Dashboard',
        'clientes' => 'Customer Management',
    ],
    'metricas' => [
        'conexoes_valor' => ':total Active (Lazy)',
    ],
];
```

---

## 3. Como Usar o `Tradutor` no Código

A classe `Nucleo\I18n\Tradutor` é um singleton acessível globalmente:

```php
use Nucleo\I18n\Tradutor;

$tradutor = Tradutor::instancia();

// 1. Tradução simples usando notação de ponto
echo $tradutor->traduzir('comum.titulo_painel');
// Em pt-BR: "Painel Corporativo"
// Em en-US: "Corporate Dashboard"

// 2. Interpolação de parâmetros nomeados (:param)
echo $tradutor->traduzir('metricas.conexoes_valor', ['total' => 5]);
// Em pt-BR: "5 Ativas (Lazy)"
// Em en-US: "5 Active (Lazy)"

// 3. Traduzir forçando um idioma específico
echo $tradutor->traduzir('menu.painel', [], 'es-ES');
// "Panel Principal"
```

### Regras de Ouro do Tradutor:
1. **Fallback Automático:** Se uma chave existir em `pt-BR`, mas você esquecer de traduzi-la em `en-US` ou `es-ES`, o motor busca automaticamente o texto em `pt-BR`. O sistema nunca quebra!
2. **Chave Inexistente:** Se uma chave não existir em nenhum dicionário, o motor imprime o próprio nome da chave (ex: `modulo.chave_desconhecida`).
3. **Normalização Inteligente:** Aceita `pt_BR`, `pt-br`, `pt` (normaliza para `pt-BR`); `en_US`, `en` (normaliza para `en-US`); `es_ES`, `es` (normaliza para `es-ES`).

---

## 4. Como o Idioma é Detectado na Requisição

No método `Requisicao->obterIdiomaPreferido()`, a ordem de prioridade de detecção é:
1. **Parâmetro na URL:** `?lang=en-US` ou `?lang=es-ES`.
2. **Cookie de Sessão:** Cookie `ne4x_lang` salvo no navegador do usuário.
3. **Cabeçalho HTTP:** Cabeçalho `Accept-Language` enviado pelo navegador.
4. **Fallback:** `pt-BR` (padrão da Ne4x).

---

## 5. Arquitetura de Temas Semânticos (Dark / Light / Sistema)

Em vez de incluir bibliotecas pesadas de CSS que geram centenas de kilobytes, nós utilizamos **CSS Custom Properties (Variáveis CSS Nativas)** aplicadas ao atributo `data-tema` do elemento raiz `<html>`:

```html
<html lang="pt-BR" data-tema="sistema">
```

### Tabela de Tokens Semânticos de Estilo:

| Variável CSS | Modo Escuro (`dark`) | Modo Claro (`light`) | Modo Sistema (`sistema`) |
| :--- | :--- | :--- | :--- |
| `--bg-principal` | `#0b0f19` | `#f8fafc` | Auto via `@media (prefers-color-scheme)` |
| `--bg-card` | `#131c2e` | `#ffffff` | Auto via `@media (prefers-color-scheme)` |
| `--bg-borda` | `#1f2d48` | `#e2e8f0` | Auto via `@media (prefers-color-scheme)` |
| `--texto-principal` | `#f8fafc` | `#0f172a` | Auto via `@media (prefers-color-scheme)` |
| `--texto-secundario`| `#94a3b8` | `#64748b` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-azul` | `#38bdf8` | `#0284c7` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-verde` | `#34d399` | `#10b981` | Auto via `@media (prefers-color-scheme)` |

---

## 6. Prevenção de FOUC (Flash of Unstyled Content)

Se você aplicar o tema apenas via JavaScript no final da página (`onload`), o usuário que prefere o Modo Escuro verá uma tela branca piscando por 100 milissegundos antes do tema escuro carregar. Isso é chamado de **FOUC** e passa uma impressão de amadorismo.

Nós resolvemos isso com um **micro-script síncrono no `<head>`**:

```html
<head>
    <script>
        (function() {
            // Executado ANTES de renderizar qualquer pixel do <body>
            const temaSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
            document.documentElement.setAttribute('data-tema', temaSalvo);
        })();
    </script>
</head>
```
Dessa forma, o navegador já processa a árvore DOM aplicando a paleta correta instantaneamente!

---

## 7. Certo vs. Errado

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Usar cores fixas no CSS (ex: `color: #000; background: #fff;`). | Usar variáveis semânticas: `color: var(--texto-principal); background: var(--bg-principal);`. | Permite que a interface mude de tema automaticamente sem precisar reescrever regras de CSS. |
| Adicionar bibliotecas externas como FontAwesome ou pacotes JS de tema. | Usar ícones SVG nativos e salvar a preferência no `localStorage` e cookies. | Mantém o tempo de carregamento da página abaixo de **50 ms** e economiza tráfego de dados. |
| Deixar de cadastrar uma nova string nos arquivos `en-US.php` e `es-ES.php`. | Sempre cadastrar novas chaves nos 3 dicionários simultaneamente. | Garante uma experiência internacional consistente para clientes globais. |

---

## 8. Próximo Passo
Aprenda como se comunicar de forma segura e resiliente com sistemas externos no [Módulo 06: Integração CMS e Webhooks HMAC](06_integracao_cms_e_webhooks.md).
