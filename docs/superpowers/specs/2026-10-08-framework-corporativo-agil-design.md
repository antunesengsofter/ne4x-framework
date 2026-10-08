# Design Spec: Framework Corporativo Ágil (ne4x-framework)

**Data:** 2026-10-08  
**Status:** Aprovado em Brainstorming  
**Autor:** Antigravity & Antunes  

---

## 1. Visão Geral e Objetivos do Sistema

O **Framework Corporativo Ágil** é um micro-framework em PHP 8.2+ de alta performance projetado especificamente para rodar com eficiência máxima em ambientes de **hospedagem compartilhada** (cPanel, LiteSpeed Web Server, CloudLinux) sob domínios e subdomínios, com suporte comprovado a mais de **40 requisições simultâneas concorrentes** sem exaustão de I/O, saturação de memória ou esgotamento do pool de processos.

### Objetivos Primários:
1. **Núcleo HTTP Ultraleve:** Kernel mínimo, `Requisicao` imutável, `Resposta` (HTML e JSON) e `Roteador` com resolução de rotas estáticas em tempo constante **O(1)**.
2. **Motor de Templates Nativo ("Blade/Twig"):** Compilador baseado em expressões regulares simples gerando arquivos PHP cacheados de alta velocidade com validação por timestamp (`filemtime`) e suporte a OPcache.
3. **Persistência Segura (MySQL/MariaDB via PDO):** Conexão Singleton sob demanda (*lazy-loading*), `PDO::ATTR_EMULATE_PREPARES => false`, conexões não persistentes (`PDO::ATTR_PERSISTENT => false` para proteger `max_user_connections`) e `RepositorioBase` com blindagem contra Mass Assignment.
4. **Integração Desacoplada com CMSs:** Comunicação assíncrona com WordPress, Drupal e Joomla via cURL nativo com timeouts rígidos (2 a 3 segundos) e receptor de webhooks com verificação criptográfica HMAC SHA-256 via `hash_equals()`.
5. **Dashboard Corporativo Server-Driven:** Interface limpa para monitoramento de KPIs de latência, memória e eventos de CMS.

---

## 2. Restrições e Padrões Não Negociáveis (Constraints)

- **Idioma & Nomenclatura:** 100% em Português do Brasil (PT-BR) para todas as classes, métodos, propriedades, exceções, comentários técnicos e templates.
- **Tipagem Estrita:** Uso obrigatório de `declare(strict_types=1);` no topo de todos os arquivos PHP.
- **Zero Reflexão em Runtime:** Proibição de `ReflectionClass` no ciclo de vida da requisição para preservar CPU e tempo de resposta.
- **Isolamento de Diretórios:** O núcleo do framework reside em `nucleo_framework/` (fora do alcance público), enquanto o ponto de entrada restrito reside em `public_html/api_app/`.
- **Teto de Recursos:** Consumo de memória por requisição inferior a **4 MB** e tempo de resposta em microsserviços < 2ms.
- **Segurança:** Prepared statements obrigatórios em 100% das queries; escape automático de XSS via `htmlspecialchars()` nas views; proteção de buffers via `ob_clean()`.

---

## 3. Arquitetura Física de Pastas e Componentes

```
ne4x-framework/
├── public_html/
│   └── api_app/
│       ├── .htaccess                    # Reescrita para index.php e headers de segurança
│       └── index.php                    # Ponto de entrada leve (bootstrap + despacho)
└── nucleo_framework/
    ├── inicializador.php                # Autoloader PSR-4 nativo, constantes e error handler
    ├── Comum/
    │   ├── ExcecaoFramework.php         # Exceção base do sistema
    │   ├── ExcecaoRotaNaoEncontrada.php # Erro 404
    │   ├── ExcecaoSeguranca.php         # Falhas de autenticação/assinatura
    │   └── ExcecaoBanco.php             # Erros de persistência encapsulados
    ├── Configuracao/
    │   ├── app.php                      # Parâmetros gerais e limites de recursos
    │   ├── banco.php                    # Credenciais de banco de dados
    │   ├── cms.php                      # Configurações de integração com CMS
    │   └── rotas.php                    # Mapeamento declarativo de rotas
    ├── Http/
        ├── NucleoHttp.php               # Pipeline central (Requisicao -> Roteador -> Resposta)
        ├── Requisicao.php               # DTO imutável (readonly) com lazy JSON decoding
        ├── Resposta.php                 # Envio seguro de cabeçalhos e buffers limpos
        └── Roteador.php                 # Tabela hash O(1) + regex dinâmico compilado
    ├── Visao/
        ├── CompiladorVisao.php          # Compilador de sintaxe ({{ }}, @se, @paracada, @estende)
        ├── GerenciadorVisao.php         # Cache com filemtime e isolamento de escopo
        └── Telas/
            ├── layouts/
            │   └── principal.visao.php  # Layout corporativo mestre
            └── dashboard/
                └── inicio.visao.php     # Painel corporativo com estatísticas
    ├── Banco/
        ├── ConexaoBanco.php             # PDO Singleton com Lazy Connection
        └── RepositorioBase.php          # CRUD protegido com anti-mass assignment e transações
    ├── Integracao/
        ├── ClienteCmsHttp.php           # cURL nativo com timeouts de 2 a 3s e fallback
        └── ReceptorGancho.php           # Webhook receiver com HMAC SHA-256 (hash_equals)
    ├── Aplicacao/
        └── Controladores/
            ├── ControladorDashboard.php # Controlador do painel administrativo
            ├── ControladorWebhookCms.php# Recepção de eventos assíncronos de CMS
            └── ControladorApiStatus.php # Endpoint de verificação de latência e saúde
    └── Armazenamento/
        ├── Cache/
        │   └── Visoes/                  # Templates compilados em PHP puro
        └── Logs/                        # Logs de eventos e contingências
```

