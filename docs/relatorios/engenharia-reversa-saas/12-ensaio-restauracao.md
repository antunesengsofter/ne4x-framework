# Ensaio de restauração do NE4X SaaS

Em 13 de dezembro de 2026, uma base sintética MySQL 8.4.3 foi exportada com mysqldump e restaurada em outro banco vazio. Os dados eram exclusivos dos testes locais. As 16 migrações tinham sido aplicadas antes da exportação.

| Verificação | Origem | Restaurado |
|---|---:|---:|
| Usuários | 9 | 9 |
| Papéis | 9 | 9 |
| Reservas de consumo | 10 | 10 |
| Migrações registradas | 16 | 16 |

O diagnóstico de integridade no banco restaurado retornou zero vínculos incompatíveis para usuários e papéis, papéis e permissões, tokens e proprietários de conversas.

O ensaio cobre o backup lógico e a recuperação de uma base sintética. A liberação depende da mesma sequência sobre uma cópia autorizada dos dados legados, com o servidor e a configuração de produção.

## Ensaio adicional da migração 017

Foram usados dois bancos sintéticos MySQL 8.4.3. Em um banco com as versões 001 a 016 aplicadas, um negócio apontava para um contato de outra empresa. O migrador retornou código 1 e contou uma incompatibilidade em `negocios_contatos`. O registro de teste foi preservado, sem chave composta de CRM ou entrada 017 em `sis_migracoes`. Removida a fixture inválida, foram executadas duas etapas do DDL para simular uma execução interrompida. A nova execução completou a migração e o diagnóstico de acesso e domínio retornou zero incompatibilidades.

No segundo banco, as versões 001 a 017 foram aplicadas em sequência. A integração MySQL confirmou que a chave de CRM aceita contatos da própria empresa e que o MySQL devolve o erro 1452 para o vínculo entre empresas. A verificação com dados legados representativos segue pendente.

## Backup e restauração após a migração 020

Em 14 de dezembro de 2026, duas bases sintéticas MySQL 8.4.3 com as migrações 001 a 020 foram exportadas com `mysqldump --single-transaction --order-by-primary --hex-blob` e importadas em bancos vazios distintos. A primeira veio da suíte geral e a segunda, do ensaio de acesso no navegador. Após a importação, as instruções de dados dos dumps de origem e de retorno coincidiram nas duas bases.

| Dados preservados | Suíte geral | Ensaio de acesso |
|---|---:|---:|
| Migrações registradas | 20 | 20 |
| Empresas | 2 | 4 |
| Contas | 0 | 8 |
| Papéis | 0 | 37 |
| Vínculos de usuário com papel | 0 | 8 |
| Concessões de permissões | 0 | 242 |
| Mensagens de IA | 2 | 0 |
| Reservas de consumo | 0 | 2 |

Em ambos os bancos, `php bin/ne4x.php integridade:verificar --dominio` retornou zero nas 17 verificações. Na primeira base, também foi comprovada a igualdade dos metadados das 232 colunas em 32 tabelas. O dump após a restauração explicitou `CHARACTER SET utf8mb4` em 77 definições de coluna, e as colações e os demais metadados comparados no MySQL permaneceram iguais. O migrador reconheceu as 20 versões já aplicadas e aplicou zero migrações novas.

Na base do navegador, `acesso:simular` devolveu o mesmo resultado de origem e retorno para as sete contas ativas das quatro empresas, em 70 rotas por conta. A oitava conta foi preservada no dump e ficou fora da simulação por estar inativa.

O ensaio valida a restauração da versão 020 sobre amostras locais. T17 e T22 ainda exigem a cópia legada representativa e a execução do procedimento de reversão com a infraestrutura de destino.

## Atualização e retorno a partir da revisão a06de64

