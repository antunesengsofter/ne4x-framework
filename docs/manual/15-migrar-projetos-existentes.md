# Migração da fundação NE4X SaaS

Use um banco de homologação com cópia autorizada. Faça backup do código e do banco antes de migrar.

1. Aponte o servidor web para `public_html`. Verifique também o `DocumentRoot` das instalações antigas do Laragon e cPanel.
2. Configure um `JWT_SECRET` aleatório com pelo menos 32 bytes. Configure a empresa CMS pública com `NE4X_CMS_PUBLIC_COMPANY`.
3. No banco já migrado até a versão 013, rode `php bin/ne4x.php integridade:verificar` antes do corte de integridade. O migrador interrompe a versão 014 se detectar vínculos de acesso incompatíveis. Antes da versão 017, execute também `php bin/ne4x.php integridade:verificar --dominio`. A migração aborta antes do DDL se houver referências de domínio incompatíveis. Corrija a origem de cada referência em uma cópia autorizada, valide o vínculo com a empresa e rode novamente o diagnóstico. Planeje uma janela sem escritas para aplicar as chaves compostas em CRM, ERP, CMS, IA e Trader. As chaves bloqueiam a exclusão física de registros ainda referenciados, inclusive por filhos excluídos logicamente. Em uma instalação limpa, siga com os comandos abaixo.

   Rode `php bin/ne4x.php ambiente:verificar`, `php bin/migrador.php migrar` e `php bin/ne4x.php rotas:auditar`.
4. Em uma empresa já cadastrada, execute `php bin/ne4x.php empresa:administrador-inicial acme "Nome" admin@example.invalid`. Envie a senha pelo STDIN de uma fonte protegida.
5. Cadastre o host com `php bin/ne4x.php empresa:dominio acme acme.example.invalid`. Teste login no host e no endereço compartilhado.
6. Liste os identificadores de conversas legadas com `php bin/ne4x.php conversas:pendentes acme`. Para atribuir uma conversa, use `php bin/ne4x.php conversas:atribuir acme ID_CONVERSA ID_USUARIO`. O comando exige que ambos pertençam à empresa.
7. Configure `NE4X_CMS_WEBHOOK_KEYS` como mapa JSON de código de empresa para chave HMAC exclusiva. Envie `X-Ne4x-Empresa` e `X-Assinatura-Webhook` no POST.
8. Emita a credencial da fila com `php bin/ne4x.php integracao:criar acme filas.processar`. Guarde o token retornado e use `Authorization: Bearer ...` no POST `/api/filas/processar`. Para revogá-lo, execute `php bin/ne4x.php integracao:revogar acme ID`.
9. Para o login JSON, envie `empresa`, `email`, `senha` e, se solicitado, `codigo_2fa`. Para PAT, envie a lista `escopos`. A revogação de PAT está em `DELETE /api/auth/tokens/{id}` ou `POST /api/auth/logout` com o próprio token.
10. Abra `/admin/acesso` para gerenciar acessos. Para automação, consulte `/api/admin/usuarios`, `/api/admin/papeis` e `/api/admin/permissoes`. Para renomear, envie `PATCH /api/admin/papeis/{id}` com `nome` e, para detectar conflito, `nome_anterior` conforme a última leitura. HTTP 409 indica que a operação deve ser revisada antes de reenviar.

Configure papéis base em empresas já existentes com `php bin/ne4x.php empresa:papeis-iniciais acme`. Para inspecionar decisões de acesso sem executar ações, use `php bin/ne4x.php acesso:simular --empresa=acme --usuario=42`.

