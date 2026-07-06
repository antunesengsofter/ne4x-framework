# Template: Go gRPC + Docker

Template para criar serviços gRPC com Go e Docker SDK.

## 🚀 Quick Start

```bash
# Criar novo projeto
ay-claude template create go-grpc meu-servico-go

# Ou copiar manualmente
cp -r templates/go-grpc meu-servico-go
cd meu-servico-go

# Instalar dependências
go mod tidy

# Rodar servidor
go run cmd/server/main.go
```

## 🛠️ Stack

```yaml
Backend:
  - Go 1.20+
  - gRPC
  - Protocol Buffers
  - Cobra CLI
  
Infrastructure:
  - Docker SDK
  - gRPC mTLS
  - Consul
  - Prometheus
  
DevOps:
  - Docker
  - Makefile
  - golangci-lint
  - go test
```

## 📁 Estrutura

```
meu-servico-go/
├── cmd/
│   ├── server/          # Main server
│   │   └── main.go
│   └── cli/             # CLI tools
│       └── main.go
├── internal/
│   ├── config/         # Configuration
│   ├── grpc/           # gRPC services
│   ├── docker/         # Docker SDK integration
│   ├── mtls/           # mTLS handling
│   └── server/         # Server logic
├── pkg/
│   ├── proto/          # Generated protobuf
│   ├── utils/          # Utilities
│   └── client/         # gRPC client
├── api/
│   └── proto/          # Proto definitions
├── deployments/
│   ├── docker/         # Docker files
│   └── k8s/           # Kubernetes
└── test/               # Test files
```

## 🔧 Scripts

```makefile
# Makefile
build:           go build -o bin/server cmd/server/main.go
test:            go test ./...
lint:            golangci-lint run
docker:          docker build -t my-servico .
docker-run:      docker run -p 50051:50051 my-servico
proto:           protoc --go_out=. --go-grpc_out=. api/proto/*.proto
clean:           rm -rf bin/
```

## 🔐 Security

- gRPC mTLS双向认证
- JWT token验证
- Rate limiting
- Request signing
- Audit logging

## 🚀 Features

- **Auto-scaling**: Docker SDK integration
- **Service discovery**: Consul integration
- **Monitoring**: Prometheus metrics
- **Load balancing**: Built-in support
- **Health checks**: gRPC health protocol

---

*"Go + gRPC = High Performance Services"*