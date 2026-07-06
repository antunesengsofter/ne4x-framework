# AI Agent Template

Template para criar agentes inteligentes auto-melhoráveis, baseado no projeto hermes-agent-main.

## 🎯 Visão do Projeto

Framework para construção de agentes AI com:
- Memória contínua
- Aprendizado automático
- Skills dinâmicas
- Interface múltipla (CLI, Web, API)
- Suporte a múltiplos LLMs
- Autonomia operacional

## ⚡ Tecnologias

- **Backend**: Python 3.10+
- **LLM Integration**: OpenAI, Anthropic, Gemini
- **Vector DB**: ChromaDB/Pinecone
- **Memory**: Sistema de memória hierárquica
- **Interface**: FastAPI + React
- **Orquestração**: LangChain + CrewAI
- **Deployment**: Docker + Kubernetes

## 🚀 Quick Start

```bash
# Criar projeto com template
ay-claude template create ai-agent my-ai-agent

# Ou copiar manualmente
cp -r project-templates/medium-projects/ai-tools/ai-agent my-ai-agent
cd my-ai-agent

# Instalar dependências
pip install -r requirements.txt

# Configurar ambiente
cp .env.example .env

# Rodar agente
python main.py
```

## 📁 Estrutura do Projeto

```
my-ai-agent/
├── core/                    # Núcleo do agente
│   ├── agent/              # Classe principal do agente
│   ├── memory/             # Sistema de memória
│   ├── skills/             # Gerenciamento de skills
│   ├── models/             # Modelos de dados
│   └── utils/              # Utilities
├── llms/                   # Integração com LLMs
│   ├── openai/             # OpenAI client
│   ├── anthropic/          # Anthropic client
│   ├── gemini/             # Google Gemini
│   └── local/              # Modelos locais
├── skills/                 # Skills pré-definidas
│   ├── web_search/         # Busca web
│   ├── file_manager/       # Gestão de arquivos
│   ├── calendar/           # Calendário
│   ├── email/              # Email
│   └── custom/             # Skills customizadas
├── interfaces/             # Interfaces de usuário
│   ├── cli/                # Interface CLI
│   ├── web/                # Interface web
│   ├── api/                # API REST
│   └── telegram/           # Bot Telegram
├── memory/                 # Banco de dados vetorial
├── config/                 # Configurações
├── tests/                  # Testes
├── docs/                   # Documentação
└── deploy/                 # Scripts de deploy
```

## 🔧 Funcionalidades Principais

### 1. Sistema de Memória
```python
# Memória hierárquica
├── Episódica: Conversas recentes
├── Semantic: Conceitos e padrões
├── Procedural: Skills e rotinas
└── Contextual: Contexto atual

# Busca semântica
# Retenção de aprendizado
# Auto-resumo
```

### 2. Skills Dinâmicas
```python
# Criação automática de skills
class DynamicSkill:
    def __init__(self, description):
        self.description = description
        self.performance = 0.0
        self.usage_count = 0
    
    def improve(self, feedback):
        # Auto-melhoria
        pass
    
    def execute(self, context):
        # Execução
        pass
```

### 3. Multi-LLM Support
```python
# Switch entre modelos
- OpenAI GPT-4
- Anthropic Claude
- Google Gemini
- Modelos locais
```

### 4. Interface Múltipla
```bash
# CLI Interface
my-agent --task "schedule meeting"

# Web Interface
http://localhost:8080

# Telegram Bot
@my_agent_bot

# API REST
POST /api/v1/execute
```

## 🧠 Arquitetura do Agente

### Components Principais
```python
class HermesAgent:
    def __init__(self):
        self.memory = HierarchicalMemory()
        self.skills = SkillManager()
        self.llm = LLMManager()
        self.interfaces = InterfaceManager()
    
    async def process(self, task):
        # 1. Contextualização
        context = self.memory.get_context(task)
        
        # 2. Skill Selection
        skills = self.skills.select_for_task(task)
        
        # 3. Execution
        result = await self.execute(task, skills, context)
        
        # 4. Learning
        self.learn_from_task(task, result)
        
        return result
```

### Memory System
```python
class HierarchicalMemory:
    def __init__(self):
        self.episodic = EpisodicMemory()
        self.semantic = SemanticMemory()
        self.procedural = ProceduralMemory()
    
    def add_experience(self, experience):
        # Armazena experiência em memória episódica
        # Indexa semanticamente
        # Atualiza skills procedurais
        pass
```