Use `php bin/migrador.php status` para consultar as versões aplicadas e pendentes sem criar tabelas. Ao executar `migrar`, o processo solicita uma trava por banco antes de alterar o esquema. Se a trava estiver ocupada, o comando encerra com erro. Aguarde a execução em andamento e consulte o status antes de repetir. A trava protege execuções deste migrador. Mantenha a pausa de escritas e de outras ferramentas de alteração de esquema durante o corte. [Travas nomeadas do MySQL](https://dev.mysql.com/doc/refman/8.4/en/locking-functions.html)

## Verificação

Rode `php tests/executar_todos.php` com um banco exclusivo. Em **outro banco descartável**, com nome começando por `ne4x_saas_verificacao_` e `APP_ENV=testing`, aplique as migrações e rode `php tests/teste_acesso_saas_mysql.php`. As suítes legadas alteram fixtures e podem alterar os identificadores da base.

Emita credenciais exclusivas para MCP de leitura, catálogo de modelos e completions com os escopos `mcp.leitura`, `ia.modelos.visualizar` e `ia.gateway.conversar`. Envie-as como Bearer. Completions de integração aceitam mensagens de texto e não podem vincular conversas privadas. O gateway reserva tokens antes de chamar o provedor e ajusta ao total confirmado quando disponível, também em SSE. Sem confirmação, a reserva permanece como débito conservador. Configure as chaves de cada provedor no mapa `NE4X_IA_PROVIDER_KEYS`, indexado pelo código da empresa e pelo provedor. A API administrativa de sincronização recebe um corpo vazio. Consulte os itens de homologação pendentes na [especificação](../especificacoes/ne4x-saas-2.0/00-spec-principal.md).

## Auditoria de acesso

Aplique a migração 019 antes de publicar a auditoria detalhada. O comando `php bin/ne4x.php acesso:auditar CODIGO_EMPRESA` devolve os últimos 100 eventos da empresa. Use `X-Request-Id` para correlacionar a resposta HTTP com o evento. Eventos anteriores à migração continuam disponíveis com `detalhes` nulo.

As alterações administrativas registram operação e alvo. A edição do perfil registra os campos informados e, quando houver, a situação solicitada. Papéis e permissões registram inclusões e remoções calculadas na transação. A emissão de PAT registra escopos e validade. Senhas, nomes, e-mails, hashes e tokens ficam fora desses detalhes.

Quando a gravação MySQL falha, o processo mantém o resultado da operação e registra os metadados em `historico_sistema.log`. Se o arquivo também estiver indisponível, o processo escreve no log de erros do PHP. Use a correlação para investigar esse intervalo no ambiente de operação.

## Suspensão e reativação pela plataforma

Aplique a migração 020 antes de usar os comandos. Execute `php bin/ne4x.php empresa:suspender CODIGO_EMPRESA` para pausar a empresa e `php bin/ne4x.php empresa:reativar CODIGO_EMPRESA` para retomar. Cada transição grava o estado e seu evento de auditoria na mesma transação. Repetir o comando para um estado já aplicado devolve `alterado: false`. A reativação exige que o plano exista.

A suspensão recusa novos logins, requisições privadas e credenciais de serviço da empresa. As tarefas pendentes permanecem na fila sem consumir tentativas. O worker devolve uma reserva se detectar a suspensão antes de iniciar a tarefa. Requisições e tarefas já em execução podem terminar. As credenciais vigentes voltam a ser aceitas após a reativação, respeitando a expiração e eventuais revogações.

A auditoria permanece acessível por `php bin/ne4x.php acesso:auditar CODIGO_EMPRESA` enquanto a empresa está suspensa. Use `integracao:revogar` para revogar credenciais de integração nesse intervalo. Os eventos disparados pela CLI têm `status_http` nulo e origem `cli`.

## Verificação do webroot e das integrações

Em homologação, confira `DocumentRoot`, aliases do servidor e regras do proxy em todos os hosts atendidos. Confirme que os arquivos publicados pertencem ao webroot previsto e que os assets são servidos com seus tipos esperados. Use duas empresas de teste distintas e registre as respostas e os efeitos no banco. Rode `php bin/ne4x.php rotas:auditar` para conferir a presença de política de acesso nas rotas declaradas.

No Laragon legado com a raiz do repositório como `DocumentRoot`, o `.htaccess` encaminha as rotas para o ponto de entrada e publica os assets listados. Arquivos e diretórios físicos fora dessa lista são bloqueados, com exceção de desafios ACME válidos. O `DocumentRoot` de instalação continua sendo `public_html`.

| Verificação | Resultado esperado |
|---|---|
| Abrir `/ativos/acesso.css` e consultar `/api/admin/usuarios` sem sessão ou token | CSS com HTTP 200 e tipo `text/css`. A API administrativa responde com 401. |
| Enviar o mesmo corpo assinado com a chave própria de cada empresa | 201 no primeiro envio de cada empresa. O reenvio idêntico retorna 200 com `novo: false`. O banco conserva exatamente um evento por empresa. |
| Enviar um evento de teste com assinatura que não corresponde à empresa indicada | 403, com a contagem de eventos preservada. |
| Enfileirar uma tarefa controlada por empresa num mesmo canal e acionar o worker com a credencial da primeira | O lote retorna 200 e um sucesso. A tarefa da segunda empresa segue pendente com zero tentativas. |
| Acionar a fila sem credencial, com credencial exclusiva de outro escopo ou após revogação | 401. As tarefas pendentes preservam o estado e o número de tentativas. |

### Evidência local

Em 14 de dezembro de 2026, um Apache 2.4.71 serviu o `public_html` do checkout por HTTPS com certificado local confiado pelo cliente. O MySQL 8.4.3 isolado recebeu as 20 migrações e as duas tarefas sintéticas de envio simulado. Todos os casos da tabela passaram. As credenciais saíram da CLI e nenhum cliente externo foi usado. A hospedagem, os clientes legados e as credenciais de homologação ainda precisam da mesma verificação.

## Corte e reversão

Antes de agendar o corte, conclua T17 a T21 no ambiente de homologação. Registre a revisão implantada, o último número de migração, as versões de PHP e MySQL, a configuração do servidor web e proxy, a identificação do backup e o resultado dos ensaios. Use o [checklist de homologação](../../tasks/todo.md#homologação-e-corte) para vincular as evidências. Vincule as saídas de `npm run lint`, `npm run typecheck`, `npm test` e `npm run build` à mesma revisão. As suítes que escrevem dados devem rodar em bancos descartáveis.

1. Feche a entrada para as áreas privadas no servidor web ou proxy, inclusive APIs, webhooks e SSE. Pause também os workers e tarefas agendadas que escrevem no banco. Aguarde o término das operações em andamento e registre o horário em que as escritas cessaram.
2. Identifique a versão de código e a configuração que poderão ser restauradas. Faça um backup consistente do banco e registre o identificador e o hash do artefato. Verifique a importação em um banco separado. Compare as contagens de usuários, papéis, vínculos e históricos, além de amostras por empresa. Mantenha o dump e a configuração protegidos, pois incluem dados e material de autenticação.
3. Aplique as migrações com `php bin/migrador.php migrar`. Rode o diagnóstico de integridade, inclusive `--dominio`. Mantenha o tráfego privado bloqueado enquanto valida o webroot, os contratos das integrações e o acesso em um canal restrito. Use duas contas de teste de empresas diferentes, verifique as permissões esperadas e confirme que cada empresa vê apenas os próprios dados.
4. Reabra o tráfego privado e retome o worker após a aprovação dos critérios de homologação. Preserve o horário de reabertura para identificar as gravações feitas após o backup.

Se o agendador dispara o worker com `--uma-vez`, suspenda os próximos disparos e aguarde a saída dos processos já iniciados. Confira que as tarefas em curso terminaram e que as pendentes mantiveram o número de tentativas. Em homologação, valide a retomada com uma tarefa controlada e registre o estado e a contagem de tentativas após o próximo disparo. [Ensaio de retorno com tráfego privado fechado](../relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md#retorno-com-tráfego-privado-fechado)

Se a migração falhar, o diagnóstico apontar inconsistências ou a verificação de acesso reprovar, mantenha a entrada privada e os processos de escrita bloqueados. Preserve a base atual para investigar o erro e reconciliar eventuais gravações posteriores ao backup. Restaure a versão de código e a configuração associadas ao backup, importe o dump em um banco separado e confira a versão do esquema, as contagens e as amostras antes de apontar a aplicação para ele. Revalide a política de acesso e o isolamento pelo canal restrito. Se a versão de retorno não cumprir essas verificações, mantenha as áreas privadas fechadas até corrigir o problema. Retome integrações e workers somente após a mesma validação.
