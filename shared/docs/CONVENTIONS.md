# Convenções de Código - Hub de Projetos IA

Este documento define os padrões de nomenclatura, formatação e fluxos para os projetos deste hub.

## 1. Nomenclatura por Linguagem

### TypeScript / JavaScript (Vue.js, Node.js)
- **Pastas e Arquivos:** `kebab-case` (ex: `my-component.vue`, `user-service.ts`)
- **Variáveis e Funções:** `camelCase` (ex: `const userId = 1;`, `function getUser()`)
- **Classes e Interfaces:** `PascalCase` (ex: `class UserService`, `interface UserData`)

### Python (FastAPI)
- **Pastas e Arquivos:** `snake_case` (ex: `user_routes.py`)
- **Variáveis e Funções:** `snake_case` (ex: `user_id = 1`, `def get_user()`)
- **Classes:** `PascalCase` (ex: `class UserService`)

### Go
- **Arquivos:** `snake_case` (ex: `user_handler.go`)
- **Variáveis e Funções:** `camelCase` (ex: `userId := 1`, `func getUser()`)
- **Funções Exportadas:** `PascalCase` (ex: `func GetUser()`)
- **Structs e Interfaces:** `PascalCase` (ex: `type UserService struct`)

### Dart / Flutter
- **Pastas e Arquivos:** `snake_case` (ex: `home_screen.dart`)
- **Classes:** `PascalCase` (ex: `class HomeScreen`)
- **Variáveis e Funções:** `camelCase` (ex: `int userId = 1;`)

## 2. Padrão de Commits (Conventional Commits)

Os commits do Git devem seguir a estrutura:
`tipo(escopo): descrição curta`

**Tipos permitidos:**
- `feat`: Nova funcionalidade
- `fix`: Correção de bug
- `docs`: Alteração em documentação
- `style`: Formatação, pontos e vírgulas, etc (sem alteração de lógica)
- `refactor`: Refatoração de código de produção
- `test`: Adicionar ou corrigir testes
- `chore`: Tarefas de build, ferramentas, dependências

**Exemplo:**
`feat(fastapi): adiciona rota de integração com gemini`

## 3. Padrão de Branches
- Desenvolvimento de novas features: `feature/nome-da-feature`
- Correção de bugs: `bugfix/nome-do-bug`
- Hotfixes: `hotfix/descricao`
