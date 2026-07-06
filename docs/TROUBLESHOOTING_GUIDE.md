# Guia de Troubleshooting
# Solução de Problemas Comuns no Hub de Projetos de IA

Este guia ajuda a resolver problemas comuns que você pode encontrar ao usar o Hub de Projetos de IA.

## 🚨 Problemas Gerais

### 1. Claude Code não inicia

**Sintoma**: O comando `claude` não funciona

**Solução**:
```bash
# Verificar se o Claude Code está instalado
claude --version

# Se não estiver instalado
winget install Claude.ClaudeCode

# Ou baixe do site oficial
# https://claude.com/claude-code

# Verificar se o Claude Code está no PATH
which claude  # Linux/macOS
where claude  # Windows
```

### 2. Plugins não funcionam

**Sintoma**: Comandos de plugins não são reconhecidos

**Solução**:
```bash
# Listar plugins instalados
claude plugin list

# Reinstalar plugins
claude plugin install skill-creator@claude-plugins-official
claude plugin install superpowers@claude-plugins-official
claude plugin install claudemem

# Verificar se há erros de configuração
claude plugin troubleshoot
```

### 3. Templates não são encontrados

**Sintoma**: `ay-claude template create` dá erro

**Solução**:
```bash
# Verificar configuração do AY CLI
claude whoami

# Reautenticar se necessário
claude login

# Verificar se os templates estão no caminho correto
ls -la .claude/skills

# Reinstalar templates manualmente
cp -r templates/* .claude/skills/
```

## 🐍 Problemas Python (FastAPI)

### 1. Módulos não encontrados

**Sintoma**: `ModuleNotFoundError: No module named 'fastapi'`

**Solução**:
```bash
# Verificar Python instalado
python --version

# Verificar pip
pip --version

# Criar ambiente virtual (recomendado)
python -m venv venv

# Ativar ambiente virtual
# Windows:
venv\Scripts\activate
# Linux/macOS:
source venv/bin/activate

# Instalar dependências
pip install -r requirements.txt

# Verificar instalação
pip list | grep fastapi
```

### 2. Erro de conexão com banco de dados

**Sintoma**: `sqlalchemy.exc.OperationalError`

**Solução**:
```bash
# Verificar se o PostgreSQL está rodando
# Windows:
net start postgresql
# Linux/macOS:
sudo systemctl start postgresql

# Ou usar SQLite para desenvolvimento
# No .env:
DATABASE_URL=sqlite:///./data/database.db

# Criar pasta data
mkdir -p data

# Rodar migrations
alembic upgrade head
```

### 3. Porta já em uso

**Sintoma**: `OSError: [Errno 98] Address already in use`

**Solução**:
```bash
# Verificar qual processo usa a porta 8000
# Windows:
netstat -ano | findstr :8000
# Linux/macOS:
lsof -i :8000

# Matar o processo
# Windows:
taskkill /PID <PID> /F
# Linux/macOS:
kill -9 <PID>

# Ou usar outra porta
python -m uvicorn src.main:app --port 8001
```

## 🚀 Problemas Go (gRPC)

### 1. Módulos não encontrados

**Sintoma**: `go: finding module for path ...`

**Solução**:
```bash
# Verificar Go instalado
go version

# Atualar módulos
go mod tidy

# Baixar dependências
go mod download

# Verificar estrutura do projeto
go mod verify
```

### 2. Erro de build

**Sintoma**: `build failed`

**Solução**:
```bash
# Verificar sintaxe do Go
go fmt ./...

# Rodar lint
golangci-lint run

# Build manual
go build -o bin/server cmd/server/main.go

# Verificar erros de import
go vet ./...
```

### 3. Problema com Docker

**Sintoma**: `docker: command not found`

**Solução**:
```bash
# Verificar Docker instalado
docker --version

# Instalar Docker Desktop
# Baixe de: https://www.docker.com/products/docker-desktop

# Verificar serviço do Docker
docker ps

# Dar permissões (Linux)
sudo usermod -aG docker $USER
```

## 🌐 Problemas Vue.js

### 1. npm/yarn não encontrado

**Sintoma**: `'npm' is not recognized`

**Solução**:
```bash
# Verificar Node.js
node --version
npm --version

# Reinstalar Node.js
# Baixe de: https://nodejs.org/

# Limpar cache do npm
npm cache clean --force

# Verificar instalação
npm list -g
```

### 2. Erro de依赖

**Sintoma**: `ERROR in dependency resolution`

**Solução**:
```bash
# Deletar node_modules
rm -rf node_modules

# Deletar package-lock.json
rm package-lock.json

# Instalar novamente
npm install

# Ou usar yarn
yarn install
```

### 3. Problema com TypeScript

**Sintoma**: `Cannot find module 'vue'`

**Solução**:
```bash
# Instalar TypeScript globalmente
npm install -g typescript

# Verificar configuração do tsconfig
cat tsconfig.json

# Reinstalar dependências de dev
npm install --save-dev @types/node @types/vue
```

## 📱 Problemas Flutter

### 1. Flutter doctor falha

**Sintoma**: `Flutter doctor` mostra problemas

