# Exemplo Prático: Repository Pattern com PDO Seguro e Transações ACID

Este exemplo demonstra a implementação de um repositório profissional utilizando PDO com suporte a tipos estritos (PHP 8.x), prepared statements obrigatórios, transações ACID e mapeamento de entidades.

---

## 1. Definição do Esquema no MySQL

```sql
CREATE TABLE IF NOT EXISTS clientes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid CHAR(36) NOT NULL UNIQUE,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    status ENUM('ATIVO', 'INATIVO', 'SUSPENSO') NOT NULL DEFAULT 'ATIVO',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clientes_status_criado (status, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id BIGINT UNSIGNED NOT NULL,
    numero_pedido VARCHAR(32) NOT NULL UNIQUE,
    valor_total DECIMAL(12, 2) NOT NULL,
    status ENUM('PENDENTE', 'PAGO', 'CANCELADO') NOT NULL DEFAULT 'PENDENTE',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pedidos_cliente FOREIGN KEY (cliente_id) 
        REFERENCES clientes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_pedidos_cliente_status (cliente_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 2. Entidades de Domínio

```php
<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use DateTimeImmutable;

final class Cliente
{
    public function __construct(
        private ?int $id,
        private string $uuid,
        private string $nome,
        private string $email,
        private string $status,
        private DateTimeImmutable $criadoEm,
        private ?DateTimeImmutable $atualizadoEm = null
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getUuid(): string { return $this->uuid; }
    public function getNome(): string { return $this->nome; }
    public function getEmail(): string { return $this->email; }
    public function getStatus(): string { return $this->status; }
    public function getCriadoEm(): DateTimeImmutable { return $this->criadoEm; }
    public function getAtualizadoEm(): ?DateTimeImmutable { return $this->atualizadoEm; }

    public function setId(int $id): void
    {
        $this->id = $id;
    }
}
```

---

## 3. Interface do Repositório (Contrato no Domínio)

```php
<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Cliente;

interface ClienteRepositoryInterface
{
    public function findById(int $id): ?Cliente;
    public function findByEmail(string $email): ?Cliente;
    /** @return list<Cliente> */
    public function findAtivosRecentes(int $limite = 20): array;
    public function save(Cliente $cliente): void;
    public function delete(int $id): bool;
}
```

---

## 4. Implementação Concreta com PDO

```php
<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Cliente;
use App\Domain\Repositories\ClienteRepositoryInterface;
use DateTimeImmutable;
use PDO;
use PDOException;
use RuntimeException;

final class PdoClienteRepository implements ClienteRepositoryInterface
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function findById(int $id): ?Cliente
    {
        $sql = "SELECT id, uuid, nome, email, status, criado_em, atualizado_em 
                FROM clientes 
                WHERE id = :id 
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByEmail(string $email): ?Cliente
    {
        $sql = "SELECT id, uuid, nome, email, status, criado_em, atualizado_em 
                FROM clientes 
                WHERE email = :email 
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findAtivosRecentes(int $limite = 20): array
    {
        $sql = "SELECT id, uuid, nome, email, status, criado_em, atualizado_em 
                FROM clientes 
                WHERE status = 'ATIVO' 
                ORDER BY criado_em DESC 
                LIMIT :limite";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $clientes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $clientes[] = $this->hydrate($row);
        }

        return $clientes;
    }

    public function save(Cliente $cliente): void
    {
        if ($cliente->getId() === null) {
            $sql = "INSERT INTO clientes (uuid, nome, email, status, criado_em) 
                    VALUES (:uuid, :nome, :email, :status, :criado_em)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':uuid', $cliente->getUuid(), PDO::PARAM_STR);
            $stmt->bindValue(':nome', $cliente->getNome(), PDO::PARAM_STR);
            $stmt->bindValue(':email', $cliente->getEmail(), PDO::PARAM_STR);
            $stmt->bindValue(':status', $cliente->getStatus(), PDO::PARAM_STR);
            $stmt->bindValue(':criado_em', $cliente->getCriadoEm()->format('Y-m-d H:i:s'), PDO::PARAM_STR);

            $stmt->execute();
            $cliente->setId((int) $this->pdo->lastInsertId());
        } else {
            $sql = "UPDATE clientes 
                    SET nome = :nome, email = :email, status = :status, atualizado_em = NOW() 
                    WHERE id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', $cliente->getNome(), PDO::PARAM_STR);
            $stmt->bindValue(':email', $cliente->getEmail(), PDO::PARAM_STR);
            $stmt->bindValue(':status', $cliente->getStatus(), PDO::PARAM_STR);
            $stmt->bindValue(':id', $cliente->getId(), PDO::PARAM_INT);

            $stmt->execute();
        }
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM clientes WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Mapeador (Hydrator) de array associativo para Objeto de Domínio
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Cliente
    {
        return new Cliente(
            id: (int) $row['id'],
            uuid: (string) $row['uuid'],
            nome: (string) $row['nome'],
            email: (string) $row['email'],
            status: (string) $row['status'],
            criadoEm: new DateTimeImmutable((string) $row['criado_em']),
            atualizadoEm: $row['atualizado_em'] ? new DateTimeImmutable((string) $row['atualizado_em']) : null
        );
    }
}
```
