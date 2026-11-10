# ne4x-framework — Diretrizes de Engenharia e Operação para Claude Code & AI Harnesses

Framework PHP 8.3+ Orientado a Objetos e MySQL 8.0+ InnoDB para Sistemas SaaS B2B Multi-Tenant de Alta Concorrência.

---

## 1. Padrões Obrigatórios de Código

- **Código-Fonte POO 100% em Português do Brasil (`pt-BR`):** Classes, interfaces, métodos, atributos, variáveis, tabelas SQL e DocBlocks escritos integralmente em português (`declare(strict_types=1);` obrigatório em todo arquivo).
- **Trilíngue Nativo $O(1)$ (`pt-BR`, `en-US`, `es-ES`):** Paridade total de chaves nos 3 dicionários de idioma para toda string voltada ao usuário via `__('modulo.chave')`.
- **Design System com Variáveis Semânticas:** Suporte sem FOUC aos modos `light`, `dark` e `sistema` usando unicamente `var(--ne4x-*)`.
- **Isolamento Multi-Tenant & Soft Delete:** Todo acesso de dados deve filtrar por `id_tenant = :id_tenant AND excluido_em IS NULL`. Proibido `DELETE` físico sem autorização corporativa.
- **Performance Estrita:** Consumo de RAM de pico inferior a `4.0 MB` (`memory_get_peak_usage(true)`), TTFB < `250 ms`, sem Composer/Node.js obrigatórios em runtime.

---

## 2. Model Context Protocol (MCP)

O repositório expõe um servidor nativo MCP (especificação 2024-11-05) via transporte Stdio e HTTP/SSE.

### Inicialização e Teste via CLI:
```bash
# Execução direta do servidor MCP em Stdio (canal de comunicação para IDEs e Harnesses)
php bin/mcp.php --tenant=1

# Wrapper Bash / Linux
./bin/ne4x-mcp --tenant=1

# Wrapper Windows Batch
bin\ne4x-mcp.bat --tenant=1
```

### Auto-Descoberta de Ferramentas:
- As ferramentas de IA são anotadas com o atributo nativo `#[FerramentaIa(nome: '...', descricao: '...')]`.
- Schemas MCP compilados residem em tempo $O(1)$ em `nucleo_framework/Armazenamento/cache_ferramentas_ia.php`.

---

## 3. Comandos Úteis do Ambiente

```bash
# Executar a suíte de testes de integração e homologação MCP
php tests/teste_mcp_harness_integration.php

# Executar todas as suítes de teste do framework (100% PASS obrigatório)
php tests/executar_todos.php

# Executar migrações do banco de dados MySQL
php bin/migrador.php migrar

# Validar sintaxe PHP em lote
php bin/validar_kernel_http.php
```

