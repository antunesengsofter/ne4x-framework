# Padrões de Código e Engenharia — ne4x-framework

Este documento define os padrões mandatórios de codificação, arquitetura e qualidade para todos os componentes do **ne4x-framework**.

---

## 1. Diretrizes Técnicas para PHP Moderno (8.3+)

1. **Declaração de Tipagem Estrita:**
   - Todo arquivo PHP executável deve iniciar com `declare(strict_types=1);` na primeira linha logo após `<?php`.
2. **Conformidade com Padrões PSR / PER-CS:**
   - Aderência estrita à **PER Coding Style 2.0** / **PSR-12**.
   - Interfaces e contratos devem respeitar os padrões do PHP-FIG aplicáveis:
     - **PSR-3**: Logger Interface
     - **PSR-4**: Autoloading
     - **PSR-7 / PSR-15**: HTTP Message / Handlers (quando aplicável)
     - **PSR-11**: Container Interface (Injeção de Dependências)
3. **Tipagem Abrangente:**
   - Todos os argumentos de métodos, propriedades e tipos de retorno devem ser tipados explicitamente (incluindo union types e nullable types quando apropriado).
   - Use `readonly` em classes de DTOs, configurações e Value Objects para garantir imutabilidade.

---

## 2. Arquitetura e Organização de Código

1. **Separação de Responsabilidades (SoC):**
   - **Kernel / Bootstrap:** Responsável apenas pelo ciclo de vida HTTP, tratamento global de erros e inicialização de serviços.
   - **Roteamento:** Mapeamento determinístico de rotas com tempo de resolução mínimo (O(1) para rotas estáticas).
   - **Controllers:** Orquestram entradas e saídas; nunca devem conter regras de negócio complexas ou SQL direto.
   - **Repositories:** Isolam completamente as consultas ao banco de dados utilizando PDO com Prepared Statements.
   - **Views / Motor de Templates:** Responsáveis exclusivamente pela apresentação visual; protegidas nativamente contra XSS.
2. **Injeção de Dependências:**
   - Favoreça a injeção via construtor com interfaces em vez de instanciamento estático acoplado.
   - Evite `ReflectionClass` em tempo de execução para manter a pegada de memória e tempo de CPU mínimos.

---

## 3. Segurança e Resiliência de Dados

1. **Prevenção de SQL Injection:**
   - Proibida concatenação de variáveis diretamente em instruções SQL.
   - Todas as consultas PDO devem utilizar Prepared Statements com placeholders nomeados (`:param`).
2. **Prevenção de XSS:**
   - Toda renderização de variáveis de usuário em HTML deve passar por escape automático (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
3. **Tratamento de Erros e Exceções:**
   - É estritamente proibido o uso de `die()`, `exit()` ou despejo de dados (`var_dump()`, `print_r()`) em código de produção.
   - Dispare exceções de domínio tipadas (ex: `DatabaseException`, `RouteNotFoundException`, `ValidationException`).
   - Capture falhas em pontos estratégicos e registre logs estruturados (com timestamp, nível e contexto do erro).

---

## 4. Padrões de Git e Versionamento

1. **Conventional Commits:**
   Todo commit deve seguir a convenção semântica:
   - `feat:` Nova funcionalidade ou recurso para o usuário/framework.
   - `fix:` Correção de bug ou regressão.
   - `refactor:` Alteração de código que não adiciona recurso nem corrige bug.
   - `docs:` Alterações em documentação ou especificações.
   - `test:` Adição ou modificação de testes automatizados.
   - `perf:` Melhoria comprovada de performance.
   - `chore:` Ajustes em tooling, dependências ou scripts de build.
2. **Commits Atômicos:**
   Cada commit deve representar uma unidade única e verificável de trabalho.
