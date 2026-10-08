# MySQL DBA & Otimização de Consultas (Query Tuning)

Este guia sintetiza as técnicas avançadas de administração de banco de dados (DBA), arquitetura do mecanismo de armazenamento **InnoDB**, estratégias de indexação e otimização de consultas (`EXPLAIN` / `EXPLAIN ANALYZE`) para MySQL 5.7 e 8.x+.

---

## 1. Arquitetura Interna do InnoDB

O InnoDB é o mecanismo de armazenamento padrão transacional do MySQL:

```text
┌─────────────────────────────────────────────────────────────┐
│                    InnoDB Buffer Pool                       │
│  ┌───────────────────────────┐ ┌──────────────────────────┐ │
│  │ Data Pages & Indexes      │ │ Change Buffer            │ │
│  └───────────────────────────┘ └──────────────────────────┘ │
│  ┌───────────────────────────┐ ┌──────────────────────────┐ │
│  │ Adaptive Hash Index       │ │ Log Buffer (Redo Log)    │ │
│  └───────────────────────────┘ └──────────────────────────┘ │
└──────────────────────────────┬──────────────────────────────┘
                               │ Flushed via fsync
┌──────────────────────────────▼──────────────────────────────┐
│                    Armazenamento em Disco                   │
│  ┌──────────────────┐ ┌─────────────────┐ ┌───────────────┐ │
│  │ System Tablespace│ │ File-Per-Table  │ │ Redo Logs     │ │
│  │ (ibdata1 / Undo) │ │ (.ibd files)    │ │ (ib_logfile*) │ │
│  └──────────────────┘ └─────────────────┘ └───────────────┘ │
└─────────────────────────────────────────────────────────────┘
```

### Componentes Críticos
- **Buffer Pool:** Área de memória RAM onde dados e índices são armazenados em cache. Parâmetro crucial: `innodb_buffer_pool_size` (deve ser configurado entre 50% e 75% da RAM total do servidor dedicado).
- **Clustered Index (Índice Clusterizado):** Toda tabela InnoDB armazena as linhas de dados fisicamente ordenadas pela Chave Primária (Primary Key). Se nenhuma PK for definida, o MySQL cria um `GEN_CLUST_INDEX` oculto de 6 bytes.
- **Secondary Index (Índice Secundário):** Armazena os valores das colunas indexadas e o ponteiro para a Chave Primária (PK). Toda busca em índice secundário que precisa de dados adicionais faz um segundo lookup no índice clusterizado (Double Lookup), a menos que seja um **Covering Index**.

---

## 2. Anatomia e Estratégia de Indexação B-Tree

### Regra do Prefixo Mais à Esquerda (Leftmost Prefix Rule)
Em um índice composto `INDEX idx_usuario_status_data (status, data_cadastro, pontuacao)`:

| Consulta | Utiliza o Índice? | Como? |
| :--- | :--- | :--- |
| `WHERE status = 'ATIVO'` | **Sim** | Usa o primeiro elemento do índice. |
| `WHERE status = 'ATIVO' AND data_cadastro > '2025-01-01'` | **Sim** | Usa `status` e a faixa de `data_cadastro`. |
| `WHERE status = 'ATIVO' AND data_cadastro = '2025-01-01' AND pontuacao > 100` | **Sim** | Usa os 3 campos integralmente. |
| `WHERE data_cadastro = '2025-01-01'` | **Não** | Falha: quebrou o prefixo mais à esquerda (`status` ausente). |
| `WHERE status = 'ATIVO' AND pontuacao > 100` | **Parcial** | Usa apenas `status`; `pontuacao` não pode ser usada eficientemente para poda da árvore B-Tree. |

### Covering Index (Índice Cobertor)
Quando todas as colunas requisitadas no `SELECT`, `WHERE` e `ORDER BY` estão presentes no próprio índice, o MySQL resolve a consulta **diretamente da memória do índice**, sem ler as páginas de dados da tabela.
- Indicador no `EXPLAIN`: `Extra: Using index`.

---

## 3. Diagnóstico e Interpretação do `EXPLAIN`

Execute:
```sql
EXPLAIN FORMAT=TREE SELECT c.id, c.nome, p.valor_total 
FROM clientes c 
JOIN pedidos p ON c.id = p.cliente_id 
WHERE c.status = 'ATIVO' AND p.data_pedido >= '2025-01-01';
```

### Hierarquia da Coluna `type` (Da Melhor para a Pior)

```text
system ──> const ──> eq_ref ──> ref ──> fulltext ──> ref_or_null ──> index_merge ──> range ──> index ──> ALL
  ▲                                                                                         ▲           ▲
Excelente                                                                               Alerta      Crítico (Full Scan)
```

1. **`const` / `system`:** Busca por chave primária ou única com valor constante. Retorna no máximo 1 registro.
2. **`eq_ref`:** Em um JOIN, apenas 1 linha é lida da tabela para cada combinação de linhas das tabelas anteriores (ocorre com PKs ou Unique Keys).
3. **`ref`:** Busca que usa índice não único ou um prefixo de índice composto. Retorna múltiplos registros indexados.
4. **`range`:** Varredura de intervalo indexado usando operadores como `=`, `<>`, `>`, `>=`, `<`, `<=`, `IS NULL`, `BETWEEN`, `IN()`.
5. **`index`:** Varredura completa da árvore de índices (Full Index Scan). Mais rápido que ler a tabela inteira, mas ainda requer otimização.
6. **`ALL`:** Full Table Scan. O MySQL lê todas as páginas de dados do disco. Inaceitável em produção para tabelas grandes.

