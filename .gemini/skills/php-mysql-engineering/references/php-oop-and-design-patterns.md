# PHP Orientado a Objetos & Catálogo de Design Patterns

Este guia consolida as diretrizes avançadas de POO, princípios SOLID, recursos da Standard PHP Library (SPL) e o catálogo prático de Padrões de Projeto (GoF) em PHP 8.x, extraídos dos tratados clássicos de programação orientada a objetos e boas práticas.

---

## 1. Princípios SOLID Aplicados ao PHP

### S — Single Responsibility Principle (SRP)
Cada classe deve ter apenas uma única razão para mudar.
```php
// Ruim: Classe de Usuário que valida, salva no BD e envia e-mail
// Bom: Classes com responsabilidades isoladas
final class UserRegistrationService
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private PasswordHasherInterface $hasher,
        private EventDispatcherInterface $events
    ) {}

    public function register(UserRegistrationDTO $dto): User
    {
        $hashedPassword = $this->hasher->hash($dto->plainPassword);
        $user = new User(UserId::generate(), $dto->email, $hashedPassword);
        
        $this->repository->save($user);
        $this->events->dispatch(new UserRegisteredEvent($user));
        
        return $user;
    }
}
```

### O — Open/Closed Principle (OCP)
Entidades de software devem ser abertas para extensão, mas fechadas para modificação.
```php
interface PaymentProcessorInterface
{
    public function charge(Money $amount, PaymentDetails $details): PaymentReceipt;
}

final class CreditCardProcessor implements PaymentProcessorInterface { /* ... */ }
final class PixProcessor implements PaymentProcessorInterface { /* ... */ }
```

### L — Liskov Substitution Principle (LSP)
Subtipos devem ser substituíveis por seus tipos base sem alterar a corretude do sistema. Nunca enfraqueça pré-condições nem fortaleça pós-condições em classes derivadas.

### I — Interface Segregation Principle (ISP)
Clientes não devem ser forçados a depender de interfaces que não utilizam. Divida interfaces "gordas" em interfaces menores e coesas.
```php
interface ReaderInterface
{
    public function findById(int $id): ?Entity;
}

interface WriterInterface
{
    public function save(Entity $entity): void;
    public function delete(int $id): void;
}
```

### D — Dependency Inversion Principle (DIP)
Módulos de alto nível não devem depender de módulos de baixo nível. Ambos devem depender de abstrações (interfaces).

---

## 2. Standard PHP Library (SPL) e Recursos Nativos

A SPL fornece um conjunto de interfaces e estruturas de dados de alta performance em C no núcleo do PHP:

### Estruturas de Dados SPL
- `SplFixedArray`: Array de tamanho fixo com consumo de memória significativamente menor que arrays associativos do PHP.
- `SplStack` / `SplQueue`: Implementações de Pilha (LIFO) e Fila (FIFO).
- `SplHeap` / `SplMaxHeap` / `SplMinHeap`: Fila de prioridades com ordenação logarítmica.

### Interfaces Canônicas da SPL
- `Iterator` / `IteratorAggregate`: Permite que objetos sejam iterados diretamente com `foreach`.
- `Countable`: Habilita o uso de `count($objeto)`.
- `ArrayAccess`: Permite acessar objetos como arrays (`$obj['chave']`).
- `SplSubject` / `SplObserver`: Suporte nativo ao padrão Observer.

```php
declare(strict_types=1);

final class OrderCollection implements IteratorAggregate, Countable
{
    /** @var array<int, Order> */
    private array $orders = [];

    public function add(Order $order): void
    {
        $this->orders[] = $order;
    }

    public function count(): int
    {
        return count($this->orders);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->orders);
    }
}
```

---

## 3. Catálogo de Design Patterns GoF em PHP 8.x

### Padrões de Criação (Creational)

#### 1. Factory Method / Static Factory
Encapsula a instanciação de objetos complexos e garante que o objeto seja criado em estado sempre válido.
```php
final class Money
{
    private function __construct(
        public readonly int $amountInCents,
        public readonly string $currency
    ) {}

    public static function fromBRL(float $reais): self
    {
        return new self((int) round($reais * 100), 'BRL');
    }

    public static function fromUSD(float $dollars): self
    {
        return new self((int) round($dollars * 100), 'USD');
    }
}
```

#### 2. Abstract Factory
Cria famílias de objetos relacionados sem especificar suas classes concretas.
```php
interface DatabaseFactoryInterface
{
    public function createConnection(): ConnectionInterface;
    public function createQueryBuilder(): QueryBuilderInterface;
    public function createSchemaManager(): SchemaManagerInterface;
}
```

