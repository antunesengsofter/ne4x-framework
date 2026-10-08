---
name: php-mysql-engineering
description: Use when designing, developing, debugging, optimizing, or auditing modern PHP applications (PHP 7.4/8.x+) and MySQL databases (5.7/8.x+), including Object-Oriented Programming (OOP), Design Patterns (GoF), PSR compliance, PDO transactions, MySQL schema design, indexing, EXPLAIN query tuning, modern frameworks (Laravel, Laminas/Mezzio, CodeIgniter), RESTful APIs, TDD with PHPUnit, security hardening (OWASP), and Zend Certified Engineer (ZCE) level internals.
---

# PHP & MySQL Engineering (`php-mysql-engineering`)

## Overview
Skill de referência de engenharia de software aplicada ao ecossistema **PHP (7.4 / 8.x+)** e **MySQL (5.7 / 8.x+)**, sintetizada a partir do acervo canônico de 24 obras técnicas fundamentais (POO, Arquitetura, Design Patterns, Frameworks Modernos, PSRs, DBA MySQL, Otimização de Queries, TDD e Segurança ZCE).

---

## Regras Inegociáveis de Engenharia

1. **Prepared Statements Obrigatórios (Anti-SQLi):**
   - NUNCA concatene variáveis em strings SQL. Utilize sempre PDO com parâmetros nomeados (`:param`) ou posicionais (`?`).
   - Configure o PDO no modo de exceção: `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`.
   - Desative a emulação de prepared statements em bancos que suportam nativamente: `PDO::ATTR_EMULATE_PREPARES => false`.

2. **Tipagem Estrita e Null Safety:**
   - Todo arquivo PHP orientado a objetos DEVE declarar `declare(strict_types=1);` na primeira linha após a tag de abertura.
   - Utilize types explícitos em propriedades, argumentos e retornos de funções/métodos (incluindo union types `int|float`, nullable `?string` e `void`).

3. **Arquitetura em Camadas e Desacoplamento:**
   - Controllers/Handlers NÃO executam SQL nem contêm regras de negócio. Eles orquestram requisições HTTP e delegam para a Camada de Serviço (Service Layer) ou Casos de Uso.
   - O acesso a dados é isolado em Repositórios (Repository Pattern) ou Mappers, garantindo testabilidade e substituição de infraestrutura.

4. **Transações ACID e Integridade de Dados:**
   - Qualquer operação envolvendo 2 ou mais tabelas interdependentes DEVE ser envelopada em transação (`$pdo->beginTransaction()`, `$pdo->commit()`, `$pdo->rollBack()`).
   - Defina chaves estrangeiras com regras claras (`ON DELETE RESTRICT` ou `CASCADE`), chaves primárias numéricas ou UUIDv4/v7 indexados e índices para cada coluna de JOIN/WHERE.

5. **Proteção XSS e Segurança de Sessão:**
   - Ao imprimir dados recebidos do usuário ou do banco em HTML, use SEMPRE `htmlspecialchars($data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
   - Gerencie sessões com flags de segurança: `cookie_httponly = 1`, `cookie_secure = 1`, `cookie_samesite = 'Strict'/'Lax'` e `session_regenerate_id(true)` no login.

---

## Workflow de Desenvolvimento e Resolução de Problemas (8 Fases)

```mermaid
graph TD
    A["1. Diagnóstico & Modelagem de Domínio"] --> B["2. Engenharia de Banco de Dados (MySQL)"]
    B --> C["3. Camada de Persistência & PDO"]
    C --> D["4. Padrões de Projeto & Regras de Negócio"]
    D --> E["5. APIs RESTful & Middlewares (PSR-15)"]
    E --> F["6. Otimização de Performance & EXPLAIN"]
    F --> G["7. Hardening de Segurança (OWASP)"]
    G --> H["8. Automação de Testes (TDD / PHPUnit)"]
