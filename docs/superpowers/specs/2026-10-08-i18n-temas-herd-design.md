# Especificação Técnica: Internacionalização (i18n), Temas (Dark/Light/Sistema) e Integração com Herd

**Data:** 2026-10-08  
**Autor:** Engenheiro de Software Sênior & Arquiteto de Sistemas ne4x  
**Status:** Aprovado  

---

## 1. Visão Geral e Objetivos

Esta especificação define a arquitetura para três novos pilares fundamentais do **ne4x-framework**:
1. **Configuração de Ambiente Local Herd:** Parametrização padrão para o Laravel Herd (`C:\Program Files\Herd\Herd.exe`), raiz de projetos (`C:\Users\Antunes\Herd`), MySQL local (`C:\database\mysql`) com usuário `root` e senha vazia `""`.
2. **Motor de Internacionalização Nativo (i18n):** Suporte nativo e ultraleve com idioma primário Português do Brasil (`pt-BR`), e suporte completo a Inglês dos Estados Unidos (`en-US`) e Espanhol da Espanha (`es-ES`). Resolução $O(1)$ sem overhead de parsing em tempo de execução via matrizes PHP nativas pré-compiladas em OPcache.
3. **Mecanismo de Temas CSS Semântico:** Modos Escuro (`dark`), Claro (`light`) e Sistema (`sistema` / sincronizado com `prefers-color-scheme`). Sem bibliotecas externas, zero dependência em tempo de execução, garantindo consumo de memória estritamente inferior a 4.0 MB.

---

## 2. Configurações de Ambiente (Laravel Herd & MySQL)

### 2.1 Mapeamento de Caminhos e Credenciais
- **Laravel Herd Executável:** `C:\Program Files\Herd\Herd.exe`
- **Diretório dos Projetos Herd:** `C:\Users\Antunes\Herd`
- **Instalação MySQL:** `C:\database\mysql`
- **Credenciais MySQL:**
  - Usuário: `root`
  - Senha: `""` (string vazia)
  - Host: `127.0.0.1`
  - Porta: `3306`
  - Banco de Dados Padrão: `ne4x_banco`

### 2.2 Atualização em `nucleo_framework/Configuracao/banco.php`
O arquivo de configuração do banco deve adotar `root` e `""` como fallbacks prioritários de ambiente de desenvolvimento caso variáveis de ambiente não estejam definidas.

---

## 3. Arquitetura de Internacionalização (i18n)

### 3.1 Idiomas Suportados e Normalização
- **Idiomas Permitidos:**
  - `pt-BR` (Padrão e Primário - Português do Brasil)
  - `en-US` (Inglês dos Estados Unidos)
  - `es-ES` (Espanhol da Espanha)

A normalização aceitará variantes usuais:
- `pt`, `pt_BR`, `pt-br` $\rightarrow$ `pt-BR`
- `en`, `en_US`, `en-us` $\rightarrow$ `en-US`
- `es`, `es_ES`, `es-es` $\rightarrow$ `es-ES`

### 3.2 Estrutura de Dicionários (`nucleo_framework/I18n/Dicionarios/`)
Os dicionários utilizam retorno direto de arrays PHP protegidos por `declare(strict_types=1);`:
- `pt-BR.php`
- `en-US.php`
- `es-ES.php`

Estrutura hierárquica por chaves pontuadas (dot-notation) ou chaves planas estruturadas:
```php
return [
    'comum' => [
        'titulo_painel' => 'Painel Corporativo',
        'subtitulo' => 'Micro-Kernel em PHP 8.2+ para Hospedagem Compartilhada',
        'status_ativo' => 'LiteSpeed / O(1) Ativo',
        'rodape' => 'Framework Corporativo Ágil',
    ],
    'menu' => [
        'painel' => 'Painel Principal',
        'status' => 'Status da API',
        'webhooks' => 'Webhooks CMS',
    ],
    'metricas' => [
        'concorrencia' => 'Concorrência Projetada',
        'concorrencia_sub' => 'Sem degradação de I/O em cPanel',
        'memoria' => 'Consumo Médio de RAM',
        'memoria_sub' => 'Teto operacional rígido: < 4 MB',
        'latencia' => 'Tempo Médio de Resolução',
        'latencia_sub' => 'Tabela Hash estática O(1)',
        'conexoes' => 'Conexões PDO',
        'conexoes_sub' => 'Preservação de max_user_connections',
        'conexoes_valor' => ':total Ativas (Lazy)',
    ],
    'eventos' => [
        'titulo' => 'Últimos Eventos & Integrações de CMS',
        'origem' => 'Origem',
        'tipo' => 'Tipo de Evento',
        'status' => 'Status',
        'cripto' => 'Verificação Criptográfica',
        'horario' => 'Horário',
        'vazio' => 'Nenhum evento registrado no momento. Aguardando webhooks externos.',
    ],
    'tema' => [
        'escuro' => 'Modo Escuro',
        'claro' => 'Modo Claro',
        'sistema' => 'Modo do Sistema',
    ],
    'idioma' => [
        'pt_br' => 'Português (Brasil)',
        'en_us' => 'English (US)',
        'es_es' => 'Español (España)',
    ]
];
```

