/**
 * Sistema de Temas - Suporte a Dark, Light e System Mode
 * Multiplataforma: Windows 10/11 e Debian 12/13 / Ubuntu 20+
 */

// Tipos de tema
export type ThemeMode = 'light' | 'dark' | 'system';
export type Platform = 'windows' | 'debian' | 'ubuntu';

// Interface para configurações de tema
export interface ThemeConfig {
  mode: ThemeMode;
  colors: {
    primary: string;
    secondary: string;
    accent: string;
    background: string;
    surface: string;
    text: string;
    textSecondary: string;
    border: string;
    error: string;
    warning: string;
    success: string;
    info: string;
  };
  typography: {
    fontFamily: string;
    fontSize: {
      xs: string;
      sm: string;
      base: string;
      lg: string;
      xl: string;
      '2xl': string;
      '3xl': string;
    };
    fontWeight: {
      light: number;
      normal: number;
      medium: number;
      bold: number;
    };
  };
  spacing: {
    xs: string;
    sm: string;
    md: string;
    lg: string;
    xl: string;
    '2xl': string;
  };
  borderRadius: {
    sm: string;
    md: string;
    lg: string;
    full: string;
  };
  shadows: {
    sm: string;
    md: string;
    lg: string;
    xl: string;
  };
}

// Temas pré-definidos
const themes = {
  light: {
    mode: 'light' as ThemeMode,
    colors: {
      primary: '#3b82f6',
      secondary: '#64748b',
      accent: '#f59e0b',
      background: '#ffffff',
      surface: '#f8fafc',
      text: '#1e293b',
      textSecondary: '#64748b',
      border: '#e2e8f0',
      error: '#ef4444',
      warning: '#f59e0b',
      success: '#10b981',
      info: '#3b82f6'
    },
    typography: {
      fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, sans-serif',
      fontSize: {
        xs: '0.75rem',
        sm: '0.875rem',
        base: '1rem',
        lg: '1.125rem',
        xl: '1.25rem',
        '2xl': '1.5rem',
        '3xl': '1.875rem'
      },
      fontWeight: {
        light: 300,
        normal: 400,
        medium: 500,
        bold: 600
      }
    },
    spacing: {
      xs: '0.25rem',
      sm: '0.5rem',
      md: '1rem',
      lg: '1.5rem',
      xl: '2rem',
      '2xl': '3rem'
    },
    borderRadius: {
      sm: '0.25rem',
      md: '0.375rem',
      lg: '0.5rem',
      full: '9999px'
    },
    shadows: {
      sm: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
      md: '0 4px 6px -1px rgb(0 0 0 / 0.1)',
      lg: '0 10px 15px -3px rgb(0 0 0 / 0.1)',
      xl: '0 20px 25px -5px rgb(0 0 0 / 0.1)'
    }
  },
  dark: {
    mode: 'dark' as ThemeMode,
    colors: {
      primary: '#60a5fa',
      secondary: '#94a3b8',
      accent: '#fbbf24',
      background: '#0f172a',
      surface: '#1e293b',
      text: '#f8fafc',
      textSecondary: '#cbd5e1',
      border: '#334155',
      error: '#f87171',
      warning: '#fbbf24',
      success: '#34d399',
      info: '#60a5fa'
    },
    typography: {
      fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, sans-serif',
      fontSize: {
        xs: '0.75rem',
        sm: '0.875rem',
        base: '1rem',
        lg: '1.125rem',
        xl: '1.25rem',
        '2xl': '1.5rem',
        '3xl': '1.875rem'
      },
      fontWeight: {
        light: 300,
        normal: 400,
        medium: 500,
        bold: 600
      }
    },
    spacing: {
      xs: '0.25rem',
      sm: '0.5rem',
      md: '1rem',
      lg: '1.5rem',
      xl: '2rem',
      '2xl': '3rem'
    },
    borderRadius: {
      sm: '0.25rem',
      md: '0.375rem',
      lg: '0.5rem',
      full: '9999px'
    },
    shadows: {
      sm: '0 1px 2px 0 rgb(0 0 0 / 0.3)',
      md: '0 4px 6px -1px rgb(0 0 0 / 0.4)',
      lg: '0 10px 15px -3px rgb(0 0 0 / 0.4)',
      xl: '0 20px 25px -5px rgb(0 0 0 / 0.4)'
    }
  }
};

// Detecção de plataforma
export function detectPlatform(): Platform {
  if (typeof window !== 'undefined') {
    // Browser detection
    const userAgent = navigator.userAgent.toLowerCase();

    if (userAgent.indexOf('win') !== -1) return 'windows';
    if (userAgent.indexOf('debian') !== -1 || userAgent.indexOf('ubuntu') !== -1) {
      return userAgent.indexOf('ubuntu') !== -1 ? 'ubuntu' : 'debian';
    }

    // Default to detected OS
    if (navigator.platform.toLowerCase().includes('win')) return 'windows';
    if (navigator.platform.toLowerCase().includes('linux')) return 'debian';
  } else {
    // Node.js detection
    const platform = process.platform;
    const release = process.release?.name?.toLowerCase();

    if (platform === 'win32') return 'windows';
    if (platform === 'linux') {
      if (release?.includes('ubuntu')) return 'ubuntu';
      return 'debian';
    }
  }

  return 'windows'; // Default fallback
}

