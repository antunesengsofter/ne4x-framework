# ADR-002: Model Context Protocol (MCP) com Auto-Discovery em Multi-Harness

## Status
Aceito (Accepted)

## Data
2026-11-09

## Contexto
Com o avanço dos assistentes e agentes autônomos de IA (Claude Code, Gemini CLI, Antigravity CLI e Cursor), tornou-se indispensável disponibilizar as capacidades corporativas do `ne4x-framework` diretamente para essas LLMs via especificação padrão aberta.

Requisitos essenciais:
1. Conformidade estrita com o protocolo aberto JSON-RPC 2.0 / MCP (2024-11-05).
2. Suporte bidirecional a múltiplos transportes:
   - **Stdio:** Canal de comunicação rápido por pipe padrão para IDEs e CLIs locais.
   - **HTTP / SSE:** Streaming de Server-Sent Events e endpoints POST/GET com cabeçalhos CORS e `Mcp-Session-Id` para clientes Web e Electron.
3. Descoberta declarativa em tempo de execução via atributo nativo `#[FerramentaIa]`, preservando isolamento multi-tenant (`id_tenant`) oculto dos parâmetros expostos ao modelo.
4. Auto-descoberta universal sem necessidade de instalação manual por meio de configuração `.mcp.json` na raiz do projeto.

## Decisão
Implementamos um Servidor MCP nativo em PHP puro (sem Composer ou dependências em runtime):
- **Configuração Canônica:** Arquivo [`.mcp.json`](file:///c:/laragon/www/ne4x-framework/.mcp.json) na raiz do repositório mapeando o servidor `ne4x-framework` com o comando `php` e argumentos `["bin/mcp.php", "--tenant=1"]`.
- **Pontos de Entrada Stdio:** Script executável [`bin/mcp.php`](file:///c:/laragon/www/ne4x-framework/bin/mcp.php) com wrappers para Unix ([`bin/ne4x-mcp`](file:///c:/laragon/www/ne4x-framework/bin/ne4x-mcp)) e Windows ([`bin/ne4x-mcp.bat`](file:///c:/laragon/www/ne4x-framework/bin/ne4x-mcp.bat)).
- **Pontos de Entrada HTTP:** Endpoints `GET /mcp`, `POST /mcp` e `GET /mcp/sse` no [`ControladorMcp`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/Mcp/Controladores/ControladorMcp.php).
- **Catálogo & Reflexão:** [`CompiladorReflexaoFerramenta`](file:///c:/laragon/www/ne4x-framework/regras/CompiladorReflexaoFerramenta.php) compila em cache estático $O(1)$ [`nucleo_framework/Armazenamento/cache_ferramentas_ia.php`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/Armazenamento/cache_ferramentas_ia.php).

## Consequências
- Os 4 harnesses (Claude Code, Gemini CLI, Antigravity CLI e Cursor) descobrem e executam ferramentas, recursos URI (`ne4x://...`) e prompts corporativos automaticamente.
- Homologação coberta por 42 asserções em [`tests/teste_mcp_harness_integration.php`](file:///c:/laragon/www/ne4x-framework/tests/teste_mcp_harness_integration.php) com 100% de sucesso e RAM em 2.00 MB.

