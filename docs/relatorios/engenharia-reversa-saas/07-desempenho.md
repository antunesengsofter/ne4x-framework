# Medição local do HTTP

PHP 8.3.36 no servidor de desenvolvimento e MySQL 8.4.3 no Laragon. Quatro requisições simultâneas, 100 amostras por rota após cinco requisições de aquecimento. O servidor PHP usado no teste processa requisições em série.

| Cenário | p50 | p95 | Pico PHP | Respostas esperadas |
|---|---:|---:|---:|---:|
| Disponibilidade | 47,816 ms | 98,482 ms | 2 MB | 100/100 |
| Saúde com MySQL | 32,804 ms | 91,082 ms | 2 MB | 100/100 |
| API sem credencial | 52,190 ms | 99,570 ms | 2 MB | 100/100 |
| Painel autenticado | 60,262 ms | 131,855 ms | 2 MB | 100/100 |

Reproduza em uma instância local com `php bin/ne4x.php desempenho:medir http://127.0.0.1:8117 4 100`. Defina a variável `NE4X_BENCH_BEARER` por um canal seguro para incluir o painel autenticado.

A referência anterior de 2,44 µs estáticos e 5,52 µs dinâmicos mediu apenas o roteador em CLI. A comparação de regressão exige repetir o mesmo cenário HTTP em uma cópia da versão anterior.

## Ensaio com Apache e MySQL isolado

No Apache 2.4.71, com PHP 8.3.36 e MySQL 8.4.3, foram medidas 200 requisições por cenário, com concorrência 4 e cinco requisições de aquecimento. Além dos dados iniciais, a base continha 1.000 usuários inativos e 10.000 artigos por empresa em duas empresas. Em cada lote de artigos, 40% estavam excluídos logicamente e 10% estavam publicados e visíveis. O painel foi medido com JWT administrativo da empresa com acesso a todos os módulos.

| Cenário | p95 HTTP inicial → final | TTFB p95 final | p95 kernel final | Instruções MySQL por requisição, final | Linhas examinadas por requisição, inicial → final |
|---|---:|---:|---:|---:|---:|
| Disponibilidade | 27,0 → 213,4 ms | 213,4 ms | 64,3 ms | 0 | 0 → 0 |
| Saúde com MySQL | 34,5 → 84,3 ms | 84,3 ms | 29,0 ms | 1 | 1 → 1 |
| Recusa sem credencial | 46,4 → 339,3 ms | 339,3 ms | 315,6 ms | 1 | 0 → 0 |
| Painel autenticado | 836,7 → 101,9 ms | 101,9 ms | 54,4 ms | 3 | 10.066 → 6.066 |
| Primeira página de usuários | 93,8 → 142,1 ms | 142,0 ms | 97,6 ms | 3 | 1.116 → 115 |

Todos os lotes tiveram 200 respostas com o status esperado e pico de memória PHP de 2 MB. O p50 da listagem de usuários caiu de 44,3 para 28,4 ms, enquanto o p95 subiu. A oscilação nas rotas sem mudança de consulta indica que este ensaio local demonstra redução do trabalho SQL, com uma referência HTTP que precisa ser repetida em homologação.

A migração 018 adiciona um índice no CMS para a contagem de artigos ativos e a listagem de publicados por data. Em `EXPLAIN ANALYZE`, a contagem passou de uma leitura de 10.000 entradas com filtro para uma leitura coberta de 6.000 entradas. A consulta de 20 publicados passou de ler 10.000 entradas e ordenar os resultados a percorrer 20 entradas em ordem inversa do índice. A paginação simples de usuários usa o índice composto já existente. O plano passou de ler 1.001 linhas e ordenar a ler 51 linhas já ordenadas. Foram conferidas duas páginas consecutivas e a busca por e-mail.

