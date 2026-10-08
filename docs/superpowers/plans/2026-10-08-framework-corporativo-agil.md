# Framework Corporativo Ágil — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Construir a arquitetura completa do "Framework Corporativo Ágil" em PHP 8.2+ para hospedagem compartilhada (cPanel / LiteSpeed / CloudLinux), com núcleo HTTP ultraleve, motor de templates próprio, persistência PDO segura, integração desacoplada com CMSs (WordPress/Drupal) e suporte a 40+ requisições concorrentes com consumo de RAM < 4 MB.

**Architecture:** Clean MVC com separação física estrita: núcleo protegido em `nucleo_framework/` fora do webroot e ponto de entrada mínimo em `public_html/api_app/`. Resolução de rotas em tabela hash O(1), templates compilados para PHP nativo com cache baseado em timestamp (`filemtime`), conexão PDO *lazy-loading* não-persistente e webhooks seguros com validação HMAC SHA-256 via `hash_equals()`.

**Tech Stack:** PHP 8.2+ (CLI / LiteSpeed), PDO MySQL/MariaDB, cURL nativo, OPcache, Git, PowerShell (ambiente Windows Herd).

## Global Constraints

- **Nomenclatura 100% em PT-BR:** Classes, métodos, propriedades, exceções, variáveis e templates em Português do Brasil.
- **Tipagem Estrita:** `declare(strict_types=1);` mandatório no topo de cada arquivo PHP.
- **Zero Reflexão em Runtime:** Nenhuma chamada a `ReflectionClass` no ciclo de vida da requisição.
- **Isolamento Físico:** Arquivos de lógica e configuração estritamente em `nucleo_framework/`; ponto de entrada público em `public_html/api_app/`.
- **Teto de Recursos:** Consumo de memória por requisição < 4 MB.
- **Segurança:** Prepared statements obrigatórios com placeholders `:param`; proteção contra mass-assignment; validação criptográfica via `hash_equals()`; escape XSS automático via `htmlspecialchars()`.

---

### Task 1: Bootstrap, Estrutura de Diretórios, Exceções e Ponto de Entrada

**Files:**
- Create: `nucleo_framework/inicializador.php`
- Create: `nucleo_framework/Comum/ExcecaoFramework.php`
- Create: `nucleo_framework/Comum/ExcecaoRotaNaoEncontrada.php`
- Create: `nucleo_framework/Comum/ExcecaoSeguranca.php`
- Create: `nucleo_framework/Comum/ExcecaoBanco.php`
- Create: `nucleo_framework/Configuracao/app.php`
- Create: `public_html/api_app/index.php`
- Create: `public_html/api_app/.htaccess`
- Test: `testes/teste_bootstrap.php`

