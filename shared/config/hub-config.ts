/**
 * Configuração Central do Hub de Projetos de IA
 * Integração multiplataforma (Windows/Debian/Ubuntu) e i18n
 */

import { ThemeManager, ThemeMode } from '../themes/theme-manager';
import { PlatformManager, Platform } from '../platforms/platform-manager';
import {
  SUPPORTED_LOCALES,
  Locale,
  detectSystemLocale,
  getUserLocale,
  saveUserLocale
} from '../i18n/config';

// Interface de configuração do hub
export interface HubConfig {
  // Configuração geral
  name: string;
  version: string;
  environment: 'development' | 'staging' | 'production';

  // Configurações de interface
  theme: {
    mode: ThemeMode;
    autoDetect: boolean;
    rememberPreference: boolean;
  };

  // Configurações de internacionalização
  i18n: {
    defaultLocale: Locale;
    availableLocales: Locale[];
    autoDetect: boolean;
    rememberPreference: boolean;
  };

  // Configurações de plataforma
  platform: {
    autoDetect: boolean;
    preference?: Platform;
    rememberPreference: boolean;
  };

  // Configurações de desenvolvimento
  development: {
    enabled: boolean;
    debugMode: boolean;
    logging: {
      enabled: boolean;
      level: 'debug' | 'info' | 'warn' | 'error';
      file?: string;
    };
    hotReload: boolean;
    devTools: boolean;
  };

  // Configurações de rede
  network: {
    apiBaseUrl: string;
    websocketUrl: string;
    timeout: number;
    retries: number;
    offlineMode: boolean;
  };

  // Configurações de segurança
  security: {
    authEnabled: boolean;
    encryption: boolean;
    sessionTimeout: number;
    maxLoginAttempts: number;
    twoFactor: boolean;
  };

  // Configurações de armazenamento
  storage: {
    type: 'localStorage' | 'sessionStorage' | 'indexedDB' | 'memory';
    maxSize: number;
    encryption: boolean;
    backup: boolean;
  };

  // Configurações de desempenho
  performance: {
    lazyLoading: boolean;
    caching: boolean;
    compression: boolean;
    prefetching: boolean;
  };

  // Configurações de compatibilidade
  compatibility: {
    browserSupport: string[];
    features: {
      serviceWorker: boolean;
      webAssembly: boolean;
      webSockets: boolean;
      webRTC: boolean;
    };
  };
}

// Configuração padrão do hub
const defaultHubConfig: HubConfig = {
  name: 'AI Projects Hub',
  version: '2.0.0',
  environment: 'development',

  theme: {
    mode: 'system',
    autoDetect: true,
    rememberPreference: true
  },

  i18n: {
    defaultLocale: 'ptBR',
    availableLocales: ['ptBR', 'enUS', 'esES'],
    autoDetect: true,
    rememberPreference: true
  },

  platform: {
    autoDetect: true,
    rememberPreference: true
  },

  development: {
    enabled: true,
    debugMode: true,
    logging: {
      enabled: true,
      level: 'debug'
    },
    hotReload: true,
    devTools: true
  },

  network: {
    apiBaseUrl: 'http://localhost:3000/api',
    websocketUrl: 'ws://localhost:3000',
    timeout: 30000,
    retries: 3,
    offlineMode: false
  },

  security: {
    authEnabled: false,
    encryption: true,
    sessionTimeout: 3600,
    maxLoginAttempts: 5,
    twoFactor: false
  },

  storage: {
    type: 'localStorage',
    maxSize: 10 * 1024 * 1024, // 10MB
    encryption: true,
    backup: true
  },

  performance: {
    lazyLoading: true,
    caching: true,
    compression: true,
    prefetching: false
  },

  compatibility: {
    browserSupport: ['chrome', 'firefox', 'safari', 'edge'],
    features: {
      serviceWorker: true,
      webAssembly: true,
      webSockets: true,
      webRTC: true
    }
  }
};

// Gestor de Configuração do Hub
export class HubConfigManager {
  private config: HubConfig;
  private themeManager: ThemeManager;
  private platformManager: PlatformManager;
  private listeners: Set<(config: HubConfig) => void> = new Set();

  constructor(initialConfig?: Partial<HubConfig>) {
    this.config = { ...defaultHubConfig, ...initialConfig };
    this.themeManager = new ThemeManager(this.config.theme.mode);
    this.platformManager = new PlatformManager();

    this.initialize();
  }

