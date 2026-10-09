# Contexto do Workspace — ne4x-framework

Este documento é a **Fonte Única de Verdade (Single Source of Truth - SSOT)** sobre o estado técnico, decisões arquiteturais e roadmap do **ne4x-framework**.

---

## 📌 1. Visão Geral do Projeto

- **Nome:** `ne4x-framework`
- **Objetivo:** Ecossistema de desenvolvimento em PHP moderno (PHP 8.3+) modular, desacoplado, ultraleve e de alta performance, projetado para suportar desde microserviços e APIs até aplicações completas (SaaS, ERP, CRM).
- **Ambiente Local de Execução:** Windows rodando sob ambiente gerenciado pelo **Laravel Herd** com suporte a versões modernas de PHP (8.3, 8.4 e 8.5).

---

## 📂 2. Estrutura e Ativos do Workspace

- **[`.gemini/`](file:///c:/Users/Antunes/Herd/ne4x-framework/.gemini/)**: Centro de governança, contendo agentes especialistas, regras de engenharia, habilidades sob demanda e este contexto vivo.
- **[`.agents/skills.json`](file:///c:/Users/Antunes/Herd/ne4x-framework/.agents/skills.json)**: Ponte nativa de registro das habilidades locais para o motor do Google Antigravity.
- **[`origem/`](file:///c:/Users/Antunes/Herd/ne4x-framework/origem/)**: Repositório de referências canônicas e estudos comparativos:
  - `origem/linguagem/`: Fontes de referência de versões do PHP (8.3, 8.4, 8.5) e Perl.
  - `origem/frameworks/`: Referências arquiteturais consagradas (Laravel, Symfony, CodeIgniter, Slim, CakePHP, Trongate, Yii, Zend).
  - `origem/cms/`, `crm/`, `erp/`, `saas/`, `trader/`: Modelos conceituais de produtos de negócio.

---

## 🛠️ 3. Decisões Arquiteturais Vigentes (ADRs)

1. **ADR-001 — Governança Antigravity:** Adoção de arquitetura em `.gemini/` com indexação nativa via `.agents/skills.json` e regras modulares (`coding_standards.md` e `antigravity_best_practices.md`).
2. **ADR-002 — Tipagem e Padrões PSR:** Uso mandatório de `declare(strict_types=1);` e conformidade com PER-CS 2.0 / PSR-12, PSR-3 (Logs), PSR-4 (Autoload) e PSR-11 (Container).
3. **ADR-003 — Zero Dependência Crítica em Runtime:** O núcleo do framework deve ser capaz de operar com baixíssima alocação de memória (< 3 MB por ciclo HTTP) e tempo de resolução constante O(1) em rotas estáticas.
4. **ADR-004 — Suíte de Engenharia Local (addyosmani/agent-skills):** Instalação local das 25 habilidades de engenharia avançada (TDD, ADRs, refatoração, observabilidade, segurança e design de APIs) em `.gemini/skills/`.
5. **ADR-005 — Framework Corporativo Ágil:** Implementação completa da arquitetura Clean MVC com isolamento físico (`nucleo_framework/` e `public_html/api_app/`), resolução O(1), motor de templates com cache nativo, persistência PDO segura (Prepared Statements e anti-mass assignment) e integração de CMSs via cURL com timeouts e webhooks HMAC SHA-256 (`hash_equals`).
6. **ADR-006 — i18n O(1), Temas CSS Semânticos e Parametrização Herd:** Motor de internacionalização nativo com dicionários em matrizes PHP puras (`pt-BR`, `en-US`, `es-ES`), interpolação de tokens `:param`, fallback gracioso, diretiva `@t(...)` compilada para PHP nativo, sistema de temas semânticos (Dark, Light, Sistema) com prevenção de FOUC e integração padronizada com o Laravel Herd e MySQL local (`root` sem senha).

---

## 🚀 4. Status Atual e Próximos Passos

- [x] **Fase 1: Fundação Antigravity & Suíte de 25 Agent Skills:** Governança, catálogo de agentes, regras, 25 skills de engenharia e compatibilidade de workspace.
- [x] **Fase 2: Arquitetura do Kernel HTTP & Autoloader:** Implementação do ciclo de vida de requisição (`Requisicao`, `Resposta`, `Roteador O(1)`).
- [x] **Fase 3: Camada de Persistência PDO:** Implementação de `ConexaoBanco` (lazy connection não-persistente) e `RepositorioBase` (Prepared Statements e anti-mass assignment).
- [x] **Fase 4: Motor de Renderização & Views:** Implementação de `CompiladorVisao` (XSS escape, layout, seções, diretiva `@t`) e `GerenciadorVisao` com cache por timestamp (`filemtime`).
- [x] **Fase 5: Integração Desacoplada com CMSs:** `ClienteCmsHttp` com cURL (timeouts de 2-3s) e `ReceptorGancho` com HMAC SHA-256 (`hash_equals`).
- [x] **Fase 6: Dashboard Corporativo & Validação de Concorrência:** Interface server-driven e teste de carga (40+ reqs simultâneas com pico de RAM em 2.0 MB < teto de 4.0 MB).
- [x] **Fase 7: i18n O(1), Temas CSS (Dark/Light/Sistema) e Herd:** Motor de tradução em 3 idiomas, seletores reativos, tokens CSS sem frameworks externos e suíte de testes consolidada (7 suítes, 100% aprovadas).
- [ ] **Fase 8: Módulos de Domínio:** Expansão dos módulos de negócio mapeados em `origem/` (CMS, CRM, ERP, SaaS, Trader e IA).
