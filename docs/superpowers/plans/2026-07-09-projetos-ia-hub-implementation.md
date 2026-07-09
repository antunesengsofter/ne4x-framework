# Projetos IA Hub Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar todas as 4 fases de melhorias do Projetos IA Hub: preencher os esqueletos dos templates (Python, Go, Vue, Flutter, CLI), povoar o diretório de código compartilhado (shared/), criar um CLI executável real no index.js, criar script de setup/init compatível com Windows e ajustar documentação e fluxos de CI/CD.

**Architecture:** O hub atuará como um monorepo organizando templates e projetos reais. O `index.js` será transformado em um gerenciador CLI puro em Node.js para clonar templates, visualizar status e obter documentação de forma cross-platform. O diretório `shared/` conterá utilitários e definições TypeScript comuns que podem ser consumidos entre projetos.

**Tech Stack:** Node.js, Python/FastAPI, Go, Vue.js, Flutter, TypeScript, Docker, GitHub Actions, PowerShell.

## Global Constraints

- Todos os comentários de código, textos informativos e strings de usuário devem ser em Português (Brasileiro).
- Usar apenas módulos nativos do Node.js no CLI central (`index.js`).
- Não reescrever nem alterar os arquivos `README.md` dos templates se eles já contêm documentação rica, apenas criar os arquivos de código.
- As referências a caminhos no Windows devem usar barras invertidas normais ou ser compatíveis com PowerShell e cmd.

---

### Task 1: Python FastAPI Template (Fase 2)

**Files:**
- Create: `templates/python-fastapi/requirements.txt`
- Create: `templates/python-fastapi/main.py`
- Create: `templates/python-fastapi/Dockerfile`
- Create: `templates/python-fastapi/.env.example`
- Create: `templates/python-fastapi/src/__init__.py`
- Create: `templates/python-fastapi/src/config.py`
- Create: `templates/python-fastapi/src/routes/__init__.py`
- Create: `templates/python-fastapi/src/routes/api.py`
- Create: `templates/python-fastapi/src/models/__init__.py`
- Create: `templates/python-fastapi/src/models/base.py`
- Create: `templates/python-fastapi/tests/__init__.py`
- Create: `templates/python-fastapi/tests/test_main.py`

- [ ] **Step 1: Criar o requirements.txt do FastAPI**
- [ ] **Step 2: Criar o entrypoint main.py com rotas básicas, CORS e inicialização**
- [ ] **Step 3: Criar o Dockerfile multi-stage para Python 3.11**
- [ ] **Step 4: Criar o .env.example correspondente**
- [ ] **Step 5: Criar os arquivos de estrutura do src/ (config.py, api.py, base.py)**
- [ ] **Step 6: Criar um teste simples com pytest em tests/test_main.py**

---

### Task 2: Go gRPC Template (Fase 2)

**Files:**
- Create: `templates/go-grpc/go.mod`
- Create: `templates/go-grpc/main.go`
- Create: `templates/go-grpc/Dockerfile`
- Create: `templates/go-grpc/.env.example`
- Create: `templates/go-grpc/cmd/server/main.go`
- Create: `templates/go-grpc/internal/config/config.go`
- Create: `templates/go-grpc/internal/server/server.go`
- Create: `templates/go-grpc/proto/service.proto`

- [ ] **Step 1: Criar go.mod**
- [ ] **Step 2: Criar proto/service.proto**
- [ ] **Step 3: Criar estrutura interna (config.go, server.go, cmd/server/main.go, main.go)**
- [ ] **Step 4: Criar Dockerfile e .env.example**

---

### Task 3: Vue.js 3 + TypeScript Template (Fase 2)

**Files:**
- Create: `templates/vue-web/package.json`
- Create: `templates/vue-web/vite.config.ts`
- Create: `templates/vue-web/tsconfig.json`
- Create: `templates/vue-web/tsconfig.app.json`
- Create: `templates/vue-web/tsconfig.node.json`
- Create: `templates/vue-web/index.html`
- Create: `templates/vue-web/env.d.ts`
- Create: `templates/vue-web/src/main.ts`
- Create: `templates/vue-web/src/App.vue`
- Create: `templates/vue-web/src/assets/main.css`
- Create: `templates/vue-web/src/router/index.ts`
- Create: `templates/vue-web/src/views/HomeView.vue`
- Create: `templates/vue-web/src/views/AboutView.vue`
- Create: `templates/vue-web/src/components/HelloWorld.vue`
- Create: `templates/vue-web/src/stores/counter.ts`

