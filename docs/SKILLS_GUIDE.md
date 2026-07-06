# Guia de Skills e Agents do Projetos IA Hub

Este guia documenta todas as skills e agents instalados no seu hub, organizados por stack tecnológica.

## 🎯 Skills por Categoria

### 1. **AI & Machine Learning**
| Skill | Descrição | Stack | Quando Usar |
|-------|-----------|-------|-------------|
| **ai-agent-development** | Workflow para desenvolvimento de agentes IA | Python, Go | Ao construir sistemas multi-agente |
| **ai-engineering-toolkit** | Ferramentas de engenharia de IA | Python, Go | Para avaliação e otimização de prompts |
| **api-design-principles** | Princípios de design de APIs | Python, Go, Vue | Ao projetar novas APIs |
| **unit-testing-test-generate** | Geração de testes unitários | Todas stacks | Para testar código existente |

### 2. **Frontend Development**
| Skill | Descrição | Stack | Quando Usar |
|-------|-----------|-------|-------------|
| **landing-page-generator** | Gerador de landing pages | Vue, CLI | Para criar páginas de marketing |
| **flutter-expert** | Desenvolvimento Flutter avançado | Flutter | Apps mobile nativos |
| **app-builder** | Construtor de aplicativos | Flutter, Vue | Prototipagem rápida |
| **ui-ux-pro-max** | Design de UI/UX profissional | Vue, Flutter | Design de interfaces |
| **frontend-design** | Design frontend | Vue, CLI | Design de sistemas |

### 3. **Backend Development**
| Skill | Descrição | Stack | Quando Usar |
|-------|-----------|-------|-------------|
| **backend-architect** | Arquitetura backend | Python, Go | Planejar arquitetura de serviços |
| **devops-deploy** | Deploy com DevOps | Python, Go | Automatizar deployments |
| **database_agent** | Agente de banco de dados | Python | Gerenciar dados |

### 4. **DevOps & Infraestrutura**
| Skill | Descrição | Stack | Quando Usar |
|-------|-----------|-------|-------------|
| **devops-deploy** | Automatização de deploy | Todas stacks | CI/CD pipelines |
| **git-advanced-workflows** | Workflows Git avançados | Todas stacks | Colaboração em equipe |
| **github-actions-templates** | Templates GitHub Actions | Todas stacks | Automação |

## 🤌 Agents

### 1. **Agent Orchestrator**
- **Descrição**: Orquestra múltiplos agentes em sistemas complexos
- **Uso**: Sistemas multi-agente, coordenação de tarefas
- **Stack**: Todas as stacks

### 2. **Agent Manager**
- **Descrição**: Gerencia recursos e atribuições de agentes
- **Uso**: Balanceamento de carga, monitoramento
- **Stack**: Todas as stacks

### 3. **Agent Browser**
- **Descrição**: Agente para navegação web e automação
- **Uso**: Web scraping, automação de browsers
- **Stack**: Python, CLI

## 🚀 Bundles Pré-configurados

### Full Stack Development
```bash
./scripts/manage-skills.sh bundle full-stack
```
- Skills: ai-agent-development, api-design-principles, testing, backend-architect, frontend-design
- Ideal: Projetos completos com backend, frontend e IA

### Mobile Development
```bash
./scripts/manage-skills.sh bundle mobile-development
```
- Skills: flutter-expert, app-builder, testing, ui-ux
- Ideal: Aplicativos mobile nativos

### Backend Development
```bash
./scripts/manage-skills.sh bundle backend-development
```
- Skills: ai-toolkit, api-design, testing, backend-architect, devops
- Ideal: APIs e serviços backend

## 📚 Como Usar as Skills

### 1. Via CLI
```bash
# Listar todas as skills
./scripts/manage-skills.sh list

# Instalar skill específica
./scripts/manage-skills.sh install <skill-name>

# Carregar bundle
./scripts/manage-skills.sh bundle <bundle-name>
```

### 2. Via Claude Code
```bash
# Usar skill diretamente
@ai-agent-development

# Combinações
@backend-architect + @api-design-principles
```

### 3. Configuração por Projeto
```json
// .claude/settings.json
{
  "skills": ["ai-agent-development", "api-design-principles"],
  "agents": ["orchestrator"],
  "bundles": ["full-stack"]
}
```

## 🔄 Integração com Templates

### Python FastAPI
```bash
# Skills recomendadas
@ai-engineering-toolkit    # Para IA
@api-design-principles      # Para APIs
@unit-testing-test-generate # Para testes
```

### Go gRPC
```bash
# Skills recomendadas
@backend-architect        # Para arquitetura
@devops-deploy            # Para deploy
@unit-testing-test-generate # Para testes
```

### Vue.js
```bash
# Skills recomendadas
@landing-page-generator   # Para páginas
@frontend-design          # Para UI
@ui-ux-pro-max           # Para UX
```

### Flutter
```bash
# Skills recomendadas
@flutter-expert          # Para desenvolvimento
@app-builder             # Para prototipagem
@ui-ux-pro-max           # Para design
```

## 💡 Melhores Práticas

1. **Combine Skills**: Use múltiplas skills para tarefas complexas
2. **Use Bundles**: Comece com bundles e ajuste conforme necessário
3. **Documente**: Mantenha registro de quais skills são usadas
4. **Atualize**: Verifique por atualizações regularmente
5. **Compartilhe**: Compartilhe configurações com a equipe

---

*"As skills são seus superpoderes - use sabiamente!"*