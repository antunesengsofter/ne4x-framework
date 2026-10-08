# Exemplo Prático: TDD na Camada de Serviços com PHPUnit

Este exemplo ilustra o desenvolvimento guiado por testes (**Test-Driven Development**) de uma regra de negócio crítica de transferência entre contas bancárias com controle de saldo, integridade e isolamento de dependências via mocks.

---

## 1. O Teste Unitário Escrito Primeiro (Fase RED)

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Services;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use App\Domain\Services\TransferenciaService;
use App\Domain\Repositories\ContaRepositoryInterface;
use App\Domain\Services\NotificadorServiceInterface;
use App\Domain\Entities\Conta;
use App\Domain\DTOs\TransferenciaDTO;
use App\Domain\Exceptions\SaldoInsuficienteException;
use App\Domain\Exceptions\ContaInativaException;

final class TransferenciaServiceTest extends TestCase
{
    private ContaRepositoryInterface&MockObject $contaRepository;
    private NotificadorServiceInterface&MockObject $notificador;
    private TransferenciaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->contaRepository = $this->createMock(ContaRepositoryInterface::class);
        $this->notificador     = $this->createMock(NotificadorServiceInterface::class);

        $this->service = new TransferenciaService(
            $this->contaRepository,
            $this->notificador
        );
    }

    public function testDeveTransferirValorComSucessoEntreContasAtivas(): void
    {
        // 1. Arrange (Preparação)
        $contaOrigem  = new Conta(id: 1, saldoEmCentavos: 50000, status: 'ATIVA'); // R$ 500,00
        $contaDestino = new Conta(id: 2, saldoEmCentavos: 10000, status: 'ATIVA'); // R$ 100,00

        $dto = new TransferenciaDTO(
            contaOrigemId: 1,
            contaDestinoId: 2,
            valorEmCentavos: 20000 // R$ 200,00
        );

        $this->contaRepository
            ->expects($this->exactly(2))
            ->method('findById')
            ->willReturnMap([
                [1, $contaOrigem],
                [2, $contaDestino],
            ]);

        // Expectativa: ambas as contas salvas com saldos atualizados
        $this->contaRepository
            ->expects($this->once())
            ->method('salvarTransferencia')
            ->with($this->callback(function (Conta $origem) use ($contaOrigem): bool {
                return $origem->getSaldoEmCentavos() === 30000; // R$ 300,00 restante
            }), $this->callback(function (Conta $destino) use ($contaDestino): bool {
                return $destino->getSaldoEmCentavos() === 30000; // R$ 300,00 recebido
            }));

        $this->notificador
            ->expects($this->once())
            ->method('notificarSucessoTransferencia');

        // 2. Act (Ação)
        $resultado = $this->service->transferir($dto);

        // 3. Assert (Verificação)
        $this->assertTrue($resultado);
        $this->assertSame(30000, $contaOrigem->getSaldoEmCentavos());
        $this->assertSame(30000, $contaDestino->getSaldoEmCentavos());
    }

    public function testDeveLancarExcecaoQuandoSaldoForInsuficiente(): void
    {
        $contaOrigem  = new Conta(id: 1, saldoEmCentavos: 5000, status: 'ATIVA'); // R$ 50,00
        $contaDestino = new Conta(id: 2, saldoEmCentavos: 10000, status: 'ATIVA');

        $dto = new TransferenciaDTO(
            contaOrigemId: 1,
            contaDestinoId: 2,
            valorEmCentavos: 20000 // R$ 200,00 requisitados
        );

        $this->contaRepository
            ->method('findById')
            ->willReturnMap([
                [1, $contaOrigem],
                [2, $contaDestino],
            ]);

        // Nenhuma gravação ou notificação deve ocorrer
        $this->contaRepository->expects($this->never())->method('salvarTransferencia');
        $this->notificador->expects($this->never())->method('notificarSucessoTransferencia');

        $this->expectException(SaldoInsuficienteException::class);
        $this->expectExceptionMessage("Saldo insuficiente para realizar a transferência.");

        $this->service->transferir($dto);
    }
}
```

---

## 2. A Implementação do Serviço que Faz o Teste Passar (Fase GREEN)

```php
<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Repositories\ContaRepositoryInterface;
use App\Domain\DTOs\TransferenciaDTO;
use App\Domain\Exceptions\SaldoInsuficienteException;
use App\Domain\Exceptions\ContaNaoEncontradaException;
use App\Domain\Exceptions\ContaInativaException;

final class TransferenciaService
{
    public function __construct(
        private ContaRepositoryInterface $contaRepository,
        private NotificadorServiceInterface $notificador
    ) {}

    public function transferir(TransferenciaDTO $dto): bool
    {
        $contaOrigem = $this->contaRepository->findById($dto->contaOrigemId);
        if (!$contaOrigem) {
            throw new ContaNaoEncontradaException("Conta de origem não encontrada.");
        }

        $contaDestino = $this->contaRepository->findById($dto->contaDestinoId);
        if (!$contaDestino) {
            throw new ContaNaoEncontradaException("Conta de destino não encontrada.");
        }

        if (!$contaOrigem->isAtiva() || !$contaDestino->isAtiva()) {
            throw new ContaInativaException("Ambas as contas devem estar ativas.");
        }

        // Regra de Negócio: Debita e Credita
        $contaOrigem->debitar($dto->valorEmCentavos);
        $contaDestino->creditar($dto->valorEmCentavos);

        // Persistência Transacional no Repositório
        $this->contaRepository->salvarTransferencia($contaOrigem, $contaDestino);

        // Notificação assíncrona/externa
        $this->notificador->notificarSucessoTransferencia($contaOrigem, $contaDestino, $dto->valorEmCentavos);

        return true;
    }
}
```
