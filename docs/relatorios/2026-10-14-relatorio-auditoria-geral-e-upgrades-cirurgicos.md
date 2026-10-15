# Relatório de Auditoria Geral e Upgrades Cirúrgicos — ne4x-framework

> **Data de Emissão:** 14 de Outubro de 2026  
> **Versão do Framework:** 1.0.0 (PHP 8.2+ / PHP 8.3 / PHP 8.4)  
> **Status:** Concluído com 100% de Aprovação  
> **Ambiente Operacional:** Laravel Herd & MySQL InnoDB Nativo (`127.0.0.1:3306`, banco `ne4x_banco`)  
> **Validação Automatizada:** 13 de 13 Suítes Aprovadas com Sucesso (Pico de RAM: 2.00 MB < Teto: 4.0 MB)  
> **Especificação Técnica Vinculada:** [`docs/especificacoes/2026-10-14-auditoria-geral-upgrades-cirurgicos-spec.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/docs/especificacoes/2026-10-14-auditoria-geral-upgrades-cirurgicos-spec.md)  
> **Plano de Tarefas Vinculado:** [`tasks/plano-auditoria-e-upgrades-cirurgicos.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/tasks/plano-auditoria-e-upgrades-cirurgicos.md)  

---

## 1. Sumário Executivo

Este documento consolida os resultados da **Auditoria Geral de Ponta a Ponta** realizada sobre o repositório `ne4x-framework`, inspecionando todas as camadas de software desde a **Fundação, Kernel HTTP e Camada de Persistência** até a **Orquestração de Domínio, Servidor Nativo MCP, Inteligência Artificial, Renderização de Telas e Healthchecks de Produção**.

O objetivo primordial foi detectar pontos de descontinuidade operacional — isto é, recursos e fluxos que constavam em documentações, manuais ou comentários de código, mas que em runtime falhavam de forma silenciosa ou bloqueavam o desenvolvedor —, aplicando **upgrades cirúrgicos sem alterar a arquitetura Clean MVC**, mantendo os princípios rígidos de **zero dependências Composer em runtime**, consumo de memória **inferior a 4.0 MB** e persistência **estritamente em MySQL / MariaDB**.

Todas as 7 anomalias identificadas foram corrigidas e validadas por uma nova bateria de testes automatizados, elevando o catálogo global para **13 suítes completas de testes** com 100% de aprovação.

---

## 2. Matriz de Diagnóstico: Falhas Mascaradas e Inconsistências Detectadas

Durante a auditoria analítica e a inspeção das rotas, identificou-se que certas exceções críticas estavam sendo capturadas por blocos genéricos `catch (Throwable)`, mascarando erros e apresentando catálogos vazios ou comportamentos degradados:

| # | Camada Afetada | Comportamento Documentado / Esperado | Realidade Encontrada em Runtime | Impacto / Causa Raiz |
|---|---|---|---|---|
| **1** | **Webroot & Hospedagem** | Inicialização imediata via Herd em `http://ne4x-framework.test/` ou cPanel. | O ponto de entrada único residia em `public_html/api_app/index.php`. O Herd procura `index.php` na raiz ou em `public_html/index.php`. | Erro 403 Forbidden ou 404 Not Found ao abrir a URL padrão no navegador. |
| **2** | **Camada de Dados (PDO)** | `ServidorMcp.php` utilizava `$conexao->pdo()` para obter a instância nativa de PDO. | `ConexaoBanco` só expunha o método `obterPdo()`. | `Fatal Error: Call to undefined method ConexaoBanco::pdo()`, silenciado silenciosamente por `catch (Throwable)` no MCP. |
| **3** | **SaaS Multi-Tenancy** | Modelo `Plano` e serviço `VerificadorLimitesSaas` controlavam cotas de tokens (`limiteTokensIa`). | A tabela MySQL `saas_planos` **não possuía a coluna** `limite_tokens_ia` no banco `ne4x_banco`. | Valores de limite eram zerados ao recarregar do banco; exceção de Mass Assignment ao tentar salvar novos planos. |
| **4** | **MCP (`ne4x://cms/artigos`)** | Leitura de artigos do CMS exposta para agentes externos (Claude/Cursor). | O servidor executava `SELECT ... data_publicacao FROM cms_artigos`. A coluna real no banco chamava-se `publicado_em`. | A consulta PDO falhava e o bloco `catch` devolvia 0 artigos com nota de erro genérica. |
| **5** | **MCP (`ne4x://crm/pipeline`)** | Manuais e documentações citavam recurso com o funil comercial do CRM. | O recurso não estava cadastrado no catálogo em memória do MCP. | Agentes externos recebiam código `-32602` (URI inexistente) ao consultar o funil. |
| **6** | **Navegação Web e Tenants** | Clicar nos links dos cards do Dashboard (`/api/erp/produtos`) deveria listar produtos do tenant. | Sem o cabeçalho `X-Tenant-Id` no navegador, o `ResolvedorTenant` retornava nulo e o controlador respondia HTTP 400. | Impossibilidade de navegação e visualização interativa dos endpoints sem ferramentas de API como cURL/Postman. |
| **7** | **Compilador de Templates** | Expressões como `@se(!empty($eventos))` deveriam ser compiladas para `<?php if (!empty($eventos)): ?>`. | O regex usava `$padraoParenteses = '(\((?:[^()]++|(?1))*\))'`. Ao ser precedido por `@(se|if)`, a recursão numérica `(?1)` referenciava a palavra `(se|if)` e não os parênteses. | A diretiva `@se` não era compilada, resultando em `syntax error, unexpected token "else"` na renderização da view principal. |

