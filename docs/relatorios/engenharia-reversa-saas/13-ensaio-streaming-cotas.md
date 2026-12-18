# Ensaio local de streaming e cotas

Em 13 de dezembro de 2026, o gateway e o emissor SSE foram executados em uma rota de ensaio no Apache 2.4.71 com PHP 8.3.36 e MySQL 8.4.3 isolado. O provedor local enviou 12 deltas separados por 150 ms, seguidos pelo uso confirmado e pelo evento terminal. A rota de ensaio definiu a empresa no contexto do gateway.

| Verificação | Resultado |
|---|---|
| Cliente encerrou a conexão após o primeiro delta | A reserva permaneceu sem confirmação e o histórico da conversa permaneceu vazio. |
| Fluxo seguinte consumido até o fim | Cliente recebeu `[DONE]`, a reserva foi conciliada em 81 tokens e duas mensagens foram gravadas. |
| Oito processos por empresa, duas empresas | Com cota de 100 e pedidos de 30, cada empresa aceitou três reservas e recusou cinco. |
| Dois processos conciliando a mesma reserva | Uma conciliação alterou o saldo de 90 para 70. A outra empresa permaneceu com 90. |

A regressão do histórico completo está coberta em `tests/teste_acesso_saas_mysql.php` com `NE4X_TESTE_PROVEDOR_LOCAL`. Para executá-la, inicie `php -d output_buffering=0 -S 127.0.0.1:18084 tests/apoio/provedor_ia_local.php` e rode a integração contra um banco de testes migrado, com `NE4X_TESTE_PROVEDOR_LOCAL=http://127.0.0.1:18084`.

## Rota autenticada através de proxy reverso

Um segundo ensaio usou o ponto de entrada público e a rota real `POST /v1/chat/completions`, através de `mod_proxy_http` no Apache. O endpoint OpenAI foi redirecionado a um provedor simulado somente numa cópia descartável do aplicativo. Os domínios cadastrados e as credenciais de integração foram emitidos pela CLI para duas empresas num MySQL isolado.

O cliente recebeu HTTP 401 sem credencial e com escopo exclusivo de catálogo. Recebeu HTTP 403 ao informar o domínio da outra empresa. Nenhuma dessas tentativas abriu reserva. Com credenciais válidas, duas chamadas concorrentes receberam o primeiro trecho antes do final e encerraram com `[DONE]`. Cada empresa conciliou 81 tokens. A chamada interrompida após o primeiro trecho permaneceu com reserva sem confirmação.

O primeiro ensaio mostrou que o corpo era enviado antes dos cabeçalhos do kernel. Com a emissão adiada, o proxy repassou `X-Request-Id` e `X-Content-Type-Options: nosniff`, inclusive na chamada interrompida. O cliente curl com `--compressed` também recebeu o fluxo completo.

O ensaio usou Apache local, HTTP/1.1 e um provedor sintético.

## TLS no proxy local

Em 14 de dezembro de 2026, o Apache 2.4.71 terminou TLS na interface de loopback e encaminhou as requisições ao PHP por HTTP/1.1. O cliente Node.js confiou explicitamente no certificado local e validou o nome do servidor. A saída HTTP/2 foi confirmada pela negociação ALPN. Uma cópia descartável do código atual apontou o provedor OpenAI para a fixture local. O MySQL 8.4.3 exclusivo do ensaio recebeu as 20 migrações e duas empresas com domínios e credenciais dedicados.

| Protocolo entre cliente e proxy | Primeiro trecho e fim, empresa A | Primeiro trecho e fim, empresa B | Interrupção após o primeiro trecho |
|---|---:|---:|---|
| HTTPS com HTTP/1.1 | 937 ms e 2.850 ms | 2.826 ms e 4.873 ms | 228 ms, reserva sem confirmação |
| HTTPS com HTTP/2 | 754 ms e 2.713 ms | 2.620 ms e 4.541 ms | 85 ms, reserva sem confirmação |

As duas chamadas completas de cada protocolo receberam `[DONE]` e conciliaram 81 tokens cada. As chamadas interrompidas entregaram o primeiro trecho e ficaram com `tokens_confirmados` nulo. Todos os fluxos aceitos incluíram `X-Request-Id` e `X-Content-Type-Options: nosniff`. Em ambos os protocolos, a ausência de credencial e o escopo exclusivo de catálogo retornaram 401, e a divergência entre empresa da credencial e domínio retornou 403. Essas respostas não abriram reservas.

O tempo até o primeiro trecho da segunda chamada inclui a espera pelo servidor de desenvolvimento PHP, que hospedou a fixture do provedor em um processo. Esses tempos documentam a separação entre os trechos e o fim de cada fluxo local. T19 continua pendente até repetir os dois casos com o proxy, o TLS e o provedor do ambiente de homologação.
