# Tarefas de implementação do NE4X SaaS 2.0

As caixas marcadas registram evidência no workspace local. As caixas abertas exigem homologação. Consulte o [plano](plan.md) e o [épico](../docs/stories/NE4X-SAAS-2.0/EPIC.md).

## Fundação

### T01 Conferir o inventário de referência

Mapeie os 52 diretórios, MCP, gateways e arquivos de e-mail. Ligue as decisões reutilizadas a uma fonte local.

Depende de nenhuma outra tarefa.

- [x] O inventário distingue versão declarada, changelog, licença e arquivo sem evidência.
- Verificação. Compare o JSON com a árvore e confira os hashes dos cinco RAR.

Arquivos de referência [`docs/relatorios/engenharia-reversa-saas/inventario.json`](../docs/relatorios/engenharia-reversa-saas/inventario.json) · [`docs/relatorios/engenharia-reversa-saas/00-inventario-geral.md`](../docs/relatorios/engenharia-reversa-saas/00-inventario-geral.md)

### T02 Preparar o ambiente isolado

Configure PHP 8.2 ou 8.3, extensões PDO MySQL, mbstring e curl, e dois bancos descartáveis.

Depende de nenhuma outra tarefa.

- [x] A suíte geral e a integração recebem bancos distintos. A configuração de CI cobre as duas versões do PHP.
- Verificação. Rode `php bin/ne4x.php ambiente:verificar` e confira a matriz de CI.

Arquivos de referência [`bin/qualidade.mjs`](../bin/qualidade.mjs) · [`.github/workflows/ci-cd.yml`](../.github/workflows/ci-cd.yml)

### T03 Catalogar permissões e proteger vínculos

Acrescente migrações incrementais para catálogo, tokens, domínios e chaves compostas. Faça diagnóstico antes do DDL que adiciona restrições.

Depende de T02.

- [x] Vínculos inválidos impedem a migração. Vínculos válidos preservam identificadores. Chaves implementam a mesma empresa no pai e no filho.
- Verificação. Em bases descartáveis, ensaie instalação limpa, migração com inconsistência e retomada após DDL parcial.

Arquivos de referência [`database/006_catalogo_acesso.sql`](../database/006_catalogo_acesso.sql) · [`database/014_integridade_vinculos_saas.sql`](../database/014_integridade_vinculos_saas.sql) · [`database/017_integridade_relacoes_dominio.sql`](../database/017_integridade_relacoes_dominio.sql) · [`dados/DiagnosticoIntegridadeSaas.php`](../dados/DiagnosticoIntegridadeSaas.php)

- [x] **Ponto de verificação.** O ambiente usa bases separadas e o migrador comprova instalação limpa e recusa de vínculos incompatíveis.

## Entrada e identidade

### T04 Resolver a rota antes da autorização

Registre política por rota e mantenha a consulta indexada de rotas estáticas. Autorize antes de instanciar o controlador.

Depende de T02.

- [x] Rotas sem política falham. A recusa deixa o controlador sem execução. Métodos incompatíveis devolvem 405.
- Verificação. Rode `php tests/teste_autorizacao_rotas.php` e `php bin/ne4x.php rotas:auditar`.

Arquivos de referência [`nucleo_framework/Http/Roteador.php`](../nucleo_framework/Http/Roteador.php) · [`nucleo_framework/Http/NucleoHttp.php`](../nucleo_framework/Http/NucleoHttp.php) · [`nucleo_framework/Configuracao/rotas.php`](../nucleo_framework/Configuracao/rotas.php)

### T05 Autenticar por empresa

Identifique a empresa pelo código ou pelo host cadastrado, valide a conta e o segundo fator, e ofereça login web e JSON.

Depende de T03, T04.

- [x] O mesmo e-mail pode autenticar em empresas diferentes. Código incompatível com o host é recusado. O administrador de uma empresa não inicia sessão na outra sem uma conta própria.
- Verificação. Use duas empresas na integração MySQL e repita o login em subdomínio no navegador.

Arquivos de referência [`backend/Controladores/ControladorLogin.php`](../backend/Controladores/ControladorLogin.php) · [`dados/RepositorioDominios.php`](../dados/RepositorioDominios.php) · [`frontend/visoes/autenticacao/login.php`](../frontend/visoes/autenticacao/login.php)

### T06 Aplicar as políticas de acesso

Resolva sessão, JWT, PAT e credencial de serviço. Valide estado da empresa, plano, escopos, permissões atuais e CSRF quando aplicável.

Depende de T04, T05.