---

## 4. Detalhamento dos Módulos Principais

### 4.1 Núcleo HTTP
- **`inicializador.php`:**
  - Registra autoloader PSR-4 com `spl_autoload_register` resolvendo `Nucleo\` para `nucleo_framework/`.
  - Configura `error_reporting(E_ALL)`, manipulador global de exceções não capturadas e timezone `America/Sao_Paulo`.
- **`Requisicao`:**
  - Classe `readonly` com propriedades tipadas: `metodo`, `caminho`, `parametros`, `dadosPost`, `cabecalhos`, `corpoBruto`.
  - Método `obterJson(): array` decodifica o payload JSON sob demanda via `json_decode(..., true)`.
- **`Resposta`:**
  - Controla `status`, `cabecalhos` e `conteudo`.
  - Garante limpeza de buffers corrompidos via `ob_clean()` antes de enviar cabeçalhos e corpo.
- **`Roteador`:**
  - Registra `$rotasEstaticas[$metodo][$caminho] = $acao`.
  - Registra `$rotasDinamicas[$metodo][] = ['padrao' => $regex, 'acao' => $acao, 'parametros' => [...]]`.
  - Na resolução: verifica primeiro se `$rotasEstaticas` possui a chave correspondente. Se sim, dispara a ação em **O(1)** sem executar expressões regulares.

### 4.2 Motor de Templates Nativo
- **Diretivas Suportadas:**
  - `{{ $variavel }}`: Saída escapada com proteção XSS automática.
  - `{!! $variavel !!}`: Saída bruta de HTML sanitizado.
  - `@se(...)`, `@senao`, `@senaose(...)`, `@fimse`.
  - `@paracada(...)`, `@fimparacada`.
  - `@estende('layouts/principal')`, `@secao('nome')`, `@fimsecao`, `@renderiza('nome')`.
- **Estratégia de Cache:**
  - Cada arquivo `.visao.php` gera um cache `armazenamento/cache/visoes/[md5].php`.
  - O `GerenciadorVisao` compara `filemtime($arquivoOriginal) > filemtime($arquivoCache)`. A compilação só é disparada se o arquivo fonte tiver sido alterado. O arquivo gerado é aproveitado pelo OPcache.

### 4.3 Camada de Dados PDO
- **`ConexaoBanco`:**
  - Conexão aberta estritamente sob demanda.
  - `PDO::ATTR_EMULATE_PREPARES => false`.
  - `PDO::ATTR_PERSISTENT => false` (encerra ao final da requisição).
- **`RepositorioBase`:**
  - Array `$camposPermitidos = [...]` para filtragem obrigatória de dados.
  - Prepared statements parametrizados para todas as operações SQL.
  - Métodos transacionais com rollback automático.

### 4.4 Integração CMS & Webhooks
- **`ClienteCmsHttp`:**
  - cURL nativo com `CURLOPT_CONNECTTIMEOUT = 2` e `CURLOPT_TIMEOUT = 3`.
  - Retorna `ResultadoHttp` contendo status, cabeçalhos, corpo e boolean de sucesso sem travar processos do servidor compartilhado.
- **`ReceptorGancho`:**
  - Extrai assinatura do cabeçalho `X-Assinatura-Webhook`.
  - Calcula `hash_hmac('sha256', $corpoBruto, $chaveSecreta)`.
  - Valida com `hash_equals()` prevenindo ataques de temporização.

---

## 5. Estratégia de Testes e Validação

1. **Testes de Autoload e Sintaxe:** Validação de todos os arquivos PHP com `php -l`.
2. **Testes do Kernel HTTP:** Simulação de requisições GET, POST, JSON e rotas 404, medindo consumo de memória (< 4 MB).
3. **Testes do Motor de Templates:** Validação de compilação de tags, herança de layout, cache `filemtime` e escape XSS.
4. **Testes do Módulo de Integração CMS:** Teste de verificação HMAC SHA-256 com assinaturas válidas e adulteradas.
5. **Teste de Carga / Concorrência:** Simulação de requisições simultâneas medindo tempo de resposta e ausência de retenção de memória.
