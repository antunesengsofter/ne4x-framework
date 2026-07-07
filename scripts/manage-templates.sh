#!/bin/bash

# Script para gerenciar templates de projetos do catálogo

TEMPLATES_DIR="project-templates"
CONFIG_FILE="$TEMPLATES_DIR/TEMPLATES_CONFIG.json"

# Função para listar templates
list_templates() {
    echo "📋 Templates Disponíveis:"
    echo "=========================="

    # Listar por tamanho
    for size in small medium large; do
        echo ""
        echo "🎯 $size PROJECTS:"
        echo "-----------------"

        # Listar por categoria
        for category in $(find "$TEMPLATES_DIR/$size-projects" -maxdepth 1 -type d ! -name '.' | sed 's|.*/||'); do
            echo ""
            echo "  📁 $category:"

            # Listar templates na categoria
            for template in "$TEMPLATES_DIR/$size-projects/$category"/*/; do
                if [ -d "$template" ]; then
                    template_name=$(basename "$template")
                    description=$(grep "^# " "$template/README.md" | head -1 | sed 's/^# //')
                    echo "    • $template_name - $description"
                fi
            done
        done
    done
}

# Função para buscar templates
search_template() {
    local query=$1
    echo "🔍 Buscando por: $query"
    echo "================="

    # Procurar em todos os README.md
    find "$TEMPLATES_DIR" -name "README.md" -exec grep -l -i "$query" {} \; | while read file; do
        relative_path=${file#$TEMPLATES_DIR/}
        template_name=$(dirname "$relative_path")
        echo "✅ $template_name"
    done
}

# Função para mostrar detalhes do template
show_template() {
    local template_path=$1
    local template_name=$(basename "$template_path")

    echo "📖 Detalhes do Template: $template_name"
    echo "================================="

    if [ -f "$template_path/README.md" ]; then
        echo ""
        cat "$template_path/README.md"
    else
        echo "❌ README não encontrado"
    fi
}

# Função para criar projeto a partir de template
create_project() {
    local template=$1
    local project_name=$2

    if [ -z "$project_name" ]; then
        echo "❌ Nome do projeto não informado"
        echo "Uso: $0 create <template> <nome-do-projeto>"
        exit 1
    fi

    # Encontrar o template
    local template_path=""
    for size in small medium large; do
        for category in "$TEMPLATES_DIR/$size-projects"/*/; do
            if [ -d "$category" ]; then
                if [ -d "$category/$template" ]; then
                    template_path="$category/$template"
                    break
                fi
            fi
        done
        [ -n "$template_path" ] && break
    done

    if [ -z "$template_path" ]; then
        echo "❌ Template '$template' não encontrado"
        echo "Use '$0 list' para ver templates disponíveis"
        exit 1
    fi

    echo "🚀 Criando projeto: $project_name"
    echo "   Template: $template"
    echo ""

    # Copiar template
    cp -r "$template_path" "$project_name"

    # Renomear arquivos principais
    find "$project_name" -name "*.md" -exec sed -i "s/$template/$project_name/g" {} \;

    echo "✅ Projeto criado: $project_name/"
    echo ""
    echo "Próximos passos:"
    echo "1. cd $project_name"
    echo "2. Leia o README.md"
    echo "3. Siga o Quick Start"
}

# Função para mostrar recomendações
show_recommendations() {
    echo "💡 Recomendações por Tipo de Negócio:"
    echo "====================================="

    cat "$TEMPLATES_DIR/TEMPLATES_CONFIG.json" | grep -A 10 '"recommended_combinations"' | while read line; do
        if [[ $line == *\"*\"* ]]; then
            package=$(echo $line | sed 's/.*"\([^"]*\)".*/\1/')
            echo ""
            echo "🎁 $package:"
            echo "-------------"
            cat "$TEMPLATES_DIR/TEMPLATES_CONFIG.json" | grep -A 5 -B 5 "$package" | grep '"' | sed 's/.*"\([^"]*\)".*/   • \1/'
        fi
    done
}

# Menu principal
case "${1:-help}" in
    "list")
        list_templates
        ;;
    "search")
        search_template "$2"
        ;;
    "show")
        show_template "$TEMPLATES_DIR/$2"
        ;;
    "create")
        create_project "$2" "$3"
        ;;
    "recommend")
        show_recommendations
        ;;
    "help"|*)
        echo "Uso: $0 [comando] [opção]"
        echo ""
        echo "Comandos:"
        echo "  list              - Listar todos os templates"
        echo "  search <termo>    - Buscar templates"
        echo "  show <template>   - Mostrar detalhes do template"
        echo "  create <template> <projeto> - Criar projeto"
        echo "  recommend         - Ver recomendações"
        echo "  help              - Mostrar esta ajuda"
        echo ""
        echo "Exemplos:"
        echo "  $0 list"
        echo "  $0 search crm"
        echo "  $0 show whatsapp-business"
        echo "  $0 create whatsapp-business meu-app"
        ;;
esac