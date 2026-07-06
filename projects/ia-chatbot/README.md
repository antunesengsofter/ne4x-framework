# Chatbot de IA

Projeto de chatbot inteligente utilizando múltiplas ferramentas de IA.

## 🚀 Tecnologias

- **Frontend**: Vue.js 3 + TypeScript
- **Backend**: Node.js + Express
- **IA**: Claude API, Gemini API
- **Banco de Dados**: SQLite (para desenvolvimento)
- **Deploy**: Vercel (frontend), Railway (backend)

## 📁 Estrutura

```
ia-chatbot/
├── src/
│   ├── components/    # Componentes Vue
│   ├── services/     # Serviços de IA
│   ├── utils/        # Utilitários
│   └── types/        # TypeScript types
├── tests/            # Testes
├── docs/             # Documentação
└── .claude/          # Configurações do Claude
```

## 🛠️ Setup

```bash
# Instalar dependências
npm install

# Configurar variáveis de ambiente
cp .env.example .env

# Rodar em desenvolvimento
npm run dev

# Testar
npm run test
```

## 🤔 Como usar

1. Escolha uma IA (Claude ou Gemini)
2. Envie mensagens na interface
3. Receba respostas inteligentes
4. Personalize conforme necessário

## 🔧 Desenvolvimento com Claude Code

```bash
# Para novas features
/plan

# Para desenvolvimento contínuo
/loop 10m /verificar-progresso

# Para revisão
/code-review --fix
```

## 📊 Funcionalidades

- [ ] Multi-IA support
- [ ] Contexto de conversa
- [ ] Personalização de respostas
- [ ] Histórico de chat
- [ ] Analytics

---

*"Unindo as melhores IAs para conversas inteligentes"*