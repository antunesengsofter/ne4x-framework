# Plano de Implementação — Internacionalização (i18n), Temas (Dark/Light/Sistema) e Ambiente Herd

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar o motor de internacionalização de alta velocidade em O(1) com suporte a Português do Brasil (`pt-BR`), Inglês (`en-US`) e Espanhol (`es-ES`), tokens de estilo e controle para temas Claro, Escuro e do Sistema, e padronizar o ambiente de desenvolvimento local do Laravel Herd com MySQL `root`/sem senha.

**Architecture:** Mapeamento O(1) de dicionários nativos em PHP puro sob `nucleo_framework/I18n/`, compilação direta de diretivas `@t(...)` no motor de templates `CompiladorVisao`, detecção contextual de idioma na requisição HTTP e alternância de temas baseada em variáveis CSS semânticas (`data-tema="dark|light|sistema"`) com prevenção de FOUC via micro-script.

**Tech Stack:** PHP 8.2+, Laravel Herd (`C:\Program Files\Herd\Herd.exe`, workspace `C:\Users\Antunes\Herd`), MySQL local (`C:\database\mysql`), CSS Custom Properties (Vanilla CSS), OPcache nativo.

---

## Global Constraints

- **Tipagem Estrita:** `declare(strict_types=1);` mandatório em todo arquivo PHP.
- **Nomenclatura em Português:** Métodos, classes, variáveis e documentação em Português do Brasil (exceto códigos de idioma canônicos ISO).
- **Idioma Padrão e Primário:** Português do Brasil (`pt-BR`), com fallback automático para qualquer chave ausente.
- **Teto Operacional de Memória:** Consumo de RAM estritamente inferior a 4.0 MB por ciclo de requisição.
- **Zero Dependências Externas:** Sem frameworks CSS externos (sem Tailwind, Bootstrap ou React), e sem pacotes adicionais de i18n via Composer.
- **Performance:** Resolução O(1) sem serialização ou conversão JSON em tempo de execução para traduções.

---

### Task 1: Parametrização do Ambiente Herd e MySQL Local

**Files:**
- Create: `nucleo_framework/Configuracao/ambiente.php`
- Modify: `nucleo_framework/Configuracao/banco.php`
- Test: `testes/teste_ambiente_herd.php`

**Interfaces:**
- Consumes: variáveis de ambiente e fallbacks de configuração.
- Produces: array de configuração de banco com usuário `root` e senha `""` por padrão, e metadados de caminhos do Herd (`C:\Program Files\Herd\Herd.exe`, `C:\database\mysql`).

- [x] **Step 1: Escrever teste de verificação de ambiente Herd e credenciais padrão**

Criar `testes/teste_ambiente_herd.php` validando que as configurações padrão de banco retornam `root` como usuário e `""` como senha, além dos caminhos do Herd.

- [x] **Step 2: Executar o teste para verificar falha inicial**

Comando: `php testes/teste_ambiente_herd.php`  
Esperado: Falha pois `ambiente.php` não existe e `banco.php` usa `ne4x_usuario`.

- [x] **Step 3: Criar `nucleo_framework/Configuracao/ambiente.php` e atualizar `banco.php`**

Implementar arquivo com caminhos do Herd e atualizar `banco.php` para usar `root` e `""` como padrão.

- [x] **Step 4: Executar o teste novamente para validar sucesso**

Comando: `php testes/teste_ambiente_herd.php`  
Esperado: Sucesso (100% dos asserts aprovados).

---

### Task 2: Motor de Internacionalização (`Tradutor`) e Dicionários (`pt-BR`, `en-US`, `es-ES`)

**Files:**
- Create: `nucleo_framework/I18n/Tradutor.php`
- Create: `nucleo_framework/I18n/Dicionarios/pt-BR.php`
- Create: `nucleo_framework/I18n/Dicionarios/en-US.php`
- Create: `nucleo_framework/I18n/Dicionarios/es-ES.php`
- Test: `testes/teste_i18n_tradutor.php`

**Interfaces:**
- Produces:
  - `Tradutor::instancia(): Tradutor`
  - `Tradutor->definirIdioma(string $idioma): void`
  - `Tradutor->obterIdioma(): string`
  - `Tradutor->traduzir(string $chave, array $substituicoes = [], ?string $idioma = null): string`
  - Dicionários com suporte a chaves compostas e interpolação de `:param`.

- [x] **Step 1: Escrever teste de unidade para o `Tradutor`**

Criar `testes/teste_i18n_tradutor.php` testando carregamento em `pt-BR`, `en-US` e `es-ES`, interpolação `:param`, normalização de códigos (`pt_BR`, `en`, `es`) e fallback gracioso.

- [x] **Step 2: Executar o teste para verificar falha**

Comando: `php testes/teste_i18n_tradutor.php`  
Esperado: Erro por ausência da classe `Nucleo\I18n\Tradutor`.

- [x] **Step 3: Criar os dicionários nativos (`pt-BR.php`, `en-US.php`, `es-ES.php`)**

Criar arquivos em `nucleo_framework/I18n/Dicionarios/` com categorias: `comum`, `menu`, `metricas`, `eventos`, `tema`, `idioma`.

- [x] **Step 4: Implementar `Nucleo\I18n\Tradutor`**

Implementar classe em `nucleo_framework/I18n/Tradutor.php` com carregamento em cache de memória O(1), suporte a dot notation, substituição de tokens e singleton seguro.