Para reproduzir, rode `php bin/ne4x.php desempenho:medir http://127.0.0.1:18089 4 200` em um servidor Apache local apontado para a base sintética. Defina `NE4X_BENCH_BEARER` para incluir o painel e `NE4X_BENCH_ADMIN=1` para incluir a listagem administrativa com esse mesmo token. Para contar instruções SQL, use `NE4X_BENCH_SQL=1`, `APP_ENV=testing` e um banco com prefixo `ne4x_saas_verificacao_`. Configure `NE4X_BENCH_SQL_USER` com a conta exclusiva do servidor HTTP no MySQL. Rode o medidor com outra conta, com acesso às tabelas do Performance Schema. A coleta inclui SQL direto e execuções de instruções preparadas e exclui as instruções do medidor.

A referência inicial corresponde ao mesmo código SaaS antes das duas otimizações de consulta, com a mesma base sintética. O ensaio a seguir usa um commit anterior à atualização como referência histórica local.

## Comparação histórica de `/api/status`

A revisão `a06de64` (HEAD antes das alterações locais da atualização) e a versão SaaS consultam o MySQL para determinar se o serviço está operacional. A resposta histórica inclui metadados e tem 487 bytes. A resposta atual tem 24 bytes. Na tag `v1.2.0` (`3716ee0`), a rota retornava métricas sem consultar o MySQL. O contrato do painel mudou e a API de usuários administrativos ainda não existia em `a06de64`.

As duas versões foram servidas pelo mesmo processo Apache 2.4.71, com PHP 8.3.36, mesmo MySQL 8.4.3, conta SQL e base sintética. Cada versão teve quatro rodadas de 120 requisições medidas com concorrência 4, após cinco requisições de aquecimento por rodada. A ordem das versões alternou entre as rodadas.

| Medida | `a06de64` | SaaS atual |
|---|---:|---:|
| Respostas HTTP 200 | 480/480 | 480/480 |
| Mediana dos quatro p50 HTTP | 13,903 ms | 18,863 ms |
| Mediana dos quatro p95 HTTP | 38,285 ms | 52,699 ms |
| p95 HTTP por rodada | 44,022 · 28,056 · 32,547 · 70,269 ms | 63,748 · 35,308 · 41,649 · 115,005 ms |
| Mediana dos quatro p95 TTFB | 38,254 ms | 52,667 ms |
| Mediana dos quatro p95 do kernel | 18,46 ms | 15,25 ms |
| Instruções MySQL por requisição | 2 | 1 |
| Linhas examinadas por requisição | 2 | 0,992 a 1 |
| Pico de memória PHP | 2 MB | 2 MB |

A versão atual executou metade das instruções SQL, mas o p95 HTTP foi maior nas quatro rodadas. A mediana dos p95 subiu 37,7%. Os resultados se aplicam a esta rota e a este ambiente. A variação entre rodadas e o tamanho diferente das respostas limitam a atribuição do delta a uma parte específica do código.

Para repetir o ensaio, configure `NE4X_BENCH_CENARIOS=publico_com_mysql` junto das variáveis de coleta SQL descritas acima. Execute o mesmo medidor da versão atual contra as duas portas locais com concorrência 4 e 120 amostras. O medidor também aceita uma lista de cenários separados por vírgula, respeitando os requisitos de credencial de cada cenário. Para completar T20, ainda é preciso comparar os fluxos de contrato equivalente com a release escolhida e dados representativos em homologação.

Em um host de homologação cujo proxy TLS aceite conexões na interface local, use `php bin/ne4x.php desempenho:medir https://homologacao.exemplo.test:8443 4 120` com o domínio e a porta da instância. O medidor fixa o destino em `127.0.0.1`, preserva o domínio no SNI e no cabeçalho `Host` e verifica o certificado. Se o ambiente usar uma autoridade certificadora interna, forneça o arquivo da CA com `php -d curl.cainfo=/caminho/ca.pem`. Na comparação, use a mesma configuração de TLS e registre a revisão e o endereço de cada rodada.

