# Módulo 06: Integração com CMSs e Webhooks Seguros 🔌🔐

> **Objetivo deste módulo:** Aprender a integrar o **ne4x-framework** com plataformas externas (WordPress, Drupal, Joomla, ERPs e CRMs) utilizando requisições cURL resilientes com timeouts estritos e recepção de Webhooks protegidos por criptografia HMAC SHA-256 imune a Timing Attacks.

---

## 1. O Desafio das Integrações Externas

Em arquiteturas corporativas, nosso micro-kernel frequentemente precisa conversar com sistemas de terceiros em duas direções:
1. **Chamadas de Saída (Outbound):** Nós chamamos a API REST de um WordPress ou portal de pagamentos para buscar ou atualizar dados.
2. **Eventos de Entrada (Inbound / Webhooks):** O WordPress, gateway de pagamento ou CMS nos notifica em tempo real quando um evento acontece (ex: "novo pedido criado", "artigo publicado").

Ambos os fluxos trazem grandes perigos se construídos por desenvolvedores sem experiência:
- **Perigo na Saída:** Se a API externa demorar 30 segundos para responder e seu código não tiver timeout, seu worker PHP-FPM fica preso esperando. Após 10 usuários fazerem isso, todos os processos do servidor esgotam e o site sai do ar com **Erro 504 Gateway Timeout**.
- **Perigo na Entrada:** Se qualquer pessoa puder enviar um POST para seu endpoint de webhook sem validação de assinatura criptográfica, um invasor pode forjar eventos e criar pedidos falsos no seu sistema.

Para resolver ambos os problemas, criamos o pacote `nucleo_framework/Integracao/`.

---

## 2. Chamadas de Saída com `ClienteCmsHttp` (cURL com Timeouts Estritos)

Nunca utilize `file_get_contents()` para fazer requisições HTTP externas. Ele bloqueia o processo do PHP e não tem timeout configurado por padrão.

Utilize a classe `Nucleo\Integracao\ClienteCmsHttp`:

```php
use Nucleo\Integracao\ClienteCmsHttp;

$cliente = new ClienteCmsHttp();

// 1. Método de conveniência solicitar() com retorno associativo simples
$resposta = $cliente->solicitar('GET', 'https://blog.empresa.com/wp-json/wp/v2/posts', [
    'per_page' => 5
]);

if ($resposta['sucesso']) {
    $artigos = $resposta['dados'];
    echo "Artigos recebidos com código HTTP: " . $resposta['codigo_http'];
} else {
    // Tratamento de falha graciosa sem travar o servidor
    echo "Erro na comunicação: " . $resposta['erro'];
}

// 2. Ou método tipado de alto desempenho obter() retornando ResultadoHttp
$resultado = $cliente->obter('https://blog.empresa.com/wp-json/wp/v2/posts', ['per_page' => 5]);
if ($resultado->sucesso) {
    $dados = $resultado->obterJson();
}
```

### Configurações de Resiliência do `ClienteCmsHttp`:
- `CURLOPT_CONNECTTIMEOUT => 2`: Se o servidor de destino não atender em 2 segundos, aborta.
- `CURLOPT_TIMEOUT => 3`: Se o download dos dados demorar mais de 3 segundos, aborta.
- `CURLOPT_SSL_VERIFYPEER => true`: Validação obrigatória de certificados SSL/TLS.
- `CURLOPT_RETURNTRANSFER => true`: Retorna os dados em memória em vez de imprimir na tela.

---

## 3. Recepção Segura de Webhooks com `ReceptorGancho`

Um **Webhook** é um endpoint HTTP aberto para receber notificações externas via POST. Para termos certeza absoluta de que quem enviou a requisição foi realmente o WordPress (e não um impostor), utilizamos **HMAC SHA-256**.

### O que é HMAC?
HMAC (Hash-based Message Authentication Code) é um cálculo matemático que combina o **corpo bruto da requisição** com uma **chave secreta compartilhada** conhecida apenas pela Ne4x e pelo emissor:

