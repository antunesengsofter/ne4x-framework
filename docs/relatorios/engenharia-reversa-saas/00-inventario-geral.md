# Engenharia reversa para NE4X SaaS

Leitura estática de 52 diretórios no workspace. Os exemplos foram examinados por códigos-fonte, manifestos e arquivos selecionados. O [inventário JSON](inventario.json) registra caminhos, fontes declarativas e hashes de arquivos. O [catálogo de versões, licenças e subprojetos](01-versoes-licencas-e-subprojetos.md) detalha as versões verificáveis, as divergências de metadados e as 25 entradas aninhadas de MCP e gateways.

| Referência | Evidência local | Decisão de desenho |
|---|---|---|
| admin-panel-user-management | [BaseController.php](../../../exemplo/admin-panel-user-management/application/libraries/BaseController.php) | Separar permissões de leitura e escrita. |
| adminpro-login-users-roles-management-adminlte | [RolePermissionModel.php](../../../exemplo/adminpro-login-users-roles-management-adminlte/app/Models/RolePermissionModel.php) | Relacionar papéis e permissões. |
| awesome-phalcon-master | [README.md](../../../exemplo/awesome-phalcon-master/README.md) | Catálogo de referência. |
| cache-develop | [SimpleCache.php](../../../exemplo/cache-develop/src/SimpleCache.php) | Interface de cache e expiração. |
| ci-admin | [web.php](../../../exemplo/ci-admin/application/routes/web.php) | Agrupar rotas privadas. |
| ci-adminlte | [MY_Controller.php](../../../exemplo/ci-adminlte/application/core/MY_Controller.php) | Distinguir entrada pública e administrativa. |
| ci-phpunit-test | [CIPHPUnitTestRequest.php](../../../exemplo/ci-phpunit-test/application/tests/_ci_phpunit_test/CIPHPUnitTestRequest.php) | Testar o ciclo HTTP. |
| ci3-to-4-upgrade-helper | [bootstrap.php](../../../exemplo/ci3-to-4-upgrade-helper/src/CI3Compatible/bootstrap.php) | Adaptar contratos durante a transição. |
| ci_bootstrap_3 | [MY_Controller.php](../../../exemplo/ci_bootstrap_3/application/core/MY_Controller.php) | Separar áreas com políticas explícitas. |
| classroombookings | [Permission.php](../../../exemplo/classroombookings/crbs-core/application/libraries/Permission.php) | Decidir acesso no contexto do recurso. |
| clown-news | [Stories.php](../../../exemplo/clown-news/modules/stories/controllers/Stories.php) | Examinar fronteiras de módulos. |
| codeigniter-3.2.1-with-admin-lte-template-intigration | [BaseController.php](../../../exemplo/codeigniter-3.2.1-with-admin-lte-template-intigration/application/libraries/BaseController.php) | Separar identidade dos dados de apresentação. |
| codeigniter-4-crud-generator | [Controler.tpl.php](../../../exemplo/codeigniter-4-crud-generator/mvc_templates/Controler.tpl.php) | Derivar matriz de operações. |
| codeigniter-aauth | [Aauth.php](../../../exemplo/codeigniter-aauth/application/libraries/Aauth.php) | Usar papéis e concessões por empresa. |
| codeigniter-cli | [Migrate.php](../../../exemplo/codeigniter-cli/src/Command/Migrate.php) | Auditar e executar migrações via CLI. |
| codeigniter-composer-installer | [Installer.php](../../../exemplo/codeigniter-composer-installer/src/Installer.php) | Definir raiz pública separada. |
| codeIgniter-develbar-develop | [develbarprofiler.php](../../../exemplo/codeIgniter-develbar-develop/controllers/develbarprofiler.php) | Restringir diagnósticos. |
| codeigniter-hmvc | [MY_Router.php](../../../exemplo/codeigniter-hmvc/application/core/MY_Router.php) | Registrar rotas explicitamente por módulo. |
| codeigniter-jwt-sample | [Filters.php](../../../exemplo/codeigniter-jwt-sample/app/Config/Filters.php) | Adaptar autenticação Bearer ao pipeline. |
| codeigniter-login-logout-register | [User.php](../../../exemplo/codeigniter-login-logout-register/application/controllers/User.php) | Separar login e encerramento de sessão. |
| codeigniter-model | [Model.php](../../../exemplo/codeigniter-model/src/Model.php) | Abstrair persistência de domínio. |
| codeigniter-phpmailer | [MY_Email.php](../../../exemplo/codeigniter-phpmailer/libraries/MY_Email.php) | Encapsular SMTP na infraestrutura. |
| codeigniter-phpstorm | [phpstorm.php](../../../exemplo/codeigniter-phpstorm/phpstorm.php) | Restringir metadados ao desenvolvimento. |
| codeigniter-ss-twig | [Twig.php](../../../exemplo/codeigniter-ss-twig/src/CI4Twig/Twig.php) | Preservar escape por padrão. |
| codeIgniter3-online-shop | [Securite.php](../../../exemplo/codeIgniter3-online-shop/application/modules/securite/controllers/Securite.php) | Distinguir clientes e administração. |
| codeigniter4-develop | [CodeIgniter.php](../../../exemplo/codeigniter4-develop/system/CodeIgniter.php) | Aplicar filtros antes da ação. |
| cphalcon-master | [memory.zep.c](../../../exemplo/cphalcon-master/ext/phalcon/acl/adapter/memory.zep.c) | Usar mapa de permissões em PHP sem extensão. |
| email | [mailpurse-178.rar](../../../exemplo/email/mailpurse-178.rar) | MailPurse separa ações de campanha. MailTrixy combina autenticação e workspace. Mail Mint Pro e Newsletter são referências de e-mail. |
| forum-master | [Security.php](../../../exemplo/forum-master/app/provider/Security/Security.php) | Vincular CSRF a fluxos de formulário. |
| framework | [CodeIgniter.php](../../../exemplo/framework/system/CodeIgniter.php) | Manter filtros obrigatórios e específicos por rota. |
| hookphp | [Role.php](../../../exemplo/hookphp/app/admin/models/Rbac/Role.php) | Persistir associações de papéis. |
| ide-stubs-master | [composer.json](../../../exemplo/ide-stubs-master/composer.json) | Usar apenas como referência de IDE. |
| incubator-master | [EagerLoadingTrait.php](../../../exemplo/incubator-master/Library/Phalcon/Mvc/Model/EagerLoadingTrait.php) | Carregar permissões em lote. |
| invo-master | [SecurityPlugin.php](../../../exemplo/invo-master/src/Plugins/SecurityPlugin.php) | Negar antes de executar ação protegida. |
| mvc-master | [IndexController.php](../../../exemplo/mvc-master/multiple-service-layer-model/apps/modules/frontend/controllers/IndexController.php) | Separar controlador e caso de uso. |
| phalcon-6.0.x | [Session.php](../../../exemplo/phalcon-6.0.x/src/Auth/Guard/Session.php) | Separar identidade, sessão, ACL e decisão. |
| phalcon-devtools-master | [Modules.php](../../../exemplo/phalcon-devtools-master/src/Builder/Project/Modules.php) | Usar CLI para padronizar módulos. |
| php-8.6.0-src | [session.c](../../../exemplo/php-8.6.0-src/ext/session/session.c) | Confirmar semântica de funções de sessão no PHP alvo. |
| PHP-functions-for-OpenAI | [fetch_target_subject.php](../../../exemplo/PHP-functions-for-OpenAI/fetch_target_subject.php) | Manter cURL em adaptadores. |
| php-mcp | [php-sdk-main](../../../exemplo/php-mcp/php-sdk-main) | Validar credencial, escopo e ferramenta no transporte e na operação. |
| PHP-View-3.x | [PhpRenderer.php](../../../exemplo/PHP-View-3.x/src/PhpRenderer.php) | Restringir apresentação à renderização. |
| phpmailer | [PHPMailer.php](../../../exemplo/phpmailer/src/PHPMailer.php) | Manter o SMTP desacoplado. |
| playground-develop | [deptrac.yaml](../../../exemplo/playground-develop/deptrac.yaml) | Verificar dependências entre camadas. |
| router-gateway | [authz.go](../../../exemplo/router-gateway/casdoor/authz/authz.go) | Separar sujeito, recurso e ação. APISIX fornece referência de limites. |
| Slim-4.x | [RoutingMiddleware.php](../../../exemplo/Slim-4.x/Slim/Middleware/RoutingMiddleware.php) | Resolver antes de construir a ação. |
| Slim-Csrf-1.x | [Guard.php](../../../exemplo/Slim-Csrf-1.x/src/Guard.php) | Proteger alterações de sessão com CSRF. |
| Slim-Skeleton-main | [index.php](../../../exemplo/Slim-Skeleton-main/public/index.php) | Compor dependências no bootstrap. |
| Slim-Views-master | [Twig.php](../../../exemplo/Slim-Views-master/Twig.php) | Adaptar apresentação sem acoplar autorização. |
| tutorial-codeigniter | [Auth.php](../../../exemplo/tutorial-codeigniter/application/controllers/Auth.php) | Separar as etapas de autenticação. |
| tutorial-master | [SignupController.php](../../../exemplo/tutorial-master/src/Controllers/SignupController.php) | Validar os campos de cadastro explicitamente. |
| Twig-View-3.x | [TwigMiddleware.php](../../../exemplo/Twig-View-3.x/src/TwigMiddleware.php) | Manter estado de apresentação por requisição. |
| vokuro-master | [Acl.php](../../../exemplo/vokuro-master/src/Plugins/Acl/Acl.php) | Construir matriz de papéis, recursos e ações com recusa padrão. |