O ensaio local do cliente HTTPS confirmou 20 respostas autenticadas com o SNI e o `Host` esperados. Um certificado de outro domínio produziu falha de medição e o cenário HTTP original continuou produzindo 20 respostas válidas. Esse ensaio cobre o transporte do medidor. Os percentis da aplicação em homologação continuam pendentes.

## Tempo até o primeiro byte fora de `lidar()`

O medidor calcula `ttfb_menos_kernel_p50_ms` e `ttfb_menos_kernel_p95_ms` a partir do TTFB e do cabeçalho `X-Tempo-Execucao-Ms` da mesma resposta. O contador `amostras_pareadas_ttfb_kernel` mostra quantas respostas tinham os dois tempos. As métricas ficam nulas sem amostras pareadas. A diferença reúne espera antes de entrar em PHP e em `lidar()`, carregamento de código, montagem e envio dos cabeçalhos e o transporte até o cliente. Ela não distingue o custo individual de cada parte.

No segundo ensaio, ambos os pontos de entrada usaram a mesma conta MySQL local. Foram quatro rodadas alternadas de 100 requisições por versão e nível de concorrência, com cinco aquecimentos por rodada. Todas as respostas devolveram HTTP 200 e o cabeçalho de tempo do kernel. A tabela mostra a mediana dos p95 de cada rodada.

| Concorrência | Revisão | p95 HTTP | p95 de `lidar()` | p95 da diferença pareada entre TTFB e `lidar()` |
|---:|---|---:|---:|---:|
| 1 | `a06de64` | 14,693 ms | 7,695 ms | 7,134 ms |
| 1 | SaaS atual | 16,198 ms | 6,905 ms | 9,718 ms |
| 4 | `a06de64` | 33,284 ms | 15,970 ms | 18,361 ms |
| 4 | SaaS atual | 40,386 ms | 12,950 ms | 28,478 ms |

O p95 mediano do kernel caiu para ambos os níveis de concorrência. O p95 mediano da diferença até o primeiro byte subiu. Esse resultado refina a localização do custo observado nesta rota, que inclui processamento fora de `lidar()` e espera no servidor ou no cliente.

### Comparação das regras Apache

Um terceiro ensaio executou seis rodadas de 80 requisições por configuração, concorrência 1, com todas as ordens possíveis das três configurações. A configuração adicional serviu a versão atual pelo mesmo processo Apache e com o mesmo webroot, usando uma regra de reescrita no VirtualHost igual à histórica para `/api/status`. A configuração padrão da aplicação continuou usando a reescrita em `.htaccess`. A tabela mostra a mediana dos p95 de cada rodada.

| Código e reescrita | TTFB p95 | p95 de `lidar()` | p95 da diferença pareada |
|---|---:|---:|---:|
| `a06de64`, VirtualHost | 15,398 ms | 8,155 ms | 6,987 ms |
| SaaS atual, VirtualHost | 12,854 ms | 5,300 ms | 7,703 ms |
| SaaS atual, `.htaccess` | 14,311 ms | 5,455 ms | 8,727 ms |

Com o mesmo código, a regra do VirtualHost apresentou uma diferença pareada menor em quatro das seis rodadas. A mediana do p95 dessa diferença caiu de 8,727 para 7,703 ms e continuou acima dos 6,987 ms históricos. O TTFB agregado mudou de ordem entre os ensaios, o que limita a generalização. A configuração adicional foi usada apenas na comparação local. A medição com configuração e carga representativas do destino permanece pendente.

### Efeito do OPcache em `/api/status`

O Apache local usou PHP 8.3.36, MySQL 8.4.3 e a mesma regra de reescrita no VirtualHost para as duas revisões. Houve quatro rodadas por estado do OPcache e revisão, com cinco requisições de aquecimento antes de cada série de 100 e concorrência 4. A sequência alternou a ordem das revisões e os estados do cache. Um endpoint temporário de loopback confirmou o estado efetivo do OPcache a cada reinício do Apache. As 1.600 respostas retornaram HTTP 200 com tempos pareados. A tabela mostra a mediana dos quatro p95 de cada cenário.

