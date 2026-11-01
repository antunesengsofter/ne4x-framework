<#
.SYNOPSIS
    Script de automação local para publicação de versões e releases do Ne4x Framework.

.DESCRIPTION
    1. Valida o status do repositório Git.
    2. Executa a suíte de testes do framework (php testes/executar_todos.php).
    3. Calcula ou recebe a nova versão SemVer.
    4. Cria a tag anotada e faz push para o GitHub, disparando a GitHub Action de Release.

.PARAMETER Version
    Versão explícita (ex: "v1.3.0" ou "1.3.0").

.PARAMETER Type
    Tipo de incremento caso Version não seja informada: "patch" (padrão), "minor" ou "major".

.PARAMETER SkipTests
    Pula a execução da suíte de testes (não recomendado para produção).

.PARAMETER DryRun
    Apenas simula os passos sem criar ou enviar a tag.
#>

[CmdletBinding()]
param (
    [Parameter(Position = 0)]
    [string]$Version = "",

    [Parameter(Position = 1)]
    [ValidateSet("patch", "minor", "major")]
    [string]$Type = "patch",

    [switch]$SkipTests,
    [switch]$DryRun,
    [switch]$Force
)

$ErrorActionPreference = "Stop"

Write-Host "`n🚀 [Ne4x Framework] Assistente de Publicação de Versões" -ForegroundColor Cyan
Write-Host ("-" * 60) -ForegroundColor DarkGray

# 1. Verificar se estamos na raiz de um repositório git
try {
    $null = git rev-parse --is-inside-work-tree
} catch {
    Write-Error "Este script deve ser executado dentro da raiz do repositório Ne4x Framework."
    exit 1
}

# 2. Verificar se há alterações não commitadas
$status = git status --porcelain
if ($status -and -not $Force) {
    Write-Warning "⚠️ Existem alterações locais não commitadas no repositório:"
    git status -s
    Write-Host "`nPor segurança, faça commit ou stash de suas alterações antes de lançar uma nova versão (ou use -Force)." -ForegroundColor Yellow
    exit 1
}

# 3. Execução dos testes
if (-not $SkipTests) {
    Write-Host "`n🧪 Executando suíte de testes automatizados do Ne4x..." -ForegroundColor Green
    $testResult = & php testes/executar_todos.php
    $testExitCode = $LASTEXITCODE

    if ($testExitCode -ne 0) {
        Write-Host "`n❌ A suíte de testes falhou! A publicação de release foi cancelada." -ForegroundColor Red
        exit 1
    }
    Write-Host "✅ Todos os testes passaram com 100% de sucesso!" -ForegroundColor Green
} else {
    Write-Warning "⚠️ Pulando suíte de testes conforme solicitado (--SkipTests)."
}

# 4. Determinação da versão
$targetTag = ""
if ($Version) {
    if (-not $Version.StartsWith("v")) {
        $targetTag = "v$Version"
    } else {
        $targetTag = $Version
    }
} else {
    $lastTag = ""
    try {
        $lastTag = (git describe --tags --abbrev=0 2>$null).Trim()
    } catch {}

    if (-not $lastTag) {
        $lastTag = "v1.2.0"
    }

    Write-Host "📌 Última versão encontrada: $lastTag" -ForegroundColor Magenta

    $clean = $lastTag.TrimStart("v")
    $parts = $clean.Split(".")
    [int]$major = if ($parts.Length -ge 1) { [int]$parts[0] } else { 1 }
    [int]$minor = if ($parts.Length -ge 2) { [int]$parts[1] } else { 2 }
    [int]$patch = if ($parts.Length -ge 3) { [int]$parts[2] } else { 0 }

    switch ($Type) {
        "major" { $major++; $minor = 0; $patch = 0 }
        "minor" { $minor++; $patch = 0 }
        "patch" { $patch++ }
    }

    $targetTag = "v$major.$minor.$patch"
    Write-Host "🏷️ Nova versão calculada ($Type): $targetTag" -ForegroundColor Cyan
}

# 5. Verificar se a tag já existe
$tagExists = git tag -l $targetTag
if ($tagExists) {
    Write-Error "A tag $targetTag já existe neste repositório. Escolha uma versão superior."
    exit 1
}

# 6. Modo DryRun ou Execução Real
if ($DryRun) {
    Write-Host "`n🔍 [DRY-RUN] Simulação concluída com sucesso. A tag que seria criada é: $targetTag" -ForegroundColor Yellow
    exit 0
}

Write-Host "`n📦 Criando tag anotada: $targetTag..." -ForegroundColor Cyan
git tag -a $targetTag -m "Release $targetTag"

Write-Host "📡 Enviando tag para o GitHub (origin)..." -ForegroundColor Cyan
git push origin $targetTag

Write-Host "`n🎉 SUCESSO! A tag $targetTag foi enviada para o GitHub." -ForegroundColor Green
Write-Host "A GitHub Action iniciará os testes nos servidores do GitHub e publicará a Release oficial automaticamente." -ForegroundColor White
Write-Host "Acompanhe em: https://github.com/antunesengsofter/ne4x-framework/actions" -ForegroundColor Cyan
