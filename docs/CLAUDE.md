# Documentação do Claude Code

Este arquivo documenta as configurações e práticas recomendadas para o uso do Claude Code neste projeto.

## 🚀 Plugins Instalados

### Ativos
- **skill-creator** - Criação de habilidades personalizadas
- **superpowers** - Recursos extras para Claude Code
- **claudemem** - Gestão de memória aprimorada
- **claude-mem** - Funcionalidades adicionais de memória
- **frontend-design** - Design de interfaces

### Configurações
Todos os plugins estão instalados no nível de usuário e estão disponíveis em todos os projetos.

## 📁 Estrutura de Projetos

### Padrão de Nomenclatura
```
projects/
├── projeto-ia-[nome]/
│   ├── src/
│   ├── tests/
│   ├── docs/
│   └── .claude/
```

### Best Practices
1. Sempre usar `.claude/` para configurações específicas do projeto
2. Documentar decisões de arquitetura em `docs/`
3. Usar templates para projetos semelhantes

## 🤖 Modelos Disponíveis

### Por Projeto
- **Claude Opus 4.8** - Para projetos complexos e arquitetura
- **Claude Sonnet 5** - Para desenvolvimento diário
- **Claude Haiku 4.5** - Para tarefas rápidas e simples

### Quando Usar Quê
- **Opus 4.8**: Design de sistema, arquitetura complexa, revisões profundas
- **Sonnet 5**: Desenvolvimento de features, debugging, refatoração
- **Haiku 4.5**: Tarefas simples, correções rápidas, código curto

## 🔄 Fluxo de Trabalho

### 1. Planejamento
```bash
# Para novas features complexas
/plan
```

### 2. Desenvolvimento
```bash
# Para tarefas diárias
/loop 30m /verificar-progresso
```

### 3. Revisão
```bash
# Antes de commitar
/code-review --fix
```

## 🛠️ Habilidades Personalizadas

### Criando Novas Habilidades
```bash
# Usar o skill-creator
/skill-creator
```

### Exemplos
- `init` - Inicializar novo projeto CLAUDE.md
- `run` - Executar aplicação
- `deep-research` - Pesquisas aprofundadas
- `dataviz` - Visualização de dados

## 📝 Memória do Projeto

### Armazenamento
- Use `[[nome-da-memoria]]` para links entre memórias
- Atualize regularmente o progresso dos projetos
- Documente decisões técnicas importantes

### Estrutura de Memórias
- `user` - Informações sobre o desenvolvedor
- `project` - Estado atual dos projetos
- `feedback` - Lições aprendidas
- `reference` - Recursos externos

## 🔧 Configurações do Projeto

### .claude/settings.json
```json
{
  "model": "claude-sonnet-5",
  "hooks": {
    "before_save": "npm run lint",
    "after_commit": "npm run test"
  }
}
```

## 📚 Boas Práticas

### 1. Comunicação
- Seja claro e específico nas solicitações
- Forneça contexto quando necessário
- Use exemplos concretos

### 2. Código
- Mantenha consistência com o código existente
- Documente decisões complexas
- Teste sempre que possível

### 3. Documentação
- Atualize README.md com mudanças significativas
- Documente APIs e interfaces
- Mantenha CLAUDE.md atualizado

## 🚨 Problemas Comuns

### Solução de Problemas
1. **Plugins não reconhecidos**: Verificar instalação com `claude plugin list`
2. **Memória lenta**: Limpar cache do `.claude/memory/`
3. **Configurações perdidas**: Verificar `.claude/settings.json`

## 📈 Métricas

### Produtividade
- Acompanhar tempo gasto por tipo de tarefa
- Documentar eficiência dos modelos
- Registrar feedback das colaborações

---

*"Melhorar continuamente a colaboração entre humanos e IA"*