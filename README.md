# Projetos de IA

Hub centralizado para projetos de Inteligência Artificial utilizando diversas ferramentas e plataformas.

## Stack Tecnológica

### Backend
- **Go** - APIs e serviços de alta performance
- **Python FastAPI** - APIs REST e machine learning
- **PostgreSQL** - Banco de dados relacional principal
- **SQLite** - Banco de dados leve para desenvolvimento e testes

### Frontend
- **Vue.js** - Framework JavaScript reativo
- **Vanilla JavaScript** - Scripts puros para funcionalidades específicas
- **HTML/CSS** - Estrutura e estilização
- **Tailwind CSS** - Framework CSS utility-first

### Mobile
- **Flutter** - Desenvolvimento cross-platform (Android/iOS)

### Infraestrutura
- **Debian 12** - Sistema operacional servidor
- **Git/GitHub** - Controle de versão e colaboração

## Estrutura do Projeto

```
projetos-ia/
├── .opencode/          # Configuração do opencode
├── index.js            # Ponto de entrada principal
├── package.json        # Configurações do projeto
├── README.md           # Esta documentação
└── .gitignore          # Arquivos ignorados pelo Git
```

## Como Usar

### Preparar Ambiente
```bash
# Clonar o repositório
git clone https://github.com/antunesengsofter/projetos-ia.git
cd projetos-ia

# Instalar dependências (se necessário)
npm install
```

### Executar Projeto
```bash
# Modo produção
npm start

# Modo desenvolvimento (com hot reload)
npm run dev
```

### Usar Opencode
```bash
# No diretório do projeto
opencode
```

## Comandos Úteis Git

```bash
# Ver status do repositório
git status

# Criar nova branch
git checkout -b feature/nome-da-feature

# Salvar alterações
git add .
git commit -m "feat: descrição da alteração"

# Enviar para GitHub
git push origin feature/nome-da-feature

# Buscar atualizações
git pull origin main
```

## Contribuição

1. Fork o projeto
2. Crie uma branch (`git checkout -b feature/nova-feature`)
3. Commit suas alterações (`git commit -m 'feat: adicionar nova feature'`)
4. Push para a branch (`git push origin feature/nova-feature`)
5. Abra um Pull Request

## Licença

ISC