  private initialize(): void {
    // Carregar configurações salvas
    this.loadSavedConfig();

    // Configurar detecção automática
    if (this.config.theme.autoDetect) {
      const systemTheme = detectSystemLocale() === 'dark' ? 'dark' : 'light';
      this.config.theme.mode = systemTheme;
    }

    if (this.config.i18n.autoDetect) {
      this.config.i18n.defaultLocale = detectSystemLocale();
    }

    if (this.config.platform.autoDetect) {
      this.config.platform.preference = this.platformManager.getCurrentPlatform();
    }

    // Aplicar configurações
    this.applyConfiguration();
  }

  // Carregar configurações salvas
  private loadSavedConfig(): void {
    try {
      if (typeof window !== 'undefined') {
        const saved = localStorage.getItem('hub-config');
        if (saved) {
          const parsed = JSON.parse(saved);
          this.config = { ...this.config, ...parsed };
        }
      }
    } catch (error) {
      console.warn('Could not load saved config:', error);
    }
  }

  // Salvar configurações
  private saveConfig(): void {
    try {
      if (typeof window !== 'undefined') {
        localStorage.setItem('hub-config', JSON.stringify(this.config));
      }
    } catch (error) {
      console.warn('Could not save config:', error);
    }
  }

  // Aplicar configuração
  private applyConfiguration(): void {
    // Aplicar tema
    this.themeManager.setThemeMode(this.config.theme.mode);
    this.themeManager.applyTheme();

    // Aplicar idioma
    saveUserLocale(this.config.i18n.defaultLocale);

    // Aplicar configurações de desenvolvimento
    if (this.config.development.debugMode) {
      console.debug('Hub Config:', this.config);
    }
  }

  // Obter configuração atual
  getConfig(): HubConfig {
    return { ...this.config };
  }

  // Atualizar configuração
  updateConfig(updates: Partial<HubConfig>): void {
    this.config = { ...this.config, ...updates };
    this.saveConfig();
    this.applyConfiguration();
    this.notifyListeners();
  }

  // Obter tema atual
  getThemeMode(): ThemeMode {
    return this.config.theme.mode;
  }

  // Definir tema
  setThemeMode(mode: ThemeMode): void {
    this.config.theme.mode = mode;
    this.saveConfig();
    this.applyConfiguration();
    this.notifyListeners();
  }

  // Alternar tema
  toggleTheme(): void {
    const newMode = this.config.theme.mode === 'dark' ? 'light' : 'dark';
    this.setThemeMode(newMode);
  }

  // Obter idioma atual
  getCurrentLocale(): Locale {
    return this.config.i18n.defaultLocale;
  }

  // Definir idioma
  setLocale(locale: Locale): void {
    if (SUPPORTED_LOCALES[locale]) {
      this.config.i18n.defaultLocale = locale;
      this.saveConfig();
      this.applyConfiguration();
      this.notifyListeners();
    }
  }

  // Obter plataforma atual
  getCurrentPlatform(): Platform {
    return this.platformManager.getCurrentPlatform();
  }

  // Definir preferência de plataforma
  setPlatformPreference(platform: Platform): void {
    this.config.platform.preference = platform;
    this.saveConfig();
    this.notifyListeners();
  }

  // Resetar configurações para padrão
  resetToDefaults(): void {
    this.config = { ...defaultHubConfig };
    this.saveConfig();
    this.applyConfiguration();
    this.notifyListeners();
  }

  // Exportar configuração
  exportConfig(): string {
    return JSON.stringify(this.config, null, 2);
  }

  // Importar configuração
  importConfig(configString: string): boolean {
    try {
      const imported = JSON.parse(configString);
      this.config = { ...defaultHubConfig, ...imported };
      this.saveConfig();
      this.applyConfiguration();
      this.notifyListeners();
      return true;
    } catch (error) {
      console.error('Invalid config:', error);
      return false;
    }
  }

  // Subscribe to changes
  subscribe(listener: (config: HubConfig) => void): () => void {
    this.listeners.add(listener);
    return () => this.listeners.delete(listener);
  }

  // Notify listeners
  private notifyListeners(): void {
    this.listeners.forEach(listener => listener(this.config));
  }
}

// Global instance
export const hubConfigManager = new HubConfigManager();

