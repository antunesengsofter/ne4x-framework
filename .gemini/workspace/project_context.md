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

---

## 🚀 4. Status Atual e Próximos Passos

- [x] **Fase 1: Fundação Antigravity & Suíte de 25 Agent Skills:** Governança, catálogo de agentes, regras, 25 skills de engenharia e compatibilidade de workspace.
- [ ] **Fase 2: Arquitetura do Kernel HTTP & Autoloader:** Implementação do ciclo de vida de requisição (`Requisicao`, `Resposta`, `Roteador`).
- [ ] **Fase 3: Camada de Persistência PDO:** Implementação de `ConexaoBanco` e `RepositorioBase` com Prepared Statements estritos.
- [ ] **Fase 4: Motor de Renderização & Views:** Implementação do compilador e sistema de templates.
