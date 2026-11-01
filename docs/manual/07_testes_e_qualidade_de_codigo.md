# Módulo 07: Testes Automatizados e Qualidade de Código 🧪🎯

> **Objetivo deste módulo:** Aprender a rodar a suíte oficial de testes do **ne4x-framework**, entender como escrever novos testes automatizados em PHP puro sem dependências externas e aplicar as regras de ouro de engenharia e estilo de código da Ne4x.

---

## 1. A Filosofia de Testes da Ne4x: "Código sem Teste é Dívida Técnica"

Na Ne4x, nós não acreditamos em *"testar manualmente no navegador e achar que está funcionando"*. 

Uma alteração inocente em um método do roteador pode quebrar silenciosamente as rotas da API; uma mudança no compilador de templates pode abrir uma brecha de XSS. Por isso, **toda funcionalidade deve ter um teste automatizado correspondente antes de ser enviada para aprovação**.

### Vantagens da Nossa Abordagem de Testes:
1. **Zero Dependências:** Não exigimos PHPUnit instalado globalmente. Nossos testes rodam com PHP puro em qualquer computador ou servidor compartilhado.
2. **Execução Ultrarrápida:** A suíte completa com **7 suítes e mais de 100 asserções** executa em cerca de **2 segundos**!
3. **Telemetria Integrada:** Todo teste afere o consumo de memória RAM (`memory_get_peak_usage`) e o tempo de execução em milissegundos.

---

## 2. Como Executar a Suíte Completa de Testes

No terminal do PowerShell ou Bash, na raiz do projeto, execute:

```bash
# Executa a suíte completa de 14 grupos de testes em PHP puro:
php tests/executar_todos.php

# Executa a suíte de governança arquitetural e conformidade de camadas:
python -m unittest discover -s tests -p "teste_*.py" -v
python auditor_projeto.py
```

### O que acontece quando você executa esse comando:
O arquivo `tests/executar_todos.php` atua como o Maestro de Testes e executa cada uma das 14 suítes de forma isolada:

```text
🚀 INICIANDO VALIDAÇÃO COMPLETA DO FRAMEWORK CORPORATIVO ÁGIL (tests/)
----------------------------------------------------------------------
▶ Executando: 1. Bootstrap & Autoloader PSR-4 (teste_bootstrap.php)...
   [SUCESSO] Bootstrap, Autoloader PSR-4 e Ponto de Entrada testados com perfeição!
▶ Executando: 2. Núcleo HTTP & Roteador O(1) (teste_http.php)...
   [SUCESSO] Núcleo HTTP, Roteador O(1) e Respostas validados com perfeição!
▶ Executando: 3. Motor de Templates & Cache (teste_visao.php)...
   [SUCESSO] Motor de Templates Nativo, Herança, Proteção XSS e Cache validados!
▶ Executando: 4. Camada de Dados PDO & Anti-Mass-Assignment (teste_banco.php)...
   [SUCESSO] Camada PDO, Conexão Lazy, Repositório Seguro e Anti-Mass Assignment validados!
▶ Executando: 5. Integração CMS & Webhook HMAC SHA-256 (teste_integracao.php)...
   [SUCESSO] Cliente cURL desacoplado e Receptor HMAC SHA-256 validados!
▶ Executando: 6. Teste de Carga & Concorrência (40+ reqs) (teste_concorrencia.php)...
   [SUCESSO] 50 requisições aprovadas com pico de RAM inferior a 4.0 MB!
▶ Executando: 7. i18n O(1), Temas CSS & Ambiente Herd (teste_i18n_temas.php)...
   [SUCESSO] i18n (pt-BR, en-US, es-ES), Temas (Dark/Light/Sistema) e Herd validados!
▶ Executando: 8. Módulos de Domínio & Multi-Tenancy (teste_modulos_dominio.php)...
   [SUCESSO] Todos os 6 módulos de domínio validados com 100% de aprovação!
▶ Executando: 9. Motor de Templates Unificado (teste_motor_templates_unificado.php)...
   [SUCESSO] Motor Blade/Latte/Twig/Plates com filtros e herança aprovado!
▶ Executando: 10. Ne4x IA Gateway & Streaming SSE (teste_gateway_ia.php)...
   [SUCESSO] Streaming SSE nativo via Generator (yield) e roteamento de modelos aprovados!
▶ Executando: 11. Tool Calling O(1) & RAG Híbrido MySQL (teste_tool_calling_rag.php)...
   [SUCESSO] Tool Calling #[FerramentaIa] e busca híbrida vetorial validados!
▶ Executando: 12. Servidor Nativo MCP (teste_servidor_mcp.php)...
   [SUCESSO] JSON-RPC 2.0, Handshake MCP 2024-11-05 e tools/call validados!
▶ Executando: 13. Auditoria Geral & Upgrades Cirúrgicos (teste_auditoria_geral.php)...
   [SUCESSO] Liveness MySQL, limites SaaS e entrypoints validados!
▶ Executando: 14. Camadas Físicas na Raiz & Governança (teste_camadas_raiz_governanca.php)...
   [SUCESSO] Camadas dados/, regras/, backend/ e frontend/ validadas!
======================================================================
🎉 TODAS AS 14 SUÍTES PASSARAM COM 100% DE SUCESSO!
```

