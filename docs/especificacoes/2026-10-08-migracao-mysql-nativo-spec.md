# Especificação Técnica: Migração e Conexão Exclusiva com MySQL / MariaDB

- **Identificador:** `SPEC-mysql-nativo`
- **Data:** 2026-10-08
- **Status:** Aprovado
- **Autor:** Antigravity AI & Engenheiro PHP/MySQL
- **Alvo:** ne4x-framework (PHP 8.3+ / MySQL 8.4.7 LTS)

---

## 1. Objetivo

Eliminar completamente qualquer dependência ou referência ao banco SQLite no ecossistema do **ne4x-framework**. Provisionar o banco de dados oficial **`ne4x_banco`** na instância MySQL ativa em `C:\database\mysql` (porta 3306, usuário `root`, senha vazia), criar o schema relacional em InnoDB `utf8mb4` e conectar o framework ao MySQL nativo tanto em runtime quanto nas suítes de testes automatizados (`teste_banco.php` e `teste_modulos_dominio.php`).

---

## 2. Parâmetros de Ambiente & Conexão

| Parâmetro | Valor Configurado | Origem |
| :--- | :--- | :--- |
| **Instância MySQL** | `C:\database\mysql` | Localhost (Processo `mysqld.exe` ativo) |
| **Versão Detectada** | MySQL 8.4.7 LTS | `SELECT VERSION()` |
| **Host** | `127.0.0.1` | Loopback local |
| **Porta** | `3306` | Padrão MySQL |
| **Banco de Dados** | `ne4x_banco` | A ser criado |
| **Usuário** | `root` | Credencial de desenvolvimento |
| **Senha** | `""` (vazia) | Credencial de desenvolvimento |
| **Engine / Charset** | `InnoDB` / `utf8mb4_unicode_ci` | Padrão canônico ne4x |

---

## 3. Arquitetura e Mudanças Necessárias

### 3.1 Script de Provisionamento / Migração (`scripts/migrar_banco.php`)
- Conecta ao servidor MySQL `127.0.0.1:3306` sem selecionar banco.
- Executa:
  ```sql
  CREATE DATABASE IF NOT EXISTS ne4x_banco 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;
  ```
- Cria todas as tabelas relacionais do framework com engine `InnoDB`:
  - `eventos_cms`
  - `saas_planos`, `saas_tenants`
  - `crm_contatos`, `crm_negocios`
  - `erp_produtos`, `erp_movimentacoes_estoque`
  - `cms_categorias`, `cms_artigos`
  - `ia_sessoes_chat`, `ia_mensagens_chat`
  - `trader_ativos`, `trader_candles`
- Popula os planos e tenants padrão (Acme e Globex).

### 3.2 Purificação de `ConexaoBanco.php`
- Remover suporte legado a SQLite (`$driver === 'sqlite'`).
- Garantir que apenas conexões MySQL / MariaDB sejam criadas, com `PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` e `PDO::ATTR_PERSISTENT => false`.

### 3.3 Refatoração de `testes/teste_banco.php`
- Substituir `sqlite::memory:` pela conexão real do MySQL no banco `ne4x_banco`.
- Executar os testes de inserção, mass assignment, busca, atualização e transação ACID diretamente no MySQL.
- Limpar dados temporários gerados pelo teste após a execução para manter o banco limpo.

### 3.4 Refatoração de `testes/teste_modulos_dominio.php`
- Conectar diretamente ao banco MySQL `ne4x_banco`.
- Garantir que as tabelas e dados de teste rodem no MySQL 8.4.

---

## 4. Critérios de Sucesso

- [x] O banco de dados `ne4x_banco` é criado no MySQL local.
- [x] Todas as 12 tabelas relacionais são criadas com sucesso em `InnoDB`.
- [x] `ConexaoBanco::obterInstancia()->obterPdo()` conecta com sucesso no MySQL `ne4x_banco`.
- [x] Nenhuma linha de código em `nucleo_framework/` ou `testes/` referencia SQLite.
- [x] As 8 suítes de testes (`php testes/executar_todos.php`) passam com 100% de sucesso conectando ao MySQL local.
- [x] Tempo total de testes permanece ultra-rápido (< 3.0s) e consumo de memória < 4.0 MB.
