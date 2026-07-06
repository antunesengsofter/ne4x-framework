---
name: sqlite_fts_session_skill
description: Ensina o agente a implementar um banco de dados SQLite com Full-Text Search, Fallback de WAL mode e concorrência avançada.
---

# SQLite FTS Session DB Skill

Use esta skill quando precisar criar a camada de banco de dados (`state.db`) do projeto Antunes-Agente-IA.

## Regra 1: Esquema Físico
O banco deve ter pelo menos duas tabelas core:
1. `sessions`: Guarda `id` (PK), `source`, configurações de LLM, custo (`actual_cost_usd`) e UUID parent para encadeamento.
2. `messages`: Guarda `id` (PK), `session_id` (FK), `role`, `content`, `tool_calls` e `reasoning`.

## Regra 2: Tabelas Virtuais de Busca (FTS5)
Para implementar pesquisas nativas (e não via `SELECT LIKE`):
- Declare `CREATE VIRTUAL TABLE messages_fts USING fts5(content)`.
- Adicione uma tabela para pesquisa Trigram (para ideogramas orientais e substrings precisas): `tokenize='trigram'`.
- Vincule triggers no `AFTER INSERT`, `AFTER UPDATE` e `AFTER DELETE` da tabela física para as virtuais.

## Regra 3: Fallback de Sistemas de Rede (NFS/SMB)
Sempre tente forçar `PRAGMA journal_mode=WAL` para leitura rápida, porém intercepte exceções do tipo "locking protocol". Se pegas, lance no log um _warning_ (apenas uma vez) e chame `PRAGMA journal_mode=DELETE`.

## Regra 4: Tratamento de Disputas (Contention)
Toda função transacional (DML) de escrita no banco (`_execute_write`) deve ter um bloco `try/except` envolto por um laço `for attempt in range(15):`. Em caso de erro "locked" ou "busy", implemente `time.sleep(random.uniform(0.020, 0.150))`. E aplique um checkpoint passivo periódico (`PRAGMA wal_checkpoint(PASSIVE)`) após cada lote de escritas.
