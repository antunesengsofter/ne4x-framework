# Setup do Ambiente de IA

Este guia ajuda a configurar um ambiente completo para projetos de IA usando Claude Code, Gemini e outras ferramentas.

## 🎯 Requisitos

### Sistema
- Windows 10/11
- Git instalado
- Node.js (LTS)
- Python 3.9+
- Go (opcional)

### Ferramentas
- Claude Code
- Open Code
- Editor de código (VSCode recomendado)
- Navegador moderno

## 🔧 Instalação

### 1. Claude Code
```bash
# Via winget (Windows)
winget install Claude.ClaudeCode

# Ou baixe o instalador oficial
# https://claude.com/claude-code
```

### 2. Plugins Claude Code
```bash
# Plugins já instalados
claude plugin install skill-creator@claude-plugins-official
claude plugin install superpowers@claude-plugins-official
claude plugin install claudemem
claude plugin install frontend-design@claude-plugins-official
```

### 3. Open Code
```bash
# Via winget
winget install OpenCode.OpenCode

# Ou download oficial
# https://opencode.com
```

### 4. Ferramentas de Desenvolvimento
```bash
# Node.js
winget install OpenJS.NodeJS.LTS

# Python
winget install Python.Python.3.11

# Git
winget install Git.Git
```

## ⚙️ Configurações

### VSCode
```json
{
  "extensions": [
    "anthropic.claude",
    "github.copilot",
    "ms-python.python",
    "vue.volar"
  ]
}
```

### Git
```bash
git config --global user.name "Seu Nome"
git config --global user.email "seu@email.com"
git config --global init.defaultBranch main
```

## 🚀 Primeiro Projeto

### 1. Inicializar Repositório
```bash
cd projetos-ia
git init
git add .
git commit -m "feat: initial setup"
```

### 2. Criar Novo Projeto a partir de um Template
Você pode usar a CLI nativa do Hub para criar novos projetos com estrutura de código completa e funcional:
```bash
# Listar templates de stacks disponíveis
projetos-ia list

# Criar projeto usando o esqueleto Python FastAPI
projetos-ia create python-fastapi meu-projeto-ia

# Ou usar a CLI via Node diretamente na pasta raiz
node index.js create vue-web minha-app-web
```

### 3. Configurar Claude Code no Projeto Gerado
```bash
# Na pasta do projeto criado, verifique as configurações em .claude/settings.json
{
  "model": "claude-sonnet-5",
  "hooks": {
    "before_save": "npm run lint",
    "after_commit": "npm run test"
  }
}
```

## 📋 Checklist de Setup

### [ ] Instalar Claude Code
### [ ] Instalar plugins
### [ ] Configurar Git
### [ ] Instalar Node.js
### [ ] Instalar Python
### [ ] Configurar editor
### [ ] Criar primeiro projeto
### [ ] Testar integração

## 🔍 Verificação

### Teste de Conexão
```bash
# Testar Claude Code
claude --version

# Testar plugins
claude plugin list

# Testar Git
git status
```

### Teste de Projeto
```bash
# Criar projeto teste
mkdir test-project
cd test-project
npm init -y
echo "console.log('Hello IA!');" > index.js
node index.js
```

## 📚 Recursos Úteis

### Documentação
- [Claude Code Docs](https://docs.claude.com)
- [Open Code Docs](https://docs.opencode.com)
- [Gemini API](https://ai.google.dev)

### Exemplos
- [Projetos IA](./CLAUDE.md)
- [Boas Práticas](./best-practices.md)

### Comunidade
- [Claude Discord](https://discord.gg/claude)
- [Open Code Forum](https://forum.opencode.com)
- [Gemini Community](https://ai.google.dev/community)

## 🚨 Problemas Comuns

### Soluções
1. **Claude Code não inicia**: Verificar PATH e reiniciar terminal
2. **Plugins não funcionam**: Reinstalar com `claude plugin install`
3. **Git não reconhece**: Verificar instalação e configurar usuário
4. **Node.js não encontrado**: Reiniciar VSCode/terminal

---

*"Preparar o ambiente é metade do sucesso"*