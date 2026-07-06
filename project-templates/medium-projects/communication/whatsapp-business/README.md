# WhatsApp Business SaaS Template

Template para criar plataformas de automação e atendimento WhatsApp, baseado no projeto whats-saas-main.

## 🎯 Visão do Projeto

Plataforma SaaS multitenant para atendimento, automação e campanhas via WhatsApp com:
- Gestão de chats e contatos
- Disparos de campanhas
- Funis de vendas
- Construtor visual de automações (Flow Builder)
- Inteligência Artificial para auto-atendimento
- Suporte a chamadas de voz

## ⚡ Tecnologias

- **Frontend**: Next.js 16+ com App Router
- **Linguagem**: TypeScript
- **UI**: React 19, Tailwind CSS 4, Radix UI, Shadcn UI
- **Automações**: React Flow
- **Banco**: PostgreSQL com Drizzle ORM
- **Tempo Real**: Pusher/WebSockets
- **Internacionalização**: next-intl
- **Testes**: Vitest

## 🚀 Quick Start

```bash
# Criar projeto com template
ay-claude template create whatsapp-business my-whatsapp-platform

# Ou copiar manualmente
cp -r project-templates/medium-projects/communication/whatsapp-business my-whatsapp-platform
cd my-whatsapp-platform

# Instalar dependências
npm install

# Configurar banco de dados
cp .env.example .env
# Editar DATABASE_URL

# Rodar migrations
npm run db:migrate

# Rodar servidor
npm run dev
```

## 📁 Estrutura do Projeto

```
my-whatsapp-platform/
├── app/                    # Next.js App Router
│   ├── [locale]/          # Rotas internacionalizadas
│   │   ├── dashboard/     # Dashboard principal
│   │   ├── admin/        # Painel admin
│   │   ├── auth/         # Autenticação
│   │   └── api/          # API routes
│   │       ├── auth/
│   │       ├── chats/
│   │       ├── campaigns/
│   │       ├── automations/
│   │       └── webhook/
├── components/           # Componentes React
│   ├── ui/              # Componentes base (Shadcn)
│   ├── dashboard/       # Componentes dashboard
│   ├── chat/            # Componentes de chat
│   └── flow/            # Flow builder
├── lib/                 # Utilities e helpers
│   ├── db/              # Drizzle ORM
│   ├── auth/            # Auth (NextAuth.js)
│   ├── whatsapp/        # API WhatsApp
│   └── ai/              # IA integration
├── prisma/              # Migrations do Prisma
├── public/              # Assets
└── docs/                # Documentação
```

## 🔧 Funcionalidades Principais

### 1. Sistema de Autenticação
```typescript
// Login com JWT
// Multi-tenant (organizações)
// Papéis de usuário
```

### 2. Gestão de Chats
```typescript
// Lista de conversas
// Busca e filtragem
// Etiquetamento
// Transferência entre agentes
```

### 3. Campanhas
```typescript
// Agendamento de disparos
// Segmentação de contatos
// Templates de mensagem
// Relatórios de entrega
```

### 4. Flow Builder
```typescript
// Interface visual
// Drag and drop
// Condições e loops
// Integração com IA
```

### 5. IA Integration
```typescript
// Respostas automáticas
// Classificação de intenção
// Sumarização de conversas
// Sugestões para agentes
```

## 📊 Banco de Dados

### Entidades Principais
```sql
-- Organizações (tenants)
organizations (id, name, domain, settings)

-- Usuários
users (id, email, name, role, org_id)

-- Contatos WhatsApp
contacts (id, name, phone, organization_id)

-- Conversas
chats (id, contact_id, status, metadata)

-- Mensagens
messages (id, chat_id, content, type, timestamp)

-- Campanhas
campaigns (id, name, template, status, scheduled_at)

-- Automações
automations (id, name, flow_config)
```

## 🎨 Design System

- **Cores**: Tema WhatsApp + personalizado
- **Componentes**: Baseado em Shadcn UI
- **Ícones**: Lucide React
- **Estados**: Loading, error, success

## 🚀 Deploy

### Vercel (recomendado)
```bash
# 1. Conectar Vercel
vercel

# 2. Configurar variáveis de ambiente
# DATABASE_URL
# NEXTAUTH_URL
# PUSHER_APP_ID
# OPENAI_API_KEY

# 3. Configurar banco
npx prisma db push
```

### Docker
```dockerfile
# Dockerfile
FROM node:18-alpine
WORKDIR /app
COPY package*.json ./
RUN npm ci --only=production
COPY . .
RUN npm run build
EXPOSE 3000
CMD ["npm", "start"]
```

## 💰 Monetização

### Planos
- **Free**: Até 1000 mensagens/mês
- **Starter**: R$ 49/mês - 10.000 mensagens
- **Professional**: R$ 99/mês - 100.000 mensagens
- **Enterprise**: Personalizado

### Recursos Pro
- Integração com IA
- Advanced analytics
- API access
- White-label

## 🧪 Testing

```bash
# Rodar testes
npm test

# Testes de integração
npm run test:integration

# Coverage
npm run test:coverage
```

## 📈 Metrics

- Mensagens enviadas/por minuto
- Taxa de resposta
- Satisfação do cliente
- Conversão de vendas

## 🔒 Security

- Autenticação JWT
- RBAC (Role-Based Access)
- Rate limiting
- Data encryption
- Audit logs

## 🤝 Contribuição

1. Fork o projeto
2. Crie branch feature
3. Faça commit
4. Abra PR

## 📚 Documentação

- [API Documentation](./docs/api.md)
- [Flow Builder Guide](./docs/flow-builder.md)
- [Deployment Guide](./docs/deployment.md)
- [Contributing](./docs/CONTRIBUTING.md)

---

*"WhatsApp Business SaaS - Transformando atendimento em experiência!"*