- [x] **Step 5: Executar o teste e validar sucesso**

Comando: `php testes/teste_i18n_tradutor.php`  
Esperado: Sucesso com 100% de aprovação e tempo de resolução < 1 ms.

---

### Task 3: Detecção de Idioma na `Requisicao` e Diretiva `@t` no `CompiladorVisao`

**Files:**
- Modify: `nucleo_framework/Http/Requisicao.php`
- Modify: `nucleo_framework/Visao/CompiladorVisao.php`
- Modify: `nucleo_framework/Visao/GerenciadorVisao.php`
- Test: `testes/teste_i18n_visao.php`

**Interfaces:**
- Consumes: `Nucleo\I18n\Tradutor`.
- Produces:
  - `Requisicao->obterIdiomaPreferido(): string` (detecta `?lang=`, cookie `ne4x_lang`, `Accept-Language`, default `pt-BR`).
  - `CompiladorVisao->compilar()` com suporte à diretiva `@t(...)`.
  - Injeção de `$tradutor` e `$idiomaAtual` no escopo do `GerenciadorVisao`.

- [x] **Step 1: Escrever teste de integração de visão com `@t` e detecção de idioma na requisição**

Criar `testes/teste_i18n_visao.php` testando compilação de `@t('menu.painel')` e detecção de idioma via parâmetro GET e headers HTTP.

- [x] **Step 2: Executar o teste para verificar falha**

Comando: `php testes/teste_i18n_visao.php`  
Esperado: Falha devido à falta da diretiva `@t` e método `obterIdiomaPreferido`.

- [x] **Step 3: Implementar detecção de idioma em `Requisicao.php` e diretiva `@t` em `CompiladorVisao.php`**

Adicionar método `obterIdiomaPreferido()` em `Requisicao.php`, regex para `@t` em `CompiladorVisao.php` e dados compartilhados em `GerenciadorVisao.php`.

- [x] **Step 4: Executar o teste e validar sucesso**

Comando: `php testes/teste_i18n_visao.php`  
Esperado: Sucesso absoluto.

---

### Task 4: Tokens CSS para Temas (Dark, Light, Sistema) e Componentes de UI

**Files:**
- Modify: `nucleo_framework/Visao/Telas/layouts/principal.visao.php`
- Modify: `nucleo_framework/Visao/Telas/dashboard/inicio.visao.php`
- Modify: `nucleo_framework/Aplicacao/Controladores/ControladorDashboard.php`
- Test: `testes/teste_i18n_temas_dashboard.php`

**Interfaces:**
- Consumes: Dicionários i18n, `Tradutor` e variáveis CSS semânticas.
- Produces: Layout completo com seletores de Tema (🌙 Escuro, ☀️ Claro, 💻 Sistema) e Idioma (🇧🇷 PT, 🇺🇸 EN, 🇪🇸 ES), e dashboard com textos localizados.

- [x] **Step 1: Escrever teste de renderização do Dashboard com temas e i18n**

Criar `testes/teste_i18n_temas_dashboard.php` verificando que a renderização do dashboard em `pt-BR`, `en-US` e `es-ES` contém as strings corretas e os atributos de temas CSS.

- [x] **Step 2: Executar o teste para verificar falha**

Comando: `php testes/teste_i18n_temas_dashboard.php`  
Esperado: Falha pois as visões ainda possuem textos fixos em português sem `@t`.

- [x] **Step 3: Atualizar layout `principal.visao.php` e tela `inicio.visao.php` com tokens CSS e seletores**

Implementar paleta semântica Dark/Light/Sistema, script anti-FOUC, seletores de tema e idioma no cabeçalho e internacionalização das strings com `@t(...)`.

- [x] **Step 4: Ajustar `ControladorDashboard.php` para sincronizar idioma da requisição**

Sincronizar idioma ativo no `Tradutor` com base em `$requisicao->obterIdiomaPreferido()`.

- [x] **Step 5: Executar o teste e validar aprovação**

Comando: `php testes/teste_i18n_temas_dashboard.php`  
Esperado: PASS.

---

### Task 5: Suíte Consolidada, Telemetria de Recursos e Documentação

**Files:**
- Create: `testes/teste_i18n_temas.php`
- Modify: `testes/executar_todos.php`
- Modify: `.gemini/workspace/project_context.md`
- Modify: `README.md`

- [x] **Step 1: Criar `testes/teste_i18n_temas.php` unificando todos os cenários**

Validar em lote:
- Credenciais Herd
- Troca de idioma em tempo de execução
- Interpolação de valores
- Comportamento de fallbacks
- Renderização dos 3 temas (dark, light, sistema)
- Medição de memória (< 4.0 MB) e latência (< 2.0 ms)

- [x] **Step 2: Atualizar `testes/executar_todos.php`**

Adicionar `teste_i18n_temas.php` como suíte oficial de teste nº 7.

- [x] **Step 3: Executar a suíte completa de testes**

Comando: `php testes/executar_todos.php`  
Esperado: Todas as 7 suítes passando com 100% de sucesso.

- [x] **Step 4: Atualizar a documentação de contexto em `.gemini/workspace/project_context.md` e `README.md`**

Registrar a ADR-006 (i18n O(1) e Arquitetura de Temas CSS Semânticos) e os parâmetros locais do Herd.