// Hook React para usar configuração do hub
export function useHubConfig() {
  const [config, setConfig] = useState(hubConfigManager.getConfig());

  useEffect(() => {
    const unsubscribe = hubConfigManager.subscribe(setConfig);
    return unsubscribe;
  }, []);

  const updateConfig = useCallback((updates: Partial<HubConfig>) => {
    hubConfigManager.updateConfig(updates);
  }, []);

  const setThemeMode = useCallback((mode: ThemeMode) => {
    hubConfigManager.setThemeMode(mode);
  }, []);

  const setLocale = useCallback((locale: Locale) => {
    hubConfigManager.setLocale(locale);
  }, []);

  const resetToDefaults = useCallback(() => {
    hubConfigManager.resetToDefaults();
  }, []);

  const exportConfig = useCallback(() => {
    return hubConfigManager.exportConfig();
  }, []);

  const importConfig = useCallback((configString: string) => {
    return hubConfigManager.importConfig(configString);
  }, []);

  return {
    config,
    updateConfig,
    setThemeMode,
    setLocale,
    resetToDefaults,
    exportConfig,
    importConfig,
    themeMode: config.theme.mode,
    currentLocale: config.i18n.defaultLocale,
    currentPlatform: hubConfigManager.getCurrentPlatform(),
    availableLocales: config.i18n.availableLocales,
    availablePlatforms: ['windows', 'debian', 'ubuntu'] as Platform[]
  };
}

// Configuração de ambiente
export const environmentConfig = {
  development: {
    apiUrl: 'http://localhost:3000/api',
    websocketUrl: 'ws://localhost:3000',
    debugMode: true,
    hotReload: true
  },
  staging: {
    apiUrl: 'https://staging.your-domain.com/api',
    websocketUrl: 'wss://staging.your-domain.com',
    debugMode: false,
    hotReload: false
  },
  production: {
    apiUrl: 'https://api.your-domain.com',
    websocketUrl: 'wss://api.your-domain.com',
    debugMode: false,
    hotReload: false
  }
};

// Obter configuração de ambiente atual
export function getEnvironmentConfig() {
  const environment = process.env.NODE_ENV || 'development';
  return environmentConfig[environment as keyof typeof environmentConfig] || environmentConfig.development;
}

// Funções utilitárias
export const hubUtils = {
  // Verificar se é ambiente de desenvolvimento
  isDevelopment: (): boolean => {
    return process.env.NODE_ENV === 'development';
  },

  // Verificar se é ambiente de produção
  isProduction: (): boolean => {
    return process.env.NODE_ENV === 'production';
  },

  // Verificar se é ambiente de homologação
  isStaging: (): boolean => {
    return process.env.NODE_ENV === 'staging';
  },

  // Obter ambiente atual
  getCurrentEnvironment: (): 'development' | 'staging' | 'production' => {
    const env = process.env.NODE_ENV;
    if (env === 'development') return 'development';
    if (env === 'production') return 'production';
    return 'staging';
  },

  // Formatar versão
  formatVersion: (version: string): string => {
    return version.replace(/^v/, '');
  },

  // Gerar ID único
  generateId: (prefix?: string): string => {
    const id = Math.random().toString(36).substr(2, 9);
    return prefix ? `${prefix}-${id}` : id;
  },

  // Debounce function
  debounce: <T extends (...args: any[]) => any>(
    func: T,
    wait: number
  ): (...args: Parameters<T>) => void => {
    let timeout: NodeJS.Timeout;
    return (...args: Parameters<T>) => {
      clearTimeout(timeout);
      timeout = setTimeout(() => func(...args), wait);
    };
  },

  // Throttle function
  throttle: <T extends (...args: any[]) => any>(
    func: T,
    limit: number
  ): (...args: Parameters<T>) => void => {
    let inThrottle: boolean;
    return (...args: Parameters<T>) => {
      if (!inThrottle) {
        func(...args);
        inThrottle = true;
        setTimeout(() => (inThrottle = false), limit);
      }
    };
  },

  // Deep clone object
  deepClone: <T>(obj: T): T => {
    if (obj === null || typeof obj !== 'object') return obj;
    if (obj instanceof Date) return new Date(obj.getTime()) as T;
    if (obj instanceof Array) return obj.map(item => this.deepClone(item)) as T;
    if (typeof obj === 'object') {
      const clonedObj = {} as T;
      for (const key in obj) {
        if (obj.hasOwnProperty(key)) {
          clonedObj[key] = this.deepClone(obj[key]);
        }
      }
      return clonedObj;
    }
    return obj;
  },

  // Memory size formatter
  formatBytes: (bytes: number, decimals = 2): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
  }
};

// Exportar configuração padrão
export default defaultHubConfig;