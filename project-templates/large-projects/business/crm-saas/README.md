# CRM SaaS Template

Template para criar plataformas CRM enterprise, baseado nos projetos perfex, wacrm e sistemas de CRM modernos.

## 🎯 Visão do Projeto

Plataforma CRM SaaS completa multitenant com:
- Gestão de clientes e contatos
- Pipeline de vendas
- Automação de marketing
- Relatórios e analytics
- Múltiplos canais (WhatsApp, Email, Telefone)
- Mobile app
- API REST completa

## ⚡ Tecnologias

- **Backend**: Python FastAPI + SQLAlchemy
- **Frontend**: Vue.js 3 + TypeScript + Tailwind CSS
- **Mobile**: React Native ou Flutter
- **Banco**: PostgreSQL com TimescaleDB (para séries temporais)
- **Cache**: Redis
- **Filas**: Celery + Redis
- **Busca**: Elasticsearch
- **Autenticação**: JWT + OAuth2
- **IA**: LangChain, OpenAI API

## 🚀 Quick Start

```bash
# Criar projeto com template
ay-claude template create crm-sas my-crm-platform

# Ou copiar manualmente
cp -r project-templates/large-projects/business/crm-saas my-crm-platform
cd my-crm-platform

# Backend
cd backend
pip install -r requirements.txt
alembic upgrade head
uvicorn main:app --reload

# Frontend
cd frontend
npm install
npm run dev
```

## 📁 Estrutura do Projeto

```
my-crm-platform/
├── backend/                    # Python FastAPI
│   ├── app/
│   │   ├── api/              # Endpoints API
│   │   │   ├── v1/
│   │   │   │   ├── auth.py
│   │   │   │   ├── contacts.py
│   │   │   │   ├── deals.py
│   │   │   │   ├── campaigns.py
│   │   │   │   ├── automation.py
│   │   │   │   └── reports.py
│   │   ├── core/             # Configuração central
│   │   ├── models/           # SQLAlchemy models
│   │   ├── services/         # Business logic
│   │   ├── utils/            # Utilities
│   │   └── main.py           # App entry
│   ├── alembic/              # Migrations
│   ├── tests/                # Testes
│   └── requirements/         # Dependencies
├── frontend/                  # Vue.js frontend
│   ├── src/
│   │   ├── components/       # Components
│   │   ├── views/           # Pages
│   │   ├── stores/          # Pinia stores
│   │   ├── services/        # API services
│   │   ├── utils/           # Utilities
│   │   └── main.ts          # App entry
│   ├── public/
│   └── tests/
├── mobile/                   # App mobile (opcional)
├── docs/                     # Documentação
└── deploy/                   # Scripts de deploy
```

## 🔧 Funcionalidades Principais

### 1. Gestão de Clientes
```typescript
// Perfis completos
// Histórico de interações
// Segmentação avançada
// Tags e categorias
// Importação/Exportação
```

### 2. Pipeline de Vendas
```typescript
// Estágilizáveis customizáveis
// Forecast e metas
// Gráficos de funil
// Análise de conversão
// Alertas e notificações
```

### 3. Automação de Marketing
```typescript
// Email marketing
// WhatsApp marketing
// Campanhas automatizadas
// Landing pages
// Lead scoring
```

### 4. Relatórios e Analytics
```typescript
// Dashboards personalizados
// Relatórios financeiros
// Análise de performance
// Heatmaps
// Exportação de dados
```

### 5. Múltiplos Canais
```typescript
// WhatsApp Integration
// Email sync
// Calls tracking
// Social media
// Chatbots
```

### 6. IA e Machine Learning
```typescript
// Sugestões de vendas
// Análise de sentimento
// Predição de churn
// Resumo de interações
// Lead scoring automatizado
```

## 📊 Modelo de Dados

### Entidades Principais
```sql
-- Organizações (tenants)
organizations (id, name, domain, settings, subscription_tier)

-- Usuários
users (id, email, name, role, org_id, settings)

-- Contatos
contacts (id, name, email, phone, company, tags, org_id)

-- Empresas
companies (id, name, industry, size, org_id)

-- Deals (Oportunidades)
deals (id, name, value, stage, contact_id, user_id, org_id)

-- Interactions
interactions (id, type, contact_id, deal_id, notes, metadata)

-- Campaigns
campaigns (id, name, type, status, target_criteria, org_id)

-- Automation Rules
automation_rules (id, name, triggers, actions, org_id)

-- Reports
reports (id, name, type, query, schedule, org_id)
```

