# Plano de Implementação — Wiki Modular Completa para Desenvolvedores Júnior

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Criar toda a documentação modular, didática e de alta densidade técnica em `docs/manual/` para capacitar desenvolvedores júnior da Ne4x a entender, usar e estender o `ne4x-framework` com autonomia e padrões de sênior.

**Architecture:** Conjunto coeso de 10 guias técnicos em Markdown sob `docs/manual/` com diagramas Mermaid, exemplos práticos de código em PHP 8.2+, comparações Certo vs. Errado (anti-patterns), guias passo a passo e resolução de problemas.

---

### Task 1: Sumário Mestre & Trilha de Onboarding (`docs/manual/README.md`)

- [x] Criar `docs/manual/README.md` contendo:
  - Manifesto de Engenharia da Ne4x
  - Trilha Guiada de Leitura (Dia 1 ao Dia 5)
  - Mapa Geral dos Módulos com links navegáveis
  - Glossário Técnico de Termos do Framework

---

### Task 2: Setup Local e Ambiente Herd (`docs/manual/01_onboarding_e_ambiente_herd.md`)

- [x] Criar `docs/manual/01_onboarding_e_ambiente_herd.md` contendo:
  - Configuração do Laravel Herd no Windows (`C:\Program Files\Herd\Herd.exe`, workspace `C:\Users\Antunes\Herd`)
  - Configuração do MySQL local (`C:\database\mysql`) com usuário `root` e senha vazia
  - Arquitetura de isolamento físico: por que `nucleo_framework/` fica fora de `public_html/api_app/`
  - Checklist do Primeiro Dia de Trabalho

---

### Task 3: Ciclo de Vida HTTP e Kernel (`docs/manual/02_arquitetura_e_ciclo_de_vida_http.md`)

- [x] Criar `docs/manual/02_arquitetura_e_ciclo_de_vida_http.md` contendo:
  - Diagrama de sequência da requisição (do `.htaccess` ao browser)
  - Autoloader PSR-4 nativo em `inicializador.php` (por que não há Composer em runtime)
  - Imutabilidade da classe `Requisicao` e emissão limpa de cabeçalhos em `Resposta`
  - Algoritmo de roteamento em tabela hash $O(1)$ vs rotas dinâmicas
  - Teto rígido de memória (< 4.0 MB) e controle de vazamentos de RAM

---

### Task 4: Camada Web e Visual (`docs/manual/03_rotas_controladores_e_templates.md`)

- [x] Criar `docs/manual/03_rotas_controladores_e_templates.md` contendo:
  - Registro de rotas em `nucleo_framework/Configuracao/rotas.php`
  - Construção de controladores em `Aplicacao/Controladores/`
  - Motor de templates nativo: `@estende`, `@secao`, `@fimsecao`, `@renderiza`
  - Proteção automática contra XSS com `{{ $variavel }}` vs saída bruta `{!! !!}`
  - Uso da diretiva `@t('chave')` e cache de templates compilados por `filemtime`

---

### Task 5: Banco de Dados PDO Seguro (`docs/manual/04_banco_de_dados_pdo_seguro.md`)

- [x] Criar `docs/manual/04_banco_de_dados_pdo_seguro.md` contendo:
  - Conexão Lazy não-persistente em `ConexaoBanco` (preservação de `max_user_connections`)
  - Como estender `RepositorioBase` para entidades do domínio
  - Regra de Ouro Anti-SQLi: obrigatoriedade de prepared statements com `:param`
  - Proteção Anti-Mass-Assignment via lista branca `$camposPermitidos`
  - Transações atômicas seguras com `try / catch`, `iniciarTransacao()`, `confirmarTransacao()` e `reverterTransacao()`

---

### Task 6: Internacionalização e Temas CSS (`docs/manual/05_internacionalizacao_e_temas.md`)

- [x] Criar `docs/manual/05_internacionalizacao_e_temas.md` contendo:
  - Motor `Tradutor` em $O(1)$: busca em dicionários planos carregados em memória
  - Como adicionar novas chaves em `pt-BR.php`, `en-US.php` e `es-ES.php`
  - Interpolação de parâmetros (`:param`) e fallback automático para Português
  - Detecção contextual de idioma (`?lang=`, cookie `ne4x_lang`, `Accept-Language`)
  - Sistema de temas semânticos (Dark, Light, Sistema) via CSS Custom Properties e script anti-FOUC

---

### Task 7: Integração de CMSs e Webhooks HMAC (`docs/manual/06_integracao_cms_e_webhooks.md`)

- [x] Criar `docs/manual/06_integracao_cms_e_webhooks.md` contendo:
  - Comunicação desacoplada via cURL com `ClienteCmsHttp`
  - Por que timeouts agressivos (2 a 3 segundos) salvam processos de travarem o LiteSpeed
  - Receptor de webhooks seguro com `ReceptorGancho`
  - Assinaturas HMAC SHA-256 e prevenção contra timing attacks com `hash_equals`

---

### Task 8: Testes Automatizados e Qualidade (`docs/manual/07_testes_e_qualidade_de_codigo.md`)

- [x] Criar `docs/manual/07_testes_e_qualidade_de_codigo.md` contendo:
  - Como rodar a suíte oficial: `php testes/executar_todos.php`
  - Estrutura de um teste automatizado em PHP puro com `assert()`
  - Filosofia de testes da Ne4x: ciclo Red-Green-Refactor e testes de regressão
  - Padrões de código obrigatórios: `declare(strict_types=1);`, nomenclatura PT-BR, sem Reflection

---

### Task 9: Tutorial Prático: Primeira Feature Completa (`docs/manual/08_tutorial_hands_on_primeira_feature.md`)

- [x] Criar `docs/manual/08_tutorial_hands_on_primeira_feature.md` contendo:
  - Desafio prático: Construir o Módulo de Gerenciamento de Leads do zero
  - Passo 1: Modelagem da tabela MySQL
  - Passo 2: Criação do `RepositorioLead` herdando de `RepositorioBase`
  - Passo 3: Criação do `ControladorLead` com validação de payload
  - Passo 4: Registro de rota em `rotas.php`
  - Passo 5: Criação da tela `lead/cadastro.visao.php` com `@t` e tema Dark/Light
  - Passo 6: Criação e execução do teste automatizado `testes/teste_modulo_lead.php`

---

### Task 10: Guia de Troubleshooting & Revisão Geral (`docs/manual/09_guia_de_troubleshooting.md`)

- [x] Criar `docs/manual/09_guia_de_troubleshooting.md` contendo:
  - Matriz de sintomas, causas raízes e soluções para os 15 erros mais comuns
  - Como debugar rotas 404, templates não encontrados e erros de PDO
  - Análise de logs em `Armazenamento/Logs/`
  - Checklist final de entrega e linkagem de todos os arquivos da Wiki
