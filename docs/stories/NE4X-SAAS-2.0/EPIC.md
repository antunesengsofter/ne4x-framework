# NE4X-SAAS-2.0 — Implementação e verificação

A ordem abaixo preserva a implantação incremental. Os estados refletem a execução no workspace local. O [plano de implementação](../../../tasks/plan.md) e a [lista de 22 tarefas](../../../tasks/todo.md) orientam a recriação e a homologação.

| Story | Estado | Saída e verificação |
|---|---|---|
| 01 · Inventário | Verificado localmente | 52 diretórios, 25 subdiretórios de MCP e gateways e cinco RAR, com fontes de versão, declarações de licença, evidências e vínculos com a arquitetura do NE4X. |
| 02 · Ambiente | Parcial | Backup de código validado, PHP 8.3.36 e banco dedicado. Registrar referência HTTP concorrente, PHP 8.2 e configuração de hospedagem. A matriz de CI prepara MySQL isolado e as duas suítes. |
| 03 · Integridade | Parcial | Migrações incrementais, diagnóstico de vínculos legados e chaves compostas no acesso. A migração 017 protege seis relações em CRM, ERP, CMS, IA e Trader. Instalação limpa, bloqueio prévio de dados incompatíveis e retomada após DDL parcial validados no MySQL sintético. Falta homologar com uma cópia legada representativa. |
| 04 · Contexto | Implementado no HTTP e na fila | Identidade validada centralmente, host registrado e limpeza por requisição e tarefa. Testar processos persistentes com carga. |
| 05 · Login | Implementado | Sessão, TOTP, JWT, PAT, logout e revogação testados. Revisar os limites de sessão e validação de chaves de produção no ambiente de homologação. |
| 06 · Motor de papéis | Parcial | Permissões atuais, delegação limitada e proteção do administrador inicial. O provisionamento instala os sete modelos adicionais de papéis, sem sobrescrever personalizações. |
| 07 · Kernel e rotas | Parcial | Resolução anterior ao controlador, negação por padrão e 405 testados. Verificar Apache/LiteSpeed, variantes dos pontos de entrada e contratos de middlewares. |
| 08 · CLI | Parcial | Empresa, domínio, administrador inicial, conversas, auditoria e credenciais de integração. A CLI simula políticas por usuário sem executar ações. Suspensão, reativação e consulta de auditoria durante a pausa implementadas na plataforma. |
| 09 · Persistência | Parcial | Conversas privadas, eventos CMS e novos repositórios de acesso isolados. Revisar joins, agregações e dependências restantes nos módulos antigos. |
| 10 · Integrações | Parcial | Webhook, fila, MCP de leitura, catálogo e completions com credenciais próprias. Provedores usam chaves e cache por empresa. Conciliação síncrona e SSE validada com provedor local. O histórico completo é gravado antes do evento terminal. Rota autenticada, escopos, cabeçalhos, desconexão e concorrência verificados através de proxy Apache local com provedor sintético. Repetir com o proxy e o provedor de homologação. |
| 11 · Auditoria | Implementado e verificado localmente | Mudanças administrativas e fatos de credenciais correlacionados por requisição e consultáveis por empresa. Eventos legados preservados. Contingência durante falha de escrita validada no MySQL. |
| 12 · API administrativa | Parcial | Listagem, criação, atualização e atribuição validadas. A listagem de usuários inclui paginação e busca. Usuários e papéis têm paginação. Os endpoints de edição devolvem as atribuições vigentes e recusam versões obsoletas. |
| 13 · Painel | Parcial | Login web, CSRF, logout e navegação condicionada por permissões. Totais do painel filtrados por empresa e permissões. Login e painel verificados no Chrome com teclado e janelas de 360 e 1280 px. |
| 14 · Interface de usuários e papéis | Parcial | Cadastro e formulários de substituição de permissões. A edição carrega as atribuições vigentes, bloqueia o envio durante a leitura e sinaliza conflitos. Cadastro, atribuições e renomeação verificados no Chrome em duas empresas. Chrome e Edge locais cobriram rótulos, foco, Tab e regiões de retorno. O formulário de criação de papel associa a orientação ao campo e o seletor de edição identifica usuários por nome e e-mail. Falta validação com tecnologia assistiva em homologação. |
| 15 · Desempenho | Parcial | Benchmark Apache/MySQL registra TTFB, latência, pico PHP e contadores SQL. Índices de CMS e paginação de usuários validados em amostra sintética equivalente antes e depois. Repetir em homologação e comparar com a release anterior. |
| 16 · Liberação | Pendente | Auditoria de tamanho passa após a divisão dos arquivos. A restauração MySQL foi ensaiada com duas bases sintéticas na versão 020. O guia detalha o bloqueio de tráfego privado, a pausa de escritas e as verificações para reabertura. Falta executar com uma cópia representativa em homologação. |

