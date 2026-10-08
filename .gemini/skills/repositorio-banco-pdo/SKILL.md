---
name: repositorio-banco-pdo
description: Gerencia conexões e operações com MySQL/MariaDB utilizando PDO nativo, prepared statements rígidos e controle do limite de conexões.
---

## Objective
Prover uma camada segura e econômica de acesso a dados em MySQL/MariaDB, otimizada para limites restritos de `max_user_connections` em hospedagens compartilhadas.

## Step-by-step Instructions
1. Implementar `ConexaoBanco` como Singleton sob demanda (lazy-loading):
   - Definir `PDO::ATTR_EMULATE_PREPARES => false`.
   - Definir `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`.
   - Definir `PDO::ATTR_PERSISTENT => false` (encerra a conexão imediatamente ao fim da requisição para não prender o pool do MySQL).
2. Construir a classe abstrata `RepositorioBase` com métodos auxiliares seguros (`buscarPorId`, `inserir`, `atualizar`, `remover`).
3. Implementar controle de transações ACID explícitas (`iniciarTransacao`, `confirmar`, `reverter`).
4. Rejeitar mass assignment: mapear propriedades campo a campo antes da persistência.

## Rules
- Proibida concatenação de variáveis dentro de instruções SQL; o uso de Prepared Statements com `:placeholders` é inegociável.
- Credenciais de banco lidas unicamente de arquivos de configuração fora do diretório público.

## Output Format
Classes PHP de conexão e repositórios com tipagem estrita e Prepared Statements seguros.
