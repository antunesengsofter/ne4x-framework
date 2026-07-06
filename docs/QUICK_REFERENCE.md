# Guia Rápido de Referência
# Para Desenvolvedores Junior

Este guia contém os comandos e informações mais importantes para começar rápido.

## 🚀 Começando Rápido

### 1. Clonar o Projeto
```bash
git clone https://github.com/antunes/projetos-ia.git
cd projetos-ia
```

### 2. Configurar Ambiente
```bash
# Instalar plugins do Claude Code
claude plugin install skill-creator@claude-plugins-official
claude plugin install superpowers@claude-plugins-official

# Copiar arquivo de ambiente
cp .env.example .env
```

### 3. Criar Primeiro Projeto
```bash
# Template Python (recomendado para iniciantes)
ay-claude template create python-fastapi meu-projeto

# Template Vue.js (para frontend)
ay-claude template create vue-web minha-app-web

# Template Flutter (para mobile)
ay-claude template create flutter-mobile meu-app-mobile
```

## 📋 Templates Disponíveis

| Template | Comando | Tecnologias | Ideal para |
|----------|---------|-------------|------------|
| Python FastAPI | `python-fastapi` | Python, FastAPI, AI | APIs com IA |
| Go gRPC | `go-grpc` | Go, gRPC, Docker | Serviços rápidos |
| Vue.js | `vue-web` | Vue 3, TypeScript | Websites |
| Flutter | `flutter-mobile` | Flutter, Dart | Apps mobile |
| CLI Tool | `cli-tool` | Node.js, React Ink | Ferramentas CLI |

## 🔧 Comandos Essenciais

### Git
```bash
# Verificar status
git status

# Adicionar arquivos
git add .

# Commitar mudanças
git commit -m "feat: descrição da alteração"

# Enviar para GitHub
git push origin main
```

### Claude Code
```bash
# Listar plugins
claude plugin list

# Autenticar
claude login

# Status
claude whoami
```

### AY CLI
```bash
# Listar templates
ay-claude template list

# Instalar template
ay-claude template create <template> <nome>

# Listar pacotes instalados
ay-claude list

# Buscar pacotes
ay-claude search "react"
```

### Skills e Agents
```bash
# Listar skills instaladas
./scripts/manage-skills.sh list

# Carregar bundle
./scripts/manage-skills.sh bundle full-stack

# Usar skill diretamente
@api-design-principles

# Usar agente
@agent-orchestrator
```

## 🚀 Rodar Projetos

### Python FastAPI
```bash
cd meu-projeto
pip install -r requirements.txt
python -m uvicorn src.main:app --reload
# Acessar: http://localhost:8000
```

### Vue.js
```bash
cd minha-app-web
npm install
npm run dev
# Acessar: http://localhost:5173
```

### Flutter
```bash
cd meu-app-mobile
flutter pub get
flutter run
# Emulador ou dispositivo físico
```

### Go
```bash
cd meu-servico-go
go mod tidy
go run cmd/server/main.go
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