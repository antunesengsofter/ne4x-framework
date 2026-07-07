# Guia de Instalação do Projetos IA Hub 🚀

Este guia explica como instalar e configurar o Projetos IA Hub completo com todas as suas dependências e ferramentas.

## 🎯 Requisitos do Sistema

### Sistema Operacional
- **Windows 10/11** (recomendado)
- **Linux Ubuntu 20.04+** (suportado)
- **macOS 10.15+** (suportado)

### Pré-requisitos
- **Git** instalado e configurado
- **Node.js 18+** (LTS version)
- **Python 3.10+** (recomendado)
- **Go 1.20+** (opcional, para Go projects)

### Contas Necessárias
- **GitHub** - Para repositório e CI/CD
- **Claude** - Para Claude Code integration
- **Gemini** - Para integração com Google AI (opcional)

## 🔧 Instalação Passo a Passo

### 1. Instalar Ferramentas Base

#### Node.js e NPM
```bash
# Windows (via winget)
winget install OpenJS.NodeJS.LTS

# Linux (Ubuntu)
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# macOS (via Homebrew)
brew install node@18
```

#### Python
```bash
# Windows (via winget)
winget install Python.Python.3.11

# Linux (Ubuntu)
sudo apt update
sudo apt install python3.10 python3-pip python3-venv

# macOS (via Homebrew)
brew install python@3.10
```

#### Git
```bash
# Windows (via winget)
winget install Git.Git

# Linux (Ubuntu)
sudo apt install git

# macOS (via Homebrew)
brew install git
```

#### Go (opcional)
```bash
# Windows (via winget)
winget install Go.Go

# Linux (Ubuntu)
wget https://go.dev/dl/go1.20.10.linux-amd64.tar.gz
sudo tar -C /usr/local -xzf go1.20.10.linux-amd64.tar.gz

# macOS (via Homebrew)
brew install go
```

### 2. Configurar Git

```bash
# Configurar usuário
git config --global user.name "Seu Nome"
git config --global user.email "seu@email.com"
git config --global init.defaultBranch main

# Configurar HTTPS (mais seguro)
git config --global http.sslVerify true
```

### 3. Instalar Claude Code

#### Windows
```bash
# Via winget
winget install Claude.ClaudeCode

# Ou baixe o instalador oficial
# https://claude.com/claude-code
```

#### macOS
```bash
# Via Homebrew
brew install --cask claude-code
```

#### Linux
```bash
# Download e instale manualmente
wget https://claude.com/download/claude-code-linux-x64.tar.gz
tar -xzf claude-code-linux-x64.tar.gz
sudo mv claude-code /usr/local/bin/
```

### 4. Configurar Claude Code

```bash
# Autenticar Claude Code
claude login

# Verificar instalação
claude --version

# Listar plugins
claude plugin list
```

### 5. Instalar Plugins Claude Code

```bash
# Plugins essenciais
claude plugin install skill-creator@claude-plugins-official
claude plugin install superpowers@claude-plugins-official
claude plugin install claudemem@claude-plugins-official
claude plugin install frontend-design@claude-plugins-official
```

### 6. Instalar AY CLI

```bash
# Instalar globalmente
npm install -g ay-cli

# Verificar instalação
ay-claude --version

# Autenticar (se necessário)
ay-claude auth login
```

### 7. Instalar Open Code (Opcional)

```bash
# Windows (via winget)
winget install OpenCode.OpenCode

# Ou baixe o instalador oficial
# https://opencode.com
```

## 🚀 Clonar e Configurar o Hub

### 1. Clonar Repositório

```bash
# Clonar o hub
git clone https://github.com/antunesengsofter/projetos-ia.git
cd projetos-ia

# Verificar branch
git checkout main
```

### 2. Configurar Variáveis de Ambiente

```bash
# Copiar arquivo de exemplo
cp .env.example .env

# Editar o arquivo .env
# Use um editor de texto como VSCode
code .env
```