- [x] Requisições privadas sem credenciais retornam 401 ou redirecionam no fluxo web. Escopo ou permissão insuficiente retorna 403. O contexto é limpo após a requisição.
- Verificação. Use a integração para revogação, bloqueio de usuário, CSRF e mudança de permissões entre requisições.

Arquivos de referência [`backend/Middlewares/AutorizarRota.php`](../backend/Middlewares/AutorizarRota.php) · [`dados/RepositorioSeguranca.php`](../dados/RepositorioSeguranca.php) · [`dados/RepositorioCredenciais.php`](../dados/RepositorioCredenciais.php)

- [x] **Ponto de verificação.** Login, acesso negado e revogação passam no ciclo HTTP e na integração com MySQL.

## Administração e propriedade

### T07 Provisionar o administrador e os papéis base

Provisione o primeiro administrador pela CLI e instale os modelos de papel da empresa em transação.

Depende de T03, T05.

- [x] A senha entra por STDIN. Repetição da carga preserva papéis personalizados. A administração inicial fica protegida da gestão comum.
- Verificação. Execute `empresa:administrador-inicial` e `empresa:papeis-iniciais` em uma empresa sintética.

Arquivos de referência [`bin/ne4x.php`](../bin/ne4x.php) · [`dados/RepositorioAdministracao.php`](../dados/RepositorioAdministracao.php) · [`dados/ModelosPapeisEmpresa.php`](../dados/ModelosPapeisEmpresa.php)

### T08 Gerir usuários e papéis pela API

Implemente criação, edição, listagem paginada, adição e remoção de concessões e renomeação. Valide delegação no mesmo bloqueio de empresa.

Depende de T06, T07.

- [x] A empresa só altera seus registros. O ator delega dentro de suas permissões. Uma edição concorrente obsoleta devolve 409.
- Verificação. Rode a integração de acessos e confira o papel e os vínculos antes e após uma tentativa conflitante.

Arquivos de referência [`backend/Controladores/ControladorAdministracao.php`](../backend/Controladores/ControladorAdministracao.php) · [`dados/RepositorioAdministracao.php`](../dados/RepositorioAdministracao.php) · [`dados/ConsultaVinculosAcesso.php`](../dados/ConsultaVinculosAcesso.php)

### T09 Expor o painel e a gestão no navegador

Mostre indicadores e links permitidos. Ligue os formulários à API e carregue a seleção vigente antes de salvar.

Depende de T05, T08.

- [x] A gestão protege o papel inicial, preserva vínculos ao renomear e mostra conflitos junto ao formulário. A navegação chega aos controles com foco visível.
- Verificação. Valide com duas contas no Chrome a 360 e 1280 px. Teste teclado, modo escuro e recusa fora da empresa.

Arquivos de referência [`frontend/visoes/autenticacao/administracao.php`](../frontend/visoes/autenticacao/administracao.php) · [`public_html/ativos/administracao.js`](../public_html/ativos/administracao.js) · [`frontend/visoes/autenticacao/painel.php`](../frontend/visoes/autenticacao/painel.php)

- [x] **Ponto de verificação.** Uma empresa consegue autenticar, cadastrar uma conta, atribuir e editar o papel sem alterar dados de outra empresa.

## Dados e credenciais de serviço

### T10 Isolar conversas por proprietário

Filtre criação, listagem e interação por empresa e usuário. Isole o histórico sem dono até atribuição explícita pela CLI.

Depende de T03, T06.

- [x] Uma conta da mesma empresa sem propriedade não recebe a conversa. A CLI só atribui a um usuário da empresa da conversa.
- Verificação. Valide `conversas:pendentes`, `conversas:atribuir` e a integração HTTP com dois usuários.

Arquivos de referência [`dados/RepositorioConversasPrivadas.php`](../dados/RepositorioConversasPrivadas.php) · [`nucleo_framework/Modulos/Ia/Controladores/ControladorIa.php`](../nucleo_framework/Modulos/Ia/Controladores/ControladorIa.php) · [`database/007_proprietarios_conversas.sql`](../database/007_proprietarios_conversas.sql)

### T11 Autenticar webhook e worker

Vincule webhook a chaves HMAC por empresa e a fila a uma credencial de serviço. Instale o contexto somente durante a tarefa.

Depende de T03, T06.

- [x] Entrega duplicada é idempotente. Uma chave de outra empresa é recusada. O cron reserva tarefas somente da empresa da credencial.
- Verificação. Rode a integração de webhooks, fila e suspensão. Confirme ausência de tentativa consumida por trabalho pausado.

