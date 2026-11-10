# 🏛️ Arquitetura em Camadas Determinística — ne4x-framework (`ARCHITECTURE.md`)

Este documento é o contrato arquitetural oficial do **ne4x-framework**, regido pela governança determinística do Google Antigravity.

---

## 1. Visão Geral da Stack
- **Linguagem & Runtime:** PHP 8.2+ / 8.3+ / 8.4 (`declare(strict_types=1);` em 100% dos arquivos, zero dependências Composer em runtime).
- **Persistência:** MySQL 8.0+ / MariaDB com motor **InnoDB** estrito (`utf8mb4_unicode_ci`), conexão PDO lazy não-persistente (`PDO::ATTR_EMULATE_PREPARES => false`), transações ACID e isolamento Multi-Tenant (*Shared-Schema*).
- **Motor de Visão & UI:** Compilador de templates nativo em $O(1)$ (Blade + Latte + Twig + Plates), Renderizador Gutenberg POO e Design System com variáveis semânticas (Dark / Light / Sistema).
- **Infraestrutura Core:** Cache Multi-Driver em $O(1)$ (Arquivo/Memória com tags e `lembrar()`), Autenticação Híbrida (Sessão Segura, JWT nativo HS256, 2FA TOTP RFC 6238 e RBAC) e Filas Assíncronas Transacionais InnoDB com Worker CLI e Gatilho Web-Cron cPanel.
- **Protocolos de IA:** Ne4x IA Gateway multi-provedor (Gemini, OpenAI, OpenRouter) com Auto-Discovery de Modelos, Streaming SSE via Generators (`yield`), Tool Calling declarativo em $O(1)$ (`#[FerramentaIa]`), RAG Híbrido Vetorial e Servidor Nativo **Model Context Protocol (MCP 2024-11-05)** com transporte Stdio e HTTP/SSE.
- **Rede de Proteção Operacional:** Auditoria determinística (`auditor_projeto.py`), ponto de restauração prévio (`backups_seguranca/`), variáveis de ambiente (`.env` / `.env.example`) e diário de bordo centralizado (`historico_sistema.log`).

---

## 2. Árvore de Diretórios Física (Camadas na Raiz — Abordagem 3)

Todas as camadas macro e micro residem fisicamente no primeiro nível da raiz do projeto e são resolvidas pelo autoloader PSR-4 multi-camada em [`nucleo_framework/inicializador.php`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/inicializador.php):

```text
ne4x-framework/
├── frontend/                   # [CAMADA MACRO UI] Componentes visuais, painéis e templates desacoplados
│   ├── PainelGovernancaVisao.php
│   └── visoes/layout_painel.ne4x.php # Layout corporativo do CRM e demonstrações
├── backend/                    # [CAMADA MACRO SERVIDOR / MAIN] Entrypoints, orquestração, SSE e logs
│   ├── main.php                # Entrypoint central de inicialização, DI e despacho leve
│   ├── GatilhoFilaHttp.php     # Gatilho HTTP protegido para Web-Cron de filas cPanel
│   ├── RegistradorHistoricoSistema.php # Logger determinístico central (historico_sistema.log)
│   └── FormatadorMensagensSse.php      # Formatação de pacotes Server-Sent Events (OpenAI/Nativo)
├── dados/                      # [CAMADA MICRO DADOS] Exclusiva para SQL/PDO, Repositórios e Migrations DDL
│   ├── RepositorioSeguranca.php        # Autenticação, Usuários, Tokens PAT e RBAC
│   ├── RepositorioFilaTarefas.php      # Persistência e lock atômico de filas transacionais
│   ├── RepositorioRecursosMcp.php      # Consultas SQL parametrizadas dos recursos MCP (ERP/CMS/CRM)
│   ├── RepositorioAssinaturas.php      # Contratos, planos, recorrência e cobranças PIX
│   └── MigradorConhecimentoVetorial.php # DDL InnoDB e verificação de índice do RAG Vetorial
├── regras/                     # [CAMADA MICRO REGRAS] Exclusiva para domínio, cálculos, validações e schemas
│   ├── ServicoDespachanteFila.php      # Validação e despacho de trabalhos em filas
│   ├── ServicoExecutorFila.php         # Orquestrador com tolerância a falhas e backoff
│   ├── ServicoAssinaturasRecorrentes.php # Regras financeiras, emissão PIX e webhooks
│   ├── ServicoSincronizacaoModelosIa.php # Auto-discovery de modelos Gemini/OpenAI/OpenRouter
│   ├── CatalogoMcpCorporativo.php      # Catálogo de recursos URI (ne4x://) e prompts MCP
│   ├── CompiladorReflexaoFerramenta.php # Inspeciona #[FerramentaIa] e oculta tenant_id
│   ├── FormatadorProvedoresIa.php      # Exporta schemas de ferramentas (OpenAI, Gemini, Anthropic, MCP)
│   ├── RoteadorFornecedoresIa.php      # Resolução fornecedor/modelo e autenticação hash_equals
│   └── ParserEventosSse.php            # Parser O(1) de linhas SSE e estimativa heurística de tokens
├── database/                   # [CAMADA MACRO DATABASE] Schemas SQL InnoDB, migrations e seeds
│   ├── 001_schema_saas_multitenant.sql
│   ├── 002_schema_modulos_corporativos.sql
│   ├── 003_schema_infraestrutura_core.sql # DDL de Usuários, RBAC, Tokens e Filas
│   ├── 004_schema_gestao_assinaturas.sql  # DDL de Assinaturas, Planos e Pagamentos PIX
│   └── 005_schema_cms_gutenberg.sql       # DDL do CMS e Posts Gutenberg
├── bin/                        # [CAMADA MACRO CLI] Scripts de linha de comando e workers
│   ├── mcp.php                 # Ponto de entrada Stdio do Servidor MCP
│   ├── ne4x-mcp / ne4x-mcp.bat # Wrappers Stdio para Unix e Windows
│   ├── migrador.php            # Migrador idempotente de banco de dados
│   └── trabalhador_filas.php   # Worker autônomo CLI de processamento de filas
├── tests/                      # [CAMADA MACRO TESTS] Suíte unificada (21 suítes PHP + suíte Python <= 200 linhas)
│   ├── executar_todos.php      # Runner unificado das 21 suítes PHP
│   ├── teste_frontend_cms_gutenberg.php
│   ├── teste_gateway_modelos_ia.php
│   ├── teste_mcp_harness_integration.php
│   ├── teste_crud_assinaturas.php
│   ├── teste_filas_assincronas.php
│   ├── teste_autenticacao_2fa_rbac.php
│   ├── teste_cache_unificado.php
│   └── teste_camadas_raiz_governanca.py
├── nucleo_framework/           # Kernel base PSR-4 (Http, Banco, Visao, I18n, Seguranca, Filas, Armazenamento, Mcp)
├── public_html/api_app/        # Webroot público isolado (Front Controller HTTP)
├── .mcp.json                   # Descoberta de servidor MCP nativo para Claude/Gemini/Cursor
├── ARCHITECTURE.md             # Este documento canônico de arquitetura
├── .env.example                # Modelo seguro de variáveis de ambiente
└── historico_sistema.log       # Diário de bordo centralizado (Zero Falha Silenciosa)
```

