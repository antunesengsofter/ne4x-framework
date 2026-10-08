# Frameworks Modernos & Arquitetura de APIs RESTful

Este guia sintetiza as práticas de engenharia de software para frameworks modernos de PHP (**Laravel**, **Laminas/Mezzio**, **CodeIgniter 4**) e a construção de **APIs RESTful** robustas e aderentes aos padrões PSR.

---

## 1. Padrões de Arquitetura de Aplicação

### MVC vs ADR (Action-Domain-Responder)
- **MVC Tradicional:** O Controller gerencia múltiplos endpoints relacionados (ex: `UserController` com 7 métodos CRUD).
- **ADR (Action-Domain-Responder):** Cada ação HTTP é uma classe única e invocável (`__invoke`), delegando a lógica para o Domínio e utilizando um Responder dedicado para renderizar a saída.

```text
HTTP Request ──> Action (__invoke) ──> Domain (Service/Use Case) ──> Responder (PSR-7 Response)
```

---

## 2. Laravel Framework: Padrões Avançados

### Injeção de Dependências & Service Container
```php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Domain\Repositories\OrderRepositoryInterface;
use App\Infrastructure\Repositories\EloquentOrderRepository;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Vinculação de Interface para Implementação
        $this->app->bind(
            OrderRepositoryInterface::class,
            EloquentOrderRepository::class
        );

        // Instância Compartilhada (Singleton)
        $this->app->singleton(PaymentGatewayInterface::class, function ($app) {
            return new StripeGateway(config('services.stripe.secret'));
        });
    }
}
```

### Prevenção do Problema N+1 com Eloquent
```php
// Incorreto: Dispara 1 query para pedidos + N queries para clientes
$orders = Order::where('status', 'PENDING')->get();
foreach ($orders as $order) {
    echo $order->customer->name;
}

// Correto: Eager Loading com apenas 2 queries
$orders = Order::with(['customer', 'items.product'])
    ->where('status', 'PENDING')
    ->get();
```

---

## 3. Laminas / Mezzio: PSR-15 Middleware Pipeline

O Mezzio (antigo Zend Expressive) organiza a aplicação em um pipeline sequencial de middlewares compatíveis com **PSR-7** e **PSR-15**:

```mermaid
graph LR
    Req["Request"] --> M1["ErrorHandler"]
    M1 --> M2["CorsMiddleware"]
    M2 --> M3["AuthenticationMiddleware"]
    M3 --> M4["RouteMiddleware"]
    M4 --> H["RequestHandler"]
    H --> Res["Response"]
```

### Exemplo de Middleware Customizado (PSR-15)
```php
declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\JsonResponse;

final class JwtAuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private TokenValidatorInterface $tokenValidator
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeaderLine('Authorization');
        
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return new JsonResponse([
                'type' => 'https://api.exemplo.com/errors/unauthorized',
                'title' => 'Unauthorized',
                'status' => 401,
                'detail' => 'Token de autenticação ausente ou inválido.'
            ], 401, ['Content-Type' => 'application/problem+json']);
        }

        $token = $matches[1];
        $userData = $this->tokenValidator->validate($token);
        
        if (!$userData) {
            return new JsonResponse([
                'type' => 'https://api.exemplo.com/errors/invalid-token',
                'title' => 'Invalid Token',
                'status' => 401,
                'detail' => 'Token expirado ou corrompido.'
            ], 401, ['Content-Type' => 'application/problem+json']);
        }

        // Injeta os dados do usuário autenticado como atributo na requisição
        $request = $request->withAttribute('authenticated_user', $userData);

        return $handler->handle($request);
    }
}
```

---

## 4. CodeIgniter 4: Entidades & Filtros

O CodeIgniter 4 moderno oferece recursos robustos de MVC com entidades fortemente tipadas e filtros de rota:

```php
namespace App\Entities;

use CodeIgniter\Entity\Entity;

class UserEntity extends Entity
{
    protected $datamap = [];
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts   = [
        'id'        => 'integer',
        'is_active' => 'boolean',
        'roles'     => 'json-array',
    ];

    public function setPassword(string $pass): self
    {
        $this->attributes['password_hash'] = password_hash($pass, PASSWORD_ARGON2ID);
        return $this;
    }
}
```

---

## 5. Design de Web Services RESTful de Alto Nível

### Tabela Canônica de Métodos HTTP & Status Codes

| Método | Semântica | Idempotente? | Seguro? | Retorno Sucesso |
| :--- | :--- | :---: | :---: | :--- |
| **`GET`** | Recupera recurso(s). | **Sim** | **Sim** | `200 OK` |
| **`POST`** | Cria um novo recurso subordinado ou dispara ação. | **Não** | **Não** | `201 Created` (com header `Location`) |
| **`PUT`** | Substitui completamente o recurso no identificador especificado. | **Sim** | **Não** | `200 OK` ou `204 No Content` |
| **`PATCH`** | Modifica parcialmente campos específicos do recurso. | **Não** | **Não** | `200 OK` ou `204 No Content` |
| **`DELETE`** | Remove o recurso especificado. | **Sim** | **Não** | `204 No Content` |

### Padronização de Erros: RFC 7807 (Problem Details)
Toda resposta de erro (`4xx` e `5xx`) deve retornar o header `Content-Type: application/problem+json` com a estrutura padronizada:

```json
{
  "type": "https://api.exemplo.com/errors/validation-failed",
  "title": "Unprocessable Entity",
  "status": 422,
  "detail": "Os dados fornecidos não atendem aos critérios de validação.",
  "invalid_params": [
    {
      "name": "email",
      "reason": "O endereço de e-mail informado já está em uso."
    },
    {
      "name": "valor",
      "reason": "O valor do pedido deve ser maior que zero."
    }
  ]
}
```

### Paginação: Offset vs Cursor-Based
- **Offset/Limit (`OFFSET 10000 LIMIT 20`):** Simples de implementar, mas ineficiente para tabelas grandes pois o MySQL precisa ler e descartar 10.000 linhas no disco.
- **Cursor-Based (`WHERE id > :last_seen_id ORDER BY id ASC LIMIT 20`):** Desempenho constante e imune a inserções/remoções durante a navegação do usuário.