- [ ] **Step 1: Criar package.json e tsconfig files**
- [ ] **Step 2: Criar index.html e vite.config.ts**
- [ ] **Step 3: Criar src/main.ts, App.vue e assets/main.css**
- [ ] **Step 4: Criar componentes e views com Pinia e Router**

---

### Task 4: Flutter Mobile Template (Fase 2)

**Files:**
- Create: `templates/flutter-mobile/pubspec.yaml`
- Create: `templates/flutter-mobile/lib/main.dart`
- Create: `templates/flutter-mobile/lib/screens/home_screen.dart`
- Create: `templates/flutter-mobile/lib/widgets/app_card.dart`
- Create: `templates/flutter-mobile/lib/services/api_service.dart`
- Create: `templates/flutter-mobile/lib/models/project.dart`
- Create: `templates/flutter-mobile/lib/providers/project_provider.dart`

- [ ] **Step 1: Criar pubspec.yaml**
- [ ] **Step 2: Criar lib/main.dart e lib/models/project.dart**
- [ ] **Step 3: Criar widgets, providers e screens com Riverpod**

---

### Task 5: CLI/TUI Tool Template (Fase 2)

**Files:**
- Create: `templates/cli-tool/package.json`
- Create: `templates/cli-tool/tsconfig.json`
- Create: `templates/cli-tool/src/index.ts`
- Create: `templates/cli-tool/src/commands/help.ts`
- Create: `templates/cli-tool/src/commands/version.ts`
- Create: `templates/cli-tool/src/utils/colors.ts`
- Create: `templates/cli-tool/src/utils/logger.ts`
- Create: `templates/cli-tool/bin/cli.js`

- [ ] **Step 1: Criar package.json e tsconfig.json**
- [ ] **Step 2: Criar utils, commands e index.ts**

---

### Task 6: Shared Code (Fase 2)

**Files:**
- Create: `shared/types/common.ts`
- Create: `shared/types/api.ts`
- Create: `shared/types/index.ts`
- Create: `shared/utils/helpers.ts`
- Create: `shared/utils/api.ts`
- Create: `shared/utils/logger.ts`
- Create: `shared/utils/index.ts`
- Create: `shared/docs/CONVENTIONS.md`

- [ ] **Step 1: Criar as interfaces typescript em shared/types/**
- [ ] **Step 2: Criar os utilitários comuns em shared/utils/**
- [ ] **Step 3: Criar shared/docs/CONVENTIONS.md para regras de codificação do time**

---

### Task 7: Hub CLI & Scripts Windows (Fase 3)

**Files:**
- Modify: `index.js` (Substituir placeholder por CLI real)
- Modify: `package.json` (Adicionar link "bin" e novos scripts)
- Create: `scripts/init-project.ps1` (Script PowerShell equivalente ao .sh)

- [ ] **Step 1: Reescrever index.js como uma ferramenta CLI robusta (list, create, status, info, help)**
- [ ] **Step 2: Atualizar o package.json adicionando o "bin" e scripts adicionais**
- [ ] **Step 3: Criar o scripts/init-project.ps1 para suporte nativo ao Windows**

---

### Task 8: Documentação, EditorConfig e CI/CD (Fase 4)

**Files:**
- Create: `.editorconfig`
- Modify: `setup.md`
- Modify: `docs/README.md`
- Modify: `shared/README.md`
- Modify: `.github/workflows/ci-cd.yml`

- [ ] **Step 1: Criar o arquivo .editorconfig**
- [ ] **Step 2: Atualizar setup.md trazendo comandos winget/chocolatey para Windows**
- [ ] **Step 3: Adicionar notas de clarificação sobre templates vs project-templates em docs/README.md**
- [ ] **Step 4: Atualizar shared/README.md corrigindo erros gramaticais e a pasta configs**
- [ ] **Step 5: Corrigir o CI/CD (.github/workflows/ci-cd.yml) tornando-o utilizável**