**Interfaces:**
- Produces: Autoloader PSR-4 nativo mapeando namespace `Nucleo\` para `nucleo_framework/`, constantes globais e classes de exceção base.

- [ ] **Step 1: Escrever as classes de exceção em `nucleo_framework/Comum/`**

Criar as exceções com `declare(strict_types=1);`:
- `ExcecaoFramework` extends `\Exception`
- `ExcecaoRotaNaoEncontrada` extends `ExcecaoFramework`
- `ExcecaoSeguranca` extends `ExcecaoFramework`
- `ExcecaoBanco` extends `ExcecaoFramework`

- [ ] **Step 2: Criar arquivo de configuração `nucleo_framework/Configuracao/app.php`**

Retornar array com `nome`, `ambiente`, `debug`, `limite_memoria_mb` e `fuso_horario`.

- [ ] **Step 3: Implementar `nucleo_framework/inicializador.php`**

Implementar autoloader PSR-4 nativo via `spl_autoload_register` que traduz `Nucleo\` para `__DIR__ . '/'`, define constantes `CAMINHO_NUCLEO`, `CAMINHO_PUBLICO`, `CAMINHO_ARMAZENAMENTO` e configura `date_default_timezone_set('America/Sao_Paulo')`.

- [ ] **Step 4: Criar `public_html/api_app/index.php` e `.htaccess`**

Escrever o ponto de entrada web seguro com verificação de carregamento do inicializador e `.htaccess` com diretivas LiteSpeed/Apache.

- [ ] **Step 5: Escrever teste de unidade `testes/teste_bootstrap.php` e validar**

Executar:
```powershell
php testes/teste_bootstrap.php
```
Esperado: Validação de que classes do namespace `Nucleo\` são carregadas pelo autoloader nativo sem erros.

- [ ] **Step 6: Commit**

```bash
git add nucleo_framework/ public_html/ testes/teste_bootstrap.php
git commit -m "feat: implementar bootstrap, autoloader psr4 nativo e ponto de entrada publico"
```

---

### Task 2: Núcleo HTTP (Requisicao, Resposta, Roteador O(1) e NucleoHttp)

**Files:**
- Create: `nucleo_framework/Http/Requisicao.php`
- Create: `nucleo_framework/Http/Resposta.php`
- Create: `nucleo_framework/Http/Roteador.php`
- Create: `nucleo_framework/Http/NucleoHttp.php`
- Create: `nucleo_framework/Configuracao/rotas.php`
- Test: `testes/teste_http.php`

**Interfaces:**
- Consumes: Autoloader da Task 1.
- Produces: Pipeline HTTP completo: `NucleoHttp::lidar(Requisicao): Resposta`.

- [ ] **Step 1: Implementar `nucleo_framework/Http/Requisicao.php`**

Classe `readonly` contendo:
- `capturar()`: Factory estática a partir das superglobais
- `criarSimulada(string $metodo, string $caminho, array $parametros = [], array $dadosPost = [], array $cabecalhos = [], string $corpo = '')`: Auxiliar de teste
- `obterJson(): array`: Decodificação lazy de JSON

- [ ] **Step 2: Implementar `nucleo_framework/Http/Resposta.php`**

Classe contendo:
- Construtor com status, cabeçalhos e conteúdo
- Métodos estáticos `json(array $dados, int $status = 200)` e `html(string $conteudo, int $status = 200)`
- `enviar()`: Limpa buffers com `ob_clean()`, envia status e cabeçalhos de segurança, e imprime o corpo

- [ ] **Step 3: Implementar `nucleo_framework/Http/Roteador.php`**

Classe contendo:
- Arrays segregados: `$rotasEstaticas` e `$rotasDinamicas`
- Métodos `obter()`, `postar()`, `adicionar()`
- Método `despachar(Requisicao $requisicao): Resposta` com resolução estática direta em **O(1)** e regex compilado como fallback
- Dispara `ExcecaoRotaNaoEncontrada` se não encontrar correspondência

- [ ] **Step 4: Implementar `nucleo_framework/Http/NucleoHttp.php`**

Kernel com medição de memória de início e término (`memory_get_peak_usage(true)`), tratamento de exceções com resposta padronizada e despacho no Roteador.

- [ ] **Step 5: Escrever teste de unidade `testes/teste_http.php` e validar**

Executar:
```powershell
php testes/teste_http.php
```
Esperado: Validação de rotas estáticas O(1), rotas dinâmicas com parâmetros, rotas 404, payloads JSON e checagem de consumo de memória (< 4 MB).

- [ ] **Step 6: Commit**

```bash
git add nucleo_framework/Http/ nucleo_framework/Configuracao/rotas.php testes/teste_http.php
git commit -m "feat: implementar nucleo http com roteador em tabela hash O(1)"
```

---

### Task 3: Motor de Templates Nativo (CompiladorVisao, GerenciadorVisao, Layouts e Cache)

**Files:**
- Create: `nucleo_framework/Visao/CompiladorVisao.php`
- Create: `nucleo_framework/Visao/GerenciadorVisao.php`
- Create: `nucleo_framework/Visao/Telas/layouts/principal.visao.php`
- Create: `nucleo_framework/Visao/Telas/dashboard/inicio.visao.php`
- Test: `testes/teste_visao.php`

**Interfaces:**
- Consumes: Autoloader e constantes do inicializador.
- Produces: `GerenciadorVisao::renderizar(string $visao, array $dados = []): string`.

- [ ] **Step 1: Implementar `nucleo_framework/Visao/CompiladorVisao.php`**

Compilador com expressões regulares compilando:
- `{{ $expr }}` -> escape com `htmlspecialchars`
- `{!! $expr !!}` -> saída sem escape
- `@se(...)`, `@senao`, `@senaose(...)`, `@fimse`
- `@paracada(...)`, `@fimparacada`
- `@estende(...)`, `@secao(...)`, `@fimsecao`, `@renderiza(...)`

- [ ] **Step 2: Implementar `nucleo_framework/Visao/GerenciadorVisao.php`**

Gerenciador com:
- Criação automática da pasta `nucleo_framework/Armazenamento/Cache/Visoes/`
- Comparação de timestamps com `filemtime()`
- Execução isolada de templates compilados com extração de variáveis segura

- [ ] **Step 3: Criar templates corporativos em `nucleo_framework/Visao/Telas/`**

Criar `layouts/principal.visao.php` e `dashboard/inicio.visao.php` com estilo corporativo responsivo embutido.

- [ ] **Step 4: Escrever teste `testes/teste_visao.php` e validar**

Executar:
```powershell
php testes/teste_visao.php
```
Esperado: Validação de escape XSS, condicionais, laços, herança de layout e reuso de cache sem recompilação.

- [ ] **Step 5: Commit**

```bash
git add nucleo_framework/Visao/ testes/teste_visao.php
git commit -m "feat: implementar motor de templates nativo com compilador e cache"
```

---

### Task 4: Camada de Persistência PDO (ConexaoBanco Lazy-Loading e RepositorioBase)

**Files:**
- Create: `nucleo_framework/Configuracao/banco.php`
- Create: `nucleo_framework/Banco/ConexaoBanco.php`
- Create: `nucleo_framework/Banco/RepositorioBase.php`
- Test: `testes/teste_banco.php`

**Interfaces:**
- Consumes: Configurações de banco e PDO.
- Produces: Conexão sob demanda e repositório base com anti-mass-assignment e transações ACID.

- [ ] **Step 1: Implementar `nucleo_framework/Configuracao/banco.php`**

Retornar array com credenciais (`driver`, `host`, `porta`, `banco`, `usuario`, `senha`, `charset`).

- [ ] **Step 2: Implementar `nucleo_framework/Banco/ConexaoBanco.php`**

Singleton que conecta apenas na primeira chamada a `obterPdo()`, com:
- `PDO::ATTR_EMULATE_PREPARES => false`
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
- `PDO::ATTR_PERSISTENT => false` (conexão não persistente para cPanel)
- Suporte a injetar instância PDO alternativa para testes automatizados

- [ ] **Step 3: Implementar `nucleo_framework/Banco/RepositorioBase.php`**

Classe abstrata com:
- `$camposPermitidos = [...]`
- `filtrarCampos(array $dados): array` (rejeita mass assignment)
- Métodos CRUD com Prepared Statements (`buscarPorId`, `buscarTodos`, `inserir`, `atualizar`, `remover`)
- Controle transacional (`iniciarTransacao`, `confirmarTransacao`, `reverterTransacao`, `executarTransacional`)

- [ ] **Step 4: Escrever teste `testes/teste_banco.php` e validar**

Executar:
```powershell
php testes/teste_banco.php
```
Esperado: Validação de CRUD via Prepared Statements, bloqueio de colunas não autorizadas e rollback de transação.

- [ ] **Step 5: Commit**

```bash
git add nucleo_framework/Banco/ nucleo_framework/Configuracao/banco.php testes/teste_banco.php
git commit -m "feat: implementar camada pdo com conexao lazy e repositorio base seguro"
```

---

### Task 5: Módulo de Integração Desacoplada com CMSs (ClienteCmsHttp e ReceptorGancho)

**Files:**
- Create: `nucleo_framework/Configuracao/cms.php`
- Create: `nucleo_framework/Integracao/ClienteCmsHttp.php`
- Create: `nucleo_framework/Integracao/ReceptorGancho.php`
- Test: `testes/teste_integracao.php`

**Interfaces:**
- Consumes: cURL nativo e funções criptográficas `hash_hmac`, `hash_equals`.
- Produces: Cliente HTTP com timeout rígido (2 a 3s) e validador de webhooks.

- [ ] **Step 1: Implementar `nucleo_framework/Configuracao/cms.php`**

Configurações com URLs de WordPress/Drupal e chaves secretas de webhook.

- [ ] **Step 2: Implementar `nucleo_framework/Integracao/ClienteCmsHttp.php`**

Cliente cURL nativo com:
- `CURLOPT_CONNECTTIMEOUT = 2` e `CURLOPT_TIMEOUT = 3`
- Métodos `obter()`, `postar()`, `requisitar()`
- Objeto de retorno estruturado `ResultadoHttp` (status, corpo, cabecalhos, sucesso, erro)
- Fallback gracioso em caso de falha de rede

- [ ] **Step 3: Implementar `nucleo_framework/Integracao/ReceptorGancho.php`**

Receptor de Webhooks com:
- Validação HMAC SHA-256 via `hash_equals()`
- Dispara `ExcecaoSeguranca` se a assinatura for divergente
- Extração estruturada de evento e payload

- [ ] **Step 4: Escrever teste `testes/teste_integracao.php` e validar**

Executar:
```powershell
php testes/teste_integracao.php
```
Esperado: Validação de timeouts e integridade da validação HMAC SHA-256 (aceite de assinatura válida e rejeição de assinatura adulterada).

- [ ] **Step 5: Commit**

```bash
git add nucleo_framework/Integracao/ nucleo_framework/Configuracao/cms.php testes/teste_integracao.php
git commit -m "feat: implementar integracao desacoplada com cms e webhooks hmac sha256"
```

---

### Task 6: Controladores da Aplicação, Roteamento Completo e Teste de Concorrência

**Files:**
- Create: `nucleo_framework/Aplicacao/Controladores/ControladorDashboard.php`
- Create: `nucleo_framework/Aplicacao/Controladores/ControladorWebhookCms.php`
- Create: `nucleo_framework/Aplicacao/Controladores/ControladorApiStatus.php`
- Modify: `nucleo_framework/Configuracao/rotas.php`
- Test: `testes/teste_concorrencia.php`
- Test: `testes/executar_todos.php`

**Interfaces:**
- Consumes: Todos os módulos anteriores.
- Produces: Sistema completo integrado com rotas e validação de 40+ requisições concorrentes.

- [ ] **Step 1: Implementar controladores em `nucleo_framework/Aplicacao/Controladores/`**

- `ControladorDashboard`: Alimenta dados de memória, versão do PHP, tempo de resposta e eventos no layout corporativo
- `ControladorWebhookCms`: Recebe e valida eventos externos via `ReceptorGancho`
- `ControladorApiStatus`: Retorna payload JSON ultra-rápido com status do sistema

- [ ] **Step 2: Atualizar `nucleo_framework/Configuracao/rotas.php`**

Mapear rotas `/`, `/painel`, `/api/status` e `/api/webhooks/cms`.

- [ ] **Step 3: Escrever suíte de teste de concorrência e integridade `testes/teste_concorrencia.php`**

Simular 40 requisições sequenciais/concorrentes medindo:
- Consumo máximo de memória (< 4 MB)
- Latência média por requisição
- Taxa de sucesso de 100%

- [ ] **Step 4: Executar suíte completa de testes**

Executar:
```powershell
php testes/executar_todos.php
```
Esperado: 100% dos testes aprovados em todos os módulos.

- [ ] **Step 5: Commit final**

```bash
git add nucleo_framework/ public_html/ testes/
git commit -m "feat: integrar controladores, rotas e suite de testes de concorrencia"
```
