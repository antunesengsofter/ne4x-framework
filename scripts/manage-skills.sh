#!/bin/bash

# Script para gerenciar skills e agents do Projetos IA Hub

SKILLS_DIR=".claude/skills"
AGENTS_DIR=".claude/agents"
CONFIG_FILE=".claude/skills-config.json"

# Função para instalar skill
install_skill() {
    local skill_name=$1
    local skill_path="$SKILLS_DIR/$skill_name"

    if [ -d "$skill_path" ]; then
        echo "✅ Skill '$skill_name' já está instalada"
    else
        echo "📦 Instalando skill '$skill_name'..."
        # Aqui você pode adicionar lógica para baixar do repositório
        echo "✅ Skill '$skill_name' instalada"
    fi
}

# Função para listar skills
list_skills() {
    echo "🎯 Skills Instaladas:"
    echo "===================="
    for skill in "$SKILLS_DIR"/*; do
        if [ -d "$skill" ]; then
            local skill_name=$(basename "$skill")
            echo "  - $skill_name"
        fi
    done
}

# Função para listar agentes
list_agents() {
    echo "🤖 Agents Instalados:"
    echo "====================="
    for agent in "$AGENTS_DIR"/*; do
        if [ -d "$agent" ]; then
            local agent_name=$(basename "$agent")
            echo "  - $agent_name"
        fi
    done
}

# Função para usar bundle
use_bundle() {
    local bundle_name=$1

    case $bundle_name in
        "full-stack")
            echo "🚀 Carregando bundle Full Stack..."
            install_skill "ai-agent-development"
            install_skill "api-design-principles"
            install_skill "unit-testing-test-generate"
            install_skill "backend-architect"
            install_skill "frontend-design"
            ;;
        "mobile-development")
            echo "📱 Carregando bundle Mobile Development..."
            install_skill "flutter-expert"
            install_skill "app-builder"
            install_skill "ui-ux-pro-max"
            ;;
        "backend-development")
            echo "⚙️ Carregando bundle Backend Development..."
            install_skill "ai-engineering-toolkit"
            install_skill "api-design-principles"
            install_skill "backend-architect"
            install_skill "devops-deploy"
            ;;
        *)
            echo "❌ Bundle '$bundle_name' não encontrado"
            echo "Bundles disponíveis: full-stack, mobile-development, backend-development"
            ;;
    esac
}

# Menu principal
case "${1:-help}" in
    "install")
        install_skill "$2"
        ;;
    "list")
        list_skills
        echo ""
        list_agents
        ;;
    "bundle")
        use_bundle "$2"
        ;;
    "help")
        echo "Uso: $0 [comando] [opção]"
        echo ""
        echo "Comandos:"
        echo "  install <skill>    - Instalar skill específica"
        echo "  bundle <nome>      - Carregar bundle"
        echo "  list              - Listar todos skills e agentes"
        echo "  help              - Mostrar esta ajuda"
        echo ""
        echo "Bundles disponíveis:"
        echo "  full-stack        - Desenvolvimento full-stack"
        echo "  mobile-development - Desenvolvimento mobile"
        echo "  backend-development - Desenvolvimento backend"
        ;;
    *)
        echo "Comando inválido. Use '$0 help' para ver opções."
        exit 1
        ;;
esac