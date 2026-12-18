# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/). Versionamento semântico.

## [Não lançado]

## [1.3.0] - 2026-12-18
### Adicionado
- Acesso centralizado por empresa: middlewares, controladores e repositórios SaaS (credenciais, domínios, auditoria, consumo de IA, conversas privadas) — ver [ADR 0005](docs/decisions/0005-acesso-centralizado-por-empresa.md).
- Migrações SQL 006–020 (catálogo de acesso, domínios, credenciais de integração, auditoria, consumo mensal de IA, integridade de vínculos, índices do CMS).
- Camada de cache unificada (contrato, drivers de arquivo e memória, gerenciador).
- Ferramentas CLI/MCP: in/ne4x.php, in/codex-mcp.mjs, in/qualidade.mjs, medição de desempenho e verificação de contratos HTTP; inspeção de banco local via MCP.
- Documentação: manuais 15 (migração de projetos) e 16 (Codex), especificação SaaS 2.0, relatórios de engenharia reversa e stories.
- Novos testes: acesso SaaS (MySQL), autorização de rotas e migração legada.

### Alterado
- Refatoração de arquivos grandes em módulos menores (branch efactor/giant-files) e ajustes no roteador, sessão, JWT e gateway de IA.
- Novas telas públicas/CMS e ativos estáticos em public_html/ativos/.
- .gitignore passa a excluir exemplo/ (fontes de terceiros), .aiox-core/ e diretórios de IDE gerados localmente.

## [1.2.0]
- Ver histórico git (docs(manual): atualizar documentação do framework para versão 1.2.0).