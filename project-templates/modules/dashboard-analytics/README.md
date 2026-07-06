# Dashboard & Analytics Module

Módulo reutilizável para criação de dashboards e análise de dados.

## 🎯 Funcionalidades

### Dashboards
- **Visualizações**: Gráficos, tabelas, métricas
- **Real-time**: Atualizações em tempo real
- **Responsivo**: Mobile, tablet, desktop
- **Export**: PDF, Excel, CSV
- **Filtros**: Segmentação avançada

### Analytics
- **Business Intelligence**: KPIs, OKRs
- **Monitoramento**: Alertas, notificações
- **Relatórios**: Automatizados, programados
- **Data Mining**: Padrões, tendências

## 📁 Estrutura

```
dashboard-analytics/
├── src/
│   ├── components/      # Componentes React
│   │   ├── charts/     # Gráficos (Chart.js, D3.js)
│   │   ├── tables/     # Tabelas avançadas
│   │   ├── filters/    # Filtros e segmentação
│   │   └── export/     # Exportação
│   ├── hooks/          # Custom hooks React
│   ├── services/       # API services
│   ├── utils/          # Utilitários
│   └── types/          # TypeScript types
├── templates/           # Templates de dashboard
├── widgets/            # Widgets reutilizáveis
├── themes/             # Temas e UI
├── integrations/       # Integrações
└── examples/           # Exemplos
```

## 🚀 Quick Start

```javascript
// Importar módulo
import DashboardModule from '@modules/dashboard-analytics';

// Criar dashboard
const dashboard = new DashboardModule({
  dataSource: 'api://your-api-endpoint',
  theme: 'modern'
});

// Adicionar widget
const widget = {
  type: 'line-chart',
  title: 'Vendas Mensais',
  data: {
    x: 'date',
    y: 'revenue'
  },
  config: {
    responsive: true,
    plugins: {
      legend: { display: true }
    }
  }
};

await dashboard.addWidget('sales-overview', widget);
```

## 📊 Componentes Disponíveis

### Gráficos
```javascript
// Linha
<LineChart data={salesData} />

// Barra
<BarChart data={revenueData} />

// Pizza
<PieChart data={categoryData} />

// Área
<AreaChart data={growthData} />

// Radar
<RadarChart data={performanceData} />

// Heatmap
<HeatMap data={userActivityData} />
```

### Tabelas
```javascript
// Tabela com paginação
<DataTable
  data={customers}
  columns={[
    { key: 'name', label: 'Nome' },
    { key: 'email', label: 'Email' },
    { key: 'status', label: 'Status' }
  ]}
  pagination={true}
  search={true}
/>

// Tabela com ações
<ActionTable
  data={orders}
  actions={[
    { label: 'Editar', action: editOrder },
    { label: 'Excluir', action: deleteOrder }
  ]}
/>
```

### Filtros
```javascript
// Filtros avançados
<FilterGroup
  fields={[
    { type: 'text', key: 'name', label: 'Nome' },
    { type: 'date', key: 'created_at', label: 'Data' },
    { type: 'select', key: 'status', label: 'Status', options: ['active', 'inactive'] },
    { type: 'multiselect', key: 'tags', label: 'Tags' }
  ]}
/>
```

## 🎨 Templates de Dashboard

### E-commerce
```yaml
name: e-commerce-dashboard
widgets:
  - type: kpi-cards
    position: [0, 0]
    metrics:
      - label: 'Total Vendas'
        value: R$ 125.000
        change: '+12%'
      - label: 'Pedidos'
        value: 1.234
        change: '+8%'
      - label: 'Taxa Conversão'
        value: '3.2%'
        change: '+0.5%'
  
  - type: line-chart
    position: [0, 1]
    title: 'Vendas Diárias'
    dataKey: 'revenue'
    timeRange: '30d'
```

### CRM
```yaml
name: crm-dashboard
widgets:
  - type: funnel-chart
    position: [0, 0]
    stages: ['Prospecto', 'Qualificado', 'Proposta', 'Negociação', 'Fechado']
  
  - type: table
    position: [1, 0]
    title: 'Oportunidades'
    dataKey: 'deals'
    columns: ['name', 'value', 'stage', 'probability']
```

