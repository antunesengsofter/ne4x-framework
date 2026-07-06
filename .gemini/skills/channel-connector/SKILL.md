---
name: "Channel Connector"
description: "Interface única e abstrata para envio e escuta de mensagens em múltiplas redes (Discord, Slack, Telegram)."
---

# Channel Connector (Skill)

O **Channel Connector** abstrai a complexidade do *Multi-Channel Inbox*. Nossos agentes não precisam saber que estão falando no Telegram ou no Slack. Eles falam com esta Skill.

## Funções Providas
- `send_message(channel_id, target, content)`: Entrega uma mensagem formatada de acordo com as regras restritivas do canal alvo.
- `send_action_card(channel_id, target, components)`: Envia botões ou opções estruturadas para o canal, abstraindo o callback de cada plataforma respectiva.
- `update_message(channel_id, target, message_id, content)`: Suporte para edições e "streaming fake" de respostas longas.

## Segurança Inerente
A habilidade possui *Pairing Validation*. Se `send_message` tentar enviar uma DM a um ID que não possui as "flags de pareamento aprovadas", a API levanta exceção e nega o envio (Zero-Trust fallback).
