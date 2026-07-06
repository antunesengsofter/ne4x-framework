---
name: react_ink_tui_skill
description: Habilidade para estruturar aplicações React baseadas em terminal (Ink) visando interfaces responsivas para IA.
---

# Terminal UI com React Ink Skill

Sempre que atuar no módulo de interface (`ui-tui`) do Antunes-Agente-IA, aplique as seguintes exigências de UX e de gerência de estado:

1. **Estado Compartilhado via Nanostores:**
   Abandone a passagem excessiva de propriedades e evite os "God Hooks" para contexto da árvore do React. Se o terminal, o fluxo de rede e as janelas de chat compartilham um dado (ex: "IsProcessing" ou "CurrentSessionID"), utilize as funções atômicas da biblioteca `nanostores`.

2. **Tipagem e Callbacks:**
   Sempre use `interface` para os objetos e as propriedades publicas; evite usar `type X = {}`. Retornos nulos de intenção de interface não assíncrona devem preencher a chamada inteira com explicitidade: `onClick={() => void acceptApproval()}`.

3. **Arquitetura de Streams e Feedback Visual:**
   Sempre crie um renderizador que trate a resposta em partes (chunks). Enquanto a resposta da IA for recebida em delta RPC, renderize blocos em Markdown adaptativos.
   Sempre exiba um subcomponente fofo/expressivo (Spinner) reagindo a latência da rede e mudando seu rosto (`waiting_faces` / `thinking_faces`) configurados nos arquivos globais de "Skin" (YAML).