```

### Fase 1: Diagnóstico e Modelagem de Domínio
1. Defina as entidades do domínio como classes com encapsulamento estrito (propriedades `private`/`protected`, `readonly` no PHP 8.1+, métodos de negócio expressivos).
2. Valide invariantes de negócio diretamente nos construtores ou métodos de fábrica (`named constructors`).
3. Estruture os namespaces seguindo estritamente a **PSR-4** (`App\Domain\Model`, `App\Application\Service`, `App\Infrastructure\Repository`).

### Fase 2: Engenharia de Banco de Dados MySQL
1. Escolha a engine `InnoDB` para suporte a transações ACID, chaves estrangeiras e integridade referencial.
2. Defina os tipos de dados mais restritivos e performáticos:
   - Identificadores: `BIGINT UNSIGNED AUTO_INCREMENT` ou `BINARY(16)` para UUIDs.
   - Moeda: `DECIMAL(12, 2)` ou `DECIMAL(14, 4)` (NUNCA utilize `FLOAT` ou `DOUBLE` para valores monetários).
   - Textos curtos: `VARCHAR(n)` com `utf8mb4_unicode_ci` ou `utf8mb4_0900_ai_ci`.
   - Datas: `DATETIME(6)` ou `TIMESTAMP`.
3. Planeje índices compostos considerando a **Regra do Prefixo Mais à Esquerda (Leftmost Prefix Rule)**: colunas com maior cardinalidade e usadas em filtros de igualdade (`=`) primeiro, seguidas por colunas de ordenação (`ORDER BY`) ou faixas (`BETWEEN`, `>`, `<`).
4. Consulte [mysql-dba-and-query-optimization.md](references/mysql-dba-and-query-optimization.md) para detalhes de InnoDB, particionamento e réplicas.

### Fase 3: Camada de Persistência & PDO Seguro
1. Isole a conexão PDO em uma Factory singleton ou provedor de injeção de dependência.
2. Implemente o **Repository Pattern**: a interface do repositório pertence ao Domínio/Aplicação; a implementação concreta com PDO pertence à Infraestrutura.
3. Utilize blocos `try { ... $pdo->commit(); } catch (PDOException $e) { $pdo->rollBack(); throw $e; }` para operações críticas.
4. Consulte [secure-pdo-repository-pattern.md](examples/secure-pdo-repository-pattern.md) para implementação de referência.

### Fase 4: Aplicação de Padrões & Regras de Negócio
1. Aplique os princípios **SOLID**:
   - **SRP:** Classes com responsabilidade única.
   - **OCP:** Extensibilidade via interfaces e polimorfismo, sem alterar código estável.
   - **LSP:** Subclasses devem honrar os contratos de suas classes base.
   - **ISP:** Interfaces coesas e granulares.
   - **DIP:** Módulos de alto nível não dependem de módulos de baixo nível; ambos dependem de abstrações.
2. Escolha o Design Pattern adequado:
   - *Criação:* **Factory Method**, **Abstract Factory**, **Builder**.
   - *Estrutura:* **Adapter** (adaptação de bibliotecas externas), **Decorator** (enriquecimento de comportamento/caching), **Facade** (simplificação de subsistemas).
   - *Comportamento:* **Strategy** (algoritmos intercambiáveis de cálculo/frete/pagamento), **Observer** (desacoplamento de eventos de domínio), **Chain of Responsibility** (pipelines de validação e middlewares).
3. Consulte [php-oop-and-design-patterns.md](references/php-oop-and-design-patterns.md) para catálogo e sintaxe completa.

### Fase 5: APIs RESTful & Middlewares (PSR-15)
1. Utilize o padrão PSR-7 (Request/Response interfaces) e PSR-15 (Middleware Pipeline).
2. Valide payloads de entrada no início do pipeline antes de atingir os Handlers de negócio.
3. Responda com códigos HTTP semânticos:
   - `200 OK` (leitura/atualização com retorno), `201 Created` (com header `Location`), `204 No Content` (remoção/ação sem corpo).
   - `400 Bad Request` (payload inválido), `401 Unauthorized` (não autenticado), `403 Forbidden` (não autorizado), `404 Not Found`, `422 Unprocessable Entity` (falha de validação de negócio), `500 Internal Server Error`.
4. Implemente RFC 7807 (`application/problem+json`) para formatação padronizada de erros de API.
5. Consulte [modern-frameworks-and-apis.md](references/modern-frameworks-and-apis.md) e o exemplo [psr15-middleware-api-pipeline.md](examples/psr15-middleware-api-pipeline.md).

### Fase 6: Otimização de Performance & EXPLAIN
1. Execute `EXPLAIN FORMAT=JSON <query>` ou `EXPLAIN ANALYZE <query>` (MySQL 8.0+) em consultas lentas.
2. Identifique gargalos no plano de execução:
   - Alerta Vermelho: `type: ALL` (Full Table Scan) em tabelas volumosas.
   - Alerta Amarelo: `Extra: Using filesort` ou `Using temporary`.
   - Meta Ideal: `type: const`, `eq_ref`, `ref` ou `range`, e `Extra: Using index` (Covering Index).
3. Ajuste parâmetros de runtime do MySQL: `innodb_buffer_pool_size` (50% a 70% da RAM dedicada), `innodb_log_file_size`, `query_cache` (desativado no MySQL 8.0).
4. No PHP: habilite o `OPcache` (`opcache.enable=1`, `opcache.validate_timestamps=0` em produção) e pré-carregamento (`opcache.preload` no PHP 7.4+).
5. Consulte [high-performance-query-tuning.md](examples/high-performance-query-tuning.md).

### Fase 7: Hardening de Segurança (OWASP & ZCE)
1. **Senhas:** Utilize `password_hash($senha, PASSWORD_ARGON2ID)` ou `PASSWORD_BCRYPT` com custo adequado. Verifique com `password_verify()`.
2. **CSRF:** Gere tokens criptograficamente seguros com `bin2hex(random_bytes(32))` e valide com `hash_equals()`.
3. **Uploads:** Valide MIME-type real inspecionando bytes (`finfo_file()`), renomeie arquivos com UUID, restrinja extensões e armazene fora do `document_root` web.
4. **Headers de Segurança:** Configure `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Strict-Transport-Security`.
5. Consulte [security-and-zce-internals.md](references/security-and-zce-internals.md).

### Fase 8: Automação de Testes (TDD & PHPUnit)
1. Siga o ciclo **Red -> Green -> Refactor**:
   - Escreva um teste que falha descrevendo o comportamento esperado da unidade.
   - Implemente o código mínimo necessário para fazer o teste passar.
   - Refatore o código eliminando duplicações e aplicando design patterns sem quebrar a suíte.
2. Isole dependências externas (bancos de dados, APIs de pagamento, envio de e-mails) utilizando Test Doubles (`createMock()`, `createStub()`).
3. Crie testes de integração com banco de dados dedicado em transação com rollback automático entre testes.
4. Consulte [tdd-and-quality-assurance.md](references/tdd-and-quality-assurance.md) e o exemplo [tdd-service-layer-with-phpunit.md](examples/tdd-service-layer-with-phpunit.md).

---

## Matrizes de Decisão Técnica

### 1. PDO Nativo vs Query Builder vs ORM (Active Record / Data Mapper)

| Abordagem | Cenário Ideal | Vantagens | Atenção / Trade-offs |
| :--- | :--- | :--- | :--- |
| **PDO Nativo + Repository** | Microsserviços, alta volumetria, queries analíticas complexas, batch processing. | Desempenho máximo, zero overhead de abstração, controle total de SQL e transações. | Mais código boilerplate para mapeamento manual de objetos. |
| **Query Builder (Doctrine DBAL / Knex / Laminas-Db)** | Aplicações modulares, relatórios dinâmicos com filtros variáveis. | Sintaxe fluente, prevenção de injeção automática, portabilidade de dialeto. | Pequeno overhead de compilação da query. |
| **Active Record (Laravel Eloquent / CodeIgniter Model)** | Aplicações RAD, CRUDs rápidos, domínio orientado a dados. | Alta produtividade, sintaxe limpa, relacionamentos fáceis. | Acoplamento forte entre modelo de domínio e esquema do banco; risco de problema N+1. |
| **Data Mapper (Doctrine ORM / Cycle)** | Domínios complexos (DDD), sistemas legados desacoplados, regras ricas. | Separação total de classes de domínio e persistência; testabilidade pura. | Curva de aprendizado íngreme; gerenciamento de Unit of Work complexo. |

### 2. Estratégia de Indexação MySQL

```text
Decisão de Índice:
├── Consulta busca apenas 1 registro por Chave Única? ──> PRIMARY KEY ou UNIQUE INDEX (B-Tree)
├── Consulta filtra por Múltiplas Colunas com '=' e faixas? ──> COMPOSITE INDEX (Colunas '=' primeiro, faixa por último)
├── Consulta busca apenas colunas que podem estar no próprio índice? ──> COVERING INDEX (Evita lookup de linha no disco)
├── Busca textual livre em campos longos (artigos, descrições)? ──> FULLTEXT INDEX (MATCH ... AGAINST)
└── Dados geoespaciais (latitude/longitude)? ──> SPATIAL INDEX (SRID 4326)
```

---

## Checklist de Conformidade Pré-Deploy

- [ ] **Sintaxe & PSRs:** Todo código passa no PHP-CS-Fixer / PHPStan / Psalm com `declare(strict_types=1)` e PSR-12.
- [ ] **SQL Injection:** 100% das consultas dinâmicas utilizam Prepared Statements com PDO.
- [ ] **Transações:** Todas as mutações multi-tabela estão protegidas por blocos `try/catch` com `beginTransaction()` e `rollBack()`.
- [ ] **EXPLAIN Review:** Nenhuma query crítica executa `type: ALL` em tabelas com mais de 10.000 linhas.
- [ ] **OWASP Top 10:** CSRF tokens ativos em formulários `POST`/`PUT`/`DELETE`; saídas escapadas com `htmlspecialchars`; senhas com `PASSWORD_ARGON2ID`/`BCRYPT`.
- [ ] **Ambiente & Logs:** `display_errors = Off`, `log_errors = On` em produção; credenciais isoladas em variáveis de ambiente (`.env`).
- [ ] **Testes:** Suíte do PHPUnit executando com 100% de sucesso em pipeline de CI/CD.
