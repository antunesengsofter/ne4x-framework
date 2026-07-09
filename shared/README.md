# Código Compartilhado

Este diretório contém código, tipos e configurações compartilhados entre todos os projetos do hub.

## 📁 Estrutura

```
shared/
├── types/              # Tipos TypeScript/Dart compartilhados
├── utils/              # Utilitários comuns
├── config/             # Configurações compartilhadas
└── docs/               # Documentação compartilhada
```

## 🔄 Como Usar

### 1. Tipos TypeScript/Dart

```typescript
// Em qualquer projeto
import { User, ApiResponse } from '../shared/types/common';
```

```dart
// Em Flutter
import 'package:shared/types/common.dart';
```

### 2. Utilitários

```typescript
// APIs compartilhadas
import { apiClient } from '../shared/utils/api';

// Funções utilitárias
import { formatDate, validateEmail } from '../shared/utils/helpers';
```

### 3. Configurações

```typescript
// Configurações compartilhadas
import { config } from '../shared/config/environment';
```

## 📊 APIs Compartilhadas

- **Authentication**: JWT tokens, login/logout
- **Logging**: Estrutura de logs centralizada
- **Error Handling**: Tratamento de erros comum
- **Validation**: Validações de dados
- **Caching**: Cache unificado

## 🤌 Integração

Cada projeto importa o que precisa do diretório shared:

```json
// package.json (exemplo)
"shared": "file:../shared",
```

```yaml
# pubspec.yaml (Flutter)
dependencies:
  shared:
    path: ../shared
```

## 📦 Versionamento

O código compartilhado versionado junto com o hub. Atualizações são propagadas para todos os projetos.

---

*"Compartilhar é o caminho para a eficiência"*