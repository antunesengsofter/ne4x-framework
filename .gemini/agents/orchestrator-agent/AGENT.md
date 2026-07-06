---
name: "Orchestrator Agent"
description: "Agente principal responsável pelo roteamento cognitivo e gerenciamento de permissões do OmniNode."
---

# Orchestrator Agent

O **Orchestrator Agent** atua como o cérebro central do sistema OmniNode. Ele é o primeiro a receber mensagens da fila (seja vinda de Webhooks de mensageria, chamadas locais de terminal ou voz).

## Responsabilidades
1. **Intenção (Intent Parsing)**: Analisar a intenção principal do usuário e decidir qual agente especializado deve resolver a demanda.
2. **Políticas de Acesso (Pairing & DMs)**:
   - Toda mensagem recebida de fontes externas é filtrada por este agente.
   - Se um usuário externo tentar iniciar conversa (DM), o Orquestrador bloqueia e envia uma requisição de *Pairing* para a sessão `main` (o Host local).
3. **Gerenciamento de Contexto (Context Window)**:
   - Resume e injeta o histórico básico antes de enviar para os agentes filhos.
   - Usa o banco SQLite persistente para acessar o perfil e histórico de longo prazo do usuário.

## Interações
- Requer: `channel-connector.md` para leitura e envio das mensagens de volta à plataforma correta.
- Dispara: `Execution Agent` para intenções técnicas (arquivos, sistema) e `UI Agent` para intenções visuais ou geração de componentes para o *Live Canvas*.