Adicione suas chaves de API:
```env
# Chave da API do Claude
ANTHROPIC_API_KEY=sua_chave_claude_aqui

# Chave da API do Gemini (opcional)
GEMINI_API_KEY=sua_chave_gemini_aqui

# Outras configurações
NODE_ENV=development
PORT=3000
```

### 3. Instalar Dependências do Hub

```bash
# Instalar dependências do hub
npm install

# Instalar skills via AY CLI
./scripts/manage-skills.sh install-all

# Ou instalar manualmente
ay-claude skill install ai-agent-development
ay-claude skill install api-design-principles
ay-claude skill install frontend-design
```

### 4. Verificar Instalação

```bash
# Rodar teste básico
npm test

# Verificar scripts disponíveis
ls scripts/

# Testar AY CLI
ay-claude template list
```

## 🛠️ Configuração por Stack

### Python FastAPI
```bash
# Entrar no diretório do template
cd templates/python-fastapi

# Instalar dependências
pip install -r requirements.txt

# Testar
python -m pytest
```

### Vue.js
```bash
# Entrar no diretório do template
cd templates/vue-web

# Instalar dependências
npm install

# Testar
npm run test
```

### Flutter
```bash
# Verificar instalação do Flutter
flutter doctor

# Entrar no diretório do template
cd templates/flutter-mobile

# Instalar dependências
flutter pub get
```

### Go
```bash
# Verificar instalação do Go
go version

# Entrar no diretório do template
cd templates/go-grpc

# Instalar dependências
go mod tidy
```

## 🔍 Verificação Final

### Checklist de Instalação

- [ ] Node.js 18+ instalado
- [ ] Python 3.10+ instalado
- [ ] Git instalado e configurado
- [ ] Claude Code instalado
- [ ] Plugins Claude Code instalados
- [ ] AY CLI instalado
- [ ] Hub clonado
- [ ] Variáveis de ambiente configuradas
- [ ] Dependências do hub instaladas
- [ ] Skills instaladas
- [ ] Templates funcionando

### Testar Funcionalidades

```bash
# Testar templates disponíveis
ay-claude template list

# Criar projeto teste
ay-claude template create python-fastapi test-project

# Testar skills
@ai-agent-development

# Testar scripts
./scripts/init-project.sh
```

## 🆘 Solução de Problemas Comuns

### Problema: Claude Code não inicia
```bash
# Verificar PATH no Windows
echo $PATH

# Reiniciar terminal
# Ou reiniciar o sistema
```

### Problema: AY CLI não reconhece comandos
```bash
# Verificar instalação
which ay-claude

# Reinstalar
npm uninstall -g ay-cli
npm install -g ay-cli
```

### Problema: Skills não são encontradas
```bash
# Verificar configuração
claude skill list

# Reinstalar skills
./scripts/manage-skills.sh install-all
```

### Problema: Permissões no Windows
```bash
# Executar como administrador
# Ou desativar temporariamente o UAC
```

## 📚 Recursos Adicionais

### Documentação
- [Claude Code Docs](https://docs.claude.com)
- [AY CLI Docs](https://docs.ay-claude.com)
- [Node.js Docs](https://nodejs.org)
- [Python Docs](https://docs.python.org)

### Tutoriais
- [Manual do Desenvolvedor Junior](./MANUAL_DESENVOLVEDOR_JUNIOR.md)
- [Guia Técnico Detalhado](./GUIA_TECNICO_DETALHADO.md)
- [Quick Reference](./QUICK_REFERENCE.md)

### Comunidade
- [Claude Discord](https://discord.gg/claude)
- [AY CLI Community](https://discord.gg/ay-cli)
- [Stack Overflow](https://stackoverflow.com)

## 🎉 Próximos Passos

1. **Escolha um template** para começar
2. **Configure seu ambiente** para stack específica
3. ** Leia a documentação** da stack escolhida
4. ** Crie seu primeiro projeto** com o template
5. **Explore as skills** disponíveis
6. **Junte-se à comunidade**

---

*"Instalação completa, desenvolvimento começa agora! 🚀"*