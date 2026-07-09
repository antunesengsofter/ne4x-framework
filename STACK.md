# Stack Tecnológica do Hub IA

## 🏗️ Arquitetura do Hub

Um hub centralizado para projetos de IA com múltiplas pilhas tecnológicas integradas.

### 📁 Estrutura Organizada

```
projetos-ia/
├── projects/
│   ├── python-api/        # Python + FastAPI + AI
│   ├── go-service/        # Go + Docker + gRPC
│   ├── vue-web/           # Vue.js 3 + TypeScript
│   ├── flutter-mobile/    # Flutter + Mobile
│   └── cli-tool/         # Node.js + TUI
├── templates/             # Templates para novas stacks
├── shared/               # Código compartilhado
└── docs/                 # Documentação
```

## 🚀 Pilhas Tecnológicas

### 1. **Backend API & AI** (`python-api/`)
```bash
# Core
├── src/
│   ├── api/              # FastAPI endpoints
│   ├── services/         # Business logic
│   ├── models/           # SQLAlchemy models
│   ├── ai/               # AI/ML components
│   ├── celery/           # Background tasks
│   └── tests/           # pytest
├── alembic/             # Database migrations
└── docker/              # Docker configurations
```

### 2. **Hospedagem & Provisionamento** (`go-service/`)
```bash
# Core
├── cmd/                 # Go applications
│   ├── server/          # Main server
│   └── cli/             # CLI tools
├── internal/
│   ├── config/         # Configuration
│   ├── grpc/           # gRPC services
│   ├── docker/         # Docker SDK
│   └── mtlshandler/    # mTLS handling
├── pkg/                # Shared packages
└── deployments/        # Infrastructure
```

### 3. **Frontend Web** (`vue-web/`)
```bash
# Core
├── src/
│   ├── components/      # Vue components
│   ├── composables/     # Vue 3 composables
│   ├── stores/          # Pinia stores
│   ├── services/        # API services
│   ├── types/           # TypeScript types
│   ├── locales/         # vue-i18n
│   └── plugins/        # Vite plugins
├── tests/              # Vitest tests
└── docs/               # Component docs
```

### 4. **Frontend Mobile** (`flutter-mobile/`)
```bash
# Core
├── lib/
│   ├── models/         # Data models
│   ├── services/       # API services
│   ├── widgets/        # Custom widgets
│   ├── providers/      # Riverpod providers
│   ├── utils/          # Utilities
│   └── l10n/           # Localization
├── test/               # Tests
└── assets/            # Assets
```

### 5. **Interface CLI/TUI** (`cli-tool/`)
```bash
# Core
├── src/
│   ├── commands/       # CLI commands
│   ├── components/     # React Ink components
│   ├── services/       # Business logic
│   ├── types/          # TypeScript types
│   └── utils/          # Utilities
├── bin/                # Executable
└── build/              # Build artifacts
```

## 🔗 Integração entre Pilhas

### 1. **Comunicação**
```yaml
# gRPC (Go <-> Python)
python-api ⇄ go-service

# REST APIs (All <-> Frontend)
python-api, go-service ⇄ vue-web, flutter-mobile

# CLI Tools (All services)
cli-tool ⇄ python-api, go-service
```

### 2. **Compartilhamento**
- **Types**: Compartilhados entre frontend/backend
- **Configuration**: YAML/JSON compartilhado
- **Documentation**: OpenAPI/Swagger gerado automaticamente
- **CI/CD**: GitHub Actions compartilhado

## 🛠️ Ferramentas de IA

### Integradas em cada pilha:
- **Claude Code**: Desenvolvimento assistido
- **Gemini AI**: Integrações com APIs do Google
- **AY CLI**: Gerenciamento de pacotes e skills
- **Custom Skills**: Skills específicas para cada stack

## 🚀 Fluxo de Trabalho

```bash
# 1. Criar novo projeto
ay-claude template create [stack-type]

# 2. Desenvolver
cd projects/[stack-type]
npm run dev / python -m uvicorn / flutter run

# 3. Integrar
# Usar templates e código compartilhado

# 4. Deploy
# Scripts de deploy compartilhados
```

## 📊 Monitoramento e Logs

- **Centralizado**: Todos os logs em um local centralizado
- **Tracing**: Distributed tracing entre serviços
- **Metrics**: Prometheus + Grafana
- **AI Analytics**: Insights de uso

---

*"Integração perfeita entre todas as pilhas tecnológicas"*