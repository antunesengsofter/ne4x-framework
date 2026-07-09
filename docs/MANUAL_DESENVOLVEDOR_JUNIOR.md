# Manual do Desenvolvedor Junior
# Guia Completo para o Hub de Projetos de IA

Bem-vindo ao manual do desenvolvedor junior! Este guia vai te ajudar a começar com o Hub de Projetos de IA, mesmo que você seja iniciante em algumas tecnologias.

## 🎯 O que é o Hub de Projetos de IA?

É um lugar especial onde temos vários projetos de IA usando diferentes tecnologias como:
- **Python** com FastAPI (para criar APIs)
- **Go** (para serviços rápidos)
- **Vue.js** (para sites web)
- **Flutter** (para aplicativos mobile)
- **Node.js** (para ferramentas de linha de comando)

## 🚀 Como Começar - Passo a Passo

### Passo 1: Instalar as Ferramentas Necessárias

#### 1.1 Git
```bash
# Verificar se o Git está instalado
git --version

# Se não estiver, baixe de: https://git-scm.com/download/win
```

#### 1.2 Node.js
```bash
# Baixe de: https://nodejs.org/
# Escolha a versão LTS (Long Term Support)

# Verificar se instalou
node --version
npm --version
```

#### 1.3 Python
```bash
# Baixe de: https://python.org/
# Marque a opção "Add Python to PATH"

# Verificar se instalou
python --version
pip --version
```

#### 1.4 Go (opcional)
```bash
# Baixe de: https://golang.org/
# Verificar se instalou
go version
```

#### 1.5 Flutter (opcional)
```bash
# Baixe de: https://flutter.dev/
# Descompacte e adicione ao PATH
# Verificar se instalou
flutter doctor
```

### Passo 2: Configurar o Ambiente

#### 2.1 Clonar o Repositório
```bash
# Abra o terminal (PowerShell ou Git Bash)
# Vá para onde quer salvar os projetos
cd C:\Users\Antunes\Herd

# Clone o repositório
git clone https://github.com/antunes/projetos-ia.git

# Entre na pasta do projeto
cd projetos-ia
```

#### 2.2 Instalar os Plugins do Claude Code
```bash
# Instale os plugins necessários
claude plugin install skill-creator@claude-plugins-official
claude plugin install superpowers@claude-plugins-official
claude plugin install claudemem
claude plugin install frontend-design@claude-plugins-official
```

#### 2.3 Configurar o Ambiente
```bash
# Copie o arquivo de configuração
cp .env.example .env

# Abra o .env com um editor de texto (como VS Code)
# Adicione suas chaves de API (se tiver)
```

### Passo 3: Escolher um Template para Começar

#### 3.1 Templates Disponíveis
| Template | Tecnologia | Para que serve? | Dificuldade |
|----------|-----------|----------------|-------------|
| python-fastapi | Python | Criar APIs com IA | ⭐⭐ |
| go-grpc | Go | Serviços muito rápidos | ⭐⭐⭐ |
| vue-web | Vue.js | Criar sites modernos | ⭐⭐ |
| flutter-mobile | Flutter | Apps para celular | ⭐⭐⭐ |
| cli-tool | Node.js | Ferramentas de linha de comando | ⭐ |

#### 3.2 Criar seu Primeiro Projeto

Você pode criar um novo projeto a partir de qualquer template usando a CLI nativa do hub:

```bash
# Método 1: Usando a CLI do Hub diretamente
node index.js create python-fastapi meu-primeiro-projeto

# Método 2: Usando o script PowerShell (Windows)
.\scripts\init-project.ps1 -Template python-fastapi -ProjectName meu-primeiro-projeto

# Método 3: Usando o script Bash (Linux/macOS)
./scripts/init-project.sh python-fastapi meu-primeiro-projeto
```

## 🛠️ Seu Primeiro Projeto (Python FastAPI)

### Estrutura do Projeto

Ao criar o projeto, você verá esta estrutura limpa e funcional:
```
meu-primeiro-projeto/
├── src/
│   ├── config.py     # Configuração de variáveis com Pydantic
│   ├── models/       # Configuração e base de Banco de Dados
│   │   ├── base.py
│   │   └── __init__.py
│   └── routes/       # Rotas e controladores da API
│       ├── api.py
│       └── __init__.py
├── tests/            # Testes automatizados com pytest
│   ├── test_main.py
│   └── __init__.py
├── Dockerfile        # Configuração para rodar em container Docker
├── requirements.txt  # Lista de dependências Python
├── .env.example      # Exemplo de configurações de ambiente
└── README.md         # Documentação de uso do template
```

### Rodar o Projeto
```bash
# Entrar na pasta do projeto criado
cd projects/meu-primeiro-projeto

# Instalar dependências
pip install -r requirements.txt

# Rodar o servidor FastAPI localmente
python main.py
```