---

## 3. Detalhamento dos Upgrades Cirúrgicos Executados

### A. Pontos de Entrada Web (`index.php` e `public_html/index.php`)
- **Arquivo Criado:** [`index.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/index.php) na raiz do repositório.
- **Arquivo Criado:** [`public_html/index.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/public_html/index.php).
- **Mecanismo:** Delegação transparente para `public_html/api_app/index.php`.
- **Resultado:** Acesso imediato via `http://ne4x-framework.test/` no Laravel Herd, execução direta via CLI (`php index.php`) e compatibilidade total com cPanel / LiteSpeed sem necessidade de arquivos `.htaccess` complexos.

### B. Camada de Dados e Migração DDL MySQL
- **Arquivo Modificado:** [`nucleo_framework/Banco/ConexaoBanco.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Banco/ConexaoBanco.php)
  - Adicionado método alias `public function pdo(): PDO` delegando para `obterPdo()`, mantendo compatibilidade 100% estrita de tipagem.
- **Migração DDL Executada no MySQL:**
  ```sql
  ALTER TABLE saas_planos ADD COLUMN limite_tokens_ia INT NOT NULL DEFAULT 50000;
  UPDATE saas_planos SET limite_tokens_ia = 50000 WHERE slug = 'starter';
  UPDATE saas_planos SET limite_tokens_ia = -1 WHERE slug = 'enterprise';
  ```
- **Arquivo Modificado:** [`nucleo_framework/Modulos/Saas/Repositorios/RepositorioPlanos.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Modulos/Saas/Repositorios/RepositorioPlanos.php)
  - Adicionado `'limite_tokens_ia'` aos `$camposPermitidos` (anti-mass assignment).
  - Implementado método `listarPlanos(): array` retornando instâncias tipadas de `Plano`.