## 🎨 Interface Web (FastAPI + React)

### Backend API
```python
# Endpoints principais
POST /api/v1/tasks
POST /api/v1/skills
GET /api/v1/memory/search
POST /api/v1/execute
GET /api/v1/status
```

### Frontend React
```typescript
// Componentes principais
<Dashboard/>          # Painel de controle
<TaskExecutor/>     # Executor de tarefas
<SkillBuilder/>      # Construtor de skills
<MemoryViewer/>      # Visualizador de memória
<History/>           # Histórico de conversas
```

## 📊 Memory Storage

### Vector Database
```python
# ChromaDB para embeddings
import chromadb

client = chromadb.Client()
memory_collection = client.create_collection("agent_memory")

# Armazenamento de memórias
memory_collection.add(
    embeddings=embeddings,
    documents=[context],
    metadatas=[{"type": "episodic", "timestamp": timestamp}]
)
```

### Search Capabilities
```python
# Busca semântica
results = memory_collection.query(
    query_texts=[query],
    n_results=5
)

# Busca por tempo
# Busca por tipo
# Busca por similaridade
```

## 🛠️ Skills Development

### Creating New Skills
```python
class WebSearchSkill:
    def __init__(self):
        self.name = "web_search"
        self.description = "Search the web for information"
    
    async def execute(self, query):
        # Implementation
        results = await self.search(query)
        return results
```

### Skill Marketplace
```python
# Registry of available skills
SKILL_REGISTRY = {
    "web_search": WebSearchSkill,
    "file_manager": FileManagerSkill,
    "calendar": CalendarSkill,
    "email": EmailSkill
}
```

## 🔒 Security

### Authentication
```python
# JWT tokens
# API keys
# Rate limiting
```

### Data Privacy
```python
# Encryption de memórias
# Anonimização
# GDPR compliance
```

## 📈 Monitoring

### Metrics
```python
class AgentMetrics:
    def __init__(self):
        self.tasks_completed = 0
        self.success_rate = 0.0
        self.avg_response_time = 0.0
        self.skill_usage = {}
        self.memory_queries = 0
```

### Logging
```python
import logging

logger = logging.getLogger("hermes")

# Log de execuções
# Log de aprendizados
# Log de erros
```

## 🚀 Deployment

### Docker
```dockerfile
# Dockerfile
FROM python:3.10-slim

WORKDIR /app
COPY requirements.txt .
RUN pip install -r requirements.txt

COPY . .
CMD ["python", "main.py"]
```

### Docker Compose
```yaml
version: '3.8'
services:
  agent:
    build: .
    ports:
      - "8080:8080"
    environment:
      - OPENAI_API_KEY=${OPENAI_API_KEY}
      - ANTHROPIC_API_KEY=${ANTHROPIC_API_KEY}
      - VECTOR_DB_PATH=/vector-db
  
  vector-db:
    image: chromadb/chroma
    volumes:
      - vector-db:/vector-db
```

### Kubernetes
```yaml
# k8s/agent-deployment.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: ai-agent
spec:
  replicas: 3
  selector:
    matchLabels:
      app: ai-agent
  template:
    metadata:
      labels:
        app: ai-agent
    spec:
      containers:
      - name: agent
        image: my-ai-agent:latest
        ports:
        - containerPort: 8080
```

## 💡 Use Cases

### 1. Personal Assistant
```python
# Gerenciamento de tarefas
# Agendamento
# Email management
# Research automation
```

### 2. Business Automation
```python
# Customer service
# Sales automation
# Content creation
# Data analysis
```

### 3. Development Assistant
```python
# Code generation
# Debugging
# Documentation
# Testing
```

## 🔧 Customization

### Adding New LLMs
```python
class CustomLLM:
    async def generate(self, prompt):
        # Implement custom LLM
        pass
```

### Custom Skills
```python
class CustomSkill:
    def __init__(self, config):
        self.config = config
    
    async def execute(self, context):
        # Custom implementation
        pass
```

## 📚 Documentation

- [API Documentation](./docs/api.md)
- [Skills Development](./docs/skills.md)
- [Memory System](./docs/memory.md)
- [Deployment Guide](./docs/deployment.md)
- [Customization Guide](./docs/customization.md)

---

*"AI Agent - Inteligência que aprende e evolui!"*