## 🎨 UI/UX

### Design System
- **Tailwind CSS** com variáveis customizáveis
- **Componentes**: PrimeVue ou Vuetify
- **Tema**: Escuro/claro com suporte a branding
- **Responsivo**: Mobile-first design

### Telas Principais
- Dashboard com KPIs
- Pipeline visual (Kanban)
- Lista de contatos
- Detalhes do cliente
- Relatórios
- Configurações

## 🚀 Arquitetura

### Backend (Python FastAPI)
```python
# Estrutura modular
├── api/          # Endpoints REST
├── core/         # Configuração e dependências
├── models/       # SQLAlchemy models
├── services/     # Business logic
└── utils/        # Utilities helpers

# Autenticação
JWT + OAuth2

# Performance
- Caching com Redis
- Filas com Celery
- Busca com Elasticsearch

# Monitoramento
- Logging estruturado
- Métricas com Prometheus
```

### Frontend (Vue.js)
```typescript
// Vue 3 Composition API
├── components/   # Components reutilizáveis
├── views/        # Páginas principais
├── stores/       # Pinia para state management
├── services/     # API clients
└── utils/        # Helpers

// Features
- TypeScript
- Vue Router
- Pinia
- Axios
- Tailwind CSS
```

## 🔐 Segurança

### Authentication
```python
# JWT tokens com refresh
# RBAC (Role-Based Access Control)
# OAuth2 providers
# 2FA opcional
```

### Data Security
```python
# Criptografia no banco
# Backup automatizados
# GDPR compliance
# Audit logs
```

## 💰 Monetização

### Modelo SaaS
- **Free**: Até 500 contatos
- **Starter**: R$ 99/mês - 5000 contatos
- **Professional**: R$ 299/mês - 20000 contatos
- **Enterprise**: Personalizado

### Recursos Pro
- API access
- Advanced analytics
- Custom automations
- White-label
- Support prioritário

## 🧪 Testing

### Backend
```bash
# Testes unitários
pytest --cov=app

# Testes de integração
pytest -m integration

# Testes de API
httpx -f POST http://localhost:8001/api/v1/auth/login
```

### Frontend
```bash
# Testes unitários
npm run test:unit

# Testes E2E
npm run test:e2e

# Coverage
npm run test:coverage
```

## 📈 Métricas

### Business Metrics
- MRR (Monthly Recurring Revenue)
- Churn rate
- Customer acquisition cost
- Lifetime value

### Technical Metrics
- API response time
- Database queries
- Cache hit ratio
- Error rates

## 🚀 Deploy

### Docker Compose
```yaml
version: '3.8'
services:
  backend:
    build: ./backend
    ports:
      - "8001:8000"
    environment:
      - DATABASE_URL=postgresql://user:pass@db:5432/crm
      - REDIS_URL=redis://redis:6379
  
  frontend:
    build: ./frontend
    ports:
      - "3000:3000"
    depends_on:
      - backend
  
  db:
    image: postgres:13
    environment:
      POSTGRES_DB: crm
      POSTGRES_USER: user
      POSTGRES_PASSWORD: pass
  
  redis:
    image: redis:6-alpine
```

### Kubernetes
```yaml
# Arquivos de deployment disponíveis
# em deploy/kubernetes/
```

## 📚 Documentação

- [API Documentation](./docs/api.md)
- [Setup Guide](./docs/setup.md)
- [Deployment Guide](./docs/deployment.md)
- [Customization Guide](./docs/customization.md)
- [Troubleshooting](./docs/troubleshooting.md)

## 🔗 Integrações

- **WhatsApp**: Via API oficial
- **Email**: SMTP + IMAP
- **Calendário**: Google Calendar
- **Pagamentos**: Stripe, PagSeguro
- **Armazenamento**: AWS S3
- **CRM**: Integração com Salesforce

---

*"CRM SaaS - Transformando relações em resultados!"*