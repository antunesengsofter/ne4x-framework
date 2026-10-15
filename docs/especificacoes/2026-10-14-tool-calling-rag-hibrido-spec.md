# Especificação Técnica — Tool Calling Declarativo em O(1) & RAG Híbrido no MySQL

## 1. Visão Geral e Objetivos

Esta especificação define a implementação da **Fase 10** do `ne4x-framework`, conectando o modelo de Inteligência Artificial aos módulos corporativos de negócio (CRM, ERP, CMS, Trader, SaaS) e ao acervo documental dos locatários sem depender de bancos de dados vetoriais externos (como Pinecone, pgvector ou Qdrant).

### Objetivos Primários:
1. **Tool Calling Declarativo via Atributos PHP 8:** Anotação `#[FerramentaIa]` diretamente nos métodos dos serviços ou repositórios dos módulos de negócio.
2. **Compilação e Resolução em O(1):** Geração de mapa estático de ferramentas em `nucleo_framework/Armazenamento/cache_ferramentas_ia.php` via `var_export()`, permitindo que o servidor carregue os schemas JSON diretamente da memória do OPcache em microssegundos sem acionar `ReflectionClass` no ciclo de vida HTTP.
3. **Blindagem Anti-Prompt-Injection Multi-Tenant:** Remoção automática do parâmetro `$tenantId` do JSON Schema exportado para o LLM. No momento do despacho, o `RegistroFerramentasIa` ignora qualquer tentativa do LLM de forjar um ID de locatário e injeta estritamente o `tenantId` autenticado na sessão do servidor.
4. **Motor Vetorial Binário IEEE 754:** Empacotamento de arrays de floats em binário puro `pack('f*', ...)` em coluna `VARBINARY(6144)` do MySQL InnoDB, gerando economia de ~68% de armazenamento comparado a JSON.
5. **RAG Híbrido de Alta Performance no MySQL:** Combinação de pré-filtragem em SQL via `MATCH(titulo, conteudo) AGAINST(:termo IN BOOLEAN MODE)` com cálculo de similaridade de cosseno (produto escalar normalizado L2) linha a linha via cursor PDO, respeitando o teto de memória `< 4.0 MB`.

---

## 2. Decisões Arquiteturais (ADR-009)

- **ADR-009.1 — Persistência 100% MySQL/MariaDB:** A tabela `ia_conhecimento_vetorial` utiliza a engine `InnoDB` com charset `utf8mb4_unicode_ci`, coluna `vetor_binario VARBINARY(6144)` e índice `FULLTEXT(titulo, conteudo)`.
- **ADR-009.2 — Normalização Unitária L2 na Escrita:** Todos os vetores de embedding são normalizados ($\|v\| = 1.0$) antes da compactação binária. Isso converte o cálculo de Similaridade de Cosseno em um Produto Escalar simples na leitura, eliminando operações dispendiosas de raiz quadrada (`sqrt`) durante as buscas.
- **ADR-009.3 — Deduplicação por Hash SHA-256:** Gravação da chave única `uk_tenant_hash (tenant_id, modulo_origem, referencia_id, hash_sha256)` para evitar regravações e custos desnecessários em APIs de embedding caso o conteúdo textual não tenha sofrido alterações.
- **ADR-009.4 — OPcache Tool Registry:** Em produção, as definições de ferramentas são lidas a partir de array PHP pré-compilado, atingindo latência O(1) e tempo de resolução inferior a 0.05 ms.

---

## 3. Matriz de Entregáveis

| Arquivo | Namespace | Responsabilidade |
| :--- | :--- | :--- |
| `nucleo_framework/Modulos/Ia/FerramentaIa.php` | `Nucleo\Modulos\Ia` | Atributo PHP 8 para anotação de métodos corporativos exportáveis. |
| `nucleo_framework/Modulos/Ia/RegistroFerramentasIa.php` | `Nucleo\Modulos\Ia` | Registro, compilação de cache em O(1), blindagem de tenant e despacho seguro. |
| `nucleo_framework/Modulos/Ia/VetorBinario.php` | `Nucleo\Modulos\Ia` | Compactação IEEE 754, normalização L2, produto escalar e Matryoshka. |
| `nucleo_framework/Modulos/Ia/Repositorios/RepositorioRagTenant.php` | `Nucleo\Modulos\Ia\Repositorios` | DDL de migração e consultas de busca híbrida no MySQL. |
| `testes/teste_tool_calling_rag.php` | N/A | Suíte de testes automatizados com validação no MySQL e checagem de RAM. |