### Verificar se Funcionou
1. Abra o navegador
2. Acesse `http://localhost:8000`
3. Você deve ver a resposta JSON: `{"mensagem": "Bem-vindo ao template Python FastAPI + AI..."}`
4. Acesse `http://localhost:8000/docs` para ver a documentação interativa (Swagger) do seu template!

## 📚 Como Usar as Skills e Agents

### O que são Skills?
Skills são "superpoderes" que o Claude Code usa para ajudar você. Cada skill é especial em algo específico.

#### Skills Importantes para Iniciantes

##### 1. API Design Principles
```bash
# Use para criar APIs bem feitas
@api-design-principles
```

**Exemplo de uso:**
```
Quero criar uma API para gerenciar usuários. Ajude-me a projetar os endpoints.
```

##### 2. Unit Test Generation
```bash
# Use para criar testes automáticos
@unit-testing-test-generate
```

**Exemplo de uso:**
```
Meu código está aqui. Crie testes unitários para ele.
```

##### 3. AI Engineering Toolkit
```bash
# Use para melhorar prompts de IA
@ai-engineering-toolkit
```

**Exemplo de uso:**
```
Avalie este prompt: "Crie um programa em Python que some dois números"
```

### O que são Agents?
Agents são "assistentes inteligentes" que podem fazer tarefas específicas por você.

#### Agents Disponíveis

##### 1. Agent Orchestrator
```bash
# Orquestra múltiplos agentes
@agent-orchestrator
```

**Exemplo de uso:**
```
Eu preciso criar um sistema completo de login. Quero que você coordene as tarefas.
```

##### 2. Agent Browser
```bash
# Para navegação web
@agent-browser
```

**Exemplo de uso:**
```
Navegue até o site do Python e me mostre a documentação de listas.
```

### Usando Bundles (Pacotes)
Bundles são grupos de skills pré-configuradas para tarefas específicas.

#### Bundle Full Stack (Recomendado)
```bash
# Carrega as skills para desenvolvimento completo
./scripts/manage-skills.sh bundle full-stack
```

#### Bundle Mobile
```bash
# Para apps mobile
./scripts/manage-skills.sh bundle mobile-development
```

## 🔧 Guia de Boas Práticas

### 1. Git e Versionamento
```bash
# Verificar status
git status

# Adicionar arquivos
git add .

# Fazer commit
git commit -m "feat: adicionar funcionalidade de login"

# Enviar para GitHub
git push origin main
```

### 2. Código Limpo
- Use nomes descritivos para variáveis
- Comente seu código
- Siga o padrão do projeto
- Faça testes sempre que possível

### 3. Documentação
- Leia os README.md dos projetos
- Documente suas alterações
- Pergunte se não entender algo

## 🚀 Próximos Passos Após Dominar o Básico

### 1. Aprofunde em uma Tecnologia
Escolha uma das stacks e se torne especialista:
- **Python**: Aprenda mais sobre IA e machine learning
- **Vue.js**: Aprenda sobre estados e components
- **Flutter**: Aprenda sobre widgets e state management

### 2. Contribua com o Projeto
```bash
# Encontre um projeto para melhorar
cd projects/python-api

# Faça suas alterações
git add .
git commit -m "feat: melhorar endpoint de login"

# Crie um Pull Request
```

### 3. Crie seu próprio Template
```bash
# Use o skill-creator
@skill-creator

# Crie um template para o seu tipo de projeto favorito
```

## 🆘 Precisando de Ajuda?

### 1. Verifique a Documentação
- Leia este manual novamente
- Consulte o README.md do projeto
- Veja a documentação específica da stack

### 2. Use o Claude Code
```bash
# Pergunte diretamente ao Claude
Como criar uma API em Python FastAPI para usuários?

# Combine com skills
@api-design-principles
Como criar endpoints seguros para usuários?
```

### 3. Comunidade
- Pergunte para os colegas de equipe
- Documente suas dúvidas e soluções
- Compartilhe o que aprendeu

## 📊 Checklist para Começar

- [ ] Instalar Git
- [ ] Instalar Node.js
- [ ] Instalar Python
- [ ] Clonar o repositório
- [ ] Instalar plugins do Claude Code
- [ ] Configurar .env
- [ ] Criar primeiro projeto
- [ ] Rodar o projeto localmente
- [ ] Fazer primeira alteração
- [ ] Enviar para Git

## 🎉 Parabéns!

Você completou o básico! Agora é só praticar e explorar o mundo da IA. Lembre-se:

- **Ninguém nasce sabendo**
- **Erros são parte do aprendizado**
- **Pergunte sempre que precisar**
- **Compartilhe seu conhecimento**

---

*"O importante é começar. O resto vem com a prática!"*