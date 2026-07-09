# Quick Reference Guide 🚀

Guia rápido de comandos e referências essenciais para o Projetos IA Hub.

## 🚀 Começando Rápido

### 1. Clonar o Projeto
```bash
git clone https://github.com/antunes/projetos-ia.git
cd projetos-ia
```

### 2. Configurar Ambiente
```bash
# Copiar arquivo de ambiente
cp .env.example .env

# Instalar dependências da CLI do hub
npm install

# Linkar globalmente para poder usar 'projetos-ia' de qualquer lugar (opcional)
npm link
```

### 3. Criar Primeiro Projeto
```bash
# Usando a CLI nativa do Hub
projetos-ia create python-fastapi meu-projeto

# Ou usando script de inicialização do Windows (PowerShell)
.\scripts\init-project.ps1 -Template go-grpc -ProjectName meu-servico-go

# Ou usando o script Linux/macOS (Bash)
./scripts/init-project.sh vue-web minha-app-web
```

## 📋 CLI do Hub (`projetos-ia`)

| Comando | Atalho | O que faz? |
|---------|--------|------------|
| `projetos-ia list` | `ls` | Lista todos os templates de stack e os bundles definidos |
| `projetos-ia create <temp> <nome>` | `new` | Cria um novo projeto copiando o esqueleto e gerando o `.env` |
| `projetos-ia status` | `st` | Exibe estatísticas do hub e lista os projetos ativos e suas stacks |
| `projetos-ia info <temp>` | - | Mostra a documentação detalhada (README) de um template |
| `projetos-ia help` | `-h`, `--help` | Exibe a tela de ajuda com instruções |

## 🚀 Rodar Projetos

### Python FastAPI
```bash
cd projects/meu-projeto
pip install -r requirements.txt
python main.py
# Acessar: http://localhost:8000 (Docs em http://localhost:8000/docs)
```

### Vue.js
```bash
cd projects/minha-app-web
npm install
npm run dev
# Acessar: http://localhost:3000
```

### Flutter
```bash
cd projects/meu-app-mobile
flutter pub get
flutter run
# Emulador ou dispositivo físico
```

### Go (gRPC)
```bash
cd projects/meu-servico-go
go mod tidy
go run main.go
# Porta padrão gRPC: 50051
```

### CLI Tool (TypeScript)
```bash
cd projects/minha-cli
npm install
npm run build
npm start
```

## 🛠️ Skills Úteis

### Para Desenvolvimento
```bash
@api-design-principles      # Design de APIs
@unit-testing-test-generate # Gerar testes
@frontend-design           # Design UI/UX
```

### Para IA
```bash
@ai-agent-development      # Desenvolver agentes
@ai-engineering-toolkit     # Melhor prompts de IA
```

### Para DevOps
```bash
@devops-deploy             # Automatizar deploy
@git-advanced-workflows    # Workflows Git
```

## 🎨 Boas Práticas

### Código
- Use nomes descritivos
- Comente o código
- Siga o padrão do projeto
- Faça testes

### Git
- Commits pequenos e específicos
- Mensagens claras
- Branches feature
- Code review

### Documentação
- Leia os README.md
- Documente mudanças
- Compartilhe aprendizados

## 🆘 Quando algo der errado

### 1. Verificar logs
```bash
# Servidor Python
tail -f logs/server.log

# Terminal
npm run dev  # Ver erros em tempo real
```

### 2. Reinstalar dependências
```bash
# Python
pip install -r requirements.txt

# Node.js
rm -rf node_modules
npm install

# Go
go mod tidy
```

### 3. Verificar portas
```bash
# Verificar portas em uso
netstat -ano | findstr :8000  # Windows
lsof -i :8000  # Linux/macOS
```

## 📚 Recursos Rápidos

### Documentação
- `docs/MANUAL_DESENVOLVEDOR_JUNIOR.md` - Manual completo
- `docs/GUIA_TECNICO_DETALHADO.md` - Detalhes técnicos
- `docs/TROUBLESHOOTING_GUIDE.md` - Soluções de problemas

### Arquivos Importantes
- `.env.example` - Template de ambiente
- `STACK.md` - Arquitetura do hub
- `PROJECT_SUMMARY.md` - Resumo do projeto

### Configurações
- `.claude/settings.json` - Configuração do Claude Code
- `.claude/skills-config.json` - Configuração de skills

## 🎯 Próximos Passos

1. **Escolha uma stack** e domine
2. **Contribua** com um projeto existente
3. **Crie seu próprio** template
4. **Compartilhe** seu conhecimento

---

*"A prática leva à perfeição!"*