Em 14 de dezembro de 2026, o migrador da revisão `a06de64`, exportada com `git archive`, inicializou um banco sintético MySQL 8.4.3 até a versão 005. As amostras incluíram duas empresas com o mesmo e-mail em contas separadas e senhas distintas, uma segunda conta da primeira empresa, dois papéis, três vínculos de usuário com papel, três concessões e duas conversas sem proprietário com uma mensagem em cada. Foi feito um backup lógico antes da atualização.

| Verificação | Resultado |
|---|---|
| Migração pelo código atual | Reconheceu as cinco migrações antigas e aplicou as 15 restantes. O diagnóstico retornou zero nas 17 verificações. |
| Contas e concessões | Os três logins funcionaram pelo kernel atual. A migração preservou os três vínculos, preencheu a empresa de cada vínculo e manteve as três concessões, incluindo uma permissão personalizada. |
| Conversas legadas | A listagem retornou zero conversas para as três contas antes da atribuição. A CLI listou a conversa pendente da primeira empresa e atribuiu a conversa ao primeiro usuário. Em seguida, a API mostrou a conversa somente para ele. A listagem continuou vazia para a outra conta da mesma empresa e para a conta da segunda empresa. |
| Histórico e retorno | As duas mensagens permaneceram no banco após migrar. O backup anterior ao corte foi restaurado em outro banco vazio. Os 14 lotes de dados coincidiram ao exportá-lo novamente. O migrador antigo reconheceu as cinco migrações restauradas e aplicou zero novas. |

O teste da API despachou requisições simuladas pelo mesmo kernel usado no ponto de entrada HTTP. O ensaio usou dados sintéticos e um banco isolado. Falta executar o procedimento sobre a cópia representativa autorizada e confirmar a reabertura na infraestrutura de destino.

## Retorno com tráfego privado fechado

Em 14 de dezembro de 2026, um proxy Apache local alternou entre o código atual com a base sintética migrada até 020 e a revisão `a06de64` com o backup 005 restaurado. O cliente usou o endereço do proxy. Um segundo endereço de loopback serviu como canal restrito para a verificação antes da reabertura.

| Fase | Evidência |
|---|---|
| Candidato aberto | As três contas autenticaram pelo proxy. A conversa atribuída apareceu somente na listagem do proprietário. |
| Manutenção antes do retorno | O proxy devolveu 503 para login web e JSON, painel, administração web e API, webhook, gatilho do worker e streaming. |
| Código e banco anteriores | A revisão histórica com cinco migrações respondeu 200 em `/api/status`. As oito entradas testadas continuaram em manutenção. |
| Candidato restaurado, acesso restrito | O código atual voltou à base com 20 migrações. Os três logins e a visibilidade por proprietário passaram no canal restrito enquanto o proxy ainda devolvia 503 para as oito entradas. |
| Reabertura | Os três logins e a mesma visibilidade por proprietário passaram pelo proxy após a remoção da manutenção. |

O ensaio inicial usou dois bancos sintéticos já preparados. Uma segunda execução incluiu o worker CLI em um canal de teste, com o agendamento controlado pelo ensaio. O último disparo antes da manutenção usou `--uma-vez --limite=1`, e a tarefa em curso continuou até o encerramento do processo.

Enquanto o proxy devolvia 503 nas oito entradas, a primeira tarefa passou de `processando` para `concluido`, com uma tentativa. A segunda permaneceu `pendente`, com zero tentativas, durante a troca para a revisão anterior e a validação do candidato pelo canal restrito. Depois da reabertura, um novo disparo concluiu a segunda tarefa, também com uma tentativa. Um disparo adicional confirmou que o canal estava vazio. Os dois marcadores de execução foram gravados uma vez cada.

O orquestrador de homologação e os demais processos que escrevem no banco continuam como parte de T22.

## Verificação contínua do backup legado

Em MySQL 8.4.3 local, `status` listou 20 migrações pendentes em um banco vazio que continuou sem tabelas. Com a trava ocupada em uma sessão, outro processo do migrador recusou a alteração nesse mesmo banco, inclusive quando recebeu o nome em maiúsculas no Windows. Uma migração de outro banco avançou normalmente. Após liberar a trava, a instância original aplicou as 20 migrações. Uma nova execução reconheceu as 20 e aplicou zero novas.

