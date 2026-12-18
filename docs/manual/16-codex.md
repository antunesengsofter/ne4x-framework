# Codex no ne4x-framework

Abra a raiz do repositório no Codex CLI ou no IDE. Marque o projeto como confiável após revisar os arquivos locais. O Codex usa o `AGENTS.md` para as instruções do workspace e lê `.codex/config.toml` em projetos confiáveis.

## Skills AIOX

No CLI, use `/skills` ou mencione uma skill com `$`, como `$aiox-dev` para implementar uma story, `$aiox-architect` para decisões de arquitetura ou `$aiox-qa` para revisão e validação. Os 12 atalhos estão publicados em `.agents/skills` e carregam as respectivas definições em `.aiox-core/development/agents`. Ao editar um desses atalhos, mantenha a cópia correspondente em `.codex/skills` sincronizada para os fluxos existentes.

## MCP local

O servidor `ne4x-framework` usa Node.js para iniciar `bin/mcp.php` por STDIO, no ambiente de desenvolvimento e no tenant local `1`, conforme a configuração MCP do projeto. Use PHP 8.3 ou superior. O lançador procura `NE4X_PHP`, depois `php` no `PATH`. No Windows, se `php` estiver fora do `PATH`, procura a versão mais recente com `php.ini` em `laragon/bin/php` na unidade do sistema.

Antes de abrir o Codex, configure `NE4X_PHP` com o caminho completo do executável se o PHP estiver em outro local. As ferramentas que acessam o banco usam a configuração local da aplicação. Mantenha as credenciais no `.env`.

Na raiz, rode `codex mcp list` para conferir o registro e use `/mcp` em uma nova sessão para conferir a conexão.

## Verificações

Rode `npm run lint`, `npm run typecheck` e `npm test`. O último comando exige `APP_ENV=testing` e um banco descartável cujo nome comece com `ne4x_saas_verificacao_`, pois as suítes alteram fixtures.

- [Descoberta de skills no Codex](https://learn.chatgpt.com/docs/build-skills#where-codex-loads-local-skills)
- [Configuração MCP no Codex](https://learn.chatgpt.com/docs/extend/mcp?surface=cli#configure-with-config-toml)