Arquivos de referência [`backend/Controladores/ControladorWebhookEmpresa.php`](../backend/Controladores/ControladorWebhookEmpresa.php) · [`dados/RepositorioFilaTarefas.php`](../dados/RepositorioFilaTarefas.php) · [`regras/ServicoExecutorFila.php`](../regras/ServicoExecutorFila.php)

### T12 Restringir MCP, modelos e completions

Separe credenciais por escopo. Exponha no MCP HTTP só as operações de leitura permitidas, e isole chave e catálogo por empresa.

Depende de T06.

- [x] Uma credencial de catálogo não chama completions. MCP HTTP recusa operações fora da lista. A integração não vincula conversas privadas.
- Verificação. Valide as rotas pela integração e confira o catálogo registrado na CLI.

Arquivos de referência [`dados/RepositorioIntegracoes.php`](../dados/RepositorioIntegracoes.php) · [`nucleo_framework/Mcp/ServidorMcp.php`](../nucleo_framework/Mcp/ServidorMcp.php) · [`regras/ConfiguracaoProvedoresEmpresa.php`](../regras/ConfiguracaoProvedoresEmpresa.php)

- [x] **Ponto de verificação.** Uma integração legítima opera no próprio escopo e as tentativas com credenciais de outro serviço são recusadas.

## Operação e desempenho

### T13 Reservar e conciliar uso de IA

Reserve a estimativa atomicamente. Concilie quando o provedor confirma o total e preserve o débito estimado se o cliente desconectar antes da confirmação.

Depende de T10, T12.

- [x] Uma reserva recebe uma conciliação. O consumo de cada empresa é independente. O proxy repassa cabeçalhos antes do primeiro evento SSE.
- Verificação. Valide limites concorrentes e compare reservas de chamadas completas e interrompidas com provedor local.

Arquivos de referência [`dados/RepositorioConsumoIa.php`](../dados/RepositorioConsumoIa.php) · [`nucleo_framework/Modulos/Ia/Servicos/ServicoGatewayIa.php`](../nucleo_framework/Modulos/Ia/Servicos/ServicoGatewayIa.php) · [`docs/relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md`](../docs/relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md)

### T14 Registrar auditoria correlacionada

Registre operação, alvo e diferenças de vínculos. Use o mesmo identificador HTTP na resposta e no registro, com contingência em log local.

Depende de T08, T12.

- [x] As consultas limitam-se à empresa. Um conflito não registra mudança aplicada. Senhas, tokens e dados de perfil ficam fora dos metadados.
- Verificação. Execute `acesso:auditar` e o ensaio de falha de escrita na integração MySQL.

Arquivos de referência [`dados/RepositorioAuditoriaAcesso.php`](../dados/RepositorioAuditoriaAcesso.php) · [`backend/AuditoriaHttp.php`](../backend/AuditoriaHttp.php) · [`tests/apoio/auditoria_acesso.php`](../tests/apoio/auditoria_acesso.php)

### T15 Suspender e reativar pela CLI

Altere o estado e grave a auditoria em uma transação. Permita consulta da auditoria durante a suspensão.

Depende de T07, T11, T14.

- [x] Repetições produzem no máximo uma transição. A fila preserva tarefas pendentes. A reativação exige plano existente.
- Verificação. Valide `empresa:suspender` e `empresa:reativar` com credenciais e tarefas de duas empresas.

Arquivos de referência [`regras/ServicoEstadoEmpresa.php`](../regras/ServicoEstadoEmpresa.php) · [`database/020_auditoria_cli.sql`](../database/020_auditoria_cli.sql) · [`tests/apoio/estado_empresa.php`](../tests/apoio/estado_empresa.php)

### T16 Medir HTTP e consultas

Colete p50, p95, TTFB, memória e trabalho SQL no Apache local. Compare os planos de consulta com e sem otimização na mesma base.

Depende de T09, T13.

- [x] O benchmark separa disponibilidade, MySQL, recusa, painel e administração. O relatório informa amostra e variação entre rodadas.
- Verificação. Execute `desempenho:medir`, confira os contadores e inspecione as consultas com `EXPLAIN ANALYZE`.

Arquivos de referência [`bin/medir_desempenho.php`](../bin/medir_desempenho.php) · [`database/018_indice_publicacao_cms.sql`](../database/018_indice_publicacao_cms.sql) · [`docs/relatorios/engenharia-reversa-saas/07-desempenho.md`](../docs/relatorios/engenharia-reversa-saas/07-desempenho.md)

