# Documentação do Hub de Projetos de IA

Bem-vindo à central de documentação do Hub de Projetos de IA. Aqui você encontra todos os guias necessários para começar e dominar o ecossistema.

## 📚 Documentação por Público

### Para Desenvolvedores Junior
- [**Manual do Desenvolvedor Junior**](./MANUAL_DESENVOLVEDOR_JUNIOR.md) - Guia completo para iniciantes
- [**Guia Rápido de Referência**](./QUICK_REFERENCE.md) - Comandos essenciais em um só lugar

### Para Desenvolvedores Senior
- [**Guia Técnico Detalhado**](./GUIA_TECNICO_DETALHADO.md) - Arquitetura e implementação técnica
- [**Skills Guide**](./SKILLS_GUIDE.md) - Guia completo de skills e agents

### Para Todos
- [**Troubleshooting Guide**](./TROUBLESHOOTING_GUIDE.md) - Soluções para problemas comuns
- [**Setup Guide**](./setup.md) - Configuração inicial do ambiente

## 🎯 Como Usar esta Documentação

### 1. Primeiros Passos
Se você está começando agora:
1. Leia o [Manual do Desenvolvedor Junior](./MANUAL_DESENVOLVEDOR_JUNIOR.md)
2. Consulte o [Guia Rápido](./QUICK_REFERENCE.md) para referência rápida
3. Siga o [Setup Guide](./setup.md) para configurar tudo

### 2. Desenvolvimento Diário
Para o dia a dia:
- Use o [Guia Rápido](./QUICK_REFERENCE.md) para lembrar comandos
- Consulte o [Skills Guide](./SKILLS_GUIDE.md) para usar as skills
- Verifique o [Troubleshooting](./TROUBLESHOOTING_GUIDE.md) quando encontrar erros

### 3. Arquitetura e Design
Para entender como funciona:
- [Guia Técnico Detalhado](./GUIA_TECNICO_DETALHADO.md) - Técnicamente detalhado
- [STACK.md](../STACK.md) - Visão geral das stacks

## 📖 Tópicos Principais

### Tecnologias
- **Python FastAPI**: APIs com IA integrada
- **Go gRPC**: Serviços de alto desempenho
- **Vue.js 3**: Frontend reativo
- **Flutter**: Mobile nativo
- **Node.js CLI**: Ferramentas de linha de comando

## 📁 Diferença entre Templates

O Hub organiza seus templates em duas categorias distintas para otimizar o reaproveitamento:

- **`templates/` (Stack Templates):** São esqueletos tecnológicos puros e mínimos (Python FastAPI, Go gRPC, Vue.js, Flutter, CLI). Servem como base de infraestrutura e arquitetura de código de cada tecnologia.
- **`project-templates/` (Project Templates):** São projetos completos mapeados por domínio funcional ou de negócios (CRM Light, Atendimento WhatsApp, ERP Core, Chatbot com Banco Vetorial). Eles são construídos em cima das stacks contidas na pasta `templates/` e organizados por tamanho do projeto (Small, Medium, Large).

### IA e Automação
- **Claude Code**: Desenvolvimento assistido
- **AY CLI**: Gerenciamento de pacotes
- **Skills**: Extensões de funcionalidade
- **Agents**: Assistentes inteligentes

### DevOps
- **Docker**: Containerização
- **GitHub Actions**: CI/CD
- **Git**: Controle de versão
- **Monitoramento**: Métricas e logs

## 🚒 Fluxo de Aprendizado

```mermaid
graph TD
    A[Instalar Ferramentas] --> B[Clonar Projeto]
    B --> C[Escolher Template]
    C --> D[Configurar Ambiente]
    D --> E[Rodar Primeiro Projeto]
    E --> F[Aprender Skills]
    F --> G[Contribuir Projetos]
    G --> H[Criar Próprios Templates]
```

## 📅 Cronograma Sugerido

### Semana 1: Básico
- [ ] Instalar ferramentas
- [ ] Configurar ambiente
- [ ] Criar projeto Python
- [ ] Rodar projeto localmente

### Semana 2: Aprofundando
- [ ] Aprender skills básicas
- [ ] Criar projeto Vue.js
- [ ] Entender CI/CD básico
- [ ] Fazer primeiro commit

### Semana 3: Especialização
- [ ] Escolher uma stack principal
- [ ] Aprender skills avançadas
- [ ] Contribuir em projetos existentes
- [ ] Criar próprio template

## 🤔 Qual Ler Primeiro?

| Se você... | Leia primeiro... |
|-----------|-----------------|
| É iniciante em IA | Manual do Desenvolvedor Junior |
| Já sabe programar | Guia Rápido de Referência |
| Quer entender a arquitetura | Guia Técnico Detalhado |
| Está com problemas | Troubleshooting Guide |

## 📞 Precisando de Ajuda?

1. **Checklist rápido**: Verifique o [Quick Reference](./QUICK_REFERENCE.md)
2. **Problemas técnicos**: Consulte o [Troubleshooting](./TROUBLESHOOTING_GUIDE.md)
3. **Dúvidas gerais**: Leia o manual do junior
4. **Arquitetura**: Veja o guia técnico

## 📝 Contribuindo com a Documentação

Se encontrou algo faltando ou pode melhorar:
1. Edite o arquivo correspondente
2. Adicione exemplos claros
3. Documente suas soluções
4. Faça um Pull Request

## 🔗 Links Úteis

- [Claude Code Documentation](https://docs.claude.com)
- [AY CLI Documentation](https://docs.ay-claude.com)
- [Vue.js Guide](https://vuejs.org/guide)
- [Flutter Documentation](https://flutter.dev/docs)
- [FastAPI Tutorial](https://fastapi.tiangolo.com/tutorial)

---

*"Documentação bem feita é o melhor investimento da equipe!"*