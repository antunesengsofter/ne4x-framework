#!/bin/bash

# Script para criar projetos usando o sistema modular

PROJECTS_DIR="project-templates"
CONFIG_FILE="$PROJECTS_DIR/MODULAR_SYSTEM_CONFIG.json"
MODULES_DIR="$PROJECTS_DIR/modules"

# Função para listar templates disponíveis
list_templates() {
    echo "🎯 Projetos Modulares Disponíveis:"
    echo "=================================="

    if [ -f "$CONFIG_FILE" ]; then
        # Extrair templates do JSON
        grep -A 20 '"projectTemplates"' "$CONFIG_FILE" | grep -E '"name"|"description"' | sed 's/"name": "/📁 /; s/"description": "/   /; s/",//; s/"//'
    else
        echo "❌ Configuração não encontrada"
    fi
}

# Função para listar módulos
list_modules() {
    echo "📦 Módulos Disponíveis:"
    echo "======================"

    if [ -d "$MODULES_DIR" ]; then
        for module in "$MODULES_DIR"/*/; do
            if [ -d "$module" ]; then
                module_name=$(basename "$module")
                if [ -f "$module/README.md" ]; then
                    description=$(grep "^# " "$module/README.md" | head -1 | sed 's/^# //')
                    echo "📦 $module_name - $description"
                fi
            fi
        done
    else
        echo "❌ Módulos não encontrados"
    fi
}

# Função para mostrar dependências de módulo
show_dependencies() {
    local module_name=$1

    if [ -f "$CONFIG_FILE" ]; then
        echo "🔗 Dependências de $module_name:"
        echo "================================"

        # Extrair dependências do JSON
        grep -A 10 "\"$module_name\"" "$CONFIG_FILE" | grep '"dependencies"'
    else
        echo "❌ Configuração não encontrada"
    fi
}

# Função para criar projeto modular
create_modular_project() {
    local template_name=$1
    local project_name=$2

    if [ -z "$project_name" ]; then
        echo "❌ Nome do projeto não informado"
        echo "Uso: $0 create <template> <nome-do-projeto>"
        exit 1
    fi

    echo "🚀 Criando projeto modular: $project_name"
    echo "   Template: $template_name"
    echo ""

    # Verificar se o template existe
    if ! grep -q "\"$template_name\"" "$CONFIG_FILE"; then
        echo "❌ Template '$template_name' não encontrado"
        echo "Use '$0 templates' para ver templates disponíveis"
        exit 1
    fi

    # Extrair informações do template
    local modules=$(grep -A 15 "\"$template_name\"" "$CONFIG_FILE" | grep '"modules"' | cut -d'"' -f4)
    local description=$(grep -A 15 "\"$template_name\"" "$CONFIG_FILE" | grep '"description"' | cut -d'"' -f4)
    local technologies=$(grep -A 15 "\"$template_name\"" "$CONFIG_FILE" | grep '"technologies"' | cut -d'"' -f4)

    # Criar estrutura do projeto
    mkdir -p "$project_name"
    cd "$project_name"

    # Criar arquivos básicos
    echo "# $project_name" > README.md
    echo "$description" >> README.md
    echo "" >> README.md
    echo "## Tecnologias" >> README.md
    echo "$technologies" >> README.md
    echo "" >> README.md
    echo "## Módulos" >> README.md
    echo "$modules" >> README.md

    # Criar estrutura de módulos
    echo "📁 Criando estrutura de módulos..."

    # Para cada módulo, copiar a estrutura
    IFS=',' read -ra MODULE_ARRAY <<< "$modules"
    for module in "${MODULE_ARRAY[@]}"; do
        module=$(echo "$module" | xargs)  # Remover espaços
        echo "   • Módulo: $module"

        if [ -d "$MODULES_DIR/$module" ]; then
            cp -r "$MODULES_DIR/$module" "./modules/"
        else
            echo "     ⚠️  Módulo não encontrado: $module"
        fi
    done

    # Criar arquivo de configuração
    echo "⚙️  Criando configuração do projeto..."
    cat > modular-config.json << EOF
{
  "project": {
    "name": "$project_name",
    "template": "$template_name",
    "modules": [$modules],
    "createdAt": "$(date -Iseconds)"
  },
  "dependencies": {
    "install": $(echo "$modules" | sed 's/ /,/g')
  }
}
EOF

    # Criar script de inicialização
    echo "🔧 Criando scripts de inicialização..."
    cat > setup.sh << 'EOF'
#!/bin/bash

# Script de setup para projeto modular

echo "🚀 Configurando projeto..."

# Instalar dependências
if [ -f "package.json" ]; then
    npm install
fi

# Configurar módulos
echo "📦 Configurando módulos..."
for module in modules/*; do
    if [ -d "$module" ]; then
        echo "   • $(basename $module)"
        if [ -f "$module/setup.sh" ]; then
            cd "$module"
            ./setup.sh
            cd ..
        fi
    fi
done

echo "✅ Setup concluído!"
EOF

    chmod +x setup.sh

    # Criar arquivo docker-compose
    cat > docker-compose.yml << EOF
version: '3.8'

services:
  app:
    build: .
    ports:
      - "3000:3000"
    environment:
      - NODE_ENV=production
    depends_on:
      - database
      - redis

  database:
    image: postgres:13
    environment:
      POSTGRES_DB: ${project_name}
      POSTGRES_USER: postgres
      POSTGRES_PASSWORD: password
    volumes:
      - postgres_data:/var/lib/postgresql/data

  redis:
    image: redis:6-alpine
    ports:
      - "6379:6379"

volumes:
  postgres_data:
EOF

    echo "✅ Projeto '$project_name' criado com sucesso!"
    echo ""
    echo "Próximos passos:"
    echo "1. cd $project_name"
    echo "2. ./setup.sh"
    echo "3. Configure as variáveis de ambiente"
    echo "4. Inicie os serviços: docker-compose up"
}

# Função para adicionar módulo a projeto existente
add_module() {
    local project_dir=$1
    local module_name=$2

    if [ -z "$project_dir" ] || [ -z "$module_name" ]; then
        echo "❌ Uso: $0 add-module <diretorio-projeto> <modulo>"
        exit 1
    fi

    if [ ! -d "$project_dir" ]; then
        echo "❌ Diretório do projeto não encontrado: $project_dir"
        exit 1
    fi

    cd "$project_dir"

    echo "📦 Adicionando módulo '$module_name' ao projeto..."

    if [ -d "$MODULES_DIR/$module_name" ]; then
        cp -r "$MODULES_DIR/$module_name" "./modules/"

        # Atualizar configuração
        if [ -f "modular-config.json" ]; then
            jq --arg module "$module_name" '.project.modules += [$module]' modular-config.json > temp.json && mv temp.json modular-config.json
        fi

        echo "✅ Módulo '$module_name' adicionado com sucesso!"
    else
        echo "❌ Módulo '$module_name' não encontrado"
    fi
}

# Menu principal
case "${1:-help}" in
    "templates")
        list_templates
        ;;
    "modules")
        list_modules
        ;;
    "dependencies")
        show_dependencies "$2"
        ;;
    "create")
        create_modular_project "$2" "$3"
        ;;
    "add-module")
        add_module "$2" "$3"
        ;;
    "info")
        echo "🎯 Sistema Modular de Projetos"
        echo "============================="
        echo "Base em 97 projetos mapeados"
        echo "Tecnologias: Vue.js, React, Node.js, Python, Java, Go"
        echo "Módulos reutilizáveis e interoperáveis"
        echo ""
        echo "Comandos disponíveis:"
        echo "  templates    - Listar templates de projetos"
        echo "  modules      - Listar módulos disponíveis"
        echo "  create       - Criar novo projeto modular"
        echo "  add-module   - Adicionar módulo a projeto existente"
        echo "  help         - Mostrar esta ajuda"
        ;;
    "help"|*)
        echo "Uso: $0 [comando] [opções]"
        echo ""
        echo "Comandos:"
        echo "  templates              - Listar templates de projetos"
        echo "  modules                - Listar módulos disponíveis"
        echo "  dependencies <modulo>  - Mostrar dependências do módulo"
        echo "  create <template> <projeto> - Criar novo projeto modular"
        echo "  add-module <projeto> <modulo> - Adicionar módulo a projeto"
        echo "  info                   - Informações do sistema"
        echo "  help                   - Mostrar esta ajuda"
        echo ""
        echo "Exemplos:"
        echo "  $0 templates"
        echo "  $0 create ecommerce-complete loja-online"
        echo "  $0 add-module loja-online whatsapp-api"
        ;;
esac