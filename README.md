# ne4x-framework ⚡

> **Micro-Kernel em PHP 8.2+ para Hospedagem Compartilhada (cPanel / LiteSpeed / CloudLinux) e Desenvolvimento Local com Laravel Herd.**

---

## 📋 Visão Geral

O **ne4x-framework** é um micro-framework e arquitetura corporativa ágil em PHP moderno (PHP 8.2, 8.3 e 8.4) projetado para entregar altíssima densidade operacional e desempenho em ambientes com recursos estritos. 

### 🎯 Princípios Norteadores
- **Zero Dependências em Runtime:** Não requer pacotes externos via Composer durante a execução HTTP.
- **Resolução de Rotas em $O(1)$:** Despacho instantâneo através de tabelas hash pré-indexadas.
- **Baixo Consumo de Memória:** Teto operacional rígido $< 4.0$ MB de RAM por requisição (consumo típico em repouso: $2.00$ MB).
- **Autenticação Segura & 2FA Nativo:** Sessões web seguras HttpOnly, Bearer Tokens (JWT HS256 nativo sem bibliotecas externas), Personal Access Tokens (PAT), RBAC e 2FA TOTP RFC 6238.
- **Filas Assíncronas Transacionais:** Motor Dual Engine MySQL InnoDB com Worker CLI (`bin/trabalhador_filas.php`) e gatilho HTTP protegido para web-crons de cPanel.
- **Cache Multi-Driver em $O(1)$:** Drivers de Arquivo atômico e Memória (Array) com isolamento Multi-Tenant, tags e método cache-aside `lembrar()`.
- **Protocolo MCP 2024-11-05 Nativo:** Servidor Model Context Protocol completo via Stdio (`bin/mcp.php`) e HTTP/SSE (`/mcp`, `/mcp/sse`) integrado a Claude Code, Gemini CLI, Antigravity e Cursor via `.mcp.json`.
- **IA Gateway Multi-Provedor com Auto-Discovery:** Integração e descoberta dinâmica de modelos para Google Gemini, OpenAI e OpenRouter com cache $O(1)$ e compatibilidade canônica `GET /v1/models`.
- **CRM de Assinaturas Recorrentes & PIX:** Gestão de planos, contratos, faturas com split e emissão automática de QR Code PIX e webhooks.
- **CMS Corporativo & Renderizador Gutenberg:** Parser e renderizador POO nativo de blocos Gutenberg (`wp:heading`, `wp:paragraph`, `wp:quote`, `wp:code`, `wp:list`, etc.) com editor visual interativo Alpine.js.
- **Galeria de Templates para Desenvolvedores:** Modelos corporativos prontos para uso em `GET /templates` (Modelo 01 Tech SaaS e Modelo 02 Editorial).
- **Redesign da Barra Lateral B2B:** Navegação 100% vetorial com 14 ícones SVG inline, 4 seções semânticas, micro-badges (`BLOCOS`, `PIX`, `v2.5`) e card fixo de locatário com status do servidor MCP.
- **Isolamento Físico de Pastas:** O código-fonte reside em `nucleo_framework/` (fora da raiz web pública) e os pontos de entrada públicos em `public_html/api_app/`.
- **Internacionalização Nativa em $O(1)$:** Dicionários em matrizes PHP nativas com suporte primário a `pt-BR`, `en-US` e `es-ES`, interpolação `:param` e diretiva `@t(...)`.
- **Temas Semânticos CSS Sem Dependências:** Modos Escuro (`dark`), Claro (`light`) e Sistema (`sistema`) com prevenção de FOUC via CSS Custom Properties.

---

## 📚 Manual do Desenvolvedor Júnior & Onboarding

> Para novos desenvolvedores, consulte a **[Wiki Modular Completa para Desenvolvedores Júnior](docs/manual/README.md)** contendo trilha passo a passo de 5 dias, fundamentos arquiteturais, padrões de segurança, criação de features e guia de troubleshooting.

> Outras referências: [Changelog](CHANGELOG.md) · [ADRs (decisões de arquitetura)](docs/decisions/) · [Especificação SaaS 2.0](docs/especificacoes/ne4x-saas-2.0/00-spec-principal.md) · [Relatórios de engenharia reversa](docs/relatorios/engenharia-reversa-saas/00-inventario-geral.md) · [Stories](docs/stories/) · Migrações SQL em [database/](database/) (001–020).