### 3.3 Classe `Nucleo\I18n\Tradutor`
- **Singleton Seguro / Instanciação Injetável:** `Tradutor::instancia()` ou `$tradutor = new Tradutor()`.
- **Carregamento Lazy em Cache de Memória:** Arrays carregados sob demanda uma única vez por ciclo de vida.
- **Interpolação de Parâmetros:** Substituição de `:parametro` por valor fornecido em `$substituicoes`.
- **Fallback Automático:** Caso uma chave não exista em `en-US` ou `es-ES`, o motor busca em `pt-BR`. Se não existir em nenhum, retorna a própria chave.
- **Detecção Inteligente a partir da Requisição:**
  1. `$_GET['lang']`
  2. `$_COOKIE['ne4x_lang']`
  3. `Accept-Language` header
  4. Fallback padrão: `'pt-BR'`

### 3.4 Diretiva `@t` no Compilador de Visões (`CompiladorVisao.php`)
Nova expressão regular com suporte a parâmetros:
```php
// Diretiva @t('chave.nome', ['param' => 'valor'])
$conteudo = preg_replace(
    '/@t\s*' . $padraoParenteses . '/',
    '<?= \Nucleo\I18n\Tradutor::instancia()->traduzir$1 ?>',
    $conteudo
) ?? $conteudo;
```

---

## 4. Arquitetura de Temas (Dark / Light / Sistema)

### 4.1 Modos e Estratégia de CSS Semântico
Utilização de tokens CSS nativos aplicados ao elemento raiz `<html data-tema="dark|light|sistema">`:

| Token CSS | Modo Dark (`dark`) | Modo Light (`light`) | Modo Sistema (`sistema`) |
| :--- | :--- | :--- | :--- |
| `--bg-principal` | `#0b0f19` | `#f8fafc` | Auto via `@media (prefers-color-scheme)` |
| `--bg-card` | `#131c2e` | `#ffffff` | Auto via `@media (prefers-color-scheme)` |
| `--bg-borda` | `#1f2d48` | `#e2e8f0` | Auto via `@media (prefers-color-scheme)` |
| `--bg-sidebar` | `#070b14` | `#ffffff` | Auto via `@media (prefers-color-scheme)` |
| `--texto-principal` | `#f8fafc` | `#0f172a` | Auto via `@media (prefers-color-scheme)` |
| `--texto-secundario`| `#94a3b8` | `#64748b` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-azul` | `#38bdf8` | `#0284c7` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-verde`| `#34d399` | `#10b981` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-roxo` | `#a855f7` | `#8b5cf6` | Auto via `@media (prefers-color-scheme)` |
| `--destaque-alerta`| `#f59e0b` | `#d97706` | Auto via `@media (prefers-color-scheme)` |

### 4.2 Prevenção de FOUC (Flash of Unstyled Content)
Script executado no `<head>` antes do render do `<body>`:
```html
<script>
    (function() {
        const temaSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
        document.documentElement.setAttribute('data-tema', temaSalvo);
    })();
</script>
```

### 4.3 Componentes de UI no Cabeçalho
- **Seletor de Tema Dropdown/Toggle:** Ícones SVG minimalistas (Lua para Escuro, Sol para Claro, Monitor para Sistema).
- **Seletor de Idioma:** Bandeiras/Códigos estilizados (`PT`, `EN`, `ES`) que atualizam o parâmetro na URL e gravam o cookie correspondente.

---

## 5. Garantia de Teto de Recursos e Performance
- Consumo de memória com os dicionários em memória: $< 2.2$ MB (bem abaixo do teto de 4.0 MB).
- Tempo de resolução da tradução por chave: $< 0.001$ ms ($O(1)$).
- Zero chamadas a banco ou parsing JSON para traduções.