```mermaid
graph LR
    A["Corpo do Webhook (JSON)"] --> C["hash_hmac('sha256', ..., ChaveSecreta)"]
    B["Chave Secreta"] --> C
    C --> D["Assinatura Gerada"]
    D --> E{"Compara com Header X-Hub-Signature-256 via hash_equals()"}
    E -->|Válido| F["Processa Evento com Segurança"]
    E -->|Inválido| G["Rejeita com HTTP 401 Unauthorized"]
```

---

## 4. O que é um Timing Attack e Por que Usar `hash_equals`?

Muitos desenvolvedores júnior comparam assinaturas criptográficas usando o operador de igualdade comum:
```php
// ❌ GRAVÍSSIMO! Vulnerável a Timing Attack:
if ($assinaturaCalculada === $assinaturaRecebida) { ... }
```

### Por que isso é perigoso?
O operador `===` compara strings caractere por caractere e **interrompe a comparação no primeiro caractere diferente**. 

Um invasor com um cronômetro de alta precisão pode medir variações de microssegundos no tempo de resposta do servidor e descobrir a chave secreta caractere por caractere!

No **ne4x-framework**, nós usamos obrigatoriamente a função nativa `hash_equals()`:
```php
// ✅ 100% SEGURO: Comparação em tempo constante:
if (hash_equals($assinaturaEsperada, $assinaturaRecebida)) { ... }
```
A função `hash_equals()` leva exatamente o mesmo tempo para comparar, independentemente de onde estejam as diferenças, neutralizando qualquer tentativa de Timing Attack.

---

## 5. Implementando um Endpoint de Webhook na Prática

### 1. Registrar a Rota em `Configuracao/rotas.php`
```php
$roteador->post('/api/webhooks/cms', [ControladorWebhook::class, 'receber']);
```

### 2. Implementar o Controlador
```php
<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Integracao\ReceptorGancho;

class ControladorWebhook
{
    private const CHAVE_SECRETA = 'segredo_compartilhado_ne4x_super_seguro';

    public function receber(Requisicao $requisicao): Resposta
    {
        $receptor = new ReceptorGancho(self::CHAVE_SECRETA);

        // 1. Extrai a assinatura do cabeçalho enviado pelo emissor
        $assinaturaRecebida = $requisicao->obterCabecalho('x-hub-signature-256') ?? '';

        // 2. Valida a integridade e autenticidade da requisição
        if (!$receptor->validarAssinatura($requisicao->corpoBruto, $assinaturaRecebida)) {
            return Resposta::json([
                'erro' => 'Assinatura inválida. Acesso negado.'
            ], 401);
        }

        // 3. Processa o evento com segurança
        $payload = $requisicao->obterJson();
        $evento = $payload['evento'] ?? 'desconhecido';

        // Lógica de negócio...

        return Resposta::json([
            'status' => 'sucesso',
            'mensagem' => "Evento [{$evento}] processado com segurança!"
        ], 200);
    }
}
```

---

## 6. Certo vs. Errado

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Usar `file_get_contents()` ou cURL sem timeouts configurados. | Usar `ClienteCmsHttp` com timeouts de conexão (2s) e execução (3s). | Impede que instabilidades em serviços externos travem seus workers do PHP-FPM. |
| Comparar hashes de webhook com `if ($hash1 === $hash2)`. | Comparar sempre com `hash_equals($hash1, $hash2)`. | Elimina vetores de ataque por análise de tempo (Timing Attacks). |
| Decodificar JSON de webhook sem validar a assinatura antes. | Validar a assinatura criptográfica antes de qualquer processamento de dados. | Evita gastar CPU e memória processando requisições fraudulentas. |

---

## 7. Próximo Passo
Aprenda como testar todas essas camadas de forma automatizada no [Módulo 07: Testes Automatizados e Qualidade de Código](07_testes_e_qualidade_de_codigo.md).
