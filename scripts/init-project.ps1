# Script de inicialização do Projetos IA Hub para Windows (PowerShell)
# Uso: .\scripts\init-project.ps1 -Template <template> -ProjectName <project-name>

param (
    [Parameter(Position = 0, Mandatory = $true)]
    [string]$Template,

    [Parameter(Position = 1, Mandatory = $true)]
    [string]$ProjectName
)

$ErrorActionPreference = "Stop"

# Verificar se a pasta templates existe
$templatesDir = Join-Path $PSScriptRoot "..\templates"
$templatePath = Join-Path $templatesDir $Template

if (-not (Test-Path $templatePath)) {
    Write-Host "Template '$Template' não encontrado em $templatesDir !" -ForegroundColor Red
    Write-Host "Templates disponíveis:" -ForegroundColor Yellow
    Get-ChildItem $templatesDir | Where-Object { $_.PSIsContainer } | ForEach-Object {
        Write-Host "  $($_.Name)" -ForegroundColor Yellow
    }
    exit 1
}

$projectPath = Join-Path $PSScriptRoot "..\projects\$ProjectName"

if (Test-Path $projectPath) {
    Write-Host "Erro: O projeto '$ProjectName' já existe em $projectPath !" -ForegroundColor Red
    exit 1
}

# Criar pasta do projeto
Write-Host "🚀 Criando projeto '$ProjectName' a partir do template '$Template'..." -ForegroundColor Cyan
Copy-Item -Path $templatePath -Destination $projectPath -Recurse -Force

# Entrar no projeto
Push-Location $projectPath

# Copiar .env.example para .env
$envExample = Join-Path $projectPath ".env.example"
$envReal = Join-Path $projectPath ".env"
if (Test-Path $envExample) {
    Copy-Item -Path $envExample -Destination $envReal -Force
    Write-Host "✅ Ambiente configurado (.env criado)" -ForegroundColor Green
}

# Instalar dependências automaticamente se as ferramentas estiverem no PATH
Write-Host "📦 Verificando dependências..." -ForegroundColor Cyan

if (Test-Path (Join-Path $projectPath "package.json")) {
    if (Get-Command npm -ErrorAction SilentlyContinue) {
        Write-Host "Instalando dependências do Node.js..." -ForegroundColor Gray
        npm install
    } else {
        Write-Host "Aviso: npm não encontrado no PATH. Pulei instalação Node." -ForegroundColor Yellow
    }
}
elseif (Test-Path (Join-Path $projectPath "requirements.txt")) {
    if (Get-Command pip -ErrorAction SilentlyContinue) {
        Write-Host "Instalando dependências do Python..." -ForegroundColor Gray
        pip install -r requirements.txt
    } else {
        Write-Host "Aviso: pip não encontrado no PATH. Pulei instalação Python." -ForegroundColor Yellow
    }
}
elseif (Test-Path (Join-Path $projectPath "go.mod")) {
    if (Get-Command go -ErrorAction SilentlyContinue) {
        Write-Host "Sincronizando dependências do Go..." -ForegroundColor Gray
        go mod tidy
    } else {
        Write-Host "Aviso: go não encontrado no PATH. Pulei sincronização Go." -ForegroundColor Yellow
    }
}

# Inicializar Git local se não houver um repositório git ativo na pasta pai
if (-not (Test-Path (Join-Path $projectPath "..\..\.git"))) {
    if (Get-Command git -ErrorAction SilentlyContinue) {
        git init
        git add .
        git commit -m "feat: setup inicial do projeto $ProjectName"
        Write-Host "✅ Repositório Git inicializado localmente" -ForegroundColor Green
    }
}

Pop-Location

Write-Host "`n🎉 Projeto '$ProjectName' criado com sucesso!" -ForegroundColor Green
Write-Host "Próximos passos:" -ForegroundColor Cyan
Write-Host "  1. Acesse o projeto: cd projects\$ProjectName" -ForegroundColor Yellow
Write-Host "  2. Edite o .env se necessário" -ForegroundColor Yellow
Write-Host "  3. Execute o comando de desenvolvimento correspondente!" -ForegroundColor Yellow