### Operações
```yaml
name: operations-dashboard
widgets:
  - type: gauge-chart
    position: [0, 0]
    title: 'SLA Atendimento'
    value: 95
    max: 100
  
  - type: real-time-metrics
    position: [0, 1]
    metrics: ['active-users', 'response-time', 'system-load']
```

## 🔧 API Integration

### REST API
```javascript
// Configurar fonte de dados
const apiSource = {
  endpoint: 'https://api.your-domain.com/data',
  method: 'GET',
  headers: {
    'Authorization': 'Bearer token'
  }
};

// Adicionar ao dashboard
await dashboard.addDataSource('sales-api', apiSource);
```

### Real-time Updates
```javascript
// WebSocket para atualizações reais
const realTimeSource = {
  type: 'websocket',
  url: 'wss://your-domain.com/realtime',
  events: ['data-update']
};

dashboard.addRealTimeSource(realTimeSource);
```

## 📈 Relatórios

### Relatórios Automatizados
```javascript
// Configurar relatório programado
const scheduledReport = {
  name: 'monthly-sales-report',
  type: 'pdf',
  schedule: 'monthly',
  recipients: ['manager@company.com'],
  template: 'sales-template',
  data: {
    period: 'last-month',
    format: 'detailed'
  }
};

await dashboard.scheduleReport(scheduledReport);
```

### Exportação
```javascript
// Exportar dashboard
const exportOptions = {
  format: 'pdf', // pdf, excel, csv, png
  quality: 'high',
  includeFilters: true,
  dateRange: 'last-30-days'
};

const exported = await dashboard.export('dashboard-id', exportOptions);
```

## 🎯 Personalização

### Temas
```javascript
// Temas pré-definidos
const themes = {
  modern: {
    colors: {
      primary: '#3b82f6',
      secondary: '#64748b',
      success: '#10b981',
      danger: '#ef4444'
    },
    typography: {
      font: 'Inter',
      size: '14px'
    }
  },
  dark: {
    colors: {
      background: '#1f2937',
      text: '#f9fafb',
      primary: '#60a5fa'
    }
  }
};
```

### Custom Widgets
```javascript
// Criar widget customizado
class CustomWidget extends React.Component {
  render() {
    return (
      <div className="custom-widget">
        <h3>{this.props.title}</h3>
        <CustomChart data={this.props.data} />
      </div>
    );
  }
}

// Registrar widget
dashboard.registerWidget('custom-widget', CustomWidget);
```

## 🔒 Segurança

### Controle de Acesso
```javascript
// Configurar permissões
const permissions = {
  roles: {
    admin: ['view-all', 'edit-all', 'export-data'],
    manager: ['view-dashboard', 'export-data'],
    user: ['view-dashboard']
  },
  dataFilters: {
    admin: null,
    manager: { department: 'sales' },
    user: { department: 'sales', team: 'team-a' }
  }
};
```

### Audit Log
```javascript
// Log de auditoria
dashboard.enableAuditLog({
  actions: ['view', 'edit', 'export'],
  logUser: true,
  logIp: true,
  logData: true
});
```

## 📊 Integrações

### Business Intelligence
```javascript
// Integração com Metabase
const metabaseIntegration = {
  url: 'https://metabase.your-domain.com',
  dashboardId: 123,
  embed: true
};

dashboard.addIntegration('metabase', metabaseIntegration);
```

### Google Analytics
```javascript
// Integração com GA4
const ga4Source = {
  viewId: 'your-ga4-view-id',
  metrics: ['users', 'sessions', 'pageviews'],
  dimensions: ['date', 'source']
};

await dashboard.addDataSource('ga4', ga4Source);
```

## 🚀 Deploy

### Docker
```dockerfile
FROM node:18-alpine
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
EXPOSE 3003
CMD ["npm", "start"]
```

### Configuration
```yaml
# config/analytics.yml
database:
  host: localhost
  port: 5432
  database: analytics
  
cache:
  provider: redis
  url: redis://localhost:6379
  
realtime:
  provider: websocket
  port: 3004
```

## 📚 Documentação

- [Chart.js Documentation](./charts/README.md)
- [Data Processing Guide](./data-processing.md)
- [Security Guide](./security.md)
- [Integration Examples](./examples/README.md)
- [Customization Guide](./customization.md)

---

*"Dashboard & Analytics Module - Dados que geram decisões!"*