**Solução**:
```bash
# Rodar flutter doctor
flutter doctor

# Verificar cada item:
# Android toolchain - Baixar Android Studio
# Chrome - Instalar Google Chrome
# Android toolchain - Configurar ANDROID_HOME
# Editor - Instalar VS Code com Flutter extension

# Configurar variáveis de ambiente
# Windows:
set ANDROID_HOME=C:\Users\%USERNAME%\AppData\Local\Android\Sdk
set PATH=%PATH%;%ANDROID_HOME%\tools;%ANDROID_HOME%\platform-tools

# Linux/macOS:
export ANDROID_HOME=$HOME/Android/Sdk
export PATH=$PATH:$ANDROID_HOME/tools:$ANDROID_HOME/platform-tools
```

### 2. Erro de pub get

**Sintoma**: `Failed to load plugin`

**Solução**:
```bash
# Limpar cache do Flutter
flutter clean

# Deletar .flutter-tool
rm -rf .flutter-tool

# Rodar pub get novamente
flutter pub get

# Verificar permissões
# Windows:
flutter doctor --android-licenses
```

### 3. Erro no iOS (macOS)

**Sintoma**: iOS deployment target

**Solução**:
```bash
# Verificar versão do iOS
xcodebuild -version

# Atualizar versão no Podfile
platform :ios, '12.0'

# Rodar pod install
pod install

# Ou usar versão mais antiga
pod install --repo-update
```

## 💻 Problemas CLI/TUI

### 1. React Ink não funciona

**Sintoma**: Components não renderizam

**Solução**:
```bash
# Verificar instalação do Ink
npm list ink

# Reinstalar dependências
npm install

# Rodar com watch mode
npm run dev

# Verificar versão do Node.js
node --version
# Precisa ser Node 18+
```

### 2. Problema com builds

**Sintoma**: `pkg` não encontra módulos

**Solução**:
```bash
 # Instalar pkg globalmente
 npm install -g pkg

 # Build com flags
 pkg -t node18-win-x64 index.js

 # Verificar entrada
 cat bin/cli.js
```

## 🔧 Problemas Git

### 1. Git não reconhece arquivos

**Sintoma**: `git add` não funciona

**Solução**:
```bash
# Verificar status
git status

# Configurar usuário
git config --global user.name "Seu Nome"
git config --global user.email "seu@email.com"

# Inicializar repositório
git init

# Adicionar arquivos
git add .
```

### 2. Conflitos de merge

**Sintoma**: `Merge conflict`

**Solução**:
```bash
# Verificar conflitos
git status

# Editar arquivos conflitados
# Resolver conflitos manualmente
# Marcar como resolvidos
git add <arquivo>

# Completar merge
git commit -m "Resolve merge conflict"
```

## 🛠️ Problemas de Ambiente

### 1. PATH não está correto

**Sintoma**: Comandos não encontrados

**Solução**:
```bash
# Verificar PATH
echo $PATH  # Linux/macOS
echo $PATH  # Windows (PowerShell)

# Adicionar ao PATH manualmente
# Windows:
# 1. Pressione Win + S
# 2. Digite "Environment Variables"
# 3. Editar PATH
# 4. Adicionar: C:\path\to\tools

# Linux/macOS:
# Editar .bashrc ou .zshrc
export PATH="$PATH:/path/to/tools"
```

### 2. Variáveis de ambiente não funcionam

**Sintoma**: `process.env` undefined

**Solução**:
```bash
# Verificar se .env existe
ls -la .env

# Copiar de exemplo
cp .env.example .env

# Editar .env
nano .env  # Linux/macOS
notepad .env  # Windows

# Recarregar shell
source ~/.bashrc  # Linux/macOS
# Fechar e abrir novo terminal (Windows)
```

## 🚨 Erros Comuns

### 1. Erro de porta

```bash
# Solução geral para problemas de porta
# Verificar portas em uso
netstat -ano | findstr :3000  # Windows
lsof -i :3000  # Linux/macOS

# Matar processos
taskkill /PID <PID> /F  # Windows
kill -9 <PID>  # Linux/macOS
```

### 2. Erro de permissão

```bash
# Windows:
# Executar como administrador
# Ou desativar controle de conta de usuário

# Linux/macOS:
sudo chown -R $USER:$USER /caminho/para/projeto
```

### 3. Erro de memória

```bash
# Aumentar limite de memória do Node.js
export NODE_OPTIONS="--max-old-space-size=4096"

# Ou no package.json
"scripts": {
  "start": "node --max-old-space-size=4096 index.js"
}
```

## 📞 Precisando de Mais Ajuda?

### 1. Logs de Erro
Sempre verifique os logs completos:
```bash
# Logs do servidor
tail -f logs/server.log

# Logs do navegador
# Abrir DevTools (F12) na aba Console

# Logs do Git
git log --oneline
```

### 2. Verificar Documentação
- Leia o manual do desenvolvedor junior
- Consulte o guia técnico detalhado
- Verifique a documentação específica da stack

### 3. Comunidade
- Pergunte para a equipe
- Documente suas soluções
- Compartilhe problemas e soluções

## 🎯 Checklist de Verificação

- [ ] Claude Code instalado e configurado
- [ ] Plugins instalados corretamente
- [ ] Variáveis de ambiente configuradas
- [ ] Dependências instaladas
- [ ] Serviços rodando (PostgreSQL, Redis)
- [ ] Portas disponíveis
- [ ] Permissões corretas
- [ ] Git configurado

---

*"Problemas são oportunidades disfarçadas!"*