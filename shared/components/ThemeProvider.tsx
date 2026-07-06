import React, { useEffect, useState, useCallback } from 'react';
import { ThemeManager, themeManager, useTheme } from '../themes/theme-manager';
import { PlatformManager, platformManager, usePlatform } from '../platforms/platform-manager';
import { useTranslation } from '../i18n/config';

interface ThemeProviderProps {
  children: React.ReactNode;
}

interface AppContextType {
  theme: {
    mode: 'light' | 'dark' | 'system';
    colors: any;
    toggleTheme: () => void;
    setThemeMode: (mode: 'light' | 'dark' | 'system') => void;
    applyTheme: () => void;
  };
  platform: {
    name: string;
    version: string;
    arch: string;
    isWindows: boolean;
    isLinux: boolean;
    isUbuntu: boolean;
    isDebian: boolean;
    packageManager: string;
    desktop: string;
    features: any;
  };
  i18n: {
    currentLocale: string;
    setLocale: (locale: string) => void;
    t: (key: string, params?: Record<string, string>) => string;
    availableLocales: Array<{ code: string; name: string; flag: string }>;
  };
}

export const AppContext = React.createContext<AppContextType | null>(null);

export const ThemeProvider: React.FC<ThemeProviderProps> = ({ children }) => {
  const theme = useTheme();
  const platform = usePlatform();
  const { t, setLanguage, availableLocales, localeInfo } = useTranslation();

  // Initialize theme and platform managers
  useEffect(() => {
    // Apply theme to document
    theme.applyTheme();

    // Apply platform-specific configurations
    platformManager.getSystemInfo();

    // Set initial locale from user preference or system
    const savedLocale = localStorage.getItem('preferred-locale');
    if (savedLocale) {
      setLanguage(savedLocale);
    }
  }, []);

  // Handle theme changes
  const handleThemeChange = useCallback((newMode: 'light' | 'dark' | 'system') => {
    themeManager.setThemeMode(newMode);
    theme.applyTheme();
  }, [theme.applyTheme]);

  const toggleTheme = useCallback(() => {
    themeManager.toggleTheme();
  }, []);

  // Handle locale changes
  const handleLocaleChange = useCallback((newLocale: string) => {
    setLanguage(newLocale);
    localStorage.setItem('preferred-locale', newLocale);
  }, [setLanguage]);

  // Context value
  const contextValue: AppContextType = {
    theme: {
      mode: theme.mode,
      colors: theme.theme.colors,
      toggleTheme,
      setThemeMode: handleThemeChange,
      applyTheme: theme.applyTheme
    },
    platform: {
      name: platform.config.name,
      version: platform.config.version || 'unknown',
      arch: platform.config.arch,
      isWindows: platform.isWindows,
      isLinux: platform.isLinux,
      isUbuntu: platform.isUbuntu,
      isDebian: platform.isDebian,
      packageManager: platform.config.packageManager,
      desktop: platform.config.desktop || 'unknown',
      features: platform.config.features
    },
    i18n: {
      currentLocale: localeInfo?.code || 'pt-BR',
      setLocale: handleLocaleChange,
      t,
      availableLocales: Object.entries(availableLocales).map(([code, info]) => ({
        code: info.code,
        name: info.name,
        flag: info.flag
      }))
    }
  };

  return (
    <AppContext.Provider value={contextValue}>
      {children}
    </AppContext.Provider>
  );
};

// Hook for using the app context
export const useAppContext = () => {
  const context = React.useContext(AppContext);
  if (!context) {
    throw new Error('useAppContext must be used within a ThemeProvider');
  }
  return context;
};

// Platform-specific UI components
export const PlatformIcon: React.FC<{ platform: string; size?: number }> = ({
  platform,
  size = 20
}) => {
  const iconMap: Record<string, string> = {
    windows: '🪟',
    ubuntu: '🐧',
    debian: '🔷'
  };

  return (
    <span style={{ fontSize: size }}>
      {iconMap[platform] || '🖥️'}
    </span>
  );
};