A matriz de CI prepara uma base 005, salva o backup antes da atualização e restaura o arquivo em um segundo banco descartável após testar a migração. O migrador histórico revisa a cópia, e a comparação dos dumps de dados inclui o histórico de migrações. No MySQL 8.4.3 local, a restauração preservou byte a byte os 9.682 bytes do dump de dados, e o migrador histórico aplicou zero migrações novas. [Workflow de CI](../../../.github/workflows/ci-cd.yml#L72)

A etapa também executa `php tests/teste_migracao_legada_mysql.php preflight` antes de criar o esquema 005. A verificação usa duas sessões MySQL e confirma que `status` e uma execução recusada pela trava deixam o banco vazio. O ensaio equivalente ao da CI passou localmente com PHP 8.2.36 e 8.3.36, incluindo a atualização até 020, a verificação de acesso, a atribuição da conversa e a comparação do dump restaurado. [Teste de migração](../../../tests/teste_migracao_legada_mysql.php)

## Reparação no banco de desenvolvimento do Laragon

No banco usado por `ne4x-framework.test`, a migração 017 encontrou duas assinaturas de demonstração com referências incompatíveis. Uma apontava para um contato de outra empresa e a outra apontava para um identificador ausente. Os dois registros coincidiam com a carga da migração 004 recriada num banco separado, inclusive nos campos do contrato e do PIX.

O backup do esquema 016 foi restaurado em uma cópia. Nela, os contatos originais foram recuperados nas empresas corretas e vinculados às duas assinaturas em uma transação. A cópia passou pelas migrações 017 a 020 e pelas 17 verificações de integridade. O mesmo procedimento foi aplicado ao banco de desenvolvimento após a comparação da cópia com a origem. O total permaneceu em 42 assinaturas, e as 40 fora do reparo mantiveram os mesmos dados. A página inicial, portal, blog, login e documentação retornaram HTTP 200.

O reparo foi específico à carga de demonstração comprovada nesse banco. O ensaio de homologação requer a avaliação dos vínculos que aparecerem na cópia autorizada do ambiente de destino.

Em um segundo ensaio, o backup do Laragon feito ainda na versão 005 foi importado em dois bancos descartáveis. Na primeira cópia, o migrador avançou até 016 e reproduziu a recusa da 017. Após o reparo, concluiu 020 com zero ocorrências nas 17 verificações de integridade. A segunda cópia foi restaurada do backup original e o migrador histórico reconheceu as cinco versões, sem aplicar novas. A nova exportação dos dados coincidiu byte a byte com a exportação feita antes do ensaio. As duas cópias mantiveram 42 assinaturas, com alteração limitada aos dois vínculos demonstrativos na cópia atualizada.

Na cópia restaurada, a CLI criou duas contas de teste com o mesmo e-mail em empresas distintas e senhas diferentes. A API autenticou cada conta na empresa correta e devolveu 21 assinaturas para a primeira empresa e uma para a segunda. Cada vínculo restaurado apareceu na empresa esperada. Pela API administrativa, um terceiro usuário recebeu um papel somente de leitura de assinaturas. O login web abriu o painel com acesso às assinaturas, a API recusou gravação e a administração ficou fora do menu.

O ensaio contínuo agora reproduz os dois tipos de vínculo incompatível em dados de teste. A fase `integridade` confirma que a migração 017 relata as duas ocorrências, mantém 016 como última versão aplicada e interrompe antes de criar o primeiro índice. Com os vínculos de teste restaurados, o próximo comando aplica 017 a 020. No MySQL 8.4.3 local, a sequência passou com PHP 8.2.36 e 8.3.36. O backup anterior à alteração foi restaurado em outro banco e os dumps coincidiram.
