# 🏛️ Arquitetura em Camadas Determinística — ne4x-framework (`ARCHITECTURE.md`)

Este documento é o contrato arquitetural oficial do **ne4x-framework**, regido pela governança determinística do Google Antigravity.

---

## 1. Visão Geral da Stack
- **Linguagem & Runtime:** PHP 8.2+ / 8.3+ / 8.4 (`declare(strict_types=1);` em 100% dos arquivos, zero dependências Composer em runtime).
- **Persistência:** MySQL 8.0+ / MariaDB com motor **InnoDB** estrito (`utf8mb4_unicode_ci`), conexão PDO lazy não-persistente (`PDO::ATTR_EMULATE_PREPARES => false`), transações ACID e isolamento Multi-Tenant (*Shared-Schema*).
- **Motor de Visão & UI:** Compilador de templates nativo em $O(1)$ (Blade + Latte + Twig + Plates) e CSS Custom Properties sem dependências externas (Dark / Light / Sistema).
- **Protocolos de IA:** Ne4x IA Gateway multi-provedor com Streaming SSE via Generators (`yield`), Tool Calling declarativo em $O(1)$ (`#[FerramentaIa]`), RAG Híbrido Vetorial (IEEE 754 `pack('f*')` + MySQL `FULLTEXT`) e Servidor Nativo **Model Context Protocol (MCP 2024-11-05)**.
- **Rede de Proteção Operacional:** Auditoria determinística (`auditor_projeto.py`), ponto de restauração prévio (`backups_seguranca/`), variáveis de ambiente (`.env` / `.env.example`) e diário de bordo centralizado (`historico_sistema.log`).

---

## 2. Árvore de Diretórios Física (Camadas na Raiz — Abordagem 3)

Todas as camadas macro e micro residem fisicamente no primeiro nível da raiz do projeto e são resolvidas pelo autoloader PSR-4 multi-camada em [`nucleo_framework/inicializador.php`](file:///c:/Users/Antunes/pprojetos/ne4x-framework/nucleo_framework/inicializador.php):

```text
ne4x-framework/
├── frontend/                   # [CAMADA MACRO UI] Componentes visuais, painéis e templates desacoplados
│   └── PainelGovernancaVisao.php
├── backend/                    # [CAMADA MACRO SERVIDOR / MAIN] Entrypoints, orquestração, SSE e logs
│   ├── main.php                # Entrypoint central de inicialização, DI e despacho leve
│   ├── RegistradorHistoricoSistema.php # Logger determinístico central (historico_sistema.log)
│   └── FormatadorMensagensSse.php      # Formatação de pacotes Server-Sent Events (OpenAI/Nativo)
├── dados/                      # [CAMADA MICRO DADOS] Exclusiva para SQL/PDO, Repositórios e Migrations DDL
│   ├── RepositorioRecursosMcp.php      # Consultas SQL parametrizadas dos recursos MCP (ERP/CMS/CRM)
│   └── MigradorConhecimentoVetorial.php # DDL InnoDB e verificação de índice do RAG Vetorial
├── regras/                     # [CAMADA MICRO REGRAS] Exclusiva para domínio, cálculos, validações e schemas
│   ├── CatalogoMcpCorporativo.php      # Catálogo de recursos URI (ne4x://) e prompts MCP + cálculos
│   ├── CompiladorReflexaoFerramenta.php # Inspeciona #[FerramentaIa] e oculta tenant_id do JSON Schema
│   ├── FormatadorProvedoresIa.php      # Exporta schemas de ferramentas (OpenAI, Gemini, Anthropic, MCP)
│   ├── RoteadorFornecedoresIa.php      # Resolução fornecedor/modelo, autenticação hash_equals e catálogo
│   ├── SimuladorCognitivoIa.php        # Fallback cognitivo determinístico (síncrono e Generator SSE)
│   └── ParserEventosSse.php            # Parser O(1) de linhas SSE e estimativa heurística de tokens
├── database/                   # [CAMADA MACRO DATABASE] Schemas SQL InnoDB, migrations e seeds
│   ├── 001_schema_saas_multitenant.sql
│   └── 002_schema_modulos_corporativos.sql
├── tests/                      # [CAMADA MACRO TESTS] Suíte unificada (14 suítes PHP + suíte Python <= 200 linhas)
│   ├── executar_todos.php
│   ├── teste_camadas_raiz_governanca.php
│   └── teste_camadas_raiz_governanca.py
├── nucleo_framework/           # Kernel base PSR-4 (Http, Banco, Visao, I18n, Integracao, Mcp, Modulos)
├── public_html/api_app/        # Webroot público isolado (Front Controller HTTP)
├── backups_seguranca/          # Pontos de restauração .zip datados (ignorados no Git)
├── auditor_projeto.py          # Inspetor determinístico de LOC (200/300 linhas), .env e ARCHITECTURE.md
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
    Main --> Frontend["frontend/ (Templates & UI)"]
    Main -.-> Log["historico_sistema.log"]
    Regras -.-> Log
    Dados -.-> Log
```

1. **Entrada (`backend/main.php` / Controladores):** Recebe a requisição HTTP ou JSON-RPC MCP, resolve o locatário (`ContextoTenant`) e delega imediatamente para a camada `regras/`. Proibido conter SQL ou cálculos de negócio.
2. **Processamento (`regras/`):** Aplica regras de domínio, valida cotas SaaS (`VerificadorLimitesSaas`), compila schemas de IA, calcula funil ponderado e invoca repositórios da camada `dados/`. Proibido conter comandos SQL diretos ou renderização HTML.
3. **Persistência (`dados/`):** Executa exclusivamente instruções SQL parametrizadas via PDO (`Prepared Statements`), aplica filtro obrigatório de `id_tenant` e lista branca anti-mass-assignment (`$camposPermitidos`).
4. **Apresentação (`frontend/`):** Renderiza estados já processados em HTML/CSS semântico com escape anti-XSS automático (`htmlspecialchars`).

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

