# Módulo 02: Arquitetura e Ciclo de Vida HTTP ⚡

> **Objetivo deste módulo:** Entender em detalhes a jornada de uma requisição web desde o momento em que ela atinge o servidor até a devolução dos dados ao cliente, dominando o Autoloader PSR-4 nativo, o Kernel HTTP e o Roteador em tempo constante $O(1)$.

---

## 1. O Fluxo de Execução Completo

Quando um cliente (navegador, aplicativo móvel ou webhook) faz uma chamada para o **ne4x-framework**, este é o caminho exato percorrido:

```mermaid
sequenceDiagram
    autonumber
    actor Cliente as Navegador / API
    participant Web as Servidor Web (.htaccess)
    participant Index as public_html/api_app/index.php
    participant Init as nucleo_framework/inicializador.php
    participant Req as Nucleo\Http\Requisicao
    participant Router as Nucleo\Http\Roteador
    participant Ctrl as Controlador
    participant Resp as Nucleo\Http\Resposta

    Cliente->>Web: GET /api/status
    Web->>Index: Reescreve requisição para index.php
    Index->>Init: require_once inicializador.php (Autoloader PSR-4)
    Index->>Req: Requisicao::capturar()
    Index->>Router: Roteador::instancia()->despachar($requisicao)
    Note over Router: Busca O(1) na tabela hash
    Router->>Ctrl: Executa método do Controlador
    Ctrl-->>Resp: Retorna objeto Resposta (JSON ou HTML)
    Router-->>Index: Devolve Resposta
    Index->>Resp: $resposta->enviar()
    Resp-->>Cliente: Emite headers HTTP e imprime corpo
```

---

## 2. O Ponto de Entrada Único (`index.php`) e o `.htaccess`

Em vez de espalhar dezenas de arquivos PHP na raiz pública (o que causa caos e brechas de segurança), todas as requisições passam exclusivamente por `public_html/api_app/index.php`.

O arquivo `.htaccess` redireciona qualquer URL que não seja um arquivo físico estático (como imagem ou CSS) diretamente para o `index.php`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

### O que o `index.php` faz:
```php
<?php

declare(strict_types=1);

// 1. Inicializa constantes e o autoloader
require_once dirname(__DIR__, 2) . '/nucleo_framework/inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Http\Roteador;

// 2. Captura a requisição superglobal
$requisicao = Requisicao::capturar();

// 3. Carrega o mapa de rotas
require_once CAMINHO_NUCLEO . 'Configuracao/rotas.php';

// 4. Despacha e envia a resposta ao cliente
$resposta = Roteador::instancia()->despachar($requisicao);
$resposta->enviar();
```

---

## 3. Autoloader PSR-4 Nativo (Sem Composer em Runtime)

Muitos desenvolvedores acham que para ter carregamento automático de classes PSR-4 é obrigatório usar o Composer (`vendor/autoload.php`). No ne4x-framework, projetamos nosso próprio autoloader nativo em `nucleo_framework/inicializador.php`:

```php
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Nucleo\\';
    $tamanhoPrefixo = strlen($prefixo);

    // Se a classe não começar com "Nucleo\", ignora
    if (strncmp($prefixo, $classe, $tamanhoPrefixo) !== 0) {
        return;
    }

    // Transforma "Nucleo\Http\Requisicao" em "Http/Requisicao.php"
    $classeRelativa = substr($classe, $tamanhoPrefixo);
    $caminhoArquivo = CAMINHO_NUCLEO . str_replace('\\', DIRECTORY_SEPARATOR, $classeRelativa) . '.php';

    if (is_file($caminhoArquivo)) {
        require_once $caminhoArquivo;
    }
});
```

### 💡 Por que isso é genial para ambientes corporativos?
1. **Zero I/O Inútil:** Não carrega árvores gigantescas de pacotes desnecessários.
2. **Economia de RAM:** O PHP consome menos de **2.0 MB** de RAM em repouso.
3. **Imune a Falhas de Deploy:** Não depende de rodar `composer install --optimize-autoloader` em servidores compartilhados onde você não tem acesso SSH.

---

## 4. A Classe `Requisicao` (Imutável e Segura)

A classe `Nucleo\Http\Requisicao` substitui o acesso desordenado a `$_GET`, `$_POST`, `$_SERVER` e `php://input`.

