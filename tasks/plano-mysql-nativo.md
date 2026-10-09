# Plano de Execução: Conexão e Banco MySQL Nativo

- **Referência:** `docs/especificacoes/2026-10-08-migracao-mysql-nativo-spec.md`
- **Data:** 2026-10-08

## Tarefas Ordenadas:

1. [x] **Tarefa 1: Provisionar o Banco de Dados `ne4x_banco` e Schema no MySQL**
   - Conectar em `127.0.0.1:3306` com usuário `root` e senha `""`.
   - Criar banco `ne4x_banco` se não existir com charset `utf8mb4`.
   - Executar DDL para criar todas as tabelas relacionais em `InnoDB`.
   - Verificar criação e integridade das tabelas no MySQL.

2. [x] **Tarefa 2: Purificar `ConexaoBanco.php`**
   - Garantir suporte exclusivo e estrito ao driver MySQL (`pdo_mysql`).
   - Configurar PDO com `PDO::ATTR_EMULATE_PREPARES => false`.

3. [x] **Tarefa 3: Refatorar `testes/teste_banco.php`**
   - Conectar diretamente à instância MySQL (`ConexaoBanco::obterInstancia()`).
   - Executar validações de prepared statements, anti-mass-assignment e transações ACID no MySQL real.

4. [x] **Tarefa 4: Refatorar `testes/teste_modulos_dominio.php`**
   - Conectar ao MySQL `ne4x_banco` para validação dos 6 módulos e isolamento de tenant.

5. [x] **Tarefa 5: Executar Suíte Completa e Validar 100% de Sucesso**
   - Rodar `php testes/executar_todos.php` conectando 100% ao MySQL.
   - Validar telemetria (tempo e RAM).
   - Commit e Push das alterações.
