# NE4X SaaS 2.0 — Especificação de acesso

Consulte o [plano de implementação](../../../tasks/plan.md) para a sequência de entrega e a evidência exigida para a homologação.

## Contratos implementados

| ID | Requisito | Comportamento |
|---|---|---|
| FR-01 | Login por empresa | O login recebe empresa, e-mail e senha. Se o host estiver cadastrado, o código de empresa é preenchido ou inferido. O login rejeita código incompatível. |
| FR-02 | Acesso por ação | O kernel resolve a rota, consulta a conta ativa, cruza plano e permissões, verifica escopo do PAT e CSRF de sessão e só então chama a ação. |
| FR-03 | Administração da própria empresa | A API lista e cadastra usuários e papéis, altera conta comum, renomeia papel comum e substitui atribuições ou permissões. O papel inicial fica reservado à CLI. |
| FR-04 | Conversas privadas | Criação, consulta e interação são vinculadas ao usuário autenticado. Uma conversa existente sem proprietário exige atribuição pela CLI. |
| FR-05 | Integrações e workers | Webhook HMAC em chave exclusiva por empresa. O cron drena somente sua empresa. MCP HTTP, catálogo e Gateway de IA têm escopos de serviço distintos. O worker instala e restaura o contexto por tarefa. |
| FR-06 | Revogação | PAT revogado falha no próximo uso. O logout JWT registra o identificador criptográfico do token até o vencimento. |
| FR-07 | Ciclo da empresa na plataforma | A CLI suspende ou reativa a empresa de forma idempotente e grava a transição com auditoria. Durante a suspensão, os acessos novos são recusados e as tarefas pendentes aguardam retomada. |
| NFR-01 | Runtime leve | PHP nativo e PDO. Busca de rotas estáticas por método e caminho. As permissões atuais são lidas em lote. |
| NFR-02 | Migração gradual | Migrações incrementais e versão anterior do schema preservada. Dados sem vínculo permanecem fora do novo fluxo privado. |

## Fluxo HTTP

```mermaid
flowchart LR
    R[Requisição] --> T[Resolução de rota]
    T --> P[Política declarada]
    P --> I[Validação da identidade e da empresa]
    I --> A[Plano, permissões, escopos e CSRF]
    A --> C[Controlador]
    C --> D[Persistência com escopo da empresa]
    C --> V[Resposta HTML ou JSON]
```

Rotas sem política são recusadas no kernel. Para o painel e as rotas protegidas com sessão, as respostas privadas têm `Cache-Control: private, no-store`. A rota de saúde testa a conectividade MySQL e expõe apenas o estado operacional.

Os tipos de identidade são sessão web, JWT, PAT e credencial de integração. As permissões de um papel são representadas por nomes `modulo.recurso.acao`. Uma operação recebe empresa do contexto validado. Nas consultas de conversas, a seleção exige empresa e proprietário. A credencial do cron possui um escopo de serviço independente das credenciais pessoais.

## Estados e falhas

- APIs retornam 401 quando faltam credenciais, 403 quando a política recusa, 404 quando a conversa visível não existe, 405 para método incompatível e 409 para conflitos de administração.
- Páginas privadas redirecionam visitantes para o login. Formulários de sessão enviam CSRF.
- Quando a empresa ou o plano fica indisponível para autorização, a requisição protegida falha.
- O catálogo da CLI mostra a política de cada rota e o número de rotas indisponíveis.
- Manter as chaves de sessão e integração fora do código versionado.

## Cortes subsequentes

- [x] Vincular MCP HTTP e Gateway IA a credenciais de serviço. No MCP HTTP, divulgar e executar somente operações de leitura da lista permitida.
- [x] Separar cache de catálogo por empresa e reservar cota mensal de forma atômica no MySQL.
- [x] Conciliar a reserva quando o provedor confirma o total, de forma idempotente, na resposta síncrona ou no SSE. Ausência de confirmação mantém a reserva estimada.
- [ ] Verificar desconexão e carga SSE na homologação.
- [ ] Separar casos de uso restantes da persistência, com integridade composta e auditoria estruturada.
- [x] Isolar as chaves administrativas e o cache de modelos por empresa.
- [x] Exibir indicadores da própria empresa filtrados pelas permissões.
- [x] Paginar papéis e carregar os vínculos vigentes na edição. Os formulários enviam a versão recebida e rejeitam edições concorrentes obsoletas com HTTP 409. A renomeação envia o nome anterior pelo mesmo motivo.
- [ ] Verificar acessibilidade em navegador e completar a gestão operacional.
- [ ] Executar benchmarks HTTP com carga, migração sobre cópia legada e ensaio de recuperação.
