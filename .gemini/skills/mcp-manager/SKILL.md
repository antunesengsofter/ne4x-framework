---
name: "MCP Manager"
description: "Habilidade de sistema para mapear, conectar e consumir servidores via Model Context Protocol (MCP)."
---

# MCP Manager (Skill)

O **MCP Manager** atua como uma habilidade vital para a extensibilidade do sistema.

## Funções Providas
- `discover_mcp_servers`: Busca na pasta `/mcp` e configurações globais por instâncias MCP disponíveis (ex: repositórios GitHub, leitura de banco de dados, extensões de VSCode).
- `connect_mcp_server`: Estabelece a ponte StdIO / SSE com um servidor MCP externo e expõe as ferramentas (`tools`), prompts e recursos fornecidos pelo servidor para os Agentes de destino.
- `execute_mcp_tool`: Dispara com segurança uma ferramenta contida em um servidor mapeado, aguardando resposta para repasse na árvore de execução.

## Casos de Uso
1. O usuário deseja que o OmniNode responda buscando arquivos do Notion.
2. Em vez de criar um código nativo de integração, o MCP Manager apenas conecta um `notion-mcp-server` local, estendendo dinamicamente as "Tools" disponíveis no sistema.
