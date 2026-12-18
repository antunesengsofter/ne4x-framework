# Story 07 — Fundação de acesso HTTP

**Estado:** verificada no runner de PHP e no teste de integração MySQL. A story permanece aberta para homologação do servidor web e das rotas legadas.

- [x] Separar resolução e execução no roteador.
- [x] Exigir uma política antes de executar uma rota no kernel.
- [x] Verificar identidade, escopo da empresa, plano e permissões atuais.
- [x] Limpar o contexto ao terminar uma requisição.
- [x] Diferenciar redirecionamento de visitante web, 401, 403 e 405.
- [x] Verificar login web, CSRF e logout na integração MySQL.
- [ ] Homologar a configuração de produção e as variantes Apache/LiteSpeed.

## Arquivos principais

- `backend/Middlewares/AutorizarRota.php`, `backend/AuditoriaHttp.php` e os controladores de login e administração.
- `nucleo_framework/Http/NucleoHttp.php`, `Roteador.php`, `Requisicao.php` e `Configuracao/rotas.php`.
- `dados/RepositorioSeguranca.php`, repositórios de credenciais, domínios e auditoria, e migrações correspondentes.
- `frontend/visoes/autenticacao/`, `public_html/.htaccess` e `public_html/ativos/administracao.js`.
- `tests/teste_autorizacao_rotas.php`, `tests/teste_acesso_saas_mysql.php` e as suítes legadas ajustadas aos novos contratos.

## Aceitação e reversão

O teste unitário deve mostrar que uma ação privada recebe o contexto somente após autorização. O teste MySQL deve confirmar segregação, revogação e sessão. Em caso de falha na implantação, mantenha o acesso privado bloqueado enquanto restaura código e dados ou aplica a correção.