| Código | OPcache | p95 HTTP | TTFB p95 | p95 do kernel | p95 da diferença pareada |
|---|---|---:|---:|---:|---:|
| `a06de64` | Inativo | 17,490 ms | 17,461 ms | 8,815 ms | 7,978 ms |
| SaaS atual | Inativo | 24,078 ms | 24,044 ms | 8,830 ms | 17,194 ms |
| `a06de64` | Ativo | 8,165 ms | 8,134 ms | 4,515 ms | 4,326 ms |
| SaaS atual | Ativo | 9,491 ms | 9,466 ms | 3,605 ms | 6,021 ms |

Com OPcache ativo, o p95 HTTP da versão SaaS caiu 60,6% nesse ambiente. A diferença entre as revisões caiu de 37,7% para 16,2%. A versão SaaS ainda teve maior tempo até o primeiro byte fora de `lidar()`, enquanto a mediana do p95 dentro de `lidar()` ficou abaixo da histórica com o cache ativo. A comparação em homologação deve registrar o estado do OPcache, manter a mesma configuração nas duas revisões e repetir a medição com os dados e a carga do destino.

### Listagem pública do CMS

As duas revisões renderizaram os mesmos 30 artigos de `/blog`, na mesma ordem, com a empresa `acme` e a mesma base de 20 mil artigos sintéticos distribuídos entre duas empresas. A resposta histórica tinha 71.910 bytes e a SaaS, 70.821. Os dois pontos de entrada usaram OPcache ativo, a mesma regra no VirtualHost e o mesmo esquema MySQL 020. Cada combinação teve quatro rodadas de 100 amostras com concorrência 4, após cinco requisições de aquecimento. As 1.600 respostas foram HTTP 200.

| Cenário | p95 HTTP | TTFB p95 | p95 do kernel | Instruções MySQL por requisição | Linhas examinadas por requisição |
|---|---:|---:|---:|---:|---:|
| `a06de64` no primeiro ensaio | 13,498 ms | 13,212 ms | 9,745 ms | 3 | 38,61 a 39 |
| SaaS antes de combinar as consultas | 21,578 ms | 21,133 ms | 14,995 ms | 4 | 38,61 a 39 |
| `a06de64` na repetição | 14,170 ms | 13,894 ms | 10,385 ms | 3 | 39 |
| SaaS com resolução de domínio e empresa em uma consulta | 18,725 ms | 18,317 ms | 13,855 ms | 3 | 40 |

Os percentis da tabela são medianas das quatro rodadas. A mudança retirou uma instrução SQL por requisição e acrescentou cerca de uma linha examinada. O p95 HTTP local da versão SaaS caiu 13,2% entre os ensaios. A referência histórica oscilou entre as execuções, e a versão SaaS continuou acima dela. Com um domínio cadastrado, a consulta valida a empresa vinculada antes de exibir o CMS, preservando a recusa para empresa suspensa ou sem plano.

Para incluir a listagem no medidor, configure `NE4X_BENCH_CMS=1` e selecione `NE4X_BENCH_CENARIOS=blog_publico`. Mantenha a mesma empresa, distribuição dos artigos, reescrita e configuração PHP em ambas as versões. A comparação em homologação continua pendente.

### Domínio e autorização na primeira página de usuários

O mesmo JWT de uma conta administrativa da base descartável retornou a primeira página de `/api/admin/usuarios` com JSON idêntico antes e depois de combinar a validação do domínio com a consulta de permissões. A mudança preserva as consultas do plano, dos papéis e da revogação. Foram quatro rodadas de 100 requisições por revisão em cada ensaio, com OPcache ativo, cinco aquecimentos e concorrência 4. O PHP 8.3.36 e o MySQL 8.4.3 foram os mesmos nas duas revisões. Todas as 1.600 respostas foram HTTP 200.

