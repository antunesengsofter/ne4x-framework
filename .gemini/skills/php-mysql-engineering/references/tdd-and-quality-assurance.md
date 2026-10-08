# TDD, Testes Automatizados com PHPUnit & Análise Estática

Este guia sintetiza as metodologias de **Test-Driven Development (TDD)**, estratégias de duplicação de testes (Mocks, Stubs), testes de integração com banco de dados e ferramentas de garantia de qualidade e análise estática (PHPStan, Psalm, PHP-CS-Fixer).

---

## 1. O Ciclo Red-Green-Refactor do TDD

```text
┌────────────────────────────────────────────────────────┐
│ 1. RED: Escreva um teste automatizado que falha        │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│ 2. GREEN: Escreva o código mais simples para passar    │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────▼────────────────────────────┐
│ 3. REFACTOR: Limpe, extraia padrões e otimize o código │
└────────────────────────────────────────────────────────┘
```

### Regras de Ouro no TDD
1. Nunca escreva código de produção sem antes ter um teste que falhe por causa de sua ausência.
2. Não escreva mais código de teste do que o suficiente para falhar (erros de compilação ou classes inexistentes contam como falha).
3. Escreva apenas o código de produção estritamente necessário para fazer o teste passar.
4. Refatore apenas com todos os testes passando em verde.

---

## 2. Tipologia de Test Doubles (Dublês de Teste)

| Tipo | Propósito | Exemplo de Uso |
| :--- | :--- | :--- |
| **Dummy** | Objeto passado apenas para preencher listas de parâmetros; nunca é realmente chamado. | Objeto de configuração vazio. |
| **Stub** | Fornece respostas enlatadas para chamadas feitas durante o teste, sem verificar comportamento. | Repositório que retorna um usuário fixo para `findById(1)`. |
| **Spy** | Grava informações sobre como foi chamado para posterior verificação de asserções. | Logger que grava mensagens em memória para checagem posterior. |
| **Mock** | Objeto pré-programado com expectativas estritas de quais métodos devem ser chamados, com quais argumentos e quantas vezes. | Gateway de pagamento que deve ser chamado exatamente 1 vez com o valor correto. |
| **Fake** | Implementação funcional simplificada inadequada para produção. | Banco de dados em memória (`ArrayUserRepository`). |

---

## 3. Mocking Profissional com PHPUnit 10+

```php
declare(strict_types=1);

namespace Tests\Unit\Application\Services;

use PHPUnit\Framework\TestCase;
use App\Application\Services\OrderService;
use App\Domain\Repositories\OrderRepositoryInterface;
use App\Domain\Services\PaymentGatewayInterface;
use App\Domain\Entities\Order;
use App\Domain\Exceptions\PaymentFailedException;

final class OrderServiceTest extends TestCase
{
    private OrderRepositoryInterface $orderRepository;
    private PaymentGatewayInterface $paymentGateway;
    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Criação dos mocks
        $this->orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $this->paymentGateway  = $this->createMock(PaymentGatewayInterface::class);

        $this->orderService = new OrderService(
            $this->orderRepository,
            $this->paymentGateway
        );
    }

    public function testDeveProcessarPedidoComSucessoQuandoPagamentoAprovado(): void
    {
        $order = new Order(id: 101, totalAmountInCents: 5000);

        // Expectativa: Gateway de pagamento chamado exatamente 1 vez
        $this->paymentGateway
            ->expects($this->once())
            ->method('processPayment')
            ->with(101, 5000)
            ->willReturn(true);

        // Expectativa: Repositório chamado para salvar o pedido com status 'PAGO'
        $this->orderRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->callback(function (Order $savedOrder): bool {
                return $savedOrder->isPaid() === true;
            }));

        $resultado = $this->orderService->checkout($order);

        $this->assertTrue($resultado);
    }

    public function testDeveLancarExcecaoENaoSalvarQuandoPagamentoFalhar(): void
    {
        $order = new Order(id: 102, totalAmountInCents: 3000);

        $this->paymentGateway
            ->expects($this->once())
            ->method('processPayment')
            ->willThrowException(new PaymentFailedException("Cartão recusado."));

        // O repositório NUNCA deve ser chamado se o pagamento falhar
        $this->orderRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(PaymentFailedException::class);
        $this->expectExceptionMessage("Cartão recusado.");

        $this->orderService->checkout($order);
    }
}
```

---

## 4. Testes de Integração com Banco de Dados & Rollback Automático

Para garantir que cada teste de banco de dados seja 100% isolado sem poluir o banco:

```php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use PDO;

abstract class DatabaseTestCase extends TestCase
{
    protected static ?PDO $pdo = null;

    public static function setUpBeforeClass(): void
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                'mysql:host=127.0.0.1;dbname=teste_db;charset=utf8mb4',
                'root',
                'root',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Inicia transação antes de cada teste
        self::$pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        // Reverte todas as alterações realizadas durante o teste
        if (self::$pdo->inTransaction()) {
            self::$pdo->rollBack();
        }
        parent::tearDown();
    }
}
```

---

## 5. Análise Estática & Padronização de Código

### PHPStan (Nível Máximo de Rigor: Level 9)
Configure o `phpstan.neon` para identificar falhas de tipos e vazamentos de tipos nulos antes de rodar os testes:
```neon
parameters:
    level: 9
    paths:
        - src
        - tests
    checkMissingIterableValueType: true
    checkGenericClassInNonGenericObjectType: true
```

### PHP-CS-Fixer (Conformidade com PSR-12)
Execute para formatar o código automaticamente:
```bash
./vendor/bin/php-cs-fixer fix src --rules=@PSR12,strict_param,declare_strict_types
```