### Características Principais:
1. **Imutabilidade:** Suas propriedades são declaradas como `public readonly`. Uma vez capturada, a requisição não pode ser adulterada no meio do fluxo.
2. **JSON Lazy Decoding:** Se o cliente enviar um payload JSON, ele só é decodificado via `json_decode()` se você chamar `$requisicao->obterJson()`, poupando processamento de CPU.
3. **Detecção Inteligente de Idioma:** O método `$requisicao->obterIdiomaPreferido()` identifica a preferência do usuário inspecionando `?lang=`, cookies ou o header `Accept-Language`.

```php
// Exemplo de uso em um Controller:
public function salvar(Requisicao $requisicao): Resposta
{
    // Captura campos enviados via POST ou JSON
    $nome = (string)$requisicao->obterDado('nome', 'Sem nome');
    
    // Captura parâmetros da URL (?pagina=2)
    $pagina = (int)$requisicao->obterParametro('pagina', 1);

    // Captura headers sanitizados
    $autorizacao = $requisicao->obterCabecalho('authorization');
}
```

---

## 5. A Classe `Resposta`

A classe `Nucleo\Http\Resposta` encapsula a saída HTTP. Em vez de dar `echo` ou `header()` diretamente dentro de um controlador (o que quebra testes automatizados), você retorna um objeto `Resposta`:

```php
// Resposta JSON para APIs
return Resposta::json([
    'status' => 'sucesso',
    'dados' => $itens
], 200);

// Resposta HTML para páginas web
return Resposta::html($conteudoHtml, 200);

// Resposta de Erro semântico
return Resposta::json([
    'erro' => 'Não autorizado'
], 401);
```

Quando o método `$resposta->enviar()` é disparado no final do ciclo, ele:
1. Limpa qualquer buffer residual não intencional (`ob_clean()`).
2. Emite o status HTTP (`http_response_code($this->status)`).
3. Emite todos os cabeçalhos (`Content-Type`, `Cache-Control`, etc.).
4. Imprime o corpo e encerra.

---

## 6. O Roteador em Tempo Constante $O(1)$

A maioria dos frameworks populares (como Laravel e Symfony) armazena rotas em coleções lineares e executa expressões regulares (Regex) em cascata. Se houver 200 rotas, o framework pode testar 200 regras até encontrar a certa.

No **ne4x-framework**, nós separamos rotas estáticas de rotas dinâmicas.

### Como funciona a Tabela Hash $O(1)$:
Quando você registra rotas estáticas:
```php
$roteador->get('/api/status', [ControladorStatus::class, 'consultar']);
$roteador->post('/api/pedidos', [ControladorPedido::class, 'criar']);
```
O roteador armazena internamente em um array bidimensional:
```php
$rotasEstaticas['GET']['/api/status'] = [ControladorStatus::class, 'consultar'];
```

Quando a requisição chega:
```php
// Resolução O(1): busca direta por chave da tabela hash!
if (isset($this->rotasEstaticas[$metodo][$caminho])) {
    $acao = $this->rotasEstaticas[$metodo][$caminho];
    // Executa imediatamente em menos de 0.05 milissegundos!
}
```
Não importa se você tiver 5 ou 5.000 rotas estáticas: **o tempo de busca é sempre constante e praticamente zero!**

---

## 7. Certo vs. Errado

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Acessar `$_GET['id']` ou `$_POST['nome']` diretamente dentro do Controller. | Usar `$requisicao->obterParametro('id')` ou `$requisicao->obterDado('nome')`. | Garante sanitização, tipos previsíveis e permite testar o controller de forma automatizada sem superglobais reais. |
| Usar `echo json_encode($dado); exit;` dentro de um Controller. | Retornar `return Resposta::json($dado);`. | Permite que middlewares, testes e gerenciadores de resposta tratem headers e buffers adequadamente. |
| Escrever `require 'outro_arquivo.php'` para carregar classes. | Deixar o Autoloader PSR-4 carregar automaticamente pelo namespace `Nucleo\...`. | Mantém o código limpo, evita duplicação de `include` e economiza ciclos de CPU. |

---

## 8. Próximo Passo
Agora que você domina como a requisição viaja pelo Kernel, veja como construir suas próprias páginas e endpoints no [Módulo 03: Rotas, Controladores & Templates](03_rotas_controladores_e_templates.md).
