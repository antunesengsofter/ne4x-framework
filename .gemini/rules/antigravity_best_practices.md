# Boas Práticas e Protocolos do Antigravity — ne4x-framework

Este documento define os princípios operacionais mandatórios para o motor e para os agentes do **Google Antigravity** ao executarem tarefas no repositório.

---

## 1. Princípio da Revelação Progressiva (Progressive Disclosure)

- **Preservação de Contexto:** Não carregue nem leia arquivos volumosos na íntegra sem necessidade. Use visualização cirúrgica com intervalos de linhas (`StartLine`/`EndLine`) quando o arquivo for grande.
- **Skills sob Demanda:** As habilidades registradas em `.agents/skills.json` e localizadas em `.gemini/skills/` só devem ter seus arquivos `SKILL.md` lidos quando a tarefa atual for diretamente associada ao escopo da skill.

---

## 2. Protocolo de Verificação (Evidence Before Assertions)

- **Comprovação Obrigatória:** O agente é estritamente proibido de declarar uma tarefa concluída, um bug corrigido ou um teste passando sem executar comandos no terminal e inspecionar os resultados reais.
- **Transparência de Falhas:** Se um comando falhar, capture a mensagem exata de erro, analise a causa raiz e execute a correção de forma sistemática.

---

## 3. Prevenção de Alucinação e Rigor Técnico

- **Sem Bibliotecas Fantasmas:** Nunca adicione imports ou invoque funções/classes sem verificar se a dependência existe no projeto ou na documentação oficial.
- **Fontes Oficiais:** Em caso de dúvida sobre sintaxe de bibliotecas ou ferramentas externas, recorra à documentação oficial ou ferramentas de busca de docs técnicos.

---

## 4. Comunicação e Formatação de Links

- **Links Clicáveis:** Sempre referencie arquivos locais, classes e scripts através de links markdown formatados com o esquema `file:///` e barras normais `/` (ex: `[exemplo](file:///c:/Users/Antunes/Herd/ne4x-framework/exemplo.php)`).
- **Linguagem:** Mantenha a comunicação em Português do Brasil (PT-BR) com foco em clareza, concisão e alta densidade técnica.