### C. Servidor Nativo MCP (Model Context Protocol)
- **Arquivo Modificado:** [`nucleo_framework/Mcp/ServidorMcp.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Mcp/ServidorMcp.php)
  - Corrigida a query do recurso `ne4x://cms/artigos` para selecionar `publicado_em` em vez de `data_publicacao`.
  - Registrado o recurso `ne4x://crm/pipeline` expondo contagem de oportunidades, valor total bruto, valor ponderado pela probabilidade de fechamento e a lista dos negócios do tenant ativo.

### D. Resolução Multi-Tenant e Experiência do Dashboard
- **Arquivo Modificado:** [`nucleo_framework/Modulos/Saas/ResolvedorTenant.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Modulos/Saas/ResolvedorTenant.php)
  - Prioridade 1: Cabeçalhos HTTP (`x-tenant-id`, `x-tenant-slug`, `tenant-id`, `http_x_tenant_id`).
  - Prioridade 2: Parâmetros de Query String (`tenant`, `tenant_id`, `id_tenant`, `tenant_slug`).
  - Prioridade 3: Cookies HTTP (`ne4x_tenant`, `tenant`).
  - Prioridade 4: Resolução de subdomínio (`empresa1.ne4x-framework.test`).
  - Prioridade 5: Fallback controlado para ambiente local / desenvolvimento (`.test`, `localhost`, `127.0.0.1`, `CLI`) resolvendo para tenant padrão `1`.
- **Arquivo Modificado:** [`nucleo_framework/Http/NucleoHttp.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Http/NucleoHttp.php)
  - Habilitado o parâmetro de fallback local na inicialização do ciclo de vida HTTP.
- **Arquivo Modificado:** [`nucleo_framework/Visao/Telas/dashboard/inicio.visao.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Visao/Telas/dashboard/inicio.visao.php)
  - Atualizados os links diretos dos cards para `/api/saas/tenant?tenant=1`, `/api/crm/contatos?tenant=1`, `/api/erp/produtos?tenant=1`, `/api/cms/artigos?tenant=1`, `/api/ia/sessoes?tenant=1` e `/api/trader/ativos?tenant=1`.

### E. Healthcheck Ativo e Latência Real do Banco
- **Arquivo Modificado:** [`nucleo_framework/Aplicacao/Controladores/ControladorApiStatus.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Aplicacao/Controladores/ControladorApiStatus.php)
  - Implementado ping ativo via `SELECT 1` no MySQL.
  - Retorno de telemetria detalhada: status de conectividade (`conectado` / `desconectado`), driver (`mysql`), nome do banco (`ne4x_banco`) e latência da consulta em milissegundos.
  - Resposta com código HTTP 200 (`operacional`) ou HTTP 503 (`degradado`), garantindo diagnóstico real para balanceadores de carga e agentes de monitoramento.

### F. Compilador de Templates & Correção de Recursão PCRE
- **Arquivo Modificado:** [`nucleo_framework/Visao/CompiladorVisao.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Visao/CompiladorVisao.php)
  - Substituição da recursão posicional `(?1)` pela recursão nomeada:
    ```php
    $padraoParenteses = '(?<expr>\((?:[^()]++|(?&expr))*\))';
    ```
  - Isso garante que chamadas compostas como `@se(!empty($eventos))` ou `@if(count($lista) > 0)` sejam transpiladas de forma limpa para PHP nativo, eliminando falhas de sintaxe na geração de views cacheadas.

---

## 4. Validação Geral: Catálogo Consolidado de 13 Suítes

Foi criada uma suíte de testes de regressão dedicada — [`testes/teste_auditoria_geral.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/testes/teste_auditoria_geral.php) — e integrada ao executor mestre [`testes/executar_todos.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/testes/executar_todos.php).

### Resultados da Execução Geral

```text
🚀 INICIANDO VALIDAÇÃO COMPLETA DO FRAMEWORK CORPORATIVO ÁGIL
----------------------------------------------------------------------
▶ 1. Bootstrap & Autoloader PSR-4 (teste_bootstrap.php)
   [SUCESSO] Bootstrap, Autoloader PSR-4 e Ponto de Entrada testados com perfeição! (RAM: 2.00 MB | Tempo: 43.11 ms)

▶ 2. Núcleo HTTP & Roteador O(1) (teste_http.php)
   [SUCESSO] Núcleo HTTP, Roteador O(1) e Respostas validados com perfeição! (RAM: 2.00 MB | Tempo: 12.29 ms)

▶ 3. Motor de Templates & Cache (teste_visao.php)
   [SUCESSO] Motor de Templates Nativo, Herança, Proteção XSS e Cache validados! (RAM: 2.00 MB | Tempo Total: 7.50 ms | Cache Hit: 0.985 ms)

▶ 4. Camada de Dados PDO & Anti-Mass-Assignment (teste_banco.php)
   [SUCESSO] Camada PDO MySQL (InnoDB), Conexão Lazy, Repositório Seguro e Anti-Mass Assignment validados! (RAM: 2.00 MB | Tempo: 48.99 ms)

▶ 5. Integração CMS & Webhook HMAC SHA-256 (teste_integracao.php)
   [SUCESSO] Cliente cURL desacoplado e Receptor HMAC SHA-256 validados! (RAM: 2.00 MB | Tempo: 1017.31 ms)

▶ 6. Teste de Carga & Concorrência (50 reqs) (teste_concorrencia.php)
   • Total de requisições: 50 / 50 (100% Sucesso)
   • Consumo Máximo de Memória (Pico): 2.00 MB (Limite: 4.0 MB) [APROVADO]
   • Latência Média por Requisição: 2.436 ms [APROVADO]
   • Throughput Simulado Estimado: 400.1 req/s por processo

▶ 7. i18n O(1), Temas CSS & Ambiente Herd (teste_i18n_temas.php)
   [SUCESSO] i18n (pt-BR, en-US, es-ES), Temas (Dark/Light/Sistema) e Herd validados com sucesso! (Tempo: 21.99 ms | RAM: 2.00 MB)

▶ 8. Módulos de Domínio & Multi-Tenancy (teste_modulos_dominio.php)
   [SUCESSO] Todos os 6 módulos de domínio validados com 100% de aprovação! (Tempo: 722.55 ms | RAM: 2.00 MB)

▶ 9. Motor de Templates Unificado (teste_motor_templates_unificado.php)
   [OK] Escape XSS, Interpolação Bruta, Pipeline de Filtros, Objeto $loop e Herança testados.
   RESULTADO: 11 de 11 testes passaram com sucesso! (Tempo: 0.38 ms | RAM: 2.00 MB)

▶ 10. Ne4x IA Gateway & Streaming SSE (teste_gateway_ia.php)
   [OK] Configuração, Parser SSE, Emissor SSE, Autenticação e Governança de Tokens validados.
   RESULTADO: 10 de 10 grupos de teste passaram com 100% de sucesso! (Tempo: 19.50 ms | RAM: 2.00 MB)

▶ 11. Tool Calling O(1) & RAG Híbrido MySQL (teste_tool_calling_rag.php)
   [OK] #[FerramentaIa], Despacho Seguro, VetorBinario Float32 e Tabela ia_conhecimento_vetorial validados.
   RESULTADO: 6 de 6 grupos de teste passaram com 100% de sucesso! (Tempo: 20.91 ms | RAM: 2.00 MB)

▶ 12. Servidor Nativo Model Context Protocol (teste_servidor_mcp.php)
   [OK] Handshake MCP 2024-11-05, tools/call, resources/read ne4x:// e transporte Stdio/HTTP validados.
   RESULTADO FINAL: 42 SUCESSOS, 0 FALHAS! (Tempo: 20.13 ms | RAM: 2.00 MB)

▶ 13. Auditoria Geral & Upgrades Cirúrgicos (teste_auditoria_geral.php)
   [SUCESSO] Entrypoints raiz/public_html, ConexaoBanco::pdo(), saas_planos, MCP e /api/status validados! (Tempo: 24.27 ms | RAM: 2.00 MB)
======================================================================
🎉 TODAS AS 13 SUÍTES PASSARAM COM 100% DE SUCESSO! (Tempo Total: 4571.29 ms)
Ambiente pronto para produção em cPanel / LiteSpeed / CloudLinux / Laravel Herd.
```

---

## 5. Governança e Decisões de Arquitetura Registradas

Na Fonte Única de Verdade do projeto ([`.gemini/workspace/project_context.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/workspace/project_context.md)), foi promulgada a **ADR-011**:

