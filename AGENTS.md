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