---

## 💻 Ambiente de Desenvolvimento Local (Laravel Herd)

O workspace é totalmente parametrizado para operar sob o **Laravel Herd** no Windows:

- **Executável do Herd:** `C:\Program Files\Herd\Herd.exe`
- **Diretório de Projetos:** `C:\Users\Antunes\Herd`
- **Banco de Dados MySQL:** `C:\database\mysql`
- **Credenciais MySQL Padrão:**
  - Usuário: `root`
  - Senha: `""` (vazia)
  - Host: `127.0.0.1`
  - Porta: `3306`
  - Banco: `ne4x_banco`

---

## 🏗️ Estrutura de Diretórios

```
ne4x-framework/
├── .gemini/                    # Governança Antigravity e Agent Skills
├── docs/
│   └── manual/                 # 📚 Wiki Modular Completa para Desenvolvedores Júnior
├── nucleo_framework/           # Código-fonte protegido (Clean MVC)
│   ├── Aplicacao/              # Controladores da aplicação
│   ├── Armazenamento/          # Cache compilado e logs
│   ├── Comum/                  # Utilitários e exceções do framework
│   ├── Configuracao/           # Parâmetros de ambiente, banco e rotas
│   ├── Banco/                  # Conexão PDO lazy e Repositório seguro (compatível com Dados/)
│   ├── Http/                   # Requisicao, Resposta e Roteador O(1)
│   ├── I18n/                   # Tradutor e Dicionários (pt-BR, en-US, es-ES)
│   ├── Integracao/             # Cliente HTTP cURL e Receptor HMAC Webhooks
│   ├── Visao/                  # Compilador de templates, layout e views
│   └── inicializador.php       # Autoloader PSR-4 nativo
├── public_html/
│   └── api_app/
│       ├── .htaccess           # Reescreve URLs para o index.php
│       └── index.php           # Front Controller único
└── tests/                      # Suíte de testes automatizados unificada (PHP + Python)
    ├── teste_bootstrap.php     # Validação de autoloader e inicializador
    ├── teste_http.php          # Requisições, respostas e roteador O(1)
    ├── teste_visao.php         # Motor de templates e cache de compilação
    ├── teste_banco.php         # Camada PDO, Prepared Statements e anti-mass assignment
    ├── teste_integracao.php    # Cliente cURL e receptor HMAC SHA-256
    ├── teste_concorrencia.php  # Teste de estresse com 50+ requisições
    ├── teste_i18n_temas.php    # Validação unificada de i18n, temas e Herd
    ├── teste_modulos_dominio.php # Multi-tenancy e 6 módulos corporativos
    ├── teste_motor_templates_unificado.php # Motor híbrido (Blade, Twig, Latte, Plates)
    ├── teste_gateway_ia.php    # Ne4x IA Gateway & Streaming SSE
    ├── teste_tool_calling_rag.php # Tool Calling O(1) & RAG Híbrido MySQL
    ├── teste_servidor_mcp.php  # Servidor Nativo Model Context Protocol (MCP)
    ├── teste_auditoria_geral.php # Auditoria Geral & Upgrades Cirúrgicos
    ├── teste_camadas_raiz_governanca.php # Camadas físicas na raiz e governança
    ├── teste_camadas_raiz_governanca.py  # Suíte determinística Python unittest
    ├── teste_cache_unificado.php # Cache Multi-Driver O(1) & Cache-Aside
    ├── teste_autenticacao_2fa_rbac.php # Autenticação Segura, RBAC & 2FA TOTP
    ├── teste_filas_assincronas.php # Filas Assíncronas Transacionais & Worker
    ├── teste_crud_assinaturas.php # Gestão de Assinaturas & Cobranças PIX
    ├── teste_mcp_harness_integration.php # Integração Multi-Harness MCP (Claude, Gemini, Antigravity)
    ├── teste_gateway_modelos_ia.php # Gateway IA Multi-Provedor & Auto-Discovery
    ├── teste_frontend_cms_gutenberg.php # Frontend Oficial, CMS Gutenberg & Templates
    └── executar_todos.php      # Runner unificado das 21 suítes PHP
```

---

## 🌐 Internacionalização (i18n)

O motor `Nucleo\I18n\Tradutor` carrega matrizes indexadas sob demanda e resolve traduções em tempo constante $O(1)$:

```php
use Nucleo\I18n\Tradutor;

$tradutor = Tradutor::instancia();

// Definir idioma ativo (com normalização automática)
$tradutor->definirIdioma('en-US'); // aceita 'en', 'en_US', etc.

// Tradução simples
echo $tradutor->traduzir('menu.painel'); // "Main Dashboard"

// Interpolação de parâmetros
echo $tradutor->traduzir('metricas.conexoes_valor', ['total' => 3]); // "3 Active (Lazy)"
```

### Na Camada de Visão (Templates)

```html
<!-- Diretiva nativa @t compilada diretamente para PHP nativo -->
<h1>@t('comum.titulo_painel')</h1>
<span>@t('metricas.conexoes_valor', ['total' => 0])</span>
```

---

## 🎨 Sistema de Temas (Dark / Light / Sistema)

Zero frameworks externos (sem Tailwind, Bootstrap ou React). Temas controlados via `data-tema` no elemento raiz `<html>`:

- `data-tema="dark"`: Paleta escura de alto contraste e foco corporativo.
- `data-tema="light"`: Paleta clara e nítida para ambientes iluminados.
- `data-tema="sistema"`: Sincronizado automaticamente com a preferência do sistema operacional (`@media (prefers-color-scheme)`).

Micro-script anti-FOUC inserido no `<head>` para garantir renderização instantânea sem flash de conteúdo:

```html
<script>
    (function() {
        const temaSalvo = localStorage.getItem('ne4x_tema') || 'sistema';
        document.documentElement.setAttribute('data-tema', temaSalvo);
    })();
</script>
```

---

## 🛡️ Camada de Persistência PDO Segura

- **Conexão Lazy:** A conexão PDO com o MySQL só é instanciada se uma consulta for de fato executada, preservando conexões (`max_user_connections`).
- **Prepared Statements Rigorosos:** Todas as operações utilizam binding estrito de parâmetros.
- **Proteção Anti-Mass-Assignment:** Inserções e atualizações exigem campos permitidos explicitamente definidos (`camposPermitidos`).

---

## 🏢 Módulos de Domínio & Multi-Tenancy (Fase 8)

O **ne4x-framework** disponibiliza uma arquitetura modular de domínio com isolamento rígido de locatário (*Shared-Schema Multi-Tenancy* via `RepositorioTenantBase`) e controle de planos e limites:

| Módulo | Namespace | Recursos Principais |
| :--- | :--- | :--- |
| **SaaS** | `Nucleo\Modulos\Saas` | `Tenant`, `Plano`, `ResolvedorTenant` e `VerificadorLimitesSaas`. |
| **CRM** | `Nucleo\Modulos\Crm` | Contatos, Negócios, Pipeline Comercial e Funil de Vendas com taxas de conversão. |
| **ERP** | `Nucleo\Modulos\Erp` | Catálogo de Produtos, Kardex (entradas/saídas) e Valoração Financeira de Estoque. |
| **CMS** | `Nucleo\Modulos\Cms` | Artigos, Categorias, Geração de Slugs SEO e Sanitização Anti-XSS. |
| **IA** | `Nucleo\Modulos\Ia` | Sessões de Chat com Agentes Cognitivos, Janela de Contexto e Estimativa de Tokens $O(1)$. |
| **Trader** | `Nucleo\Modulos\Trader` | Ativos Financeiros, Séries Históricas de Candles (OHLCV) e Médias Móveis (SMA-9). |

---

---

## 🎨 Motor de Templates Unificado (Blade + Latte + Twig + Plates)

O **ne4x-framework** dispõe de um motor de renderização visual server-driven que unifica os melhores recursos dos principais templating engines do PHP, compilando diretamente para PHP puro em cache:

- **Diretivas Bilíngues:** Suporte a sintaxe em Português e Inglês (`@se` / `@if`, `@paracada` / `@foreach`, `@estende` / `@extends`, `@secao` / `@section`, `@renderiza` / `@yield`, `@inclui` / `@include`).
- **Pipeline de Filtros Encadeados:** Sintaxe elegante com pipe (`|`) estilo Twig e Latte:
  ```html
  <h1>{{ $artigo['titulo'] | maiusculo | limitar:40 }}</h1>
  <p>Preço: {{ $produto['valor'] | moeda }} | Cadastrado: {{ $artigo['criado_em'] | data:'d/m/Y' }}</p>
  ```