// Detecção de tema do sistema
export function detectSystemTheme(): 'light' | 'dark' {
  if (typeof window !== 'undefined' && 'matchMedia' in window) {
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  // Node.js environment - check environment variables
  const systemTheme = process.env.TERM_PROGRAM || process.env.COLORTERM;
  if (systemTheme?.includes('dark')) return 'dark';
  return 'light';
}

// Theme Manager class
export class ThemeManager {
  private currentTheme: ThemeConfig;
  private currentPlatform: Platform;
  private currentMode: ThemeMode;
  private listeners: Set<() => void> = new Set();

  constructor(initialMode: ThemeMode = 'system') {
    this.currentPlatform = detectPlatform();
    this.currentMode = initialMode;
    this.currentTheme = this.resolveTheme(initialMode);

    // Listen for system theme changes
    if (typeof window !== 'undefined' && 'matchMedia' in window) {
      const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
      mediaQuery.addEventListener('change', () => {
        if (this.currentMode === 'system') {
          this.currentTheme = this.resolveTheme('system');
          this.notifyListeners();
        }
      });
    }
  }

  // Resolve tema com base no modo
  private resolveTheme(mode: ThemeMode): ThemeConfig {
    if (mode === 'system') {
      const systemTheme = detectSystemTheme();
      return systemTheme === 'dark' ? themes.dark : themes.light;
    }

    return mode === 'dark' ? themes.dark : themes.light;
  }

  // Obter tema atual
  getCurrentTheme(): ThemeConfig {
    return this.currentTheme;
  }

  // Obter plataforma atual
  getCurrentPlatform(): Platform {
    return this.currentPlatform;
  }

  // Obter modo atual
  getCurrentMode(): ThemeMode {
    return this.currentMode;
  }

  // Mudar modo do tema
  setThemeMode(mode: ThemeMode): void {
    if (this.currentMode !== mode) {
      this.currentMode = mode;
      this.currentTheme = this.resolveTheme(mode);
      this.notifyListeners();
      this.saveUserPreference();
    }
  }

  // Alternar entre light/dark (ignorando system)
  toggleTheme(): void {
    const newMode = this.currentMode === 'dark' ? 'light' : 'dark';
    this.setThemeMode(newMode);
  }

  // Aplicar tema ao DOM
  applyTheme(): void {
    if (typeof document === 'undefined') return;

    const root = document.documentElement;

    // Apply CSS variables
    Object.entries(this.currentTheme.colors).forEach(([key, value]) => {
      root.style.setProperty(`--color-${key}`, value);
    });

    Object.entries(this.currentTheme.typography.fontSize).forEach(([key, value]) => {
      root.style.setProperty(`--text-size-${key}`, value);
    });

    Object.entries(this.currentTheme.spacing).forEach(([key, value]) => {
      root.style.setProperty(`--spacing-${key}`, value);
    });

    Object.entries(this.currentTheme.borderRadius).forEach(([key, value]) => {
      root.style.setProperty(`--radius-${key}`, value);
    });

    Object.entries(this.currentTheme.shadows).forEach(([key, value]) => {
      root.style.setProperty(`--shadow-${key}`, value);
    });

    // Apply font family
    root.style.setProperty('--font-family', this.currentTheme.typography.fontFamily);

    // Apply theme mode class
    root.classList.remove('theme-light', 'theme-dark', 'theme-system');
    root.classList.add(`theme-${this.currentMode}`);
  }

  // Listener para mudanças de tema
  subscribe(listener: () => void): () => void {
    this.listeners.add(listener);
    return () => this.listeners.delete(listener);
  }

  // Notificar listeners
  private notifyListeners(): void {
    this.listeners.forEach(listener => listener());
    this.applyTheme();
  }

  // Salvar preferência do usuário
  private saveUserPreference(): void {
    if (typeof window !== 'undefined') {
      localStorage.setItem('theme-mode', this.currentMode);
    }
  }

  // Carregar preferência do usuário
  loadUserPreference(): void {
    if (typeof window !== 'undefined') {
      const saved = localStorage.getItem('theme-mode');
      if (saved && ['light', 'dark', 'system'].includes(saved)) {
        this.setThemeMode(saved as ThemeMode);
      }
    }
  }

  // Obter variáveis CSS do tema
  getCSSVariables(): Record<string, string> {
    const variables: Record<string, string> = {};

    Object.entries(this.currentTheme.colors).forEach(([key, value]) => {
      variables[`--color-${key}`] = value;
    });

    Object.entries(this.currentTheme.typography.fontSize).forEach(([key, value]) => {
      variables[`--text-size-${key}`] = value;
    });

    Object.entries(this.currentTheme.spacing).forEach(([key, value]) => {
      variables[`--spacing-${key}`] = value;
    });

    Object.entries(this.currentTheme.borderRadius).forEach(([key, value]) => {
      variables[`--radius-${key}`] = value;
    });

    Object.entries(this.currentTheme.shadows).forEach(([key, value]) => {
      variables[`--shadow-${key}`] = value;
    });

    variables['--font-family'] = this.currentTheme.typography.fontFamily;

    return variables;
  }
}

// Global instance
export const themeManager = new ThemeManager();

// Hook React para usar tema
export function useTheme() {
  const [theme, setThemeState] = useState(themeManager.getCurrentTheme());
  const [platform, setPlatformState] = useState(themeManager.getCurrentPlatform());
  const [mode, setModeState] = useState(themeManager.getCurrentMode());

  useEffect(() => {
    const updateTheme = () => {
      setThemeState(themeManager.getCurrentTheme());
      setPlatformState(themeManager.getCurrentPlatform());
      setModeState(themeManager.getCurrentMode());
    };

    const unsubscribe = themeManager.subscribe(updateTheme);
    themeManager.loadUserPreference();

    return unsubscribe;
  }, []);

  const setThemeMode = useCallback((newMode: ThemeMode) => {
    themeManager.setThemeMode(newMode);
  }, []);

  const toggleTheme = useCallback(() => {
    themeManager.toggleTheme();
  }, []);

  const applyTheme = useCallback(() => {
    themeManager.applyTheme();
  }, []);

  return {
    theme,
    platform,
    mode,
    setThemeMode,
    toggleTheme,
    applyTheme,
    isDark: mode === 'dark' || (mode === 'system' && detectSystemTheme() === 'dark'),
    isLight: mode === 'light' || (mode === 'system' && detectSystemTheme() === 'light')
  };
}

// CSS utilities for theme-aware components
export const themeUtils = {
  // Generate CSS classes based on theme
  getClasses: (prefix: string, variant?: string) => {
    const mode = themeManager.getCurrentMode();
    const platform = themeManager.getCurrentPlatform();

    const classes = [prefix];

    if (variant) {
      classes.push(`${prefix}--${variant}`);
    }

    if (mode !== 'system') {
      classes.push(`${prefix}--${mode}`);
    }

    classes.push(`${prefix}--${platform}`);

    return classes.join(' ');
  },

  // Get CSS variable value
  getCSSVar: (variable: string) => {
    return getComputedStyle(document.documentElement).getPropertyValue(variable);
  },

  // Check if element has dark theme applied
  isDarkMode: (element?: HTMLElement) => {
    const el = element || document.documentElement;
    return el.classList.contains('theme-dark') ||
           (el.classList.contains('theme-system') &&
            window.matchMedia('(prefers-color-scheme: dark)').matches);
  }
};

// Platform-specific utilities
export const platformUtils = {
  // Platform-specific paths and commands
  getPaths: () => {
    const platform = detectPlatform();

    switch (platform) {
      case 'windows':
        return {
          home: process.env.USERPROFILE || 'C:\\Users\\Default',
          temp: process.env.TEMP || 'C:\\Temp',
          programs: process.env.PROGRAMFILES || 'C:\\Program Files',
          documents: process.env.USERPROFILE ? `${process.env.USERPROFILE}\\Documents` : 'C:\\Users\\Default\\Documents'
        };
      case 'ubuntu':
      case 'debian':
        return {
          home: process.env.HOME || '/home/user',
          temp: '/tmp',
          programs: '/usr/local/bin',
          documents: process.env.HOME ? `${process.env.HOME}/Documents` : '/home/user/Documents'
        };
    }
  },

  // Platform-specific file extensions
  getExtensions: () => {
    const platform = detectPlatform();

    switch (platform) {
      case 'windows':
        return {
          executable: '.exe',
          script: '.bat',
          archive: '.zip',
          installer: '.msi'
        };
      case 'ubuntu':
      case 'debian':
        return {
          executable: '',
          script: '.sh',
          archive: '.tar.gz',
          installer: '.deb'
        };
    }
  },

  // Platform-specific commands
  getCommands: () => {
    const platform = detectPlatform();

    switch (platform) {
      case 'windows':
        return {
          copy: 'copy',
          move: 'move',
          delete: 'del',
          list: 'dir',
          clear: 'cls'
        };
      case 'ubuntu':
      case 'debian':
        return {
          copy: 'cp',
          move: 'mv',
          delete: 'rm',
          list: 'ls',
          clear: 'clear'
        };
    }
  }
};