### Diagnóstico da Coluna `Extra`
- **`Using filesort`:** O MySQL não pôde usar a ordem natural do índice e precisou alocar memória (`sort_buffer_size`) ou disco temporário para ordenar os registros. **Solução:** Crie um índice composto que inclua as colunas do `ORDER BY` na mesma ordem e direção (`ASC`/`DESC`).
- **`Using temporary`:** O MySQL precisou criar uma tabela temporária em memória/disco (comum em `GROUP BY` e `DISTINCT` complexos).
- **`Using index`:** Excelente. A consulta é resolvida inteiramente com o Covering Index.
- **`Using where`:** Indica que o servidor MySQL aplicou filtros adicionais sobre as linhas retornadas pela engine de armazenamento.

---

## 4. Transações ACID, Níveis de Isolamento e MVCC

O InnoDB utiliza **MVCC (Multi-Version Concurrency Control)** com registros de desfazer (**Undo Logs**) para garantir leituras não bloqueantes:

| Nível de Isolamento | Dirty Read | Non-repeatable Read | Phantom Read | Descrição |
| :--- | :---: | :---: | :---: | :--- |
| **`READ UNCOMMITTED`** | Sim | Sim | Sim | Lê dados alterados por outras transações antes do commit. Não recomendado. |
| **`READ COMMITTED`** | Não | Sim | Sim | Cada `SELECT` consistente cria uma nova snapshot dos dados comitados. |
| **`REPEATABLE READ`** *(Padrão)* | Não | Não | Não (com Gap Locks) | A primeira leitura consistente cria a snapshot mantida durante toda a transação. |
| **`SERIALIZABLE`** | Não | Não | Não | Transforma todos os `SELECT`s simples em `SELECT ... LOCK IN SHARE MODE`, bloqueando escritas concorrentes. |

### Diagnóstico de Deadlocks
```sql
SHOW ENGINE INNODB STATUS\G
```
Na seção `LATEST DETECTED DEADLOCK`, o MySQL exibe os comandos SQL envolvidos, os tipos de locks requisitados (`X lock`, `S lock`, `Gap lock`, `Next-Key lock`) e qual transação foi revertida (rollback) como vítima.

**Regras para Evitar Deadlocks:**
1. Sempre acesse tabelas e linhas na mesma ordem lógica em todas as transações da aplicação.
2. Mantenha as transações o mais curtas possível.
3. Crie índices adequados para que as queries de `UPDATE`/`DELETE` utilizem locks pontuais em vez de bloquear intervalos gigantes com Gap Locks.

---

## 5. Objetos de Banco de Dados: Procedures, Triggers e Particionamento

### Stored Procedure Transacional com Tratamento de Erros
```sql
DELIMITER $$

CREATE PROCEDURE sp_transferir_saldo(
    IN p_conta_origem INT,
    IN p_conta_destino INT,
    IN p_valor DECIMAL(10,2)
)
BEGIN
    DECLARE v_saldo_atual DECIMAL(10,2);
    
    -- Handler para reversão automática em caso de erro SQL
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    
    -- Bloqueio pessimista para evitar concorrência desgovernada
    SELECT saldo INTO v_saldo_atual 
    FROM contas 
    WHERE id = p_conta_origem 
    FOR UPDATE;
    
    IF v_saldo_atual < p_valor THEN
        SIGNAL SQLSTATE '45000' 
            SET MESSAGE_TEXT = 'Saldo insuficiente para transferência.';
    END IF;
    
    UPDATE contas SET saldo = saldo - p_valor WHERE id = p_conta_origem;
    UPDATE contas SET saldo = saldo + p_valor WHERE id = p_conta_destino;
    
    INSERT INTO historico_transferencias (conta_origem_id, conta_destino_id, valor, criado_em)
    VALUES (p_conta_origem, p_conta_destino, p_valor, NOW());
    
    COMMIT;
END $$

DELIMITER ;
```

### Particionamento de Tabela por Intervalo de Data (Range Partitioning)
```sql
CREATE TABLE registros_auditoria (
    id BIGINT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    acao VARCHAR(100) NOT NULL,
    criado_em DATETIME NOT NULL,
    PRIMARY KEY (id, criado_em)
) ENGINE=InnoDB
PARTITION BY RANGE (YEAR(criado_em)) (
    PARTITION p2023 VALUES LESS THAN (2024),
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

---

## 6. Rotinas de Manutenção e Backup Seguro

### Backup Consistente com `mysqldump` sem Parar Produção
```bash
mysqldump --host=localhost --user=root --password \
  --single-transaction \
  --quick \
  --master-data=2 \
  --routines \
  --triggers \
  --events \
  --databases meu_banco > backup_producao_$(date +%Y%m%d_%H%M%S).sql
```
- `--single-transaction`: Cria uma transação isolada com `REPEATABLE READ`, garantindo consistência total do dump sem bloquear leituras ou escritas nas tabelas InnoDB.
- `--quick`: Força o despejo linha a linha em vez de carregar tabelas gigantes na memória RAM do cliente.
