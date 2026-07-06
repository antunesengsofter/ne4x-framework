# Template: Flutter + Mobile

Template para aplicativos mobile nativos com Flutter e Riverpod.

## 🚀 Quick Start

```bash
# Criar novo projeto
ay-claude template create flutter-mobile meu-app-mobile

# Ou copiar manualmente
cp -r templates/flutter-mobile meu-app-mobile
cd meu-app-mobile

# Instalar dependências
flutter pub get

# Rodar app
flutter run
```

## 🛠️ Stack

```yaml
Mobile:
  - Flutter 3.x
  - Dart 3.x
  - Riverpod
  - GoRouter
  
Networking:
  - Dio HTTP client
  - WebSocket
  - Local storage
  
DevOps:
  - Firebase
  - App Center
  - CodePush
  - TestFlight/Play Store
```

## 📁 Estrutura

```
meu-app-mobile/
├── lib/
│   ├── models/         # Data models
│   ├── services/       # API services
│   │   ├── api/        # HTTP client
│   │   ├── websocket/ # WebSocket
│   │   └── storage/   # Local storage
│   ├── widgets/        # Custom widgets
│   ├── providers/      # Riverpod providers
│   ├── utils/          # Utilities
│   ├── l10n/           # Localization
│   ├── themes/         # App themes
│   ├── routing/        # Navigation
│   └── main.dart
├── test/               # Tests
│   ├── unit/           # Unit tests
│   ├── widget/        # Widget tests
│   └── integration/   # Integration tests
├── assets/             # Assets
│   ├── images/        # Images
│   ├── fonts/         # Fonts
│   └── l10n/          # Localization assets
└── android/            # Android specific
└── ios/               # iOS specific
```

## 🔧 Scripts

```json
{
  "dev": "flutter run",
  "build:android": "flutter build apk --debug",
  "build:ios": "flutter build ios --debug",
  "test": "flutter test",
  "test:coverage": "flutter test --coverage",
  "format": "flutter format .",
  "lint": "flutter analyze",
  "pub:get": "flutter pub get",
  "pub:upgrade": "flutter pub upgrade"
}
```

## 🎨 UI/UX

- **Material Design 3**: Android design
- **Cupertino**: iOS design
- **Custom widgets**: Reusable components
- **Responsive layouts**: Adaptive UI
- **Dark mode**: Theme support

## 🌐 State Management

- **Riverpod**: Modern state management
- **Auto-dispose**: Automatic cleanup
- **Type-safe**: Full Dart typing
- **Testing**: Easy to test

## 🔄 API Integration

- **Dio**: Powerful HTTP client
- **Interceptor**: Request/response handling
- **Caching**: Automatic caching
- **WebSocket**: Real-time updates

## 📱 Features

- **Push notifications**: Firebase Cloud Messaging
- **Offline support**: Local storage
- **Biometric auth**: Face ID/Touch ID
- **Background tasks**: Flutter background
- **Internationalization**: Multi-language support

---

*"Flutter + Riverpod = Cross-platform Excellence"*