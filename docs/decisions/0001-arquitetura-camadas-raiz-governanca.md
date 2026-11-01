# ADR-001: Arquitetura em Camadas Físicas na Raiz com Governança Determinística

## Status
Aceito (Accepted)

## Data
2026-10-31

## Contexto
O projeto `ne4x-framework` evoluiu significativamente, acumulando subsistemas complexos como Servidor Nativo Model Context Protocol (MCP 2024-11-05), Ne4x IA Gateway multi-provedor com streaming SSE, RAG Híbrido Vetorial no MySQL e Módulos Corporativos Multi-Tenant (SaaS, CRM, ERP, CMS, IA e Trader).

Contudo, observaram-se desafios de manutenibilidade e governança:
1. Mistura de responsabilidades entre regras de negócio, acesso a dados SQL e renderização.
2. Arquivos extensos que ultrapassavam 300 a 500+ linhas, dificultando auditorias determinísticas e revisões.
3. Duplicação de pastas de teste (`testes/` com sub-testes redundantes e `tests/`), além de diretórios temporários (`scratch/`, `tasks/`).
4. Ausência de um contrato arquitetural canônico (`ARCHITECTURE.md`) na raiz e registro formal de governança com teto de LOC por arquivo.

## Decisão

Adotamos a **Arquitetura em Camadas com Diretórios Físicos Literais no Nível Raiz do Repositório**:
- **`dados/` (Micro Camada de Dados):** Exclusiva para consultas SQL parametrizadas, Repositórios e scripts de migração DDL. Proibido conter lógica de negócio ou tags HTML. Namespace PSR-4: `Dados\`.
- **`regras/` (Micro Camada de Negócio):** Exclusiva para serviços de domínio, validações, cálculos de negócio e compilação de esquemas. Proibido conter queries SQL diretas. Namespace PSR-4: `Regras\`.
- **`backend/` (Macro Camada de Entrada e Servidor):** Entrypoint leve (`main.php` com `Backend\OrquestradorMain`), logging determinístico (`RegistradorHistoricoSistema`) e formatadores de transporte. Proibido conter regras de negócio pesadas ou SQL direto. Namespace PSR-4: `Backend\`.
- **`frontend/` (Macro Camada de Visão):** Painéis e componentes de interface desacoplados com escape anti-XSS automático. Namespace PSR-4: `Frontend\`.
- **`database/` (Macro Camada de Esquemas):** Migrations e DDL InnoDB versionados.
- **`tests/` (Macro Camada de Testes Unificada):** Unificação de todas as 14 suítes de teste PHP sob o runner `tests/executar_todos.php` e suíte de auditoria determinística Python `teste_camadas_raiz_governanca.py`.
- **`backups_seguranca/`:** Pasta ignorada no Git contendo arquivos `.zip` datados gerados automaticamente antes de qualquer refatoração.

### Regras de Governança Determinística:
1. **Teto Estrito de LOC:** Máximo absoluto de 300 linhas por arquivo; meta ideal até 200 linhas.
2. **Zero Falha Silenciosa:** Todo erro ou evento crítico registrado em `historico_sistema.log`.
3. **Segurança de Credenciais:** `.env` obrigatório (ignorado pelo Git) com `.env.example` sincronizado.
4. **Contrato Canônico:** `ARCHITECTURE.md` na raiz do projeto com diagrama e regras inegociáveis.

## Alternativas Consideradas

### Abordagem 1 — Camadas Apenas Lógicas (Namespaces dentro de `nucleo_framework/`)
- *Prós:* Mantém a estrutura física de arquivos inalterada.
- *Contras:* Não atende à exigência de separação macro/micro física e visualmente auditável no primeiro nível do projeto.
- *Decisão:* Rejeitada.

### Abordagem 2 — Camadas Aninhadas dentro de `app/` ou `src/`
- *Prós:* Padrão comum em frameworks como Symfony/Laravel.
- *Contras:* Cria um nível extra de profundidade desnecessário para o micro-kernel leve em ambientes compartilhados cPanel / LiteSpeed.
- *Decisão:* Rejeitada.

### Abordagem 3 — Camadas Físicas Literais na Raiz (`dados/`, `regras/`, `frontend/`, `backend/`, `tests/`)
- *Prós:* Total clareza de fronteiras, conformidade determinística estrita com o prompt de governança do Antigravity, compatível com o autoloader PSR-4 nativo e inspeção instantânea por linha de comando.
- *Decisão:* **Aprovada e implementada**.

## Consequências
- 100% dos arquivos do projeto auditados respeitam o teto de 200-300 linhas.
- Suíte de testes unificada em `tests/`, eliminando a pasta `testes/` e reduzindo ruído no repositório.
- CI/CD (`.github/workflows/ci-cd.yml` e `release.yml`) parametrizados para apontar para `tests/executar_todos.php`.
- Auditoria automatizada contínua via `python auditor_projeto.py` e `tests/teste_camadas_raiz_governanca.py`.