- [x] **Ponto de verificação.** A auditoria permanece consultável após recuperação, o worker retoma tarefas e o relatório mostra as medidas locais.

## Homologação e corte

### T17 Ensaiar a migração legada com restauração

Use uma cópia autorizada e representativa. Registre contagens e inconsistências, corrija os dados na cópia e execute migração e restauração.

Depende de T03, T15.

- [x] Restaurar cópias sintéticas da versão 020 e comparar dados, concessões e diagnóstico de integridade.
- [x] Ensaiar a atualização sintética das migrações 005 a 020 com contas de e-mail igual em empresas distintas, concessões legadas e conversas sem proprietário. Restaurar e conferir o backup anterior ao corte.
- [x] Incluir a atualização sintética e a restauração do backup anterior ao corte na matriz de CI. Conferir contas, concessões, histórico e propriedade antes de publicar.
- [x] Verificar que `status` apenas consulta, que o migrador recusa uma execução simultânea no mesmo banco e que a retomada aplica apenas migrações pendentes. Executar a verificação da trava e do `status` na matriz de CI antes de criar o esquema 005.
- [x] Atualizar o banco de desenvolvimento do Laragon até 020 após ensaiar a recuperação dos dois contatos demonstrativos em uma cópia restaurada. Comparar as 42 assinaturas antes e depois e confirmar diagnóstico de integridade sem ocorrências.
- [x] Reproduzir em uma base sintética de CI os dois tipos de vínculo inválido encontrados no Laragon. Confirmar a recusa antes do DDL, corrigir os dois vínculos de teste e retomar a migração até 020.
- [x] Repetir a atualização a partir do backup 005 do Laragon em um banco separado e restaurar o mesmo backup em outro banco. Comparar a exportação do retorno com a original e conferir as 42 assinaturas.
- [ ] Executar o ensaio sobre a cópia legada representativa. A verificação de integridade deve retornar zero e as contas, concessões e históricos devem ser preservados conforme as contagens e amostras definidas.
- Verificação. Use `integridade:verificar --dominio`, `bin/migrador.php` e o guia de restauração.

Arquivos de referência [`docs/manual/15-migrar-projetos-existentes.md`](../docs/manual/15-migrar-projetos-existentes.md) · [`docs/relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md`](../docs/relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md) · [`tests/teste_migracao_legada_mysql.php`](../tests/teste_migracao_legada_mysql.php)

### T18 Homologar webroot e integrações

Valide a raiz pública e as regras do servidor de destino. Atualize as integrações para enviar a empresa e a credencial exigidas.

Depende de T11, T12, T17.

- [x] Verificar no Apache local por HTTPS o webroot, o webhook de duas empresas e a execução de uma tarefa por empresa com credenciais distintas.
- [x] Verificar no Laragon com `DocumentRoot` legado que arquivos físicos fora dos caminhos públicos não são publicados e que os assets, as rotas públicas e as APIs protegidas mantêm seus contratos.
- [ ] O servidor de homologação publica só os arquivos previstos. Webhook e worker aceitam as credenciais dedicadas. As operações sem permissão explícita são recusadas no corte.
- Verificação. Execute a matriz de rotas no servidor de homologação e revise os clientes substituídos.

Arquivos de referência [`public_html/.htaccess`](../public_html/.htaccess) · [`docs/manual/15-migrar-projetos-existentes.md`](../docs/manual/15-migrar-projetos-existentes.md)

### T19 Validar streaming em homologação

Repita os fluxos completo e interrompido com TLS, o proxy e o provedor escolhidos pelo ambiente.

Depende de T13, T18.

- [x] Confirmar fluxo completo e interrompido através de proxy TLS local com HTTP/1.1 e HTTP/2.
- [ ] Confirmar no destino que o cliente recebe deltas progressivos, que o fluxo completo concilia o total e que a desconexão deixa o estado compatível com o uso confirmado, quando disponível.
- Verificação. Compare o log, a correlação HTTP e as reservas da empresa em ambos os cenários.

Arquivos de referência [`docs/relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md`](../docs/relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md)

### T20 Comparar com a versão anterior

Rode a referência e a versão nova em cenários equivalentes, com mesmo hardware, banco, cache e concorrência.

Depende de T16, T18.

