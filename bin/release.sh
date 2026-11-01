#!/usr/bin/env bash

# ==============================================================================
# Script de automação local para publicação de versões e releases do Ne4x Framework
# ==============================================================================

set -e

VERSION=""
TYPE="patch"
SKIP_TESTS=false
DRY_RUN=false
FORCE=false

while [[ "$#" -gt 0 ]]; do
    case $1 in
        --version|-v) VERSION="$2"; shift ;;
        --type|-t) TYPE="$2"; shift ;;
        --skip-tests) SKIP_TESTS=true ;;
        --dry-run) DRY_RUN=true ;;
        --force|-f) FORCE=true ;;
        --help|-h)
            echo "Uso: $0 [--version vX.Y.Z] [--type patch|minor|major] [--skip-tests] [--dry-run] [--force]"
            exit 0
            ;;
        *)
            if [ -z "$VERSION" ]; then
                VERSION="$1"
            fi
            ;;
    esac
    shift
done

echo ""
echo "🚀 [Ne4x Framework] Assistente de Publicação de Versões (Bash)"
echo "------------------------------------------------------------"

# 1. Verificar repositório git
if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    echo "Erro: Execute este script a partir da raiz do repositório Git."
    exit 1
fi

# 2. Verificar status limpo do repositório
if [ -n "$(git status --porcelain)" ] && [ "$FORCE" = false ]; then
    echo "⚠️ Existem alterações locais não commitadas no repositório."
    git status -s
    echo ""
    echo "Por segurança, faça commit ou stash de suas alterações antes de lançar uma nova versão (ou use --force)."
    exit 1
fi

# 3. Execução dos testes
if [ "$SKIP_TESTS" = false ]; then
    echo "🧪 Executando suíte de testes automatizados do Ne4x..."
    if ! php testes/executar_todos.php; then
        echo ""
        echo "❌ A suíte de testes falhou! A publicação de release foi cancelada."
        exit 1
    fi
    echo "✅ Todos os testes passaram com 100% de sucesso!"
else
    echo "⚠️ Pulando suíte de testes (--skip-tests)."
fi

# 4. Determinação da versão
if [ -n "$VERSION" ]; then
    if [[ "$VERSION" != v* ]]; then
        TARGET_TAG="v$VERSION"
    else
        TARGET_TAG="$VERSION"
    fi
else
    LAST_TAG=$(git describe --tags --abbrev=0 2>/dev/null || echo "v1.2.0")
    echo "📌 Última versão encontrada: $LAST_TAG"

    CLEAN="${LAST_TAG#v}"
    IFS='.' read -r -a PARTES <<< "$CLEAN"
    MAJOR="${PARTES[0]:-1}"
    MINOR="${PARTES[1]:-2}"
    PATCH="${PARTES[2]:-0}"

    case "$TYPE" in
        major)
            MAJOR=$((MAJOR + 1))
            MINOR=0
            PATCH=0
            ;;
        minor)
            MINOR=$((MINOR + 1))
            PATCH=0
            ;;
        patch)
            PATCH=$((PATCH + 1))
            ;;
        *)
            echo "Tipo de incremento inválido: $TYPE. Use patch, minor ou major."
            exit 1
            ;;
    esac

    TARGET_TAG="v${MAJOR}.${MINOR}.${PATCH}"
    echo "🏷️ Nova versão calculada ($TYPE): $TARGET_TAG"
fi

# 5. Verificar se a tag já existe
if git rev-parse "$TARGET_TAG" >/dev/null 2>&1; then
    echo "Erro: A tag $TARGET_TAG já existe neste repositório. Escolha uma versão superior."
    exit 1
fi

# 6. Modo DryRun ou Execução Real
if [ "$DRY_RUN" = true ]; then
    echo ""
    echo "🔍 [DRY-RUN] Simulação concluída com sucesso. A tag que seria criada é: $TARGET_TAG"
    exit 0
fi

echo ""
echo "📦 Criando tag anotada: $TARGET_TAG..."
git tag -a "$TARGET_TAG" -m "Release $TARGET_TAG"

echo "📡 Enviando tag para o GitHub (origin)..."
git push origin "$TARGET_TAG"

echo ""
echo "🎉 SUCESSO! A tag $TARGET_TAG foi enviada para o GitHub."
echo "A GitHub Action iniciará os testes nos servidores do GitHub e publicará a Release oficial automaticamente."
echo "Acompanhe em: https://github.com/antunesengsofter/ne4x-framework/actions"
