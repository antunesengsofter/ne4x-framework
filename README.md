# Projetos IA Hub 🚀

Hub profissional e modular para desenvolvimento de projetos de IA com múltiplas stacks tecnológicas integradas e ferramentas avançadas.

## 🚀 Visão Geral

O **Projetos IA Hub** é uma plataforma completa que integra múltiplas stacks tecnológicas, IA, ferramentas de desenvolvimento e automação para criar um ecossistema profissional de desenvolvimento de IA.

## 🏗️ Arquitetura Modular

### Sistema de Templates
- **Python FastAPI + AI** - APIs com IA integrada e machine learning
- **Go gRPC + Docker** - Serviços高性能 com containerização
- **Vue.js 3 + TypeScript** - Frontend reativo e tipado
- **Flutter + Mobile** - Aplicativos nativos cross-platform
- **CLI/TUI Tool** - Ferramentas de linha de comando com interface

### Ferramentas Integradas
- **Claude Code** - Desenvolvimento assistido por IA
- **Gemini AI** - Integrações com Google AI
- **AY CLI** - Gerenciamento de pacotes e templates
- **Open Code** - Ambiente de desenvolvimento unificado
- **Skills & Agents** - Extensões personalizadas

## 📁 Estrutura do Projeto

```
projetos-ia/
├── .claude/                    # Configurações do Claude Code
│   ├── skills/                # Skills instaladas
│   └── agents/                # Agents configurados
├── .github/                    # Workflows e automação
│   └── workflows/              # CI/CD pipelines
├── scripts/                    # Scripts de automação
│   ├── init-project.sh         # Inicialização de projetos
│   ├── manage-templates.sh     # Gerenciamento de templates
│   └── modular-project-creator.sh # Criação modular
├── templates/                  # Templates profissionais
│   ├── python-fastapi/        # Python + FastAPI + AI
│   ├── go-grpc/               # Go + gRPC + Docker
│   ├── vue-web/               # Vue.js 3 + TypeScript
│   ├── flutter-mobile/       # Flutter + Mobile
│   └── cli-tool/             # Node.js + TUI
├── projects/                  # Projetos de exemplo
├── shared/                    # Código compartilhado
├── docs/                     # Documentação completa
├── .ay-claude.json           # Configuração do AY CLI
├── index.js                  # Ponto de entrada principal
└── package.json             # Configurações do projeto
```

## 🚀 Stack Tecnológica Detalhada

### Backend & IA
- **Go 1.20+** - APIs REST/gRPC com alto performance
- **Python 3.10+** - FastAPI com machine learning
- **PostgreSQL** - Banco de dados principal
- **SQLite** - Banco de dados leve
- **Docker** - Containerização e microservices
- **Celery** - Tarefas assíncronas

### Frontend
- **Vue.js 3** - Framework JavaScript reativo
- **TypeScript** - Tipagem estática
- **Tailwind CSS** - CSS utility-first
- **Vite** - Build tool rápido
- **Pinia** - State management
- **Vue i18n** - Internacionalização

### Mobile
- **Flutter 3.0+** - Cross-platform (Android/iOS)
- **Riverpod** - State management
- **Dart** - Linguagem principal

### Ferramentas & Infraestrutura
- **Git/GitHub** - Controle de versão
- **GitHub Actions** - CI/CD automatizado
- **Node.js 18+** - Runtime JavaScript
- **NPM** - Gerenciamento de pacotes
- **Claude Code** - IA assistida
- **Gemini AI** - Integração com Google AI

## 🎯 Como Usar

### 1. Configurar Ambiente
```bash
# Clonar o repositório
git clone https://github.com/antunesengsofter/projetos-ia.git
cd projetos-ia

# Configurar variáveis de ambiente
cp .env.example .env
# Edite .env com suas chaves de API

# Instalar dependências
npm install
```

### 2. Usar AY CLI (Recomendado)
```bash
# Listar templates disponíveis
ay-claude template list

# Criar novo projeto
ay-claude template create python-fastapi meu-projeto-ia
ay-claude template create vue-web minha-app-web
ay-claude template create flutter-mobile meu-app-mobile
```

### 3. Usar Scripts de Automação
```bash
# Inicializar novo projeto
./scripts/init-project.sh

# Criar projeto modular
./scripts/modular-project-creator.sh

# Gerenciar templates
./scripts/manage-templates.sh
```

### 4. Desenvolver Projetos
```bash
# Modo desenvolvimento
npm run dev

# Modo produção
npm start

# Rodar testes
npm test
```

### 5. Usar Templates Manualmente
```bash
# Copiar template
cp -r templates/python-fastapi projects/meu-novo-projeto

# Entrar no projeto
cd projects/meu-novo-projeto

# Instalar dependências
npm install / pip install -r requirements.txt
```

## 🛠️ Ferramentas de IA Integradas

### Claude Code
- Desenvolvimento assistido
- Skills personalizadas
- Memória do projeto
- Auto-completion inteligente

