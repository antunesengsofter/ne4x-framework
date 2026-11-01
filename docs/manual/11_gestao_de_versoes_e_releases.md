# Módulo 11: Gestão de Versões e Releases Automatizadas 🏷️

> **Propósito:** Entender como funciona o ciclo de vida de versões (SemVer), as esteiras de CI/CD do GitHub Actions e como publicar novas releases do **ne4x-framework** com segurança e zero dor de cabeça.

---

## 1. O que é Versionamento Semântico (SemVer)?

O Ne4x Framework segue a especificação internacional do **Semantic Versioning 2.0.0**:

$$\text{v}\underbrace{\text{MAJOR}}_{1}\text{.}\underbrace{\text{MINOR}}_{3}\text{.}\underbrace{\text{PATCH}}_{0}$$

- **MAJOR (ex: 2.0.0):** Mudanças incompatíveis com versões anteriores (breaking changes na API, remoção de métodos públicos).
- **MINOR (ex: 1.3.0):** Adição de novas funcionalidades com retrocompatibilidade garantida (novos módulos, novos filtros de template, novos adaptadores).
- **PATCH (ex: 1.2.1):** Correções de bugs, pequenas melhorias de performance ou documentação mantendo 100% de compatibilidade.

---

## 2. Como Funciona a Automação no GitHub

Você não precisa criar releases manualmente preenchendo formulários na web se não quiser. O repositório conta com duas automações ativas:

```
                                  ┌───────────────────────────────┐
                                  │ Qualquer Push na branch main  │
                                  └───────────────┬───────────────┘
                                                  │
                                                  ▼
                                  ┌───────────────────────────────┐
                                  │  CI/CD Contínuo (ci-cd.yml)   │
                                  │  - Valida PHP 8.2 & PHP 8.3   │
                                  │  - Executa 13 suítes testes   │
                                  └───────────────────────────────┘

                 NOVA RELEASE (3 CAMINHOS DISPONÍVEIS)
                 ═════════════════════════════════════
  [Caminho 1: Web]             [Caminho 2: Script]             [Caminho 3: Git Tag]
Aba Actions no GitHub         ./bin/release.ps1 -Type minor    git tag -a v1.3.0 -m "..."
  (Botão Run Workflow)          (Valida e envia tag)           git push origin v1.3.0
           │                             │                                │
           └─────────────────────────────┼────────────────────────────────┘
                                         │
                                         ▼
                         ┌───────────────────────────────┐
                         │   Release Workflow no GitHub  │
                         │          (release.yml)        │
                         ├───────────────────────────────┤
                         │ 1. Executa Quality Gate PHP   │
                         │ 2. Garante a Tag no Git       │
                         │ 3. Gera Changelog Automático  │
                         │ 4. Cria Release Oficial       │
                         └───────────────────────────────┘
```

---

## 3. Os 3 Caminhos para Lançar uma Nova Versão

### Caminho 1: Pela Interface Web do GitHub (1 Clique)
Ideal para quando você terminou o trabalho e quer disparar a release sem abrir o terminal:
1. Acesse o repositório no GitHub: [ne4x-framework/actions](https://github.com/antunesengsofter/ne4x-framework/actions).
2. Na barra lateral esquerda, clique em **"Release - Ne4x Framework"**.
3. No banner à direita, clique no botão **"Run workflow"**.
4. Você pode:
   - Informar uma versão específica no campo `versao` (ex: `v1.3.0`); OU
   - Deixar o campo em branco e selecionar o `tipo_incremento` (`patch`, `minor`, `major`).
5. Clique em **"Run workflow"**. O GitHub Actions executará os testes e publicará a Release sozinho!

---

### Caminho 2: Pelo Terminal via Script Local de Apoio (Recomendado no dia a dia)
O framework oferece um assistente pronto que verifica se seu repositório está limpo, roda os testes locais e sobe a tag:

#### No Windows (PowerShell):
```powershell
# Incrementa patch automaticamente (ex: v1.2.0 -> v1.2.1):
.\bin\release.ps1

# Incrementa minor (ex: v1.2.0 -> v1.3.0):
.\bin\release.ps1 -Type minor

# Define versão exata:
.\bin\release.ps1 -Version "1.3.0"

# Apenas simula sem enviar nada (Dry-run):
.\bin\release.ps1 -Type minor -DryRun
```

#### No Linux / macOS / Bash:
```bash
./bin/release.sh --type minor
# ou
./bin/release.sh --version 1.3.0
```

---

### Caminho 3: Via Linha de Comando Pura do Git
Se você prefere comandos nativos do Git:
```bash
# 1. Garanta que seus commits estão na branch main e sincronizados
git checkout main
git pull origin main

# 2. Crie a tag anotada
git tag -a v1.3.0 -m "Release v1.3.0"

# 3. Envie a tag para o GitHub
git push origin v1.3.0
```
Assim que a tag chega ao GitHub, o workflow `.github/workflows/release.yml` é acionado automaticamente.

---

## 4. O Quality Gate: Testes Obrigatórios

> [!IMPORTANT]
> **Nenhuma release é publicada se os testes falharem.**  
> O pipeline executa `php testes/executar_todos.php` em um runner limpo em duas versões do PHP (8.2 e 8.3). Se qualquer uma das 13 suítes de teste falhar, o GitHub cancela a publicação imediatamente, garantindo que versões quebradas nunca cheguem a clientes ou ambientes de produção.

---

## 5. Como o Changelog é Gerado

As notas de versão são geradas automaticamente pelo GitHub utilizando o padrão de **Commits Convencionais**:
- `feat:` Funcionalidades novas (aparecem em destaque no changelog).
- `fix:` Correções de bugs.
- `perf:` Melhorias de performance.
- `docs:` Atualizações de manuais e documentação.
- `refactor:` Melhorias estruturais de código.

A Release inclui o link com a comparação completa de código entre a versão anterior e a nova versão.