## Fluxos aprofundados

- Slim resolve a rota, executa o middleware e só depois resolve o manipulador. CodeIgniter 4 permite encerrar a requisição nos filtros. No ne4x, a busca estática continua indexada por método e caminho.
- Phalcon separa guard e decisão ACL. Vokuro reconstrói a matriz quando o papel muda. No ne4x, as permissões são consultadas durante a requisição e a mudança passa a valer na seguinte.
- ClassroomBookings recebe um contexto de recurso. No SaaS, a operação de conversa verifica empresa e proprietário. O administrador usa as permissões comerciais da própria empresa.
- MailPurse aplica regras a cada ação de campanha. MailTrixy insere autenticação e workspace antes dos controladores. Casdoor separa sujeito, objeto e ação. O SDK PHP de MCP valida autorização e argumentos em etapas próprias.

Os cinco RAR de e-mail foram listados e seus manifestos e fontes relevantes foram lidos por seleção. O inventário registra `apisix-master` e `bifrost-dev` vazios. A comparação dos exemplos é estática. As medições registradas neste trabalho são do NE4X. [Ensaio HTTP e SQL](07-desempenho.md)

## Rastreabilidade no NE4X

| Fluxo | Referência observada | Implementação e verificação no NE4X |
|---|---|---|
| Resolução e autorização HTTP | Filtros CodeIgniter 4 e etapa de roteamento do Slim. | A política é avaliada antes de instanciar o controlador. [Roteador](../../../nucleo_framework/Http/Roteador.php) · [Testes de autorização](../../../tests/teste_autorizacao_rotas.php) |
| Delegação e propriedade | Vokuro separa papéis, recursos e ações. ClassroomBookings recebe o contexto do recurso. | As concessões são consultadas por empresa a cada requisição. Conversas usam empresa e proprietário. [Middleware](../../../backend/Middlewares/AutorizarRota.php) · [Conversas privadas](../../../dados/RepositorioConversasPrivadas.php) |
| Operação administrativa | Casdoor coloca a decisão atrás de um avaliador. MailPurse define permissões por operação da campanha. | A delegação, a versão das atribuições e a auditoria seguem regras explícitas. [Repositório de administração](../../../dados/RepositorioAdministracao.php) · [Relatório de interface](14-ensaio-interface-acesso.md) |
| Integração e streaming | SDK MCP separa transporte e capacidades. 9router trata desconexão junto ao transporte e OmniRoute mantém contabilidade por requisição. | As credenciais são isoladas por serviço e empresa. Reservas e conciliação passam pelo banco, com verificação atrás de proxy local. [Relatório de streaming e cotas](13-ensaio-streaming-cotas.md) |
