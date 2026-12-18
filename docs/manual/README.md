# Manual do Desenvolvedor — ne4x-framework ⚡

> **Bem-vindo à Engenharia da Ne4x!**  
> Este manual foi escrito para ser seu companheiro diário. Ele explica como nosso ecossistema funciona por dentro, por que tomamos cada decisão arquitetural e como você pode construir funcionalidades corporativas de altíssimo desempenho com a segurança e o rigor de um desenvolvedor sênior.

---

## 🏛️ Manifesto de Engenharia da Ne4x

O **ne4x-framework** não é apenas mais um framework PHP. Ele nasceu para resolver um problema real de negócios: **entregar máxima velocidade e segurança com o menor custo de infraestrutura possível**, operando com excelência tanto em servidores locais de desenvolvimento (Laravel Herd) quanto em ambientes de produção com recursos limitados (cPanel, LiteSpeed e CloudLinux).

### Nossos 5 Princípios Inegociáveis

1. **Simplicidade Radical & Zero Mágica:**  
   Não usamos metaprogramação obscura, anotações misteriosas ou reflection pesado. O código que você lê é o código que o PHP executa. Se algo acontece, você consegue seguir o rastro através de chamadas de métodos normais.

2. **Zero Dependências em Runtime:**  
   O ciclo de vida HTTP do nosso núcleo não depende de pacotes externos do Composer para funcionar. Não corremos o risco de atualizações externas quebrarem nossa produção ou consumirem megabytes desnecessários de memória.

3. **Performance Absoluta em Tempo Constante $O(1)$:**  
   Roteamento, internacionalização e resolução de arquivos são desenhados para ter tempo de execução constante. Não importa se a aplicação tem 10 ou 1.000 rotas: a resposta é instantânea.

4. **Teto Operacional Rígido de Memória ($< 4.0$ MB):**  
   Em hospedagens compartilhadas, processos que consomem muita memória são terminados pelo CloudLinux (LVE). No ne4x-framework, uma requisição média consome apenas **2.0 MB** de RAM.

5. **Segurança por Padrão (Secure by Default):**  
   Todas as consultas SQL usam PDO Prepared Statements obrigatórios. Todas as saídas de tela escapam HTML contra XSS. Todas as integrações externas usam criptografia HMAC SHA-256. Você não precisa "lembrar de ser seguro", a arquitetura te protege.

---

## 🗺️ Mapa da Wiki Modular

Navegue pelos módulos de acordo com sua necessidade ou siga a trilha de onboarding recomendada:

| Módulo | Documento | O que você vai aprender |
| :---: | :--- | :--- |
| **01** | [Setup Local & Ambiente Herd](01_onboarding_e_ambiente_herd.md) | Como configurar seu ambiente Windows com Laravel Herd, MySQL local e entender o isolamento de pastas. |
| **02** | [Ciclo de Vida HTTP & Kernel](02_arquitetura_e_ciclo_de_vida_http.md) | A jornada de uma requisição do `.htaccess` até a tela, autoloader PSR-4 e roteamento $O(1)$. |
| **03** | [Rotas, Controllers & Templates](03_rotas_controladores_e_templates.md) | Como criar rotas, controladores e views ricas com herança `@estende`, seções e escape XSS. |
| **04** | [Banco de Dados & PDO Seguro](04_banco_de_dados_pdo_seguro.md) | Conexão lazy, Repositório Base, Prepared Statements, proteção anti-mass assignment e transações. |
| **05** | [i18n & Temas CSS Semânticos](05_internacionalizacao_e_temas.md) | Tradução em $O(1)$ (`pt-BR`, `en-US`, `es-ES`), interpolação `:param` e temas Dark/Light/Sistema sem FOUC. |
| **06** | [Integração CMS & Webhooks](06_integracao_cms_e_webhooks.md) | Comunicação cURL com timeouts agressivos e recepção de webhooks protegidos por HMAC SHA-256. |
| **07** | [Testes Automatizados & Qualidade](07_testes_e_qualidade_de_codigo.md) | Como rodar os testes, escrever asserções unitárias em PHP puro e seguir as regras de estilo de código. |
| **08** | [Tutorial Prático: Primeira Feature](08_tutorial_hands_on_primeira_feature.md) | Guia prático construindo um módulo completo de Leads do zero (banco, rota, controller, view e teste). |
| **09** | [Guia de Troubleshooting](09_guia_de_troubleshooting.md) | Diagnóstico rápido dos 15 problemas mais comuns do dia a dia e como inspecionar logs. |
| **10** | [Módulos de Domínio & Multi-Tenancy](10_modulos_de_dominio_e_multitenancy.md) | Como criar módulos corporativos blindados contra vazamento de dados via `RepositorioTenantBase`. |
| **11** | [Gestão de Versões & Releases](11_gestao_de_versoes_e_releases.md) | Como versionar (SemVer), disparar releases no GitHub Actions e usar os scripts de apoio. |
| **15** | [Migrar Projetos Existentes](15-migrar-projetos-existentes.md) | Como migrar aplicações legadas para o ne4x-framework com as migrações SQL 006–020. |
| **16** | [Codex & MCP](16-codex.md) | Como configurar o OpenAI Codex e verificar o servidor MCP local. |

