# Exemplo Prático: Pipeline de Middlewares PSR-15 para API RESTful

Este exemplo implementa um pipeline completo e desacoplado de processamento HTTP baseado nas interfaces **PSR-7** (HTTP Messages) e **PSR-15** (HTTP Server Request Handlers & Middlewares), com tratamento padronizado de erros via **RFC 7807**.

---

## 1. Middleware 1: Parser Seguro de Payload JSON

```php
<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\JsonResponse;
use JsonException;

final class JsonPayloadParserMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $contentType = $request->getHeaderLine('Content-Type');

        if (stripos($contentType, 'application/json') !== false) {
            $rawBody = (string) $request->getBody();

            if (!empty($rawBody)) {
                try {
                    $parsed = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
                    $request = $request->withParsedBody($parsed);
                } catch (JsonException $e) {
                    return new JsonResponse([
                        'type' => 'https://api.exemplo.com/errors/malformed-json',
                        'title' => 'Bad Request',
                        'status' => 400,
                        'detail' => 'O corpo da requisição não contém um JSON válido: ' . $e->getMessage()
                    ], 400, ['Content-Type' => 'application/problem+json']);
                }
            }
        }

        return $handler->handle($request);
    }
}
```

---

## 2. Middleware 2: Autenticação por API Key

```php
<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\JsonResponse;

final class ApiKeyAuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $validApiKey
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $apiKey = $request->getHeaderLine('X-API-KEY');

        if (empty($apiKey) || !hash_equals($this->validApiKey, $apiKey)) {
            return new JsonResponse([
                'type' => 'https://api.exemplo.com/errors/unauthorized',
                'title' => 'Unauthorized',
                'status' => 401,
                'detail' => 'Chave de API ausente ou inválida no cabeçalho X-API-KEY.'
            ], 401, ['Content-Type' => 'application/problem+json']);
        }

        return $handler->handle($request);
    }
}
```

---

## 3. Handler Final de Requisição: Criação de Produto (Action)

```php
<?php

declare(strict_types=1);

namespace App\Application\Http\Actions;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\JsonResponse;
use App\Domain\Services\ProductCreationService;
use App\Domain\DTOs\CreateProductDTO;
use InvalidArgumentException;

final class CreateProductAction implements RequestHandlerInterface
{
    public function __construct(
        private ProductCreationService $service
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        /** @var array<string, mixed>|null $data */
        $data = $request->getParsedBody();

        if (empty($data['nome']) || empty($data['preco']) || $data['preco'] <= 0) {
            return new JsonResponse([
                'type' => 'https://api.exemplo.com/errors/validation-error',
                'title' => 'Unprocessable Entity',
                'status' => 422,
                'detail' => 'Campos obrigatórios ausentes ou valores inválidos.',
                'invalid_params' => [
                    ['name' => 'nome', 'reason' => 'O nome do produto é obrigatório.'],
                    ['name' => 'preco', 'reason' => 'O preço deve ser um valor numérico positivo.']
                ]
            ], 422, ['Content-Type' => 'application/problem+json']);
        }

        $dto = new CreateProductDTO(
            nome: (string) $data['nome'],
            precoEmCentavos: (int) round(((float) $data['preco']) * 100),
            sku: (string) ($data['sku'] ?? uniqid('SKU-'))
        );

        $product = $this->service->create($dto);

        return new JsonResponse(
            [
                'id' => $product->getId(),
                'nome' => $product->getNome(),
                'preco' => $product->getPrecoEmReais(),
                'sku' => $product->getSku(),
                'criado_em' => $product->getCriadoEm()->format(DATE_ATOM)
            ],
            201,
            [
                'Location' => "/api/v1/produtos/{$product->getId()}",
                'Content-Type' => 'application/json'
            ]
        );
    }
}
```
