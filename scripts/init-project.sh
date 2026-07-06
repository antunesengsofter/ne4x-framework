#!/bin/bash

# Script de inicialização do Projetos IA Hub
# Usage: ./init-project.sh <template> <project-name>

set -e

TEMPLATE=$1
PROJECT_NAME=$2

if [ -z "$TEMPLATE" ] || [ -z "$PROJECT_NAME" ]; then
    echo "Uso: $0 <template> <project-name>"
    echo ""
    echo "Templates disponíveis:"
    echo "  python-fastapi  - Python FastAPI + AI"
    echo "  go-grpc         - Go gRPC + Docker"
    echo "  vue-web         - Vue.js 3 + TypeScript"
    echo "  flutter-mobile  - Flutter + Mobile"
    echo "  cli-tool        - CLI/TUI Tool"
    echo ""
    echo "Bundles disponíveis:"
    echo "  full-stack      - Todas as stacks"
    echo "  web-mobile      - Web + Mobile"
    echo "  backend-ai      - Backend + AI"
    exit 1
fi

# Verificar se o template existe
if [ ! -d "templates/$TEMPLATE" ]; then
    echo "Template '$TEMPLATE' não encontrado!"
    exit 1
fi

# Criar projeto
echo "🚀 Criando projeto '$PROJECT_NAME' com template '$TEMPLATE'..."
cp -r "templates/$TEMPLATE" "$PROJECT_NAME"
cd "$PROJECT_NAME"

# Instalar dependências
echo "📦 Instalando dependências..."
if [ -f "package.json" ]; then
    npm install
elif [ -f "requirements.txt" ] || [ -f "pyproject.toml" ]; then
    if command -v poetry &> /dev/null; then
        poetry install
    else
        pip install -r requirements.txt
    fi
elif [ -f "go.mod" ]; then
    go mod tidy
fi

# Configurar ambiente
if [ -f ".env.example" ]; then
    cp .env.example .env
    echo "✅ Ambiente configurado (.env criado)"
fi

# Inicializar Git
if [ ! -d ".git" ]; then
    git init
    git add .
    git commit -m "feat: initial setup - $PROJECT_NAME"
    echo "✅ Git inicializado"
fi

echo "🎉 Projeto '$PROJECT_NAME' criado com sucesso!"
echo ""
echo "Próximos passos:"
echo "  1. Cd para o projeto: cd $PROJECT_NAME"
echo "  2. Editar o .env com suas configurações"
echo "  3. Rodar o servidor de desenvolvimento"
echo "  4. Começar a codar! 🚀"
echo ""
echo "Documentação:"
echo "  - STACK.md - Visão geral do hub"
echo "  - docs/ - Documentação completa"
echo "  - .ay-claude.json - Configuração AY CLI"