- [x] Compare `/api/status` em ambiente local com `a06de64`. Foram 480 respostas esperadas por versão, com metade das instruções SQL e aumento de 37,7% na mediana dos p95 HTTP.
- [x] Medir a diferença pareada entre TTFB e kernel com concorrência 1 e 4 e comparar as regras de reescrita no Apache local.
- [x] Comparar as duas revisões com OPcache ativo e inativo, na mesma configuração Apache e no mesmo banco local.
- [x] Comparar o blog público com os mesmos artigos nas duas revisões e reduzir a resolução de domínio e empresa a uma consulta.
- [x] Combinar a verificação de domínio e permissões na listagem autenticada e medir o custo SQL e a latência com o mesmo JSON de resposta.
- [x] Preparar o medidor para o proxy TLS de homologação. Validar localmente SNI, `Host`, certificado e credencial, com destino restrito à interface local.
- [x] Repetir `/api/status` e `/blog` pelos pontos de entrada Apache das duas revisões, usando a mesma reescrita, configuração de ambiente, conta MySQL e OPcache. Registrar TTFB, p95, instruções e linhas examinadas.
- [ ] Registre os deltas da release em homologação e explique diferenças de contrato ou distribuição. Compare TTFB, p95 e linhas examinadas.
- Verificação. Execute o benchmark em ambas as versões e guarde as saídas com a versão e as condições.

Arquivos de referência [`bin/medir_desempenho.php`](../bin/medir_desempenho.php) · [`docs/relatorios/engenharia-reversa-saas/07-desempenho.md`](../docs/relatorios/engenharia-reversa-saas/07-desempenho.md)

### T21 Validar com tecnologia assistiva

Use teclado e leitor de tela no login, painel e administração de homologação.

Depende de T09, T18.

- [x] Verificar foco, navegação por Tab e regiões de status no navegador local.
- [x] Verificar que a recusa do segundo fator preserva o campo e o alerta focável, e que a correção abre o painel.
- [x] Vincular a orientação de formato ao campo de criação de papel e exibir nome e e-mail no seletor de edição de usuário. Conferir a página autenticada.
- [x] Confirmar no NVDA e Chrome locais os anúncios dos rótulos de login, da recusa de credenciais, da navegação do painel, da regra de nome do papel e da confirmação após a gravação.
- [x] Confirmar no NVDA e Chrome locais a leitura do erro de 2FA e da orientação de correção. Percorrer o formulário por Tab, corrigir o código e abrir o painel.
- [ ] Confirmar com leitor de tela em homologação que rótulos, erros, navegação e feedback dinâmico são anunciados e que o foco permite retomar a operação.
- Verificação. Registre navegador, tecnologia assistiva e cenário exercitado.

Arquivos de referência [`docs/relatorios/engenharia-reversa-saas/14-ensaio-interface-acesso.md`](../docs/relatorios/engenharia-reversa-saas/14-ensaio-interface-acesso.md)

### T22 Fechar os critérios de liberação

Revise as evidências da versão final e o procedimento de reversão. Autorize o corte depois da homologação.

Depende de T17, T18, T19, T20, T21.

- [x] Documente a sequência de corte e reversão, incluindo bloqueio de áreas privadas e processos de escrita até revalidar o isolamento.
- [x] Vincular a publicação da release à matriz de CI e validar localmente que o script de tag só aceita a revisão testada.
- [x] Validar localmente os workflows de CI e release com Actionlint 1.7.12.
- [x] Verificar em um checkout limpo que a candidata inclui o código do cache e que a auditoria não depende do `.env` privado ou da ausência da pasta de planejamento.
- [x] Fazer a CI aguardar o MySQL por TCP com autenticação e verificar localmente a resposta com o serviço indisponível, disponível e com uma conta inexistente.
- [x] Rodar as verificações locais de compatibilidade em PHP 8.2.36 e 8.3.36, com integração MySQL.
- [x] Ensaiar localmente o bloqueio no proxy, a troca para o código e o banco legados e a reabertura após revalidar o isolamento no canal restrito.
- [x] Aguardar o último ciclo local do worker, manter a tarefa seguinte pendente durante o retorno e confirmar uma única execução depois da reabertura.
- [ ] Registre a execução das migrações, da restauração e dos testes no ambiente de destino.
- Verificação. Rode `npm run lint`, `npm run typecheck`, `npm test`, `npm run build` e atualize o épico com os resultados.

Arquivos de referência [`docs/stories/NE4X-SAAS-2.0/EPIC.md`](../docs/stories/NE4X-SAAS-2.0/EPIC.md) · [`docs/manual/15-migrar-projetos-existentes.md`](../docs/manual/15-migrar-projetos-existentes.md)

- [ ] **Ponto de verificação.** A liberação usa evidência de homologação para todos os fluxos e um procedimento de retorno validado.
