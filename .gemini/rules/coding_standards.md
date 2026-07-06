# Coding Standards & Workspace Rules

Este documento estabelece as regras rígidas de programação que os Agentes de IA do Google AntiGravity e desenvolvedores humanos devem obedecer no escopo deste workspace.

---

## 1. Regras Gerais

1. **Ausência de Emojis:** É terminantemente proibido inserir emojis no código-fonte, nos comentários de código, na documentação do projeto e em commits do Git.
2. **Imutabilidade:** Sempre que manipular dados estruturados ou listas, dê preferência a operações puras que não modifiquem os objetos de entrada.
3. **Muitos Arquivos Pequenos:** Evite arquivos gigantescos. Mantenha os módulos focados (coesão alta, acoplamento baixo). O tamanho típico de arquivos de código deve ser de 200 a 400 linhas. O limite absoluto é de 800 linhas por arquivo.

---

## 2. Regras de Backend (Python, FastAPI, SQLAlchemy)

1. **Tipagem Estrita (Type Hints):**
   - Todas as assinaturas de funções e métodos devem ser totalmente tipadas com Type Hints nativos do Python.
   - Utilize a cláusula `from typing import Optional, List, Dict, Any, Generic, TypeVar` quando necessário.
2. **Validação e Schemas (Pydantic v2):**
   - Use schemas Pydantic tipados e robustos para validação de todas as entradas e saídas de dados nas rotas da API.
   - Schemas de gravação e atualização devem ser herdados de um schema comum para evitar duplicação.
3. **Isolamento de Tenants (SQLAlchemy):**
   - Cada consulta de escrita, atualização ou exclusão que atue sobre dados sensíveis de Tenants deve conter a cláusula explícita `.filter(Model.tenant_id == current_user.tenant_id)`.
   - Não delegue o isolamento a lógicas implícitas sem verificação explícita.
4. **Segurança (JWT e RBAC):**
   - Enforce autenticação de rotas usando a dependência `Depends(get_current_user)`.
   - Rotas de alteração de privilégios de locatários devem ser protegidas por meio do validador de RBAC `Depends(PermissionChecker("permission_name"))`.

---

## 3. Regras de Frontend (TypeScript, React, Ink TUI)

1. **Tipagem TypeScript:**
   - Use estritamente interfaces (`interface`) para props e estruturas de dados compartilhadas. Evite usar `type X = {}`.
   - Desative implicit any (`noImplicitAny = true`).
2. **Gerenciamento de Estado Leve:**
   - Não abuse de contextos globais e reduza a criação de God Hooks. Use a biblioteca `nanostores` para gerenciar estados globais e atômicos de interface de terminal de forma desacoplada.
3. **Retorno de Eventos Assíncronos:**
   - Funções não puras ou assíncronas acionadas por eventos de clique ou botões no React devem explicitar a intenção de retorno vazio: `onClick={() => void handleAction()}`.