// Theme switcher component
export const ThemeSwitcher: React.FC = () => {
  const { theme, i18n } = useAppContext();
  const [isOpen, setIsOpen] = useState(false);

  const themeModes = [
    { id: 'light', label: i18n.t('appearance.theme.light'), icon: '☀️' },
    { id: 'dark', label: i18n.t('appearance.theme.dark'), icon: '🌙' },
    { id: 'system', label: i18n.t('appearance.theme.system'), icon: '🖥️' }
  ];

  return (
    <div className="relative">
      <button
        onClick={() => setIsOpen(!isOpen)}
        className="p-2 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
      >
        <span className="text-xl">
          {theme.mode === 'light' ? '☀️' : theme.mode === 'dark' ? '🌙' : '🖥️'}
        </span>
      </button>

      {isOpen && (
        <div className="absolute top-full right-0 mt-2 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50">
          {themeModes.map((mode) => (
            <button
              key={mode.id}
              onClick={() => {
                theme.setThemeMode(mode.id as any);
                setIsOpen(false);
              }}
              className={`w-full px-4 py-2 text-left hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center gap-2 ${
                theme.mode === mode.id ? 'bg-blue-50 dark:bg-blue-900' : ''
              }`}
            >
              <span className="text-lg">{mode.icon}</span>
              <span>{mode.label}</span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
};

// Language switcher component
export const LanguageSwitcher: React.FC = () => {
  const { i18n } = useAppContext();
  const [isOpen, setIsOpen] = useState(false);

  const languages = [
    { code: 'ptBR', name: 'Português (Brasil)', flag: '🇧🇷' },
    { code: 'enUS', name: 'English (US)', flag: '🇺🇸' },
    { code: 'esES', name: 'Español (España)', flag: '🇪🇸' }
  ];

  return (
    <div className="relative">
      <button
        onClick={() => setIsOpen(!isOpen)}
        className="p-2 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
      >
        <span className="text-xl">{i18n.availableLocales.find(l => l.code === i18n.currentLocale)?.flag || '🌐'}</span>
      </button>

      {isOpen && (
        <div className="absolute top-full right-0 mt-2 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50">
          {languages.map((lang) => (
            <button
              key={lang.code}
              onClick={() => {
                i18n.setLocale(lang.code);
                setIsOpen(false);
              }}
              className={`w-full px-4 py-2 text-left hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center gap-2 ${
                i18n.currentLocale === lang.code ? 'bg-blue-50 dark:bg-blue-900' : ''
              }`}
            >
              <span className="text-lg">{lang.flag}</span>
              <span>{lang.name}</span>
            </button>
          ))}
        </div>
      )}
    </div>
  );
};

// Platform info component
export const PlatformInfo: React.FC = () => {
  const { platform, i18n } = useAppContext();

  return (
    <div className="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
      <PlatformIcon platform={platform.name} />
      <span>{platform.name}</span>
      {platform.version && <span>• v{platform.version}</span>}
      <span>• {platform.arch}</span>
    </div>
  );
};

// Application wrapper
export const AppWrapper: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  return (
    <ThemeProvider>
      {children}
    </ThemeProvider>
  );
};

// CSS-in-JS styles for themes
export const themeStyles = {
  // CSS custom properties that will be applied to root element
  root: {
    '--color-primary': '#3b82f6',
    '--color-secondary': '#64748b',
    '--color-accent': '#f59e0b',
    '--color-background': '#ffffff',
    '--color-surface': '#f8fafc',
    '--color-text': '#1e293b',
    '--color-text-secondary': '#64748b',
    '--color-border': '#e2e8f0',
    '--color-error': '#ef4444',
    '--color-warning': '#f59e0b',
    '--color-success': '#10b981',
    '--color-info': '#3b82f6',
    '--font-family': 'Inter, -apple-system, BlinkMacSystemFont, sans-serif'
  } as React.CSSProperties
};

export default ThemeProvider;