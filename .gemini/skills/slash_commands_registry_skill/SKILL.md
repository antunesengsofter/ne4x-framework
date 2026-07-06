---
name: slash_commands_registry_skill
description: Implementação de um despachante global de comandos de barra (Slash Commands).
---

# Slash Commands Registry Skill

Quando for recriar o módulo de interatividade CLI, Gateway ou TUI para o Antunes-Agente-IA, use o padrão de registro único:

## Padrão Opcional
Não recrie lógicas (`if message == "/help":`) isoladamente no front-end do React, nem diretamente dentro do Webhook do Discord.

Crie um módulo abstrato contendo uma lista global: `COMMAND_REGISTRY = []`.
Crie uma classe de dados `CommandDef` contendo:
- `name`: Nome canônico.
- `aliases`: Tupla contendo abreviações do comando (ex: "/r" para "/resume").
- `description`: Texto de ajuda.
- `category`: Categoria de ferramentas (ex: Configuração, Sessões).

## Despacho
O Agente principal deve invocar um método `process_command(canonical_name, arguments)` que olha a entrada do usuário localmente. O registro será aproveitado não apenas para a execução final (onde há o *dispatch* nativo), mas para alimentar:
1. Autocomplete no `prompt_toolkit`.
2. Painel de Menu `/help` do TUI.
3. Menus interativos integrados diretamente via API do Telegram, Slack e Discord durante o *bootstrap* do Gateway.
