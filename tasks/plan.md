# Plano de implementação do NE4X SaaS 2.0

Este roteiro reconstrói a atualização a partir do esquema base 001–005 e orienta o corte nas instalações existentes. A [especificação](../docs/especificacoes/ne4x-saas-2.0/00-spec-principal.md) define o comportamento. A [lista de tarefas](todo.md) contém a ordem, os caminhos e as verificações. O [épico](../docs/stories/NE4X-SAAS-2.0/EPIC.md) guarda as evidências por etapa.

## Decisões de design

- A identidade pertence à empresa. Login usa código, e-mail e senha, com código preenchido em host cadastrado.
- O kernel valida identidade, plano, política de rota, escopo e CSRF antes de chamar o controlador. Repositórios recebem a empresa do contexto validado e mantêm os filtros do recurso.
- O modelo usa papéis por empresa, permissão por módulo e ação e propriedade nas conversas. Artigos, contatos e assinaturas são compartilhados dentro da empresa conforme a permissão.
- As operações da plataforma ficam na CLI. A administração da própria empresa usa o painel e a API. Integrações têm credenciais por serviço e empresa.
- Migrações avançam em ordem e preservam dados já cadastrados. Os diagnósticos precedem o DDL de integridade. O corte exige homologação antes de aplicar a política às integrações existentes.

## Ordem de trabalho

- **Fundação.** T01 a T03.
- **Entrada e identidade.** T04 a T06.
- **Administração e propriedade.** T07 a T09.
- **Dados e credenciais de serviço.** T10 a T12.
- **Operação e desempenho.** T13 a T16.
- **Homologação e corte.** T17 a T22.

Implemente cada tarefa com seus contratos e sua verificação antes de avançar. Mantenha sequenciais as migrações e as mudanças no mesmo fluxo de identidade. A análise de exemplos, a revisão visual e os ensaios de restauração podem ser paralelos quando usam ambientes separados.

## Execução e evidências

Use `APP_ENV=testing` e duas bases descartáveis com prefixo `ne4x_saas_verificacao_`. Configure a conexão de cada base antes de rodar `php bin/migrador.php migrar`. Rode `npm test` na primeira e `php tests/teste_acesso_saas_mysql.php` na segunda. Use `NE4X_PHP` para selecionar o binário executado por npm. Valide também `npm run lint`, `npm run typecheck` e `npm run build`.

Para cada verificação, registre versão do código, ambiente, comando, resultado e cenário coberto. Preserve a distinção entre resultados do Apache local e resultados da hospedagem de destino. A [tabela de desempenho](../docs/relatorios/engenharia-reversa-saas/07-desempenho.md) registra a distribuição sintética e o custo SQL já observado.

## Condições pendentes para o corte

- Obter cópia legada representativa e autorizada, com plano de restauração ensaiado.
- Verificar hospedagem, proxy, caminho SSE e integrações no ambiente de destino.
- Comparar com a versão anterior sob condições equivalentes e verificar a interface com tecnologia assistiva.
- Decidir o corte com a evidência completa das tarefas T17–T22.