---

### Padrões Estruturais (Structural)

#### 1. Adapter
Converte a interface de uma classe na interface que o cliente espera.
```php
interface MailerInterface
{
    public function send(string $to, string $subject, string $body): void;
}

final class SendGridMailerAdapter implements MailerInterface
{
    public function __construct(
        private \SendGrid\Client $client
    ) {}

    public function send(string $to, string $subject, string $body): void
    {
        $email = new \SendGrid\Mail\Mail();
        $email->addTo($to);
        $email->setSubject($subject);
        $email->addContent("text/html", $body);
        $this->client->send($email);
    }
}
```

#### 2. Decorator
Agrega responsabilidades a um objeto dinamicamente sem alterar sua estrutura de herança (ideal para caching, logging, métricas).
```php
final class CachedUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private UserRepositoryInterface $inner,
        private CacheInterface $cache,
        private int $ttlSeconds = 3600
    ) {}

    public function findById(int $id): ?User
    {
        $cacheKey = "user_by_id_{$id}";
        
        return $this->cache->get($cacheKey, function() use ($id) {
            return $this->inner->findById($id);
        }, $this->ttlSeconds);
    }

    public function save(User $user): void
    {
        $this->inner->save($user);
        $this->cache->delete("user_by_id_{$user->getId()}");
    }
}
```

---

### Padrões Comportamentais (Behavioral)

#### 1. Strategy
Define uma família de algoritmos, encapsula cada um e os torna intercambiáveis.
```php
interface ShippingCalculatorStrategy
{
    public function calculate(Package $package): Money;
}

final class CorreiosSedexStrategy implements ShippingCalculatorStrategy
{
    public function calculate(Package $package): Money
    {
        // Cálculo baseado em peso cúbico e CEP de destino dos Correios
        return Money::fromBRL(35.50);
    }
}

final class ShippingService
{
    public function __construct(
        private ShippingCalculatorStrategy $strategy
    ) {}

    public function setStrategy(ShippingCalculatorStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    public function quote(Package $package): Money
    {
        return $this->strategy->calculate($package);
    }
}
```

#### 2. Chain of Responsibility
Passa a requisição por uma cadeia de manipuladores. Cada manipulador decide se processa ou repassa ao próximo.
```php
abstract class OrderValidatorHandler
{
    private ?OrderValidatorHandler $next = null;

    public function setNext(OrderValidatorHandler $next): OrderValidatorHandler
    {
        $this->next = $next;
        return $next;
    }

    public function handle(Order $order): void
    {
        $this->validate($order);
        $this->next?->handle($order);
    }

    abstract protected function validate(Order $order): void;
}

final class StockAvailabilityValidator extends OrderValidatorHandler
{
    protected function validate(Order $order): void
    {
        if (!$order->hasSufficientStock()) {
            throw new InsufficientStockException("Itens indisponíveis em estoque.");
        }
    }
}
```

---

## 4. Guia Rápido de PSRs (PHP Standards Recommendations)

| PSR | Nome | Objetivo Central |
| :--- | :--- | :--- |
| **PSR-1** | Basic Coding Standard | Tags `<?php`, codificação UTF-8 sem BOM, convenção de nomes de classes `CamelCase` e métodos `camelCase`. |
| **PSR-4** | Autoloading Standard | Mapeamento de namespaces para estrutura de diretórios no filesystem. |
| **PSR-7** | HTTP Message Interfaces | Interfaces imutáveis para representação de requisições (`RequestInterface`), respostas (`ResponseInterface`) e streams (`StreamInterface`). |
| **PSR-11** | Container Interface | Interface unificada para injeção de dependência (`get($id)` e `has($id)`). |
| **PSR-12** | Extended Coding Style | Padrão estrito de formatação: indentação com 4 espaços, chaves em nova linha para classes/métodos, tipos explícitos. |
| **PSR-14** | Event Dispatcher | Padrão formal para emissão e escuta de eventos de domínio (`EventDispatcherInterface`, `ListenerProviderInterface`). |
| **PSR-15** | HTTP Handlers & Middleware | Padrão para processamento sequencial de requisições HTTP (`MiddlewareInterface`, `RequestHandlerInterface`). |
| **PSR-18** | HTTP Client | Interface desacoplada para envio de requisições HTTP (`ClientInterface::sendRequest()`). |
