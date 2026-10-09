# Especificação Técnica: Wiki Modular Completa para Desenvolvedores Júnior — ne4x-framework

**Data:** 2026-10-08  
**Autor:** Arquiteto de Software e Engenheiro Chefe Ne4x  
**Status:** Aprovado  
**Público-Alvo:** Desenvolvedores de Software Júnior, Estagiários e Novos Integrantes da Engenharia Ne4x  

---

## 1. Contexto e Objetivos

A Ne4x opera em um modelo ágil de alta produtividade, mas conta com poucos engenheiros sênior dedicados a mentoria individual em tempo integral. O **ne4x-framework** é um micro-kernel em PHP 8.2+ projetado com padrões de elite de engenharia (Clean MVC, busca em tempo constante $O(1)$, zero dependência externa em runtime, isolamento físico de segurança, motor de templates nativo, conexão PDO lazy e segurança HMAC).

Para que desenvolvedores iniciantes possam **compreender com profundidade**, **utilizar no dia a dia com segurança** e **adicionar novas funcionalidades sem degradar a arquitetura**, é imperativo disponibilizar uma documentação estruturada, didática, densa em conteúdo técnico e rica em exemplos do tipo "Certo vs. Errado".

### Metas de Aprendizado da Wiki
1. Eliminar o medo da arquitetura proprietária e capacitar o júnior a ser produtivo no "Dia 1".
2. Fixar as regras de ouro: `declare(strict_types=1);`, nomes 100% em Português, prepared statements obrigatórios e teto operacional de 4.0 MB de RAM.
3. Fornecer um guia passo a passo claro para criar novas rotas, controladores, modelos de dados, visões traduzidas e testes automatizados.
4. Reduzir a carga de suporte dos seniores através de um guia de troubleshooting detalhado.

---

## 2. Estrutura Modular da Documentação (`docs/manual/`)

A documentação será dividida em 10 documentos modulares em Markdown, cada um com foco temático exclusivo e interligados por referências relativas:

| Módulo | Arquivo | Título & Escopo |
| :--- | :--- | :--- |
| **00** | `README.md` | **Sumário Mestre & Trilha de Onboarding:** Manifesto de engenharia, mapa mental do framework, glossário de termos e trilha recomendada (Dias 1 a 5). |
| **01** | `01_onboarding_e_ambiente_herd.md` | **Setup e Ambiente Local:** Configuração do Laravel Herd no Windows (`C:\Program Files\Herd\Herd.exe`, `C:\Users\Antunes\Herd`), MySQL local (`C:\database\mysql`, `root`/sem senha), estrutura de pastas e por que o código fica fora do `public_html`. |
| **02** | `02_arquitetura_e_ciclo_de_vida_http.md` | **Ciclo de Vida HTTP e Kernel:** A jornada de uma requisição web desde o `.htaccess` até a `Resposta`. Autoloader PSR-4 nativo sem Composer, imutabilidade de `Requisicao`, Roteamento em tabela hash $O(1)$ e teto de memória. |
| **03** | `03_rotas_controladores_e_templates.md` | **Camada Web e Visual:** Como registrar rotas em `rotas.php`, implementar controladores em `Aplicacao/Controladores/`, retornar JSON ou HTML, motor de templates, herança com `@estende`, seções `@secao/@renderiza`, escape XSS `{{ }}` e diretiva `@t(...)`. |
| **04** | `04_banco_de_dados_pdo_seguro.md` | **Camada de Dados & MySQL:** Conexão Lazy com PDO em `ConexaoBanco`, como criar repositórios estendendo `RepositorioBase`, parâmetros nomeados `:param` obrigatórios, proteção anti-mass assignment via `camposPermitidos` e transações atômicas ACID. |
| **05** | `05_internacionalizacao_e_temas.md` | **i18n em O(1) & Temas CSS:** Como adicionar chaves de tradução nos dicionários (`pt-BR`, `en-US`, `es-ES`), interpolação `:param`, como funcionam as variáveis CSS semânticas dos temas (Dark, Light, Sistema) e o script anti-FOUC. |
| **06** | `06_integracao_cms_e_webhooks.md` | **Integrações Externas & Webhooks:** Como fazer requisições cURL desacopladas com `ClienteCmsHttp` (timeouts agressivos de 2-3s para proteger o PHP-FPM) e como receber/validar webhooks externos com HMAC SHA-256 via `hash_equals`. |
| **07** | `07_testes_e_qualidade_de_codigo.md` | **Testes Automatizados & Qualidade:** Como rodar `php testes/executar_todos.php`, como criar testes unitários e de integração com asserts nativos, medição de latência e consumo de RAM, e convenções de estilo de código da Ne4x. |
| **08** | `08_tutorial_hands_on_primeira_feature.md` | **Tutorial Prático do Zero ao Deploy:** Construção guiada de uma funcionalidade completa no framework (Módulo de Gerenciamento de Leads): criação da tabela MySQL, Repositório Seguro, Controlador, Rota, View com `@t` e Tema, e Teste de Unidade. |
| **09** | `09_guia_de_troubleshooting.md` | **Guia de Erros Comuns & Soluções:** Erro 404 em rota, View não encontrada, erro de permissão em cache, falha de autenticação HMAC, PDOException de conexão ou coluna inexistente, e como inspecionar logs em `Armazenamento/Logs/`. |

---

## 3. Padrões Didáticos e Visuais Obrigatórios em Cada Módulo

Para garantir máxima legibilidade e clareza para os desenvolvedores júnior, todos os módulos devem conter:
1. **Diagramas Mermaid:** Fluxogramas ou diagramas de sequência visualizando o fluxo de execução.
2. **Exemplos Reais de Código:** Trechos copiáveis em PHP 8.2+ com tipos estritos e boas práticas comentadas linha a linha.
3. **Seção "Certo vs. Errado":** Comparação lado a lado de anti-patterns comuns de juniores (ex: usar `$_GET` direto, concatenar strings no SQL, usar `include` solto) contra o padrão correto do framework.
4. **Perguntas Frequentes (FAQ):** Respostas diretas para as dúvidas mais recorrentes na prática.

---

## 4. Critérios de Sucesso da Documentação
- A suite cobre 100% dos subsistemas do framework implementados nas Fases 1 a 7.
- Qualquer desenvolvedor júnior é capaz de configurar o Herd, clonar o projeto, rodar os testes e criar uma nova tela com banco de dados sem intervenção direta de um sênior.
- Todos os links internos entre arquivos markdown funcionam perfeitamente.