---

## 3. Fluxo de Dados Determinístico

```mermaid
flowchart LR
    Cliente["Cliente HTTP / Agente MCP"] --> Main["backend/main.php & Controladores"]
    Main --> Regras["regras/ (Serviços, Cálculos, Validações)"]
    Regras --> Dados["dados/ (Repositórios PDO & Queries SQL)"]
    Dados --> MySQL[("MySQL 8.0+ InnoDB (database/)")]
    Main --> Frontend["frontend/ & nucleo_framework/Visao"]
    Main -.-> Log["historico_sistema.log"]
    Regras -.-> Log
    Dados -.-> Log
```

1. **Entrada (`backend/main.php` / Controladores):** Recebe a requisição HTTP ou JSON-RPC MCP, resolve o locatário (`ContextoTenant`) e delega imediatamente para a camada `regras/`. Proibido conter SQL ou cálculos de negócio.
2. **Processamento (`regras/`):** Aplica regras de domínio, valida cotas SaaS (`VerificadorLimitesSaas`), compila schemas de IA, sincroniza modelos, calcula faturamento de assinaturas e invoca repositórios da camada `dados/`.
3. **Persistência (`dados/`):** Executa exclusivamente instruções SQL parametrizadas via PDO (`Prepared Statements`), aplica filtro obrigatório de `id_tenant` e lista branca anti-mass-assignment (`$camposPermitidos`).
4. **Apresentação (`frontend/` e `nucleo_framework/Visao`):** Renderiza estados já processados em HTML/CSS semântico com escape anti-XSS automático (`htmlspecialchars`), renderizador Gutenberg e Design System semântico.

---

## 4. Regras de Governança Inegociáveis

1. **Teto Estrito de Linhas (LOC):**
   - **Meta Ideal:** Até **200 linhas** por arquivo.
   - **Alerta Amarelo:** Entre **201 e 300 linhas** (planejar divisão modular).
   - **Violação Crítica:** Acima de **300 linhas** (bloqueio imediato no `auditor_projeto.py`).
2. **Semântica de Código (Clean Naming):** Proibido usar identificadores genéricos (`x`, `temp`, `dados1`, `obj`, `info`). Obrigatório usar nomes autoexplicativos (`total_orcamento_aprovado`, `lista_usuarios_ativos`, `buscar_faturas_vencidas`, `registrar_evento_critico`).
3. **Segurança de Segredos (`.env`):** Nenhuma senha, chave de API ou segredo HMAC pode ser fixado em código. Tudo deve ser carregado via `.env` (com `.env.example` versionado).
4. **Zero Falha Silenciosa (`historico_sistema.log`):** Todo bloco `catch` ou condição crítica deve registrar data, hora, camada (`[DADOS]`, `[REGRAS]`, `[BACKEND]`, `[AUDITOR]`) e contexto em `historico_sistema.log` através de `Backend\RegistradorHistoricoSistema`.
5. **Ponto de Restauração Obrigatório (`backups_seguranca/`):** Nenhuma refatoração estrutural é iniciada sem antes gerar um arquivo `.zip` datado via `python auditor_projeto.py --backup`.