| Configuração do ensaio | p95 HTTP antes e depois | TTFB p95 antes e depois | p95 do kernel antes e depois |
|---|---:|---:|---:|
| Reescrita no VirtualHost, com política de override diferente entre os diretórios | 20,746 → 26,550 ms | 20,712 → 26,518 ms | 13,765 → 15,020 ms |
| Reescrita no VirtualHost e override desativado em ambos os diretórios | 18,021 → 15,285 ms | 17,977 → 15,269 ms | 11,240 → 9,625 ms |

A tabela usa a mediana dos quatro p95 por cenário. Nos dois ensaios, a mediana de instruções MySQL por requisição caiu de três para duas. Os contadores registraram 115 linhas examinadas por requisição. Com a reescrita equivalente, o p95 HTTP caiu 15,2%. Os dois ensaios deram sinais diferentes para a latência HTTP. A contagem SQL confirma uma instrução a menos, enquanto a comparação da latência permanece condicionada à infraestrutura de homologação.

### Perfil do inicializador com configuração equivalente

A comparação histórica no checkout comparava a presença de um arquivo `.env` no candidato com a sua ausência no export da referência. Para medir esse efeito, um único ponto de entrada diagnóstico no Apache 2.4.71 chamou o inicializador, o construtor e o kernel de cada revisão. Os dois lados usaram PHP 8.3.36 com OPcache, MySQL 8.4.3 e o mesmo processo Apache. Cada cenário teve seis rodadas alternadas de 90 amostras por revisão, com concorrência 3 e oito aquecimentos por rodada. Todas as respostas foram HTTP 200.

| Configuração nas duas revisões | Inicializador p95, histórico → SaaS | TTFB p95, histórico → SaaS |
|---|---:|---:|
| Sem arquivo `.env` | 0,619 → 0,595 ms | 11,062 → 8,267 ms |
| Mesmo `.env` sintético | 2,231 → 2,161 ms | 9,457 → 7,806 ms |

A tabela usa a mediana dos seis p95 por cenário. Neste ensaio o tempo do inicializador foi semelhante entre as revisões sob as mesmas condições. A presença do `.env` aumentou o custo observado no inicializador de ambas. A latência total oscilou independentemente desse custo. O ponto de entrada de diagnóstico indica onde o custo ocorre. A medição da rota em homologação deve usar os pontos de entrada normais e registrar a origem da configuração de cada revisão.

### Rotas reais com configuração equivalente

As rotas `/api/status` e `/blog` foram medidas pelos pontos de entrada normais de `a06de64` e da versão SaaS. Dois VirtualHosts usaram a mesma regra de reescrita, o mesmo `.env` sintético, Apache 2.4.71, PHP 8.3.36 com OPcache ativo e MySQL 8.4.3. As duas versões usaram a mesma conta SQL de leitura e o mesmo banco de 20.003 artigos. Os links do blog saíram na mesma ordem. A resposta de `/api/status` continuou com o contrato de cada revisão.

Cada combinação de rota e revisão teve seis rodadas de 100 requisições com concorrência 4 e cinco aquecimentos por rodada. A ordem das revisões alternou entre as rodadas. As 2.400 respostas medidas foram HTTP 200. Os tempos abaixo são as medianas dos p95 das seis rodadas.

| Rota | p95 HTTP, histórico → SaaS | TTFB p95, histórico → SaaS | Kernel p95, histórico → SaaS | SQL por requisição | Linhas examinadas |
|---|---:|---:|---:|---:|---:|
| `/api/status` | 14,628 → 9,143 ms | 14,596 → 9,119 ms | 6,145 → 3,630 ms | 2 → 1 | 2 → 1 |
| `/blog` | 18,600 → 18,884 ms | 18,218 → 18,379 ms | 13,050 → 12,585 ms | 3 → 3 | 39 → 40 |

O p95 HTTP do status caiu 37,5% neste ensaio. O blog variou entre 14,924 e 22,097 ms na referência e entre 16,597 e 20,771 ms no candidato, com diferença de 1,5% na mediana. A equivalência das configurações aumenta a comparabilidade local. T20 ainda exige a carga e a infraestrutura de homologação.
