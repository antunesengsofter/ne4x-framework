# Regras Gerais e Diretrizes do Workspace

Este documento estabelece as diretrizes de desenvolvimento para os agentes cognitivos trabalhando no ecossistema ne4x-system.

## 1. Regras Fundamentais do Projeto

Todas as atividades de desenvolvimento e manutencao devem seguir rigidamente as seguintes diretrizes:

1. **Ausencia de Emojis:** E estritamente proibido o uso de emojis em comentarios de codigo, strings de erro, documentacao tecnica, logs, mensagens de commit do Git ou qualquer outro arquivo do workspace.
2. **Isolamento de Tenants (Multi-Tenancy):** Todas as tabelas que armazenam dados de locatarios devem herdar de NE4XBaseModel e contar com a coluna tenant_id. Toda consulta e operacao nas rotas deve filtrar explicitamente pelo tenant_id do usuario autenticado.
3. **Validacao Rigorosa:** Uso obrigatorio de Schemas Pydantic para validacao de entrada e saida no backend (FastAPI) e Zod no frontend.
4. **Logs Estruturados:** Nunca utilizar a funcao print() para depuracao. Utilizar logs estruturados atraves da biblioteca loguru.
5. **Governanca Local:** Todas as configuracoes de agentes, rules e skills devem ser salvas fisicamente sob o diretorio .gemini/ na raiz do projeto.

## 2. Padroes de Codificacao e Arquitetura

Para mais detalhes sobre regras de Backend (FastAPI, SQLAlchemy) e Frontend (TypeScript, React, Ink TUI), consulte o arquivo de padroes de codificacao em:
[coding_standards.md](file:///c:/Users/Antunes/Herd/ne4x-system/.gemini/rules/coding_standards.md)
