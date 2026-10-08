# Configuração e Governança do Antigravity no ne4x-framework — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Configurar e padronizar toda a infraestrutura de pastas e governança do Antigravity no projeto `ne4x-framework` (`.gemini/`, `.gemini/agents/`, `.gemini/rules/`, `.gemini/skills/`, `.gemini/workspace/` e pontes de compatibilidade com `.agents/`).

**Architecture:** Estabelecer uma estrutura canônica onde `.gemini/` atua como o centro de governança (regras, contexto, catálogo de 18 agentes e 110+ skills), enquanto `AGENTS.md` na raiz e `.agents/skills.json` fornecem descoberta nativa e transparente para o motor do Antigravity IDE sem redundância.

**Tech Stack:** Antigravity Customization Engine, Markdown, JSON, Git, PowerShell (ambiente Windows / Laravel Herd).

## Global Constraints

- O idioma de documentação e diretrizes operacionais é Português do Brasil (PT-BR), mantendo termos técnicos de código em inglês.
- Todos os links para arquivos no workspace devem seguir o padrão GitHub markdown com o esquema `file:///` (ex: `[AGENTS.md](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/AGENTS.md)`).
- Cada skill deve residir estritamente em sua própria pasta contendo `SKILL.md` com cabeçalho YAML (`name` e `description`).
- Não deixar arquivos `.md` soltos diretamente na raiz de `.gemini/skills/`.
- O arquivo `.agents/skills.json` deve ser estritamente válido segundo a especificação de JSON.
- Commits atômicos no formato Conventional Commits.

---

### Task 1: Setup da Ponte de Compatibilidade Antigravity e Raiz

**Files:**
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.agents/skills.json`
- Create/Modify: `c:/Users/Antunes/Herd/ne4x-framework/AGENTS.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/.gitignore`

**Interfaces:**
- Consumes: Diretrizes de descoberta do Antigravity Customization System.
- Produces: Arquivo `skills.json` válido para indexação de skills e ponto de entrada raiz `AGENTS.md`.

- [ ] **Step 1: Criar o arquivo `.agents/skills.json`**

Criar o diretório `.agents/` se não existir e escrever `.agents/skills.json`:

```json
{
  "entries": [
    {
      "path": ".gemini/skills"
    }
  ]
}
```

- [ ] **Step 2: Validar a sintaxe do `.agents/skills.json`**

Executar no PowerShell:
```powershell
Get-Content -Raw .agents/skills.json | ConvertFrom-Json | Select-Object -ExpandProperty entries
```
Saída esperada: Objeto contendo `path: .gemini/skills`.

- [ ] **Step 3: Criar o ponto de entrada `AGENTS.md` na raiz**

Escrever o conteúdo de `AGENTS.md` na raiz apontando para `.gemini/AGENTS.md` e regras ativas:

```markdown
# Antigravity Workspace Guidelines — ne4x-framework

Este repositório utiliza a governança e o ecossistema de agentes do **Google Antigravity**.

## Diretrizes Mestras
- As regras globais de governança e catálogo de agentes especializados estão definidas em [`.gemini/AGENTS.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/AGENTS.md).
- As diretrizes de engenharia e estilo de código residem em [`.gemini/rules/coding_standards.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/coding_standards.md).
- Os padrões de operação dos agentes e do Antigravity residem em [`.gemini/rules/antigravity_best_practices.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/antigravity_best_practices.md).
- O contexto e histórico arquitetural do projeto estão em [`.gemini/workspace/project_context.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/workspace/project_context.md).

