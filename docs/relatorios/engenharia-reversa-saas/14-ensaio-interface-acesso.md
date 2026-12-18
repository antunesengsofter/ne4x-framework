# Ensaio local de login e administração

O Apache 2.4.71 serviu `public_html` com PHP 8.3.36 e um banco sintético MySQL 8.4.3. O banco tinha duas empresas e uma conta administrativa com o mesmo e-mail em cada empresa.

| Fluxo | Resultado |
|---|---|
| Login em subdomínio cadastrado | O campo de código trouxe a empresa correta. |
| Login em endereço compartilhado | Tab percorreu empresa, e-mail e senha nessa ordem, com foco visível. A árvore de acessibilidade apresentou o rótulo Código da empresa. |
| Painel e administração | As telas foram verificadas no Chrome a 360 e 1280 px. A 360 px, as três colunas da tabela ficaram visíveis sem rolagem lateral. A variante escura também foi renderizada. |
| Usuários e papéis | Criação de usuário e papel, gravação de uma permissão CMS e atribuição de papel ao usuário. Ao reabrir os formulários, a permissão e o papel gravados vieram marcados. |
| Isolamento | O usuário restrito recebeu 403 na administração. A segunda empresa, autenticada com o mesmo e-mail da primeira, não exibiu o usuário recém-criado. |
| Publicação | O Apache serviu `/ativos/acesso.css` como CSS e devolveu 404 para uma tentativa de acessar diretamente um arquivo de repositório fora de `public_html`. |

Os formulários administrativos declaram POST, inclusive quando o JavaScript não carrega. O cadastro e as alterações pela interface usam JavaScript e a API da mesma origem. A tela exibe uma mensagem quando o JavaScript está desativado.

A suíte geral e a integração rodaram em bancos separados numa porta MySQL alternativa. Três testes legados passaram a usar a configuração de conexão do framework para que o isolamento se aplique também nessa porta.

O ensaio cobre Chrome em um ambiente local. A validação em homologação deve incluir tecnologia assistiva e o servidor de produção.

## Renomeação de papéis

Um ensaio adicional no Chrome usou a interface a 360 px. A criação de um papel e a gravação da sua permissão deram origem a um vínculo atribuído a um usuário. Depois do novo nome, o mesmo papel permaneceu marcado para o usuário e a permissão continuou selecionada. O formulário manteve o texto digitado após recusa de nome duplicado. Uma alteração concorrente via API produziu aviso de nome desatualizado junto ao formulário.

## Foco e retorno de operações

Em 14 de dezembro de 2026, o Edge 159.0.4402.55 no Windows, com viewport de 360 por 800 px, acessou o Apache local com a cópia restaurada do banco sintético. O ensaio usou submissão nativa de formulários iniciada por script, tecla Tab e a árvore de acessibilidade do navegador.

| Fluxo | Resultado |
|---|---|
| Login inválido | O foco foi para o alerta de credenciais. Tab retornou ao código da empresa. Corrigir a senha permitiu abrir o painel. |
| Painel | A árvore de acessibilidade apresentou a região de navegação com o nome Áreas disponíveis. |
| Criação de papel | A confirmação recebeu foco junto ao formulário após recarregar. Tab voltou ao botão Criar papel. |
| Conflito de nome | O formulário manteve o texto digitado. O erro apareceu na região de status do próprio formulário, e o botão recuperou o foco após o envio. |
| Edição de permissões | Selecionar o papel carregou as atribuições e atualizou a região de status. A árvore de acessibilidade expôs a região com atualização polida. |

A validação do Edge cobre foco, tecla Tab e semântica na árvore do navegador. Os anúncios do leitor de tela foram exercitados posteriormente no Chrome local.

O formulário de criação de papel agora associa a regra de nome ao campo por `aria-describedby`, como no formulário de renomeação. O seletor de edição mostra nome e e-mail para distinguir contas com o mesmo nome. Um ensaio HTTP autenticado com PHP e MySQL locais confirmou a descrição e a opção do seletor na página renderizada.

## Recuperação de erro no segundo fator

O login web mantém o campo do código quando o segundo fator é recusado. O erro recebe foco e orienta a redigitar a senha e informar um código atual. O teste de integração MySQL cobre a solicitação inicial do código, a recusa com o campo e o alerta ainda presentes, e a autenticação após correção. O mesmo teste verifica o retorno genérico da API JSON para o código recusado.

No ensaio com leitor de tela, use uma conta de teste com 2FA e confirme a leitura do aviso após a recusa. Percorra os campos com Tab, corrija a senha e o código e confirme que o painel abre. Registre o leitor, sua versão, o navegador e o texto anunciado. Versões compatíveis do Narrador permitem consultar o histórico de fala. [Guia do Narrador](https://support.microsoft.com/pt-BR/accessibility/windows/narrator/complete-guide-to-narrator)

## Leitor de tela no Chrome local

Em 17 de dezembro de 2026, o NVDA portátil 2026.3.1 com idioma pt-BR leu as telas servidas pelo PHP 8.3.36 em loopback. O Chrome 156.0.8078.80 usou um perfil temporário, e as contas foram criadas na cópia do banco restaurado. O pacote oficial do leitor foi conferido por SHA-256. [NVDA 2026.3.1](https://www.nvaccess.org/post/nvda-2026-3-1/)

| Cenário | Resultado no registro de fala |
|---|---|
| Formulário de entrada | O leitor anunciou Código da empresa e E-mail como campos de edição obrigatórios. A tecla Tab levou do código ao e-mail. |
| Credenciais incorretas | O foco foi para o alerta e o leitor anunciou Credenciais inválidas. A correção permitiu entrar no painel. |
| Segundo fator recusado | O leitor anunciou o código incorreto ou expirado e a instrução para redigitar a senha e informar um código atual. A partir do alerta, Tab passou por empresa, e-mail, senha e código de autenticação. O campo do código foi anunciado e a correção abriu o painel. |
| Painel | A região Áreas disponíveis foi anunciada como navegação, seguida pelos links dos módulos autorizados. |
| Criação de papel | Ao receber foco, o campo Novo papel foi anunciado junto com a instrução de formato. Após salvar, o leitor anunciou Alteração salva. A tecla Tab retomou o formulário pelo botão Criar papel. |

Falta repetir o ensaio com a revisão e a infraestrutura de homologação.
