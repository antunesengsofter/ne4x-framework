# Exemplo Prático: Otimização de Consultas Lentas (Query Tuning) com EXPLAIN

Este exemplo reproduz um caso real de diagnóstico e resolução de uma consulta crítica de relatórios em um e-commerce com mais de 2 milhões de registros.

---

## 1. Cenário: A Consulta Lenta (Gargalo)

A aplicação executa o seguinte relatório de pedidos faturados por período e cliente:

```sql
SELECT 
    p.id, 
    p.numero_pedido, 
    p.valor_total, 
    p.status, 
    p.criado_em, 
    c.nome AS cliente_nome, 
    c.email AS cliente_email
FROM pedidos p
JOIN clientes c ON p.cliente_id = c.id
WHERE p.status = 'PAGO'
  AND p.criado_em BETWEEN '2025-01-01 00:00:00' AND '2025-03-31 23:59:59'
ORDER BY p.criado_em DESC
LIMIT 50;
```

**Sintoma:** Tempo de resposta de **2.84 segundos** em produção.

---

## 2. Diagnóstico com `EXPLAIN` (Antes da Otimização)

```sql
EXPLAIN FORMAT=JSON
SELECT p.id, p.numero_pedido, p.valor_total, p.status, p.criado_em, c.nome, c.email
FROM pedidos p
JOIN clientes c ON p.cliente_id = c.id
WHERE p.status = 'PAGO'
  AND p.criado_em BETWEEN '2025-01-01 00:00:00' AND '2025-03-31 23:59:59'
ORDER BY p.criado_em DESC
LIMIT 50;
```

### Saída do Diagnóstico:
```json
{
  "query_block": {
    "select_id": 1,
    "cost_info": { "query_cost": "245120.40" },
    "ordering_operation": {
      "using_filesort": true,
      "nested_loop": [
        {
          "table": {
            "table_name": "p",
            "access_type": "ALL",
            "rows_examined_per_scan": 2150000,
            "rows_produced_per_join": 185000,
            "filtered": "8.60",
            "cost_info": { "read_cost": "224500.00" },
            "used_columns": ["id", "cliente_id", "numero_pedido", "valor_total", "status", "criado_em"],
            "attached_condition": "((p.`status` = 'PAGO') and (p.criado_em between '2025-01-01 00:00:00' and '2025-03-31 23:59:59'))"
          }
        },
        {
          "table": {
            "table_name": "c",
            "access_type": "eq_ref",
            "possible_keys": ["PRIMARY"],
            "key": "PRIMARY",
            "used_key_parts": ["id"],
            "key_length": "8",
            "ref": ["p.cliente_id"],
            "rows_examined_per_scan": 1,
            "rows_produced_per_join": 185000
          }
        }
      ]
    }
  }
}
```

### Análise dos Gargalos Encontrados:
1. **`access_type: ALL` na tabela `pedidos`:** O MySQL realizou uma varredura completa na tabela (Full Table Scan), lendo 2.150.000 linhas do disco.
2. **`using_filesort: true`:** A ordenação `ORDER BY p.criado_em DESC` não pôde ser resolvida via índice, forçando o MySQL a alocar memória e ordenar centenas de milhares de linhas temporárias.

---

## 3. Aplicação da Estratégia de Indexação Composta

Para resolver simultaneamente o filtro de igualdade (`status = 'PAGO'`), o filtro de intervalo (`criado_em BETWEEN ...`) e a ordenação (`ORDER BY criado_em DESC`), aplicamos a **Regra do Prefixo Mais à Esquerda**:

```sql
-- 1. Coluna de igualdade primeiro: `status`
-- 2. Coluna de intervalo e ordenação em seguida: `criado_em DESC`
-- 3. Colunas complementares para evitar lookup excessivo: `cliente_id`, `valor_total`, `numero_pedido`
ALTER TABLE pedidos 
ADD INDEX idx_pedidos_status_criado_tuning (status, criado_em DESC, cliente_id, valor_total, numero_pedido);
```

---

## 4. Validação com `EXPLAIN` (Após a Otimização)

```sql
EXPLAIN FORMAT=JSON
SELECT p.id, p.numero_pedido, p.valor_total, p.status, p.criado_em, c.nome, c.email
FROM pedidos p
JOIN clientes c ON p.cliente_id = c.id
WHERE p.status = 'PAGO'
  AND p.criado_em BETWEEN '2025-01-01 00:00:00' AND '2025-03-31 23:59:59'
ORDER BY p.criado_em DESC
LIMIT 50;
```

### Nova Saída Otimizada:
```json
{
  "query_block": {
    "select_id": 1,
    "cost_info": { "query_cost": "52.40" },
    "nested_loop": [
      {
        "table": {
          "table_name": "p",
          "access_type": "range",
          "possible_keys": ["idx_pedidos_status_criado_tuning"],
          "key": "idx_pedidos_status_criado_tuning",
          "used_key_parts": ["status", "criado_em"],
          "key_length": "6",
          "rows_examined_per_scan": 50,
          "rows_produced_per_join": 50,
          "filtered": "100.00",
          "cost_info": { "read_cost": "45.10" },
          "using_index": true
        }
      },
      {
        "table": {
          "table_name": "c",
          "access_type": "eq_ref",
          "key": "PRIMARY",
          "rows_examined_per_scan": 1,
          "rows_produced_per_join": 50
        }
      }
    ]
  }
}
```

---

## 5. Comparativo de Resultados

| Métrica | Antes da Otimização | Após a Otimização | Ganho |
| :--- | :--- | :--- | :--- |
| **Tempo de Execução** | `2.840 s` | `0.003 s` (3 ms) | **~946x mais rápido** |
| **Linhas Lidas (Scan)** | `2.150.000` | `50` | **-99.99% I/O** |
| **Tipo de Acesso (`type`)** | `ALL` (Full Scan) | `range` | Resolução via B-Tree |
| **Filesort** | Presente (`using_filesort`) | **Eliminado** | Zero overhead de CPU |
| **Custo Estimado** | `245.120` | `52.4` | **-99.97% carga** |