## Evidências

### Portal público e documentação

- [x] Atualizar a página inicial, as seções de recursos e arquitetura e o rodapé. Publicar a documentação de instalação, acesso, CMS, IA, MCP e monitoramento.
- [x] Conferir 23 destinos e âncoras na navegação local. Confirmar que portal, blog e login retornam HTTP 200 e que IA e MCP exigem credencial.
- [x] Confirmar a renderização em 320, 390 e 1440 px, sem rolagem horizontal, e a persistência do tema entre a página inicial e a documentação.
- [x] Verificar 18 endereços no Laragon. A configuração legada manteve as páginas, os assets e as rotas de saúde disponíveis e recusou o acesso direto a arquivos e diretórios fora da publicação prevista.
- [x] Fazer backup do banco local e aplicar as 20 migrações. A etapa 017 identificou duas assinaturas da carga de demonstração com vínculos de clientes inválidos. Depois do ensaio em uma cópia, os contatos originais foram recuperados nas respectivas empresas. O diagnóstico retornou zero nos 17 itens e o portal continuou acessível.
- [x] Conferir pela CLI, API e login web o acesso às assinaturas recuperadas na cópia do banco local. Contas de empresas distintas com o mesmo e-mail viram apenas os próprios dados. Um papel de leitura ocultou a administração no painel e recebeu 403 ao tentar gravar.
- [x] Confirmar no NVDA 2026.3.1 com Chrome local os anúncios de rótulos, erros de login e 2FA, navegação, orientação do campo e confirmação ao criar um papel. Após o erro de 2FA, Tab percorreu os campos e um código válido abriu o painel. [Relatório de acessibilidade](../../relatorios/engenharia-reversa-saas/14-ensaio-interface-acesso.md#leitor-de-tela-no-chrome-local)

Arquivos do portal

- [Página inicial](../../../nucleo_framework/Visao/Telas/site/inicio_framework.visao.php), [layout público](../../../nucleo_framework/Visao/Telas/layouts/publico.visao.php) e [documentação](../../../nucleo_framework/Visao/Telas/site/documentacao.visao.php)
- [Estilos públicos](../../../public_html/ativos/inicio.css) e [controle de tema](../../../public_html/ativos/tema-publico.js)
- [Controlador público](../../../nucleo_framework/Aplicacao/Controladores/ControladorSite.php) e [rotas](../../../nucleo_framework/Configuracao/rotas.php)

- [Inventário de engenharia reversa](../../relatorios/engenharia-reversa-saas/00-inventario-geral.md)
- [Versões, licenças e subprojetos](../../relatorios/engenharia-reversa-saas/01-versoes-licencas-e-subprojetos.md)
- [Especificação de acesso](../../especificacoes/ne4x-saas-2.0/00-spec-principal.md)
- [Guia de migração](../../manual/15-migrar-projetos-existentes.md)
- [Ensaio de restauração MySQL](../../relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md)
- [Ensaio local de streaming e cotas](../../relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md)
- [Medições HTTP e SQL](../../relatorios/engenharia-reversa-saas/07-desempenho.md)
- [Ensaio local de login e administração](../../relatorios/engenharia-reversa-saas/14-ensaio-interface-acesso.md)
- [Story da fundação HTTP](07-fundacao-acesso.md)

## Próximos cortes

1. **Integridade legada.** Rodar os diagnósticos de acesso e domínio em uma cópia representativa, revisar inconsistências com os negócios e aplicar as chaves compostas em uma janela sem escritas.
2. **Consumo e SSE.** Repetir o ensaio de desconexão e concorrência na cadeia de homologação, com autenticação HTTP, proxy e provedor configurados.
3. **Operação.** Medir fluxos com servidor web real e MySQL local, comparar a referência e registrar o p95, pico de RAM, quantidade de consultas e comportamento SSE.
4. **Homologação.** Aplicar integrações com credenciais dedicadas, validar o webroot e ensaiar restauração com áreas privadas isoladas.

## Story 03 · Corte de integridade de domínio

- [x] Verificar as referências de domínio antes do DDL.
- [x] Criar seis chaves compostas e validar instalação, rejeição de dados incompatíveis e retomada.
- [x] Executar as suítes gerais e de integração com o novo esquema.
- [ ] Repetir o corte em homologação sobre uma cópia legada representativa.

Arquivos desta etapa

- [Migração 017](../../../database/017_integridade_relacoes_dominio.sql)
- [Migrador](../../../bin/migrador.php)
- [Integração MySQL](../../../tests/teste_acesso_saas_mysql.php)
- [Fixtures da suíte de domínio](../../../tests/teste_modulos_dominio.php)
- [Guia de migração](../../manual/15-migrar-projetos-existentes.md)
- [Relatório do ensaio](../../relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md)

## Stories 13 e 14 · Interface de acesso

- [x] Verificar entrada com teclado e empresa preenchida em subdomínio cadastrado.
- [x] Verificar o foco da mensagem de login e o retorno de gravação e conflito na administração pelo Edge local.
- [x] Manter o campo do segundo fator após a recusa e verificar a recuperação no teste de integração MySQL.
- [x] Cadastrar usuário e papel pelo navegador e reabrir as atribuições salvas.
- [x] Confirmar a separação entre empresas e a restrição aos formulários administrativos.
- [x] Declarar POST nos formulários de alteração da administração.
- [ ] Revalidar com tecnologia assistiva e com a configuração de homologação.

Arquivos desta etapa

- [Telas de acesso](../../../frontend/visoes/autenticacao/)
- [Estilos de acesso](../../../public_html/ativos/acesso.css)
- [Controlador de login](../../../backend/Controladores/ControladorLogin.php), [serviço de autenticação](../../../nucleo_framework/Seguranca/ServicoAutenticador.php) e [integração do segundo fator web](../../../tests/apoio/segundo_fator_web.php)
- [Regras do Apache na raiz legada](../../../.htaccess)
- [PDO](../../../tests/teste_banco.php), [modularidade](../../../tests/teste_modulos_dominio.php) e [RAG](../../../tests/teste_tool_calling_rag.php) com a configuração compartilhada de banco.

## Story 15 · Referência de desempenho

- [x] Medir por HTTPS através da interface local do proxy. O ensaio do CLI confirmou SNI, `Host`, Bearer e verificação do certificado, além da compatibilidade com o cenário HTTP.
- [x] Comparar 2.400 respostas das rotas reais de status e blog, com o mesmo arquivo de ambiente e regras Apache equivalentes nas duas revisões. O status reduziu o p95 local e as instruções SQL. O blog ficou na mesma faixa de latência das rodadas históricas.

- [x] Medir latência HTTP, TTFB, tempo do kernel e pico de memória após aquecimento.
- [x] Registrar a quantidade de instruções e linhas examinadas em MySQL isolado, com uma amostra de dados documentada.
- [x] Verificar os planos do CMS e da paginação de usuários com a mesma amostra antes e depois.
- [x] Comparar localmente `/api/status` com o commit anterior à atualização e registrar a variação entre rodadas.
- [x] Medir o efeito do OPcache nas duas revisões com quatro requisições simultâneas e reescrita equivalente.
- [x] Comparar a listagem do blog e confirmar que a resolução de empresa usa uma consulta, com recusa para host de empresa suspensa.
- [x] Medir a listagem autenticada com a verificação de domínio e permissões em uma consulta e preservar a aceitação por empresa e a rejeição de domínio incompatível.
- [ ] Repetir com dados representativos e comparar com a release anterior em condições equivalentes.

Arquivos desta etapa

- [Comando de benchmark](../../../bin/medir_desempenho.php)
- [Relatório de desempenho](../../relatorios/engenharia-reversa-saas/07-desempenho.md)
- [Índice de publicação do CMS](../../../database/018_indice_publicacao_cms.sql)
- [Paginação de usuários](../../../dados/RepositorioAdministracao.php)
- [Resolução da empresa no CMS](../../../backend/Middlewares/AutorizarRota.php) e [consulta de empresa e domínio](../../../nucleo_framework/Modulos/Saas/Repositorios/RepositorioTenants.php)
- [Consulta conjunta de domínio e acesso autenticado](../../../dados/RepositorioSeguranca.php)

## Story 11 · Auditoria de administração

- [x] Associar mudanças bem-sucedidas ao ator, empresa, operação, alvo e correlação HTTP.
- [x] Registrar diferenças de papéis e permissões sem armazenar credenciais ou dados de perfil.
- [x] Verificar isolamento na CLI, comportamento em conflito e registro local durante falha de persistência.

Foram preservados 31 eventos de uma base 018 durante a migração 019. A integração verificou os detalhes da criação de usuário e do PAT, as diferenças de permissões e papéis, o conflito de versão e a recuperação após a falha de gravação.

Arquivos desta etapa

- [Migração da auditoria](../../../database/019_detalhes_auditoria_acesso.sql)
- [Auditoria HTTP](../../../backend/AuditoriaHttp.php) e [repositório](../../../dados/RepositorioAuditoriaAcesso.php)
- [Resposta HTTP](../../../nucleo_framework/Http/Resposta.php) e [kernel](../../../nucleo_framework/Http/NucleoHttp.php)
- [Controlador administrativo](../../../backend/Controladores/ControladorAdministracao.php) e [repositório](../../../dados/RepositorioAdministracao.php)
- [Controlador de credenciais](../../../nucleo_framework/Aplicacao/Controladores/ControladorAutenticacao.php)
- [Verificação MySQL](../../../tests/apoio/auditoria_acesso.php) e [suíte de acesso](../../../tests/teste_acesso_saas_mysql.php)
- [Guia operacional](../../manual/15-migrar-projetos-existentes.md#auditoria-de-acesso)

## Story 10 · SSE pela rota autenticada

- [x] Enviar os cabeçalhos do kernel antes do primeiro evento SSE.
- [x] Exercitar a rota real via proxy local com duas empresas, credenciais válidas e escopos inválidos.
- [x] Confirmar entrega incremental, conciliação dos fluxos completos e reserva conservadora na desconexão.
- [ ] Repetir o ensaio com TLS, proxy e provedor de homologação.

Arquivos desta etapa

- [Resposta HTTP](../../../nucleo_framework/Http/Resposta.php) e [kernel](../../../nucleo_framework/Http/NucleoHttp.php)
- [Controlador de IA](../../../nucleo_framework/Modulos/Ia/Controladores/ControladorIa.php)
- [Integração MySQL](../../../tests/teste_acesso_saas_mysql.php)
- [Relatório do proxy](../../relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md#rota-autenticada-através-de-proxy-reverso)
- [Ensaio de TLS local com HTTP/1.1 e HTTP/2](../../relatorios/engenharia-reversa-saas/13-ensaio-streaming-cotas.md#tls-no-proxy-local)

## Story 01 · Conferência das referências

- [x] Conferir a cobertura dos diretórios e dos grupos aninhados.
- [x] Vincular versões e declarações de licença a fontes locais e registrar divergências.
- [x] Identificar pacotes compactados por SHA-256 e conferir membros selecionados.
- [x] Relacionar as decisões observadas com os pontos de implementação e os testes do NE4X.

Arquivos desta etapa

- [Inventário estruturado](../../relatorios/engenharia-reversa-saas/inventario.json)
- [Catálogo de versões e licenças](../../relatorios/engenharia-reversa-saas/01-versoes-licencas-e-subprojetos.md)
- [Rastreabilidade](../../relatorios/engenharia-reversa-saas/00-inventario-geral.md#rastreabilidade-no-ne4x)

## Story 08 · Suspensão e reativação de empresa

- [x] Executar transições de empresa exclusivamente na CLI da plataforma e gravar a mudança e a auditoria na mesma transação.
- [x] Durante a suspensão, recusar novos acessos e manter tarefas pendentes disponíveis para a retomada.
- [x] Rejeitar reativação sem plano. Verificar repetição, isolamento, retomada e consulta da auditoria durante a suspensão.
- [x] Confirmar que quatro comandos concorrentes de suspensão produzem uma única transição auditada.

Arquivos desta etapa

- [CLI](../../../bin/ne4x.php) e [serviço de estado](../../../regras/ServicoEstadoEmpresa.php)
- [Migração da auditoria CLI](../../../database/020_auditoria_cli.sql)
- [Empresas](../../../nucleo_framework/Modulos/Saas/Repositorios/RepositorioTenants.php), [identidade](../../../dados/RepositorioSeguranca.php) e [middleware](../../../backend/Middlewares/AutorizarRota.php)
- [Login](../../../backend/Controladores/ControladorLogin.php) e [webhook](../../../backend/Controladores/ControladorWebhookEmpresa.php)
- [Repositório de fila](../../../dados/RepositorioFilaTarefas.php) e [worker](../../../regras/ServicoExecutorFila.php)
- [Integração de estado empresarial](../../../tests/apoio/estado_empresa.php)
- [Procedimento operacional](../../manual/15-migrar-projetos-existentes.md#suspensão-e-reativação-pela-plataforma)

## Story 14 · Renomear papéis no painel

- [x] Disponibilizar a operação existente para papéis comuns e pessoas com permissão de edição.
- [x] Preservar vínculos e negar nomes duplicados, acesso entre empresas e edições sobre um nome desatualizado.
- [x] Confirmar a operação e as mensagens de erro no navegador.

Arquivos desta etapa

- [Painel](../../../frontend/visoes/autenticacao/administracao.php) e [JavaScript](../../../public_html/ativos/administracao.js)
- [Controlador](../../../backend/Controladores/ControladorAdministracao.php) e [repositório](../../../dados/RepositorioAdministracao.php)
- [Integração MySQL](../../../tests/apoio/renomear_papel.php) e [ensaio de interface](../../relatorios/engenharia-reversa-saas/14-ensaio-interface-acesso.md)

## Story 16 · Liberação

- [x] Documentar o corte e o retorno com bloqueio de áreas privadas até a revalidação do isolamento.
- [x] Reutilizar na release a matriz de CI com PHP 8.2, PHP 8.3 e MySQL 8.4. Verificar que a tag corresponde à revisão testada.
- [x] Ensaiar o retorno no proxy local com oito entradas protegidas e verificar três contas no canal restrito antes da reabertura.
- [x] Validar a drenagem e a retomada do worker CLI durante o ensaio de retorno, com uma única execução por tarefa.
- [x] Restaurar duas bases sintéticas com 20 migrações. O diagnóstico de integridade retornou zero nas duas.
- [x] Atualizar uma base sintética criada pelo migrador histórico e restaurar seu backup anterior ao corte. Verificar contas, vínculos, concessões e conversas sem proprietário.
- [x] Repetir a atualização e o retorno com uma cópia do backup 005 do Laragon. O candidato concluiu 020 com os 17 diagnósticos zerados, e o retorno preservou as 42 assinaturas e a exportação de dados original.
- [x] Automatizar a atualização da base sintética legada na matriz de CI e verificar o isolamento das conversas antes e depois da atribuição pela CLI.
- [x] Validar no MySQL que a consulta de status não altera o banco e que a trava exclui migrações simultâneas no mesmo esquema sem impedir uma migração em outro banco. Rodar a verificação de status e trava na matriz de CI do ensaio legado.
- [x] Incluir na CI a restauração do backup 005 em outro banco e a comparação dos dados e do histórico de migrações.
- [x] Exercitar na matriz de CI a recusa da migração 017 antes de alterar o esquema quando uma assinatura aponta para outra empresa ou para um cliente inexistente. Depois de corrigir a base descartável, retomar até 020.
- [x] Validar localmente os workflows de CI e release com Actionlint 1.7.12, com o binário conferido por SHA-256. [Release do Actionlint](https://github.com/rhysd/actionlint/releases/tag/v1.7.12)
- [x] Preparar uma revisão candidata em um clone local isolado e verificar a seleção com `git diff --cached --check`. Incluir os quatro arquivos PHP do cache, que a regra de arquivos gerados ignorava. A auditoria de arquitetura reconhece a pasta de planejamento `tasks/` e usa o modelo versionado de configuração, sem exigir o `.env` local.
- [x] Fazer a CI aguardar uma conexão MySQL autenticada por TCP. No MySQL 8.4.3 local, a verificação recusou a conexão antes da inicialização e com uma conta inexistente, e passou com a conta de teste. [Inicialização da imagem MySQL 8.4](https://github.com/docker-library/mysql/blob/master/8.4/docker-entrypoint.sh)
- [x] Confirmar os gates locais no PHP 8.3.36. A sintaxe passou em 209 arquivos PHP e no JavaScript administrativo. A verificação dos contratos passou. As 22 suítes passaram no MySQL 8.4.3 isolado. O build auditou 70 rotas e encontrou política em todas.
- [x] Repetir os gates no PHP 8.2.36 CLI para Windows, com MySQL 8.4.3 isolado. Lint, verificação de contratos, build, 22 suítes, integração com provedor SSE local e atualização e restauração do esquema legado passaram. O ZIP oficial foi conferido por SHA-256. [Downloads do PHP](https://www.php.net/downloads.php?os=windows&version=8.2)
- [x] Tratar falha transitória na substituição atômica do cache em Windows e isolar o armazenamento usado pelos testes de cache e de autenticação.
- [ ] Validar os critérios de T17 a T22 com a revisão candidata e a infraestrutura de destino.

A página pública do GitHub Actions lista os workflows de CI e release e informa zero execuções. A revisão candidata permanece no workspace, com alterações locais nos workflows e no migrador. Vincule a primeira execução da candidata ao SHA publicado antes de usar os resultados para aprovar o corte. [GitHub Actions do ne4x-framework](https://github.com/antunesengsofter/ne4x-framework/actions)

A candidata local `57d432aab252812251bc5060a6f80258db3c67f2` tem como base `a06de64a4bad7dbfb606dceca7405bad29e4c026`. O pacote incremental `ne4x-saas-2-candidata-57d432a.bundle` está em `backups_seguranca/`. A importação em outro repositório local preservou o SHA da candidata e a árvore de arquivos. SHA-256 do pacote `dfbe78128cc815d4b91b4d6363719688baeb5fb7796c0218527ee07f751905a9`.

Arquivos desta etapa

- [Guia de corte e reversão](../../manual/15-migrar-projetos-existentes.md#corte-e-reversão)
- [Matriz de webroot e integrações](../../manual/15-migrar-projetos-existentes.md#verificação-do-webroot-e-das-integrações)
- [Ensaio de restauração da versão 020](../../relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md#backup-e-restauração-após-a-migração-020)
- [Ensaio de retorno com tráfego privado fechado](../../relatorios/engenharia-reversa-saas/12-ensaio-restauracao.md#retorno-com-tráfego-privado-fechado)
- [Comandos de qualidade](../../../package.json)
- [Workflow de release](../../../.github/workflows/release.yml) e [matriz compartilhada](../../../.github/workflows/ci-cd.yml)
- [Teste de atualização legada MySQL](../../../tests/teste_migracao_legada_mysql.php)
- [Driver de cache em arquivo](../../../nucleo_framework/Armazenamento/Cache/DriverArquivoCache.php)
- [Teste de cache](../../../tests/teste_cache_unificado.php) e [teste de autenticação](../../../tests/teste_autenticacao_2fa_rbac.php)