---

## 3. Como Escrever um Novo Teste Automatizado

Ao criar um novo módulo ou funcionalidade, crie um arquivo dentro de `testes/` (ex: `testes/teste_meu_modulo.php`).

### Estrutura Padrão de um Teste Ne4x:

```php
<?php

declare(strict_types=1);

// 1. Carrega o ambiente do framework
require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Aplicacao\Controladores\ControladorClientes;

echo "▶ [TESTE] Validando Módulo de Clientes...\n";

$inicio = microtime(true);

// 2. Simula uma requisição HTTP sem precisar do navegador
$requisicao = Requisicao::criarSimulada(
    metodo: 'POST',
    caminho: '/api/clientes',
    dadosPost: ['nome' => 'Acme Corp', 'email' => 'contato@acme.com']
);

// 3. Executa a ação do controlador
$controlador = new ControladorClientes();
$resposta = $controlador->criar($requisicao);

// 4. Asserções (Validações de Sucesso)
assert($resposta->status === 201, "O código HTTP deveria ser 201 Created");
assert(str_contains($resposta->conteudo, 'sucesso'), "A resposta deve conter 'sucesso'");

// 5. Validação de Telemetria (Tetos de Recursos)
$tempoMs = (microtime(true) - $inicio) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($memoriaMb < 4.0, "Consumo de memória deve ser menor que 4.0 MB (foi: {$memoriaMb} MB)");
assert($tempoMs < 50.0, "O tempo de execução deve ser inferior a 50 ms (foi: {$tempoMs} ms)");

echo sprintf("   [SUCESSO] Módulo testado com perfeição! (Tempo: %.2f ms | RAM: %.2f MB)\n", $tempoMs, $memoriaMb);
```

---

## 4. Padrões de Código e Regras de Ouro Ne4x

Para manter o código limpo, consistente e aprovado no Code Review dos seniores, siga rigorosamente estas convenções:

### 1. Tipagem Estrita Obrigatória
Todo arquivo PHP sem exceção DEVE começar com:
```php
<?php

declare(strict_types=1);
```
Isso impede que o PHP faça coerção implícita de tipos e mascara erros lógicos.

### 2. Nomenclatura 100% em Português do Brasil (PT-BR)
Classes, métodos, variáveis e propriedades de domínio devem ser nomeados em Português:
- **Certo:** `class ControladorPedido`, `public function obterTotal()`, `$dataEntrega`.
- **Errado:** `class OrderController`, `public function getTotal()`, `$deliveryDate`.
*(Exceções aplicam-se apenas a termos técnicos universais como `id`, `html`, `json`, `url`, `http`).*

### 3. Proibição de Reflection ou Metaprogramação Pesada
Nunca use `ReflectionClass`, `ReflectionMethod` ou injeções de dependência complexas baseadas em anotações de docblock. Chamadas diretas são centenas de vezes mais rápidas.

### 4. Ciclo Red-Green-Refactor (TDD)
Sempre que for implementar uma funcionalidade nova ou corrigir um bug:
1. **Red:** Escreva o teste que descreve o comportamento desejado e veja-o falhar.
2. **Green:** Escreva o código mais simples possível para fazer o teste passar.
3. **Refactor:** Limpe o código, remova duplicações e garanta que o teste continua verde.

---

## 5. Certo vs. Errado

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Testar a aplicação apenas clicando no formulário pelo navegador. | Escrever um script em `testes/` com asserções automatizadas. | Garante que novas alterações no futuro não quebrem funcionalidades antigas (regressão zero). |
| Esquecer a declaração `declare(strict_types=1);`. | Colocar `declare(strict_types=1);` na primeira linha de todo arquivo PHP. | Detecta incompatibilidades de tipos durante o desenvolvimento e evita comportamentos inesperados. |
| Alterar arquivos do núcleo sem rodar `php testes/executar_todos.php`. | Executar a suíte completa antes de qualquer commit ou abertura de Pull Request. | Garante que todo o ecossistema corporativo continue estável. |

---

## 6. Próximo Passo
Agora é hora de colocar todo esse conhecimento em prática! Siga o [Módulo 08: Tutorial Prático da Primeira Feature](08_tutorial_hands_on_primeira_feature.md) e construa um módulo completo passo a passo.
