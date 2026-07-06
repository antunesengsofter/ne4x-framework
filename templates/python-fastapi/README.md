# Template: Python FastAPI + AI

Template para criar APIs backend com IA usando Python e FastAPI.

## 🚀 Quick Start

```bash
# Criar novo projeto
ay-claude template create python-fastapi meu-projeto-ai

# Ou copiar manualmente
cp -r templates/python-fastapi meu-projeto-ai
cd meu-projeto-ai

# Instalar dependências
pip install -r requirements-dev.txt

# Configurar ambiente
cp .env.example .env

# Rodar migrations
alembic upgrade head

# Rodar servidor
python -m uvicorn src.main:app --reload
```

## 🛠️ Stack

```yaml
Backend:
  - Python 3.10+
  - FastAPI
  - SQLAlchemy 2.0
  - Alembic
  - Pydantic
  - Celery
  - pytest
  
AI/ML:
  - LangChain
  - OpenAI SDK
  - Vector DB
  - Redis (cache)
  
DevOps:
  - Docker
  - Poetry
  - Black
  - isort
  - mypy
```

## 📁 Estrutura

```
meu-projeto-ai/
├── src/
│   ├── api/              # FastAPI endpoints
│   │   ├── v1/
│   │   └── __init__.py
│   ├── services/         # Business logic
│   ├── models/           # SQLAlchemy models
│   │   ├── __init__.py
│   │   └── base.py
│   ├── ai/               # AI/ML components
│   │   ├── __init__.py
│   │   └── chat.py
│   ├── celery/           # Background tasks
│   │   ├── __init__.py
│   │   └── tasks.py
│   ├── config/          # Configuration
│   │   ├── __init__.py
│   │   └── settings.py
│   └── __init__.py
├── alembic/             # Database migrations
├── tests/               # pytest
├── requirements/        # Dependencies
├── docker/              # Docker files
└── .env.example        # Environment variables
```

## 🔧 Scripts

```json
{
  "dev": "python -m uvicorn src.main:app --reload",
  "test": "pytest",
  "test:watch": "ptw",
  "lint": "black . && isort .",
  "type-check": "mypy src",
  "migrate": "alembic upgrade head",
  "migrate:create": "alembic revision --autogenerate -m"
}
```

## 🤖 AI Features

- **Chat completion**: Integração com Claude/Gemini
- **Vector search**: Busca semântica
- **Document processing**: PDF, Word, etc.
- **Code generation**: Assistente de código
- **Analytics**: Insights de uso

## 🔐 Security

- JWT authentication
- Rate limiting
- CORS configuration
- Input validation
- Audit logging

---

*"Python + AI = Limitless Possibilities"*