---

## 🚀 Trilha de Onboarding do Desenvolvedor Júnior (Dias 1 a 5)

Se você acabou de entrar na equipe, siga este cronograma diário:

```mermaid
graph TD
    D1["Dia 1: Setup & Primeiro Teste"] --> D2["Dia 2: HTTP, Rotas & Controllers"]
    D2 --> D3["Dia 3: PDO, Banco & Segurança"]
    D3 --> D4["Dia 4: Views, i18n & Temas"]
    D4 --> D5["Dia 5: Hands-On & Pull Request"]
```

### 📅 Dia 1: Setup e Reconhecimento
- [ ] Leia este manifesto e o [README.md principal do projeto](../../README.md).
- [ ] Configure seu ambiente local seguindo o [Módulo 01: Setup Local & Herd](01_onboarding_e_ambiente_herd.md).
- [ ] Abra o terminal do PowerShell e execute a suíte de testes:
  ```powershell
  php testes/executar_todos.php
  ```
- [ ] Certifique-se de que todas as 7 suítes passaram com **100% de sucesso**.

### 📅 Dia 2: O Ciclo de Vida HTTP
- [ ] Estude o [Módulo 02: Ciclo de Vida HTTP & Kernel](02_arquitetura_e_ciclo_de_vida_http.md).
- [ ] Abra `public_html/api_app/index.php` e acompanhe como o objeto `Requisicao` é criado.
- [ ] Leia o [Módulo 03: Rotas, Controllers & Templates](03_rotas_controladores_e_templates.md) e crie uma rota simples retornando JSON de teste.

### 📅 Dia 3: Dados e Segurança Absoluta
- [ ] Estude o [Módulo 04: Banco de Dados & PDO Seguro](04_banco_de_dados_pdo_seguro.md).
- [ ] Entenda por que a concatenação de SQL (`"WHERE id = " . $id`) é estritamente proibida e resulta em reprovação imediata no Code Review.
- [ ] Veja como `RepositorioBase` utiliza a lista branca de campos (`$camposPermitidos`).

### 📅 Dia 4: Experiência Visual e Internacionalização
- [ ] Estude o [Módulo 05: i18n & Temas CSS](05_internacionalizacao_e_temas.md).
- [ ] Adicione uma nova chave de tradução em `pt-BR.php`, `en-US.php` e `es-ES.php`.
- [ ] Teste a alternância de temas (Claro / Escuro / Sistema) no navegador.

### 📅 Dia 5: Sua Primeira Feature Completa
- [ ] Siga o passo a passo guiado do [Módulo 08: Tutorial Prático](08_tutorial_hands_on_primeira_feature.md).
- [ ] Escreva o teste automatizado da sua nova funcionalidade.
- [ ] Rode `php testes/executar_todos.php` para garantir zero regressão antes de abrir seu PR!

---

## 📖 Glossário Essencial do Framework

| Termo | O que significa na Ne4x |
| :--- | :--- |
| **$O(1)$ (Tempo Constante)** | Um algoritmo cuja velocidade não depende do volume de dados. Uma busca em tabela hash indexada leva o mesmo tempo com 10 ou 100.000 itens. |
| **Lazy Connection** | Conexão preguiçosa com o banco. O PHP não abre o socket MySQL até que uma consulta real seja executada, economizando conexões limitadas do servidor. |
| **Prepared Statement** | Consulta parametrizada enviada ao MySQL em duas fases (preparação da sintaxe e envio dos dados separados), impedindo injeção de SQL (SQLi). |
| **Anti-Mass-Assignment** | Proteção que impede que um usuário mal-intencionado envie campos adicionais perigosos (ex: `is_admin = 1`) via formulário, filtrando apenas colunas autorizadas. |
| **FOUC (Flash of Unstyled Content)** | Aquele "piscar" feio em branco que ocorre quando a página carrega antes do tema escuro ser aplicado. Nós eliminamos isso com um micro-script inline no `<head>`. |
| **HMAC SHA-256** | Código de autenticação de mensagem baseado em hash criptográfico. Garante que webhooks vindos de WordPress/Drupal/Joomla são autênticos e não foram adulterados. |
| **`declare(strict_types=1);`** | Diretiva do PHP que proíbe conversão silenciosa de tipos (ex: passar `"123"` onde se espera `int 123`), evitando comportamentos inesperados. |
