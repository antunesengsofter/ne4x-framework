# Especificação Técnica: Upgrades Cirúrgicos de Funcionalidades e Conexão de Ponta a Ponta

- **Identificador:** `SPEC-upgrades-cirurgicos-funcionais`
- **Data:** 2026-10-09
- **Status:** Aprovado
- **Autor:** Antigravity AI & Engenheiro Chefe de Arquitetura ne4x
- **Alvo:** ne4x-framework (PHP 8.2+ / MySQL 8.4 LTS)

---

## 1. Visão Geral & Problema Identificado

Durante a auditoria arquitetural do **ne4x-framework**, foram identificadas implementações que foram documentadas ou exibidas em interface, mas que apresentavam comportamentos inoperantes, *mocks* estáticos não persistidos ou incompatibilidades com os exemplos de tutoriais para desenvolvedores júnior:

1. **Erro 404 no Menu Webhooks:** O link do layout `principal.visao.php` apontava via `GET` para `/api/webhooks/cms`, mas a rota estava registrada apenas como `POST`.
2. **Prefixo `/api_app/` Hardcoded:** Links fixos no layout causavam duplicidade e quebras de navegação dependendo do servidor web (PHP Built-in Server vs Laravel Herd).
3. **Mocks Estáticos no Dashboard:** A tabela de eventos no dashboard utilizava um array mockado estático, e o webhook (`ControladorWebhookCms`) não persistia os eventos ingeridos no MySQL (`eventos_cms`).
4. **Módulos de Domínio Invisíveis:** Os 6 módulos corporativos da Fase 8 (SaaS, CRM, ERP, CMS, IA, Trader) possuíam endpoints JSON, mas nenhuma presença visual ou cartões de métricas no Dashboard.
5. **Divergências no Manual:** Exemplos no `docs/manual/` citavam métodos inexistentes (`Roteador::instancia()`, `Roteador::get()`, `ConexaoBanco::instancia()`, `ClienteCmsHttp::solicitar()`, `namespace Nucleo\Dados`).
6. **Agente IA sem Conector Real:** O `ServicoAgenteCognitivo` possuía apenas resposta simulada estática sem capacidade nativa de conectar a uma API real (Gemini) caso uma chave fosse informada.

---

## 2. Requisitos & Solução Arquitetural

### 2.1 Ponte de Compatibilidade no Núcleo (`Roteador`, `ConexaoBanco`, `Namespace Dados`)
- **`Roteador`:**
  - Adicionar aliases de conveniência: `get()`, `post()`, `put()`, `delete()`, `patch()`.
  - Adicionar método fábrica estático `Roteador::instancia(): self`.
- **`ConexaoBanco`:**
  - Adicionar alias estático `ConexaoBanco::instancia(?array $config = null): self`.
- **Autoloader PSR-4:**
  - Mapear chamadas legadas a `Nucleo\Dados\*` para `Nucleo\Banco\*` via `class_alias` automático para garantir 100% de compatibilidade retroativa com código legado ou tutoriais.
- **`ClienteCmsHttp`:**
  - Adicionar método de conveniência `solicitar(string $metodo, string $url, array $parametrosOuDados = [], array $cabecalhos = []): array`.

### 2.2 Persistência Real de Webhooks e Ingestão no MySQL
- Criar a classe [`Nucleo\Integracao\RepositorioEventosCms`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Integracao/RepositorioEventosCms.php) herdando de `RepositorioBase`.
- Tabela: `eventos_cms`.
- Métodos: `registrarEvento(...)` e `listarUltimosEventos(...)`.
- Atualizar [`ControladorWebhookCms`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Aplicacao/Controladores/ControladorWebhookCms.php):
  - No `POST /api/webhooks/cms`: grava o evento validado no MySQL.
  - No `GET /api/webhooks/cms`: retorna documentação e status da ingestão de webhooks.

### 2.3 Dashboard Corporativo Conectado ao MySQL e Navegável
- Atualizar [`ControladorDashboard`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Aplicacao/Controladores/ControladorDashboard.php):
  - Consultar eventos reais no MySQL via `RepositorioEventosCms`.
  - Carregar contadores reais das tabelas corporativas (`saas_tenants`, `crm_contatos`, `erp_produtos`, `cms_artigos`, `trader_ativos`).
- Atualizar [`principal.visao.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Visao/Telas/layouts/principal.visao.php) e [`inicio.visao.php`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Visao/Telas/dashboard/inicio.visao.php):
  - Corrigir links para caminhos relativos limpos (`/`, `/api/status`, `/api/webhooks/cms`).
  - Adicionar links e cartões informativos dos módulos de domínio (SaaS, CRM, ERP, CMS, IA, Trader).

### 2.4 Conector do Módulo de IA (Google Gemini REST com Fallback)
- Atualizar [`ServicoAgenteCognitivo`](file:///c:/Users/Antunes/Herd/ne4x-framework/nucleo_framework/Modulos/Ia/Servicos/ServicoAgenteCognitivo.php):
  - Se a variável de ambiente `GEMINI_API_KEY` estiver configurada, realizar chamada HTTP real via `ClienteCmsHttp` para a API do Gemini.
  - Se ausente, executar o processamento cognitivo local nativo e contextualizado.

### 2.5 Sincronização dos Manuais
- Atualizar os módulos `03`, `04`, `06` e `08` de `docs/manual/` para alinhamento total de convenções e exemplos testados.

---

## 3. Critérios de Sucesso

1. `GET /api/webhooks/cms` responde HTTP 200 (sem erro 404).
2. `POST /api/webhooks/cms` com HMAC válido grava na tabela `eventos_cms` do MySQL.
3. Dashboard exibe eventos persistidos reais do banco de dados e métricas dos módulos.
4. Menus de navegação não contêm prefixos quebrados.
5. `Roteador::instancia()->get(...)` e `ConexaoBanco::instancia()` funcionam sem erro fatal.
6. Todas as 8 suítes de testes (`php testes/executar_todos.php`) continuam passando com 100% de sucesso.
7. Consumo de memória permanece estritamente inferior a 4.0 MB (alvo: 2.0 MB).
