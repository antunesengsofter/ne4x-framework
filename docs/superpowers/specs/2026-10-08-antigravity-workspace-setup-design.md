# Design Spec: Configuração e Governança do Antigravity no ne4x-framework

**Data:** 2026-10-08  
**Status:** Aprovado em Brainstorming  
**Autor:** Antigravity & Antunes  

---

## 1. Contexto e Objetivos

O projeto `ne4x-framework` está iniciando sua estrutura no ambiente de desenvolvimento local (Herd). O objetivo desta especificação é estruturar toda a camada de governança, regras, agentes e habilidades (skills) de acordo com as melhores práticas oficiais do Google Antigravity, configurando especificamente os diretórios solicitados:
- `.gemini/`
- `.gemini/agents/`
- `.gemini/rules/`
- `.gemini/skills/`
- `.gemini/workspace/`

Adicionalmente, para assegurar 100% de compatibilidade com o motor nativo de descoberta do Antigravity IDE (que pesquisa `.agents/` e arquivos `AGENTS.md` a partir da raiz do repositório), será criada a ponte canônica através do `AGENTS.md` na raiz e do registro `.agents/skills.json`.

---

## 2. Arquitetura de Diretórios e Arquivos

```
ne4x-framework/
├── AGENTS.md                                   # Ponto de entrada raiz com links para .gemini/AGENTS.md
├── .agents/
│   └── skills.json                             # Registro oficial Antigravity apontando para .gemini/skills
├── .gemini/
│   ├── .gitignore                              # Proteção de caches locais e temporários
│   ├── AGENTS.md                               # Documento mestre de governança, orquestração e índice de agentes
│   ├── agents/                                 # Catálogo com os 18 agentes especializados
│   ├── rules/
│   │   ├── coding_standards.md                 # Padrões técnicos (PSR-12/PER-CS 2.0, Tipagem Estrita, Clean Code)
│   │   └── antigravity_best_practices.md       # Diretrizes operacionais para IAs (Progressive disclosure, verificação)
│   ├── skills/                                 # Catálogo com as 110+ skills modularizadas
│   │   ├── arquiteto-nucleo-php/SKILL.md       # Convertido a partir de arquivo solto
│   │   ├── integrador-cms-webhooks/SKILL.md    # Convertido a partir de arquivo solto
│   │   ├── motor-templates-view/SKILL.md       # Convertido a partir de arquivo solto
│   │   ├── repositorio-banco-pdo/SKILL.md      # Convertido a partir de arquivo solto
│   │   └── ...                                 # (Demais skills já padronizadas)
│   └── workspace/
│       └── project_context.md                  # SSOT viva com contexto, decisões e roadmap do ne4x-framework
```

---

## 3. Especificação Detalhada dos Componentes

### 3.1 Raiz e Pontes de Compatibilidade

1. **`AGENTS.md` (Raiz)**
   - Introdução ao workspace `ne4x-framework`.
   - Instrução mandatória para o motor do Antigravity carregar e seguir `.gemini/AGENTS.md`.
   - Mapeamento das regras ativas em `.gemini/rules/`.

2. **`.agents/skills.json`**
   - Configuração JSON compatível com o schema oficial do Antigravity Customization System:
     ```json
     {
       "entries": [
         {
           "path": ".gemini/skills"
         }
       ]
     }
     ```
   - Habilita a indexação de todas as 110+ skills locais sem duplicação de arquivos no disco.

### 3.2 Governança Central (`.gemini/AGENTS.md`)

- **Missão:** Orquestrador principal do projeto `ne4x-framework`.
- **Hierarquia de Comandos:** Instruções para ativação dos 18 agentes especializados existentes em `.gemini/agents/` (ex: `/arquitetar` via `agente-arquiteto-de-software`, `/deploy` via `agente-de-ia-mestre-devops-de-elite`, etc.).
- **Protocolo de Interação:** Idioma padrão PT-BR, precisão técnica nos nomes de código em inglês, links markdown no padrão `file:///`.

### 3.3 Regras de Engenharia (`.gemini/rules/`)

1. **`coding_standards.md`**
   - Padrão PHP 8.3+ moderno: `declare(strict_types=1);`, PSR-12 / PER-CS 2.0.
   - Paradigmas: Clean Architecture, Injeção de Dependências (PSR-11), Repositories com Prepared Statements PDO (sem injeção SQL direta).
   - Tratamento de falhas: Sem `die()`/`exit()`; uso de exceções semânticas e logging contextual (PSR-3).
   - Git: Conventional Commits (`feat:`, `fix:`, `refactor:`, `docs:`, `test:`).

2. **`antigravity_best_practices.md`**
   - Progressive Disclosure: Leitura cirúrgica de skills e documentos apenas quando necessários.
   - Evidência antes de asserções: Testar e inspecionar código antes de validar conclusão.
   - Segurança e integridade: Proibição de bibliotecas fictícias (alucinação) e verificação via docs oficiais.

### 3.4 Contexto Vivo (`.gemini/workspace/project_context.md`)

- Documento de referência rápida contendo:
  - Nome, propósito e visão do framework.
  - Stack tecnológico base e integração com ambiente Herd.
  - Mapeamento das fontes de inspiração e código na pasta `origem/`.
  - Histórico de decisões arquiteturais (ADRs leves).

### 3.5 Padronização de Skills (`.gemini/skills/`)

- Conversão de arquivos soltos em pastas canônicas com `SKILL.md`:
  - `arquiteto-nucleo-php.md` -> `arquiteto-nucleo-php/SKILL.md`
  - `integrador-cms-webhooks.md` -> `integrador-cms-webhooks/SKILL.md`
  - `motor-templates-view.md` -> `motor-templates-view/SKILL.md`
  - `repositorio-banco-pdo.md` -> `repositorio-banco-pdo/SKILL.md`
- Cada arquivo conterá o frontmatter YAML padrão (`name`, `description`).

---

## 4. Plano de Validação e Testes

1. **Validação Estrutural:** Confirmar que todos os caminhos foram criados e populados com sucesso.
2. **Validação do JSON:** Verificar que `.agents/skills.json` é um JSON bem formado.
3. **Validação de Skills:** Confirmar que não restam arquivos `.md` soltos na raiz de `.gemini/skills/` e que todos os diretórios possuem `SKILL.md`.
4. **Validação de Links:** Garantir que todos os links relativos e referências markdown utilizem caminhos válidos.

---

## 5. Próximos Passos Imediatos
- Obter validação do usuário sobre o design spec escrito.
- Invocar a skill `writing-plans` para gerar o plano de implementação passo a passo.
