# Template: CLI/TUI with React Ink

Template para ferramentas de linha de comando com TUI usando React Ink.

## 🚀 Quick Start

```bash
# Criar novo projeto
ay-claude template create cli-tool minha-ferramenta-cli

# Ou copiar manualmente
cp -r templates/cli-tool minha-ferramenta-cli
cd minha-ferramenta-cli

# Instalar dependências
npm install

# Rodar CLI
npm start
```

## 🛠️ Stack

```yaml
CLI:
  - Node.js 18+
  - React Ink
  - TypeScript
  - Commander.js
  
UI/TUI:
  - Ink
  - Ink Text Input
  - Ink Select Input
  - Ink Box
  - Ink Spinner
  
DevOps:
  - Cross-platform build
  - Package managers
  - CLI testing
  - Documentation generation
```

## 📁 Estrutura

```
minha-ferramenta-cli/
├── src/
│   ├── commands/       # CLI commands
│   │   ├── index.ts   # Main command
│   │   ├── generate.ts # Generate command
│   │   └── config.ts  # Config command
│   ├── components/     # React Ink components
│   │   ├── layout/    # Layout components
│   │   ├── forms/     # Form components
│   │   └── ui/        # UI components
│   ├── services/       # Business logic
│   ├── types/          # TypeScript types
│   ├── utils/          # Utilities
│   └── index.ts        # Entry point
├── bin/                # Executable
│   └── cli.js          # CLI entry
├── build/              # Build artifacts
└── test/               # Tests
    ├── unit/          # Unit tests
    └── integration/   # Integration tests
```

## 🔧 Scripts

```json
{
  "start": "tsx src/index.ts",
  "build": "tsc && chmod +x bin/cli.js",
  "dev": "tsx watch src/index.ts",
  "test": "jest",
  "test:watch": "jest --watch",
  "lint": "eslint . --ext .ts --fix",
  "format": "prettier --write .",
  "package": "npm run build && pkg . --out-path dist"
}
```

## 🎨 TUI Components

- **Ink**: React for CLI
- **Interactive forms**: Input, select, confirm
- **Layout components**: Box, Text, Spacer
- **Loading states**: Spinners, progress bars
- **Colors**: Terminal color support

## 🚀 Features

- **Command routing**: Multiple commands
- **Auto-completion**: Bash/zsh completion
- **Help system**: Built-in help
- **Error handling**: Graceful errors
- **Configuration**: YAML/JSON config
- **Logging**: Colored output

## 🔌 Integrations

- **API calls**: HTTP requests
- **File operations**: File system
- **Git integration**: Git commands
- **Docker**: Container operations
- **Package managers**: NPM, yarn, pnpm

## 📦 Distribution

- **npm**: Package as npm module
- **pkg**: Build binary
- **Homebrew**: macOS package
- **Chocolatey**: Windows package
- **Snap**: Linux package

---

*"CLI + TUI = Developer Experience Excellence"*