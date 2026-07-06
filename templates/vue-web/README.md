# Template: Vue.js 3 + TypeScript

Template para aplicações web modernas com Vue 3 e TypeScript.

## 🚀 Quick Start

```bash
# Criar novo projeto
ay-claude template create vue-web minha-app-web

# Ou copiar manualmente
cp -r templates/vue-web minha-app-web
cd minha-app-web

# Instalar dependências
npm install

# Rodar desenvolvimento
npm run dev
```

## 🛠️ Stack

```yaml
Frontend:
  - Vue 3 (Composition API)
  - TypeScript
  - Vite
  - Pinia
  - Vue Router
  
UI/UX:
  - Tailwind CSS v4
  - Headless UI
  - VueUse
  - Radix Vue
  
DevOps:
  - Vite
  - Vitest
  - ESLint
  - Prettier
  - Playwright
```

## 📁 Estrutura

```
minha-app-web/
├── src/
│   ├── components/      # Vue components
│   │   ├── ui/         # UI components
│   │   ├── layout/     # Layout components
│   │   └── feature/    # Feature components
│   ├── composables/     # Vue 3 composables
│   ├── stores/          # Pinia stores
│   ├── services/        # API services
│   ├── types/           # TypeScript types
│   ├── locales/         # vue-i18n
│   ├── plugins/        # Vite plugins
│   ├── utils/          # Utilities
│   └── assets/         # Static assets
├── tests/              # Vitest tests
│   ├── unit/           # Unit tests
│   └── e2e/           # E2E tests
└── docs/               # Component docs
```

## 🔧 Scripts

```json
{
  "dev": "vite",
  "build": "vue-tsc && vite build",
  "preview": "vite preview",
  "test": "vitest",
  "test:e2e": "playwright test",
  "lint": "eslint . --ext .vue,.js,.jsx,.cjs,.mjs,.ts,.tsx --fix",
  "format": "prettier --write .",
  "type-check": "vue-tsc --noEmit"
}
```

## 🎨 Design System

- **Tailwind CSS v4**: Utility-first CSS
- **Headless UI**: Unstyled accessible components
- **Radix Vue**: Headless UI primitives
- **Custom theme**: Variants and customization

## 🌐 Internationalization

- **vue-i18n**: Full i18n support
- **Auto-import**: Automatic imports
- **Type-safe**: TypeScript support
- **RTL support**: Right-to-left languages

## 📊 State Management

- **Pinia**: Vue 3 state management
- **Type-safe**: Full TypeScript support
- **Devtools**: Browser devtools integration
- **Persistence**: Local storage support

## 🔄 API Integration

- **Axios**: HTTP client
- **Type-safe**: Request/response types
- **Interceptors**: Request/response handling
- **Caching**: Automatic caching

---

*"Vue 3 + TypeScript = Modern Web Development"*