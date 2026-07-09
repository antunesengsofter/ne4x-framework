# Guia de Configuração de Ambiente (Windows) 🚀

Este guia detalha como configurar seu ambiente de desenvolvimento para rodar e gerenciar projetos no **Projetos IA Hub** usando o sistema operacional Windows.

---

## 🛠️ Ferramentas Principais (Instalação via winget)

A maneira mais rápida e moderna de instalar as ferramentas no Windows é usando o gerenciador de pacotes nativo **winget** no PowerShell. Abra o PowerShell como Administrador e execute os comandos abaixo.

### 1. Node.js 18+ (Runtime JavaScript e CLI do Hub)
```powershell
winget install OpenJS.NodeJS.LTS
```
*Após instalar, reinicie o terminal e valide com:* `node -v` e `npm -v`

### 2. Python 3.10+ (FastAPI e Integrações de IA)
```powershell
winget install Python.Python.3.11
```
*Valide com:* `python --version` e `pip --version`

### 3. Go 1.21+ (Serviços gRPC)
```powershell
winget install GoLang.Go
```
*Valide com:* `go version`

### 4. Git (Controle de Versão)
```powershell
winget install Git.Git
```
*Valide com:* `git --version`

### 5. Docker Desktop (Para rodar serviços locais em containers)
```powershell
winget install Docker.DockerDesktop
```
*Nota: Requer WSL2 (Windows Subsystem for Linux) instalado.*

### 6. Flutter SDK (Para Mobile)
1. Instale o Flutter via winget:
   ```powershell
   winget install Flutter.SDK
   ```
2. Após o download, rode o comando para verificar se há dependências faltantes (como o Android Studio ou o SDK do Android):
   ```powershell
   flutter doctor
   ```

---

## 🗄️ Bancos de Dados locais

### PostgreSQL
1. Instalação rápida:
   ```powershell
   winget install PostgreSQL.PostgreSQL
   ```
2. Durante a instalação, defina a senha para o usuário padrão `postgres`.
3. Para criar o banco de dados do projeto:
   - Abra o terminal do PostgreSQL (psql) e execute:
     ```sql
     CREATE DATABASE projetos_ia;
     ```

### SQLite
Já vem integrado nativamente no Python, nenhuma ação adicional é necessária para usá-lo localmente.

---

## 🎯 Configuração do Hub IA

Após instalar as dependências de sistema acima:

1. **Clone o repositório:**
   ```powershell
   git clone https://github.com/antunesengsofter/projetos-ia.git
   ```

2. **Entre no diretório e configure o ambiente:**
   ```powershell
   cd projetos-ia
   cp .env.example .env
   ```
   *Edite o `.env` gerado adicionando suas credenciais e API Keys (Claude, Gemini, etc).*

3. **Instale as dependências da CLI central:**
   ```powershell
   npm install
   ```

4. **Instale globalmente o utilitário do Hub (opcional):**
   ```powershell
   npm link
   ```
   *Isso permitirá usar o comando `projetos-ia` em qualquer terminal no Windows.*

---

## 🏃 Como rodar a CLI do Hub

Após a instalação, você pode rodar os comandos no PowerShell:
```powershell
# Listar templates de tecnologias
projetos-ia list

# Ver status dos projetos criados
projetos-ia status

# Criar um novo projeto baseado em um template
projetos-ia create python-fastapi meu-novo-app
```