- **Filtros Utilitários Nativos:** `maiusculo`, `minusculo`, `capitalizar`, `limitar:N`, `padrao:valor`, `moeda`, `numero:decimais`, `porcentagem`, `data:formato`, `tempo_atras`, `json`, `br`.
- **API Extensível:** Registro de novos filtros em tempo de execução via `RepositorioFiltros::instancia()->adicionarFiltro('slug', fn($v) => ...)`.
- **Objeto de Repetição `$loop`:** Injetado automaticamente em cada repetição (`$loop->primeiro`, `$loop->ultimo`, `$loop->iteracao`, `$loop->total`, `$loop->par`, `$loop->impar`).
- **Namespaces Modulares de Telas:** Resolução limpa de visões de módulos sem poluir pastas centrais (`saas::...`, `crm::...`, `erp::...`, `cms::...`, `ia::...`, `trader::...`).
- **Performance Extrema:** Renderização típica em **~0.3 ms** com consumo de memória de **2.00 MB**.

---

## 🧪 Suíte de Testes e Telemetria

Para rodar todos os testes automatizados do framework:

```bash
php tests/executar_todos.php
python -m unittest discover -s tests -p "teste_*.py" -v
```

### Resultados da Suíte Consolidada (21 Suítes 100% Aprovadas)
```
 1. Bootstrap & Autoloader PSR-4       -> PASS (RAM: 2.00 MB | Tempo: ~16 ms)
 2. Núcleo HTTP & Roteador O(1)        -> PASS (RAM: 2.00 MB | Tempo: ~13 ms)
 3. Motor de Templates & Cache         -> PASS (RAM: 2.00 MB | Cache Hit: ~1 ms)
 4. Camada PDO & Repositório           -> PASS (RAM: 2.00 MB | Tempo: ~43 ms)
 5. Integração CMS & HMAC SHA-256      -> PASS (RAM: 2.00 MB | Tempo: ~1014 ms)
 6. Teste de Concorrência (50 reqs)   -> PASS (RAM: 2.00 MB | Throughput: 550+ req/s)
 7. i18n O(1), Temas CSS & Herd       -> PASS (RAM: 2.00 MB | Tempo: ~25 ms)
 8. Módulos de Domínio & Multi-Tenancy -> PASS (RAM: 2.00 MB | Tempo: ~648 ms)
 9. Motor de Templates Unificado       -> PASS (RAM: 2.00 MB | Latência: ~0.4 ms)
10. Ne4x IA Gateway & Streaming SSE    -> PASS (RAM: 2.00 MB | Tempo: ~85 ms)
11. Tool Calling O(1) & RAG Híbrido    -> PASS (RAM: 2.00 MB | Tempo: ~15 ms)
12. Servidor MCP Nativo (JSON-RPC)     -> PASS (RAM: 2.00 MB | Tempo: ~15 ms)
13. Auditoria Geral & Upgrades         -> PASS (RAM: 2.00 MB | Tempo: ~28 ms)
14. Camadas Raiz & Governança          -> PASS (RAM: 2.00 MB | Tempo: ~15 ms)
15. Cache Multi-Driver O(1)            -> PASS (RAM: 2.00 MB | Tempo: ~18 ms)
16. Autenticação Segura, RBAC & 2FA    -> PASS (RAM: 2.00 MB | Tempo: ~28 ms)
17. Filas Assíncronas Transacionais    -> PASS (RAM: 2.00 MB | Tempo: ~35 ms)
18. CRM: Assinaturas Recorrentes & PIX -> PASS (RAM: 2.00 MB | Tempo: ~45 ms)
19. MCP Multi-Harness Integration      -> PASS (RAM: 2.00 MB | Tempo: ~47 ms)
20. Gateway IA Multi-Provedor Modelos  -> PASS (RAM: 2.00 MB | Tempo: ~120 ms)
21. Frontend, CMS Gutenberg & Templates-> PASS (RAM: 2.00 MB | Tempo: ~69 ms)
```

---

## 📄 Licença

Este projeto é software livre licenciado sob a **[Licença MIT](LICENSE)**.
Desenvolvido por **Ne4x**. Todos os direitos concedidos conforme os termos da licença MIT.
