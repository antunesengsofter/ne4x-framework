# Scheduling System Template

Template simples para criar sistemas de agendamento e marcação, baseado no projeto agenda-pro.

## 🎯 Visão do Projeto

Sistema básico para:
- Agendamento de compromissos
- Gestão de calendários
- Notificações
- Disponibilidade

## ⚡ Tecnologias

- **Backend**: Node.js + Express
- **Frontend**: Vue.js 3 + TypeScript
- **Banco**: SQLite (desenvolvimento) ou PostgreSQL
- **Autenticação**: JWT
- **Notificações**: Email/SMS

## 🚀 Quick Start

```bash
# Criar projeto com template
ay-claude template create scheduling my-scheduling-app

# Ou copiar manualmente
cp -r project-templates/small-projects/business/scheduling my-scheduling-app
cd my-scheduling-app

# Instalar dependências
npm install

# Configurar banco
cp .env.example .env

# Rodar backend
npm run dev:backend

# Rodar frontend (em outra aba)
npm run dev:frontend
```

## 📁 Estrutura

```
my-scheduling-app/
├── backend/                # Node.js Express
│   ├── src/
│   │   ├── routes/        # Rotas API
│   │   ├── controllers/   # Controllers
│   │   ├── models/        # Models
│   │   ├── middleware/   # Middleware (auth, etc)
│   │   └── utils/        # Utilities
│   ├── tests/             # Testes
│   └── package.json
├── frontend/              # Vue.js frontend
│   ├── src/
│   │   ├── components/   # Components
│   │   ├── views/        # Pages
│   │   ├── stores/       # Pinia stores
│   │   ├── services/     # API services
│   │   └── utils/        # Utilities
│   ├── public/
│   └── package.json
└── docs/                  # Documentação
```

## 🔧 Funcionalidades

### 1. Agendamento
```typescript
// Criar agendamento
interface Appointment {
  id: string
  title: string
  description: string
  start: Date
  end: Date
  userId: string
  status: 'confirmed' | 'pending' | 'cancelled'
}

// Verificar disponibilidade
function checkAvailability(userId: string, start: Date, end: Date)
```

### 2. Calendário
```typescript
// Visualização mensal/semanal/diária
// Eventos recorrentes
// Feriados
```

### 3. Notificações
```typescript
// Email/SMS antes do agendamento
// Lembretes
// Cancelamentos
```

### 4. Usuários
```typescript
// Registro/login
// Perfis
// Configurações
```

## 📊 Modelo de Dados

```sql
CREATE TABLE users (
  id TEXT PRIMARY KEY,
  email TEXT UNIQUE,
  name TEXT,
  password_hash TEXT,
  created_at DATETIME
);

CREATE TABLE appointments (
  id TEXT PRIMARY KEY,
  user_id TEXT,
  title TEXT,
  description TEXT,
  start_datetime DATETIME,
  end_datetime DATETIME,
  status TEXT,
  created_at DATETIME,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## 🎨 UI Components

### Vue.js Components
```vue
<!-- AppointmentCalendar.vue -->
<template>
  <CalendarView 
    :appointments="appointments"
    @select="handleSelect"
  />
</template>

<!-- AppointmentForm.vue -->
<template>
  <form @submit="handleSubmit">
    <input v-model="title" placeholder="Título" />
    <input v-model="startDateTime" type="datetime-local" />
    <input v-model="endDateTime" type="datetime-local" />
    <button type="submit">Agendar</button>
  </form>
</template>
```

## 🔐 Security

```typescript
// JWT Authentication
import jwt from 'jsonwebtoken';

function authenticateToken(req, res, next) {
  const token = req.headers['authorization'];
  if (!token) return res.sendStatus(401);
  
  jwt.verify(token, process.env.JWT_SECRET, (err, user) => {
    if (err) return res.sendStatus(403);
    req.user = user;
    next();
  });
}
```

## 💰 Monetização (opcional)

### Planos
- **Free**: Até 10 agendamentos/mês
- **Pro**: R$ 19/mês - Agendamentos ilimitados
- **Team**: R$ 49/mês - Múltiplos usuários

## 🧪 Testing

```bash
# Backend tests
npm test

# Frontend tests
npm run test:unit
```

## 📚 Documentação

- [API Documentation](./docs/api.md)
- [Setup Guide](./docs/setup.md)
- [Deployment Guide](./docs/deployment.md)

---

*"Scheduling System - Simplificando agendamentos!"*