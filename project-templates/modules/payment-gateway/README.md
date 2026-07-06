# Payment Gateway Module

Módulo reutilizável para integração com gateways de pagamento.

## 🎯 Gateways Suportados

- **Stripe**: Internacional, cartões, boleto
- **PagSeguro**: Brasil, boleto, cartões
- **PayPal**: Internacional, cartões, PayPal
- **Mercado Pago**: América Latina, PIX
- **PicPay**: Brasil, cartões, PicPay
- **Adyen**: Internacional, multi moedas

## 📁 Estrutura

```
payment-gateway/
├── src/
│   ├── clients/         # Clientes dos gateways
│   │   ├── stripe/
│   │   ├── pagseguro/
│   │   └── paypal/
│   ├── processors/      # Processamento de pagamentos
│   ├── webhooks/        # Webhook handlers
│   ├── subscriptions/   # Assinaturas
│   ├── invoices/        # Faturas
│   ├── utils/          # Utilitários
│   └── types/          # TypeScript types
├── templates/           # Templates de fatura
├── workflows/          # Workflows de pagamento
├── integrations/       # Integrações
└── examples/           # Exemplos de uso
```

## 🚀 Quick Start

```javascript
// Importar módulo
import PaymentModule from '@modules/payment-gateway';

// Configurar
const payment = new PaymentModule({
  providers: {
    stripe: {
      publicKey: process.env.STRIPE_PUBLIC_KEY,
      secretKey: process.env.STRIPE_SECRET_KEY
    },
    pagseguro: {
      email: process.env.PAGSEGURO_EMAIL,
      token: process.env.PAGSEGURO_TOKEN
    }
  }
});

// Criar pagamento
const payment = await payment.create({
  amount: 100.00,
  currency: 'BRL',
  description: 'Produto Premium',
  customer: {
    name: 'João Silva',
    email: 'joao@email.com'
  },
  paymentMethods: ['credit_card', 'boleto']
});

// Processar pagamento
const result = await payment.process(paymentId, {
  paymentMethod: 'credit_card',
  cardToken: 'tok_123'
});
```

## 🔧 Funcionalidades

### Processamento de Pagamentos
```javascript
// Cartão de crédito
await payment.chargeCard({
  amount: 100.00,
  card: {
    number: '4242424242424242',
    expMonth: 12,
    expYear: 2025,
    cvc: '123'
  }
});

// Boleto
const boleto = await payment.createBoleto({
  amount: 100.00,
  instructions: 'Pagar até o vencimento'
});

// PIX (Brasil)
const pix = await payment.createPix({
  amount: 100.00,
  description: 'Compra Online'
});
```

### Assinaturas
```javascript
// Criar assinatura
const subscription = await payment.createSubscription({
  planId: 'premium-monthly',
  customer: 'customer_123',
  billingCycle: 'monthly'
});

// Gerenciar assinatura
await subscription.cancel();
await subscription.pause();
await subscription.resume();
```

### Webhooks
```javascript
// Configurar webhooks
payment.configureWebhooks({
  events: ['payment.succeeded', 'payment.failed'],
  url: 'https://your-domain.com/webhook'
});

// Handler de webhook
app.post('/webhook/payment', (req, res) => {
  const event = req.body;
  switch (event.type) {
    case 'payment.succeeded':
      handleSuccess(event.data);
      break;
    case 'payment.failed':
      handleFailure(event.data);
      break;
  }
});
```

## 📊 Relatórios
```javascript
// Obter transações
const transactions = await payment.getTransactions({
  startDate: '2024-01-01',
  endDate: '2024-12-31',
  status: 'succeeded'
});

// Gerar relatório
const report = await payment.generateReport({
  type: 'financial',
  period: 'monthly',
  format: 'pdf'
});
```

## 🎨 Customização

### Templates de Fatura
```json
{
  "invoiceTemplates": {
    "default": {
      "logo": "/images/logo.png",
      "colors": {
        "primary": "#3b82f6",
        "secondary": "#64748b"
      },
      "fields": [
        "invoiceNumber",
        "issueDate",
        "dueDate",
        "items",
        "total",
        "instructions"
      ]
    }
  }
}
```

### Workflows de Pagamento
```javascript
const paymentWorkflow = {
  name: 'ecommerce-checkout',
  steps: [
    {
      name: 'validate-stock',
      condition: (cart) => cart.items.every(item => item.inStock)
    },
    {
      name: 'create-order',
      action: async (cart) => createOrder(cart)
    },
    {
      name: 'process-payment',
      action: async (order) => payment.process(order.total)
    },
    {
      name: 'send-confirmation',
      action: async (order) => sendEmail(order.customer.email)
    }
  ]
};
```

## 🔒 Segurança

### Tokenização
```javascript
// Tokenizar cartão
const token = await payment.tokenizeCard({
  number: '4242424242424242',
  expMonth: 12,
  expYear: 2025,
  cvc: '123'
});

// Usar token para pagamentos futuros
await payment.chargeToken(token, amount);
```

### Fraude Detection
```javascript
const fraudAnalysis = await payment.analyzeTransaction({
  amount: 1000.00,
  customer: {
    ip: '192.168.1.1',
    device: 'mobile',
    location: 'BR'
  }
});
```

## 📚 Integrações

### E-commerce
```javascript
// WooCommerce
await payment.woocommerce({
  orderId: 123,
  paymentMethod: 'stripe'
});

// Shopify
await payment.shopify({
  checkoutId: 'ch_123',
  paymentToken: 'tok_123'
});
```

### ERP/Financeiro
```javascript
// Integrar com sistema financeiro
await payment.syncWithERP({
  invoice: 'INV-001',
  payment: 'PAY-001',
  date: '2024-12-01'
});
```

## 🚀 Deploy

### Docker
```dockerfile
FROM node:18-alpine
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
EXPOSE 3002
CMD ["npm", "start"]
```

### Configuration
```yaml
# config/payment.yml
providers:
  stripe:
    publicKey: pk_test_123
    secretKey: sk_test_123
  pagseguro:
    email: your-email@company.com
    token: your-token-here
webhooks:
  secret: your-webhook-secret
```

## 📈 Métricas

```javascript
// Obter métricas de pagamento
const metrics = await payment.getMetrics({
  period: 'last_30_days'
});

// Métricas disponíveis:
• totalRevenue
• transactionCount
• successRate
• averageTicket
• chargebackRate
• monthlyRecurringRevenue
```

## 📚 Documentação

- [Stripe API](https://stripe.com/docs/api)
- [PagSeguro API](https://dev.pagseguro.uol.com.br/)
- [PayPal API](https://developer.paypal.com/docs/api/)
- [Security Guidelines](./security.md)
- [Webhook Guide](./webhooks.md)
- [Integration Examples](./examples/README.md)

---

*"Payment Gateway Module - Pagamentos seguros e globais!"*