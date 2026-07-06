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

### 2. Criar Template
```bash
# Estrutura básica
mkdir -p projects/meu-projeto-ia/src
mkdir -p projects/meu-projeto-ia/tests
mkdir -p projects/meu-projeto-ia/docs
```

### 3. Configurar Claude Code
```bash
# Criar arquivo .claude/settings.json
cat > .claude/settings.json << EOF
{
  "model": "claude-sonnet-5",
  "hooks": {
    "before_save": "npm run lint",
    "after_commit": "npm run test"
  }
}
EOF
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