# WhatsApp API Module

Módulo reutilizável para integração com WhatsApp Business API.

## 🎯 Funcionalidades

### Core
- **Mensageria**: Envio e recebimento de mensagens
- **Automação**: Respostas rápidas, fluxos
- **Grupos**: Criação e gestão de grupos
- **Mídias**: Envio de imagens, vídeos, documentos
- **Templates**: Mensagens pré-aprovadas

### Avançado
- **Flow Builder**: Interface visual de automação
- **Integração CRM**: Sincronização de contatos
- **Chatbot**: IA para atendimento automático
- **Analytics**: Métricas de atendimento
- **Multi-tenant**: Suporte a múltiplos clientes

## 📁 Estrutura

```
whatsapp-api/
├── src/
│   ├── client/          # Cliente WhatsApp API
│   ├── automation/      # Automação de mensagens
│   ├── flows/          # Flow builder
│   ├── webhook/        # Webhook handlers
│   ├── utils/          # Utilitários
│   └── types/          # TypeScript types
├── templates/           # Templates de mensagens
├── flows/              # Fluxos pré-configurados
├── integrations/       # Integrações com outros sistemas
└── examples/           # Exemplos de uso
```

## 🚀 Quick Start

```javascript
// Importar módulo
import WhatsAppModule from '@modules/whatsapp-api';

// Configurar
const whatsapp = new WhatsAppModule({
  apiToken: process.env.WHATSAPP_API_TOKEN,
  phoneNumber: '5511999999999'
});

// Enviar mensagem
await whatsapp.sendMessage('5511999999999@c.us', 'Olá!');

// Criar fluxo
const flow = {
  triggers: ['ola'],
  responses: [
    { type: 'text', content: 'Olá! Como posso ajudar?' },
    { type: 'quick_reply', options: ['Agendar', 'Suporte', 'Vender'] }
  ]
};

await whatsapp.createFlow(flow);
```

## 🔧 Integrações

### CRM Integration
```javascript
// Sincronizar contatos
await whatsapp.syncContacts(crmContacts);

// Atualizar informações
await whatsapp.updateContact('5511999999999@c.us', {
  name: 'João Silva',
  tags: ['cliente', 'vip']
});
```

### Payment Integration
```javascript
// Enviar fatura via WhatsApp
await whatsapp.sendInvoice('5511999999999@c.us', {
  amount: 100.00,
  description: 'Serviço Premium',
  dueDate: '2024-12-31'
});
```

## 📊 Analytics

```javascript
// Obter métricas
const metrics = await whatsapp.getAnalytics({
  startDate: '2024-01-01',
  endDate: '2024-12-31'
});

// Métricas disponíveis:
• messagesSent
• messagesReceived
• responseTime
• satisfactionScore
• conversionRate
```

## 🎨 Customização

### Templates de Mensagem
```json
{
  "templates": {
    "welcome": {
      "type": "text",
      "content": "Bem-vindo à {company}! {offer}"
    },
    "booking": {
      "type": "button",
      "text": "Agende sua consulta",
      "buttons": [
        {"type": "url", "text": "Agendar", "url": "https://app.com/booking"}
      ]
    }
  }
}
```

### Flows Personalizados
```javascript
const customFlow = {
  id: 'support-flow',
  name: 'Atendimento ao Cliente',
  steps: [
    {
      trigger: 'problema',
      action: 'categorize',
      conditions: [
        { category: 'tecnico', response: 'tecnico' },
        { category: 'financeiro', response: 'financeiro' }
      ]
    }
  ]
};
```

## 🚀 Deploy

### Docker
```dockerfile
FROM node:18-alpine
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
EXPOSE 3001
CMD ["npm", "start"]
```

### Environment Variables
```env
WHATSAPP_API_TOKEN=your_api_token
WHATSAPP_PHONE_NUMBER=5511999999999
WHATSAPP_WEBHOOK_URL=https://your-domain.com/webhook
```

## 📚 Documentation

- [WhatsApp Business API](https://developers.facebook.com/docs/whatsapp)
- [Templates Documentation](./templates/README.md)
- [Flows Guide](./flows/README.md)
- [Integration Examples](./examples/README.md)

---

*"WhatsApp Module - Conecte negócios através do WhatsApp!"*