## Resolução de Habilidades (Skills)
As habilidades personalizadas e especializadas deste workspace estão registradas em [`.agents/skills.json`](file:///c:/Users/Antunes/Herd/ne4x-framework/.agents/skills.json) e localizadas em [`.gemini/skills/`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/skills/).
```

- [ ] **Step 4: Criar `.gemini/.gitignore`**

Garantir proteção contra arquivos temporários e caches gerados em `.gemini/`:

```gitignore
# Antigravity temporary session files
*.tmp
*.log
.cache/
```

- [ ] **Step 5: Commit das pontes de compatibilidade**

```bash
git add AGENTS.md .agents/skills.json .gemini/.gitignore
git commit -m "feat: adicionar ponto de entrada AGENTS.md e registro .agents/skills.json"
```

---

### Task 2: Implementação da Governança Mestra e Catálogo de Agentes

**Files:**
- Modify: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/AGENTS.md`

**Interfaces:**
- Consumes: Catálogo dos 18 agentes em `.gemini/agents/`.
- Produces: Guia mestre de orquestração com tabela de ativação de agentes.

- [ ] **Step 1: Redigir o arquivo mestre `.gemini/AGENTS.md`**

Preencher `.gemini/AGENTS.md` com:
1. Missão do ecossistema ne4x-framework.
2. Protocolo de atuação (Progressive Disclosure, Clean Code, TDD, Título e links em PT-BR).
3. Tabela completa dos 18 agentes existentes em `.gemini/agents/` com papel e comando/contexto de ativação:
   - `agente-arquiteto-de-software` (`/arquitetar`)
   - `agente-de-engenharia-de-sistemas-performance-otimizacao` (`/otimizar`)
   - `agente-de-ia-mestre-devops-de-elite` (`/devops`)
   - `agente-de-ia-mestre-sysadmin-de-elite` (`/sysadmin`)
   - `agente-de-inteligencia-artificial-desenvolvedor-de-software-full-stack-php` (`/php-dev`)
   - `agente-de-inteligencia-artificial-desenvolvedor-de-software-full-stack-php-links`
   - `agente-de-inteligencia-artificial-desenvolvedor-de-software-full-stack-php-ptbr`
   - `analytics`
   - `analytics-product`
   - `analytics-tracking`
   - `analyze-project`
   - `database_agent`
   - `execution-agent`
   - `orchestrator`
   - `orchestrator-agent`
   - `python_core_agent`
   - `tui_frontend_agent`
   - `ui-agent`
4. Instruções de fluxo de trabalho para IAs (Discovery -> Arquitetura -> Implementação TDD -> Validação).

- [ ] **Step 2: Verificar o conteúdo do arquivo `.gemini/AGENTS.md`**

Inspecionar se o arquivo possui mais de 50 linhas e se todos os links markdown utilizam a sintaxe `file:///`.

- [ ] **Step 3: Commit da governança mestra**

```bash
git add .gemini/AGENTS.md
git commit -m "feat: documentar governanca mestra e catalogo de agentes em .gemini/AGENTS.md"
```

---

### Task 3: Implementação das Regras Modulares

**Files:**
- Modify: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/coding_standards.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/antigravity_best_practices.md`

**Interfaces:**
- Consumes: Padrões técnicos de engenharia de software e diretrizes Antigravity.
- Produces: Regras modulares vinculantes para o workspace.

- [ ] **Step 1: Implementar `.gemini/rules/coding_standards.md`**

Estruturar padrões de código com:
1. Padrões PHP 8.3+: `declare(strict_types=1);`, PSR-12 / PER-CS 2.0, tipos estritos em parâmetros e retornos.
2. Arquitetura limpa: Injeção de dependências (PSR-11), Repositories com PDO Prepared Statements (`:param`), separação de responsabilidades (Kernel, Router, Container, Controller, Model, View).
3. Resiliência: Sem funções de término abrupto (`die()`, `exit()`), uso de exceções customizadas, logging compatível com PSR-3.
4. Git: Conventional Commits (`feat:`, `fix:`, `refactor:`, `docs:`, `test:`).

- [ ] **Step 2: Implementar `.gemini/rules/antigravity_best_practices.md`**

Estruturar diretrizes de operação de IA com:
1. Progressive Disclosure: Não sobrecarregar contexto; ler skills sob demanda.
2. Evidência antes de asserções: Validar saídas via terminal antes de declarar conclusão.
3. Anti-alucinação: Nunca inventar pacotes, métodos ou parâmetros inexistentes.
4. Nomenclatura e links: Markdown GitHub com `file:///` para todos os caminhos.

- [ ] **Step 3: Verificar os arquivos de regras criados**

Garantir que nenhum dos arquivos esteja vazio e que a formatação esteja impecável.

- [ ] **Step 4: Commit das regras**

```bash
git add .gemini/rules/coding_standards.md .gemini/rules/antigravity_best_practices.md
git commit -m "feat: definir coding standards e boas praticas do antigravity em .gemini/rules"
```

---

### Task 4: Contexto do Workspace e Padronização de Skills

**Files:**
- Modify: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/workspace/project_context.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/skills/arquiteto-nucleo-php/SKILL.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/skills/integrador-cms-webhooks/SKILL.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/skills/motor-templates-view/SKILL.md`
- Create: `c:/Users/Antunes/Herd/ne4x-framework/.gemini/skills/repositorio-banco-pdo/SKILL.md`
- Delete: Os 4 arquivos soltos `.gemini/skills/*.md`

**Interfaces:**
- Consumes: Arquivos soltos de skills e contexto de desenvolvimento.
- Produces: `project_context.md` populado e conformidade total da pasta de skills.

- [ ] **Step 1: Implementar `.gemini/workspace/project_context.md`**

Redigir a fonte única de verdade do projeto com:
1. Identidade: ne4x-framework (framework modular de alta performance).
2. Ambiente de desenvolvimento: Windows com Laravel Herd (PHP 8.3/8.4/8.5).
3. Mapeamento de pastas de referência (`origem/linguagem/`, `origem/frameworks/`).
4. Estado atual do projeto: Fase 1 (Fundação e Governança Antigravity) concluída.
5. Backlog e próximos passos técnicos.

- [ ] **Step 2: Criar as pastas e migrar as 4 skills para seus respectivos `SKILL.md`**

Criar os diretórios e gravar os arquivos:
1. `.gemini/skills/arquiteto-nucleo-php/SKILL.md`
2. `.gemini/skills/integrador-cms-webhooks/SKILL.md`
3. `.gemini/skills/motor-templates-view/SKILL.md`
4. `.gemini/skills/repositorio-banco-pdo/SKILL.md`
Mantendo o cabeçalho YAML e todo o conteúdo técnico original.

- [ ] **Step 3: Remover os 4 arquivos soltos da raiz de `.gemini/skills/`**

Remover os arquivos soltos:
- `.gemini/skills/arquiteto-nucleo-php.md`
- `.gemini/skills/integrador-cms-webhooks.md`
- `.gemini/skills/motor-templates-view.md`
- `.gemini/skills/repositorio-banco-pdo.md`

- [ ] **Step 4: Verificar que não restam arquivos soltos em `.gemini/skills/`**

Executar no PowerShell:
```powershell
Get-ChildItem -Path .gemini/skills -File -Filter "*.md"
```
Saída esperada: Vazia (nenhum arquivo solto).

- [ ] **Step 5: Commit do contexto do workspace e padronização de skills**

```bash
git add .gemini/workspace/project_context.md .gemini/skills/
git commit -m "feat: documentar contexto do workspace e padronizar skills em pastas canonicas"
```

---

### Task 5: Verificação de Integridade e Validação Final

**Files:**
- Audit: Todos os arquivos em `.gemini/`, `.agents/` e raiz.

**Interfaces:**
- Consumes: Todo o workspace configurado.
- Produces: Relatório de integridade 100% aprovado.

- [ ] **Step 1: Executar script de validação de conformidade**

Executar script PowerShell de verificação:
1. Verificar parsing de `.agents/skills.json`.
2. Verificar que `AGENTS.md`, `.gemini/AGENTS.md`, `coding_standards.md`, `antigravity_best_practices.md` e `project_context.md` não estão vazios.
3. Verificar que todas as pastas de skills contêm `SKILL.md`.
4. Verificar status do git.

- [ ] **Step 2: Commit final de alinhamento se houver ajustes**

```bash
git status
```
Confirmar árvore limpa e commits organizados.