### Gemini AI
- Integração com APIs do Google
- Análise de dados
- Geração de conteúdo
- Processamento de linguagem

### AY CLI
- Gerenciamento de templates
- Instalação automática
- Atualizações
- Bundles de templates

## 📦 Bundles de Templates

### Full Stack IA
```bash
ay-claude template create full-stack meu-projeto-completo
```
Inclui todas as stacks: Python, Go, Vue.js, Flutter, CLI

### Web + Mobile
```bash
ay-claude template create web-mobile minha-app-multiplataforma
```
Frontend para web e mobile

### Backend + AI
```bash
ay-claude template create backend-ai meu-servico-ia
```
Serviços backend com IA integrada

## 🔄 Fluxo de Trabalho

```mermaid
graph TB
    A[Configurar Ambiente] --> B[Escolher Template]
    B --> C[Criar Projeto]
    C --> D[Desenvolver]
    D --> E[Testar]
    E --> F[CI/CD]
    F --> G[Deploy]
    G --> H[Monitorar]
    
    I[Usar Skills] --> D
    J[Integração IA] --> D
    K[Automação] --> F
```

## 📚 Documentação Completa

- [**Manual do Desenvolvedor Junior**](./docs/MANUAL_DESENVOLVEDOR_JUNIOR.md)
- [**Guia Técnico Detalhado**](./docs/GUIA_TECNICO_DETALHADO.md)
- [**Guia Rápido de Referência**](./docs/QUICK_REFERENCE.md)
- [**Skills Guide**](./docs/SKILLS_GUIDE.md)
- [**Troubleshooting Guide**](./docs/TROUBLESHOOTING_GUIDE.md)

## 🔧 Comandos Git Úteis

```bash
# Ver status
git status

# Criar branch
git checkout -b feature/nome-da-feature

# Commitar alterações
git add .
git commit -m "feat: descrição da alteração"

# Enviar para GitHub
git push origin feature/nome-da-feature

# Buscar atualizações
git pull origin main
```

## 🤝 Contribuição

1. Fork o projeto
2. Crie uma branch (`git checkout -b feature/nova-feature`)
3. Commit suas alterações (`git commit -m 'feat: adicionar nova feature'`)
4. Push para a branch (`git push origin feature/nova-feature`)
5. Abra um Pull Request

## 📦 Instalação de Skills

As skills são instaladas automaticamente via AY CLI:

```bash
# Instalar skills essenciais
ay-claude skill install ai-agent-development
ay-claude skill install api-design-principles
ay-claude skill install frontend-design
ay-claude skill install database_agent
ay-claude skill install git-advanced-workflows
```

## 🎯 Benefícios

- **Produtividade Aumentada** - Templates prontos para uso
- **Padronização** - Estrutura consistente em todos os projetos
- **Integração Completa** - Todas as stacks trabalham juntas
- **Escalabilidade** - Fácil de adicionar novas tecnologias
- **Profissional** - Enterprise-grade architecture
- **IA Assistida** - Desenvolvimento com IA integrada
- **Automatizado** - CI/CD e automação completa

## 🚨 Pré-requisitos

- Node.js 18+
- Python 3.10+
- Git instalado
- Conta no GitHub
- Chaves de API (Claude, Gemini, etc.)

## 📞 Suporte

- [Documentação Completa](./docs/)
- [Guia de Troubleshooting](./docs/TROUBLESHOOTING_GUIDE.md)
- [Exemplos e Templates](./templates/)

## 📄 Licença

ISC - Ver arquivo LICENSE para detalhes

---

*"Sua base profissional para projetos de IA está pronta! 🚀"*

## Estrutura do Projeto

```
projetos-ia/
├── .opencode/          # Configuração do opencode
├── index.js            # Ponto de entrada principal
├── package.json        # Configurações do projeto
├── README.md           # Esta documentação
└── .gitignore          # Arquivos ignorados pelo Git
```

## Como Usar

### Preparar Ambiente
```bash
# Clonar o repositório
git clone https://github.com/antunesengsofter/projetos-ia.git
cd projetos-ia

# Instalar dependências (se necessário)
npm install
```

### Executar Projeto
```bash
# Modo produção
npm start

# Modo desenvolvimento (com hot reload)
npm run dev
```

### Usar Opencode
```bash
# No diretório do projeto
opencode
```

## Comandos Úteis Git

```bash
# Ver status do repositório
git status

# Criar nova branch
git checkout -b feature/nome-da-feature

# Salvar alterações
git add .
git commit -m "feat: descrição da alteração"

# Enviar para GitHub
git push origin feature/nome-da-feature

# Buscar atualizações
git pull origin main
```

## Contribuição

1. Fork o projeto
2. Crie uma branch (`git checkout -b feature/nova-feature`)
3. Commit suas alterações (`git commit -m 'feat: adicionar nova feature'`)
4. Push para a branch (`git push origin feature/nova-feature`)
5. Abra um Pull Request

## Licença

ISC