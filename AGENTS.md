# Antigravity Workspace Guidelines — ne4x-framework

Este repositório utiliza a governança e o ecossistema de agentes do **Google Antigravity**.

## Diretrizes Mestras
- As regras globais de governança e catálogo de agentes especializados estão definidas em [`.gemini/AGENTS.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/AGENTS.md).
- As diretrizes de engenharia e estilo de código residem em [`.gemini/rules/coding_standards.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/coding_standards.md).
- Os padrões de operação dos agentes e do Antigravity residem em [`.gemini/rules/antigravity_best_practices.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/rules/antigravity_best_practices.md).
- O contexto e histórico arquitetural do projeto estão em [`.gemini/workspace/project_context.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/workspace/project_context.md).

## Resolução de Habilidades (Skills)
As habilidades personalizadas e especializadas deste workspace estão registradas em [`.agents/skills.json`](file:///c:/laragon/www/ne4x-framework/.agents/skills.json) e localizadas em [`.gemini/skills/`](file:///c:/laragon/www/ne4x-framework/.gemini/skills/).

## Servidor MCP (Model Context Protocol)
O projeto conta com um servidor MCP nativo (JSON-RPC 2.0 / MCP 2024-11-05) integrado aos AI Harnesses (Claude Code, Gemini CLI, Antigravity CLI e Cursor):
- Configuração de auto-descoberta: [`.mcp.json`](file:///c:/laragon/www/ne4x-framework/.mcp.json)
- Ponto de entrada CLI Stdio: [`bin/mcp.php`](file:///c:/laragon/www/ne4x-framework/bin/mcp.php) (ou wrappers `bin/ne4x-mcp` / `bin/ne4x-mcp.bat`)
- Endpoints HTTP/SSE: `GET /mcp`, `POST /mcp`, `GET /mcp/sse`

## Codex

- Abra o Codex na raiz do repositório. Consulte o [guia do Codex](docs/manual/16-codex.md) para configurar o ambiente e verificar o MCP.
- Use `$aiox-dev`, `$aiox-architect` ou outra skill AIOX de [`.agents/skills`](.agents/skills) conforme a tarefa.
- O servidor MCP local é configurado em [`.codex/config.toml`](.codex/config.toml).


---

<!-- AIOX-MANAGED SECTIONS -->
<!-- These sections are managed by AIOX. Edit content between markers carefully. -->
<!-- Your custom content above will be preserved during updates. -->

<!-- AIOX-MANAGED-START: core -->
## Core Rules

1. Siga a Constitution em `.aiox-core/constitution.md`
2. Priorize `CLI First -> Observability Second -> UI Third`
3. Trabalhe por stories em `docs/stories/`
4. Nao invente requisitos fora dos artefatos existentes
<!-- AIOX-MANAGED-END: core -->

<!-- AIOX-MANAGED-START: quality -->
## Quality Gates

- Rode `npm run lint`
- Rode `npm run typecheck`
- Rode `npm test`
- Atualize checklist e file list da story antes de concluir
<!-- AIOX-MANAGED-END: quality -->

<!-- AIOX-MANAGED-START: codebase -->
## Project Map

- Core framework: `.aiox-core/`
- CLI entrypoints: `bin/`
- Shared packages: `packages/`
- Tests: `tests/`
- Docs: `docs/`
<!-- AIOX-MANAGED-END: codebase -->

<!-- AIOX-MANAGED-START: commands -->
## Common Commands

- `npm run sync:ide`
- `npm run sync:ide:check`
- `npm run sync:skills:codex`
- `npm run sync:skills:codex:global` (opcional; neste repo o padrao e local-first)
- `npm run validate:structure`
- `npm run validate:agents`
<!-- AIOX-MANAGED-END: commands -->

<!-- AIOX-MANAGED-START: shortcuts -->
## Agent Shortcuts

Preferencia de ativacao no Codex CLI:
1. Use `/skills` e selecione `aiox-<agent-id>` vindo de `.agents/skills` (ex.: `aiox-architect`)
2. Se preferir, use os atalhos abaixo (`@architect`, `/architect`, etc.)

Interprete os atalhos abaixo carregando o arquivo correspondente em `.aiox-core/development/agents/` (fallback: `.codex/agents/`), renderize o greeting via `generate-greeting.js` e assuma a persona ate `*exit`:

- `@architect`, `/architect`, `/architect.md` -> `.aiox-core/development/agents/architect.md`
- `@dev`, `/dev`, `/dev.md` -> `.aiox-core/development/agents/dev.md`
- `@qa`, `/qa`, `/qa.md` -> `.aiox-core/development/agents/qa.md`
- `@pm`, `/pm`, `/pm.md` -> `.aiox-core/development/agents/pm.md`
- `@po`, `/po`, `/po.md` -> `.aiox-core/development/agents/po.md`
- `@sm`, `/sm`, `/sm.md` -> `.aiox-core/development/agents/sm.md`
- `@analyst`, `/analyst`, `/analyst.md` -> `.aiox-core/development/agents/analyst.md`
- `@devops`, `/devops`, `/devops.md` -> `.aiox-core/development/agents/devops.md`
- `@data-engineer`, `/data-engineer`, `/data-engineer.md` -> `.aiox-core/development/agents/data-engineer.md`
- `@ux-design-expert`, `/ux-design-expert`, `/ux-design-expert.md` -> `.aiox-core/development/agents/ux-design-expert.md`
- `@squad-creator`, `/squad-creator`, `/squad-creator.md` -> `.aiox-core/development/agents/squad-creator.md`
- `@aiox-master`, `/aiox-master`, `/aiox-master.md` -> `.aiox-core/development/agents/aiox-master.md`
<!-- AIOX-MANAGED-END: shortcuts -->