> ### ADR-011 — Auditoria Geral de Ponta a Ponta, Resolução de Falhas Mascaradas e Upgrades Cirúrgicos
> **Contexto:** Necessidade de garantir que 100% das funcionalidades citadas no framework e em seus manuais operem sem falhas silenciosas ou dependência de cabeçalhos manuais durante testes no navegador.  
> **Decisão:** (1) Implementar entrypoints delegatórios na raiz e em `public_html/`; (2) Estabelecer método `pdo()` em `ConexaoBanco`; (3) Migrar DDL de `saas_planos` no MySQL adicionando `limite_tokens_ia`; (4) Corrigir nome de coluna e adicionar pipeline comercial no Servidor MCP; (5) Permitir resolução flexível de locatário via query string e fallback local; (6) Ativar verificação física com MySQL em `/api/status`; e (7) Corrigir recursão nomeada no compilador de visões.  
> **Consequência:** 100% de aprovação nas 13 suítes de testes, preservação estrita do teto de memória em 2.00 MB de RAM, e experiência imediata "plug-and-play" no Laravel Herd.

---

## 6. Conclusão

O `ne4x-framework` encontra-se em estado **comprovadamente funcional e estável**. As falhas que antes impediam a execução do Dashboard no navegador, a leitura de recursos no servidor MCP ou o controle persistente de tokens no SaaS foram cirurgicamente sanadas.

O projeto opera sob conformidade rigorosa:
- **Zero Composer em runtime;**
- **Persistência estrita em MySQL / MariaDB (InnoDB);**
- **Pico de consumo de RAM em 2.00 MB** (50% abaixo do teto contratual de 4.0 MB);
- **Pronto para implantação em servidores cPanel, CloudLinux, LiteSpeed e Laravel Herd.**
