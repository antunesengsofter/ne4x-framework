# Especificação Técnica — Servidor Nativo Model Context Protocol (MCP)

## 1. Visão Geral e Objetivos

Esta especificação define a implementação da **Fase 11** do `ne4x-framework`: o desenvolvimento de um **Servidor Nativo MCP (Model Context Protocol)** 100% PHP (sem dependências Composer) compatível com a especificação oficial de 05/11/2024 da Anthropic.

### Objetivos Primários:
1. **Exposição de Ferramentas Corporativas para IDEs e Agentes de IA:** Permitir que ferramentas como Claude Desktop, Cursor, Windsurf e Google Antigravity executem ferramentas de CRM, ERP, CMS e IA do ne4x-framework via protocolo MCP.
2. **Reaproveitamento Total do `RegistroFerramentasIa`:** Todas as ferramentas declaradas via atributo `#[FerramentaIa]` nos módulos corporativos tornam-se imediatamente ferramentas MCP via método `tools/list` e `tools/call`.
3. **Padrão JSON-RPC 2.0 Estrito:** Tratamento de envelopes válidos, códigos de erro padrão (`-32700`, `-32600`, `-32601`, `-32602`, `-32603`) e suporte a requisições e notificações.
4. **Transporte Duplo:**
   - **Transporte Stdio (CLI):** Entrada padrão (`STDIN`) e saída padrão (`STDOUT`) via `nucleo_framework/Mcp/cli.php` para clientes locais como Claude Desktop e Cursor.
   - **Transporte HTTP (Web API):** Endpoint `POST /mcp` e `GET /mcp/sse` no Front Controller do ne4x-framework para agentes remotos.
5. **Exposição de Recursos e Prompts Corporativos:**
   - `resources/list` e `resources/read`: Catálogo de dados de ERP (`ne4x://erp/produtos`), CMS (`ne4x://cms/artigos`) e SaaS (`ne4x://saas/info`).
   - `prompts/list` e `prompts/get`: Prompts padronizados de análise corporativa.
6. **Governança Multi-Tenant:** Preservação automática do contexto do locatário autenticado ou do tenant padrão.

---

## 2. Decisões Arquiteturais (ADR-010)

- **ADR-010.1 — Versão do Protocolo MCP:** Adoção da versão `2024-11-05` no aperto de mão (`initialize`), declarando suporte às capacidades `tools`, `resources` e `prompts`.
- **ADR-010.2 — Zero Dependências em Runtime:** Implementação de envelopes JSON-RPC 2.0 e parse de I/O em PHP 8.2+ puro sem carregar bibliotecas externas.
- **ADR-010.3 — Isolamento de Erros e Sanitização (OWASP):** Erros de execução de ferramentas retornam no envelope `{content: [{type: "text", text: "..."}], isError: true}` para não derrubar a conexão MCP. Stack traces internos são restritos a logs privados.
- **ADR-010.4 — Integração Simbiótica com o Tool Calling da Fase 10:** O MCP Server atua como uma casca de protocolo sobre o `RegistroFerramentasIa`, garantindo DRY (Don't Repeat Yourself) e coesão absoluta na arquitetura.

---

## 3. Topologia dos Componentes MCP

```
[Claude Desktop / Cursor / Antigravity]
         │                 │
         ▼ (STDIN/STDOUT)  ▼ (HTTP POST /mcp)
 [cli.php (Stdio)]   [ControladorMcp.php]
         │                 │
         └────────┬────────┘
                  ▼
          [ServidorMcp.php] ◄──► [ProtocoloMcp.php]
                  │
      ┌───────────┴───────────┐
      ▼                       ▼
[RegistroFerramentasIa]  [Recursos & Prompts]
 (CRM, ERP, CMS, Trader)   (ne4x://*)
```

---

## 4. Matriz de Entregáveis

| Arquivo | Namespace | Responsabilidade |
| :--- | :--- | :--- |
| `nucleo_framework/Mcp/ProtocoloMcp.php` | `Nucleo\Mcp` | Parser, validador e gerador de mensagens e erros JSON-RPC 2.0. |
| `nucleo_framework/Mcp/ServidorMcp.php` | `Nucleo\Mcp` | Orquestrador dos métodos MCP (`initialize`, `tools/*`, `resources/*`, `prompts/*`). |
| `nucleo_framework/Mcp/Transporte/TransporteStdio.php` | `Nucleo\Mcp\Transporte` | Loop de I/O de streaming bidirecional sobre STDIN e STDOUT. |
| `nucleo_framework/Mcp/Controladores/ControladorMcp.php` | `Nucleo\Mcp\Controladores` | Controlador HTTP para `POST /mcp` e `GET /mcp/sse`. |
| `nucleo_framework/Mcp/cli.php` | N/A | Ponto de entrada executável para Claude Desktop e IDEs. |
| `testes/teste_servidor_mcp.php` | N/A | Suíte completa de testes automatizados do protocolo MCP. |
