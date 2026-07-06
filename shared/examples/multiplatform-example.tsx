/**
 * Exemplo de Componente Multiplataforma com i18n e Temas
 * Demonstra integração entre Windows, Debian e Ubuntu com suporte a 3 idiomas
 */

import React, { useState, useEffect } from 'react';
import { ThemeProvider, ThemeSwitcher, LanguageSwitcher, PlatformInfo } from '../components/ThemeProvider';
import { useHubConfig } from '../config/hub-config';
import { useTheme } from '../themes/theme-manager';
import { usePlatform } from '../platforms/platform-manager';
import { useTranslation } from '../i18n/config';

interface MultiplatformExampleProps {}

const MultiplatformExample: React.FC<MultiplatformExampleProps> = () => {
  const { config, updateConfig, setThemeMode, setLocale, currentLocale, themeMode } = useHubConfig();
  const { theme } = useTheme();
  const { platform } = usePlatform();
  const { t, localeInfo } = useTranslation();

  const [fontSize, setFontSize] = useState<'sm' | 'md' | 'lg'>('md');
  const [showDebug, setShowDebug] = useState(false);

  const fontSizeClasses = {
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-lg'
  };

  useEffect(() => {
    // Aplicar tema ao carregar
    theme.applyTheme();
  }, [theme]);

  const handleFontSizeChange = (size: 'sm' | 'md' | 'lg') => {
    setFontSize(size);
  };

  const toggleDebugMode = () => {
    updateConfig({
      development: {
        ...config.development,
        debugMode: !config.development.debugMode
      }
    });
    setShowDebug(!showDebug);
  };

  const formatNumber = (num: number) => {
    return localeInfo
      ? new Intl.NumberFormat(localeInfo.code, {
          style: 'currency',
          currency: localeInfo.currency
        }).format(num)
      : num.toString();
  };

  const formatDate = (date: Date) => {
    return localeInfo
      ? new Intl.DateTimeFormat(localeInfo.code, {
          dateStyle: 'long',
          timeStyle: 'short'
        }).format(date)
      : date.toString();
  };

  return (
    <div className={`min-h-screen transition-colors duration-300 ${
      themeMode === 'dark' ? 'bg-gray-900 text-white' : 'bg-gray-50 text-gray-900'
    }`}>
      {/* Header com controles */}
      <header className={`p-4 border-b ${
        themeMode === 'dark' ? 'border-gray-700' : 'border-gray-200'
      }`}>
        <div className="max-w-7xl mx-auto flex justify-between items-center">
          <h1 className={`text-2xl font-bold ${fontSizeClasses[fontSize]}`}>
            {t('features.multi_platform')}
          </h1>

          <div className="flex items-center gap-4">
            {/* Theme Switcher */}
            <ThemeSwitcher />

            {/* Language Switcher */}
            <LanguageSwitcher />

            {/* Platform Info */}
            <PlatformInfo />

            {/* Debug Toggle */}
            <button
              onClick={toggleDebugMode}
              className={`px-3 py-1 rounded text-sm ${
                config.development.debugMode
                  ? 'bg-red-500 text-white'
                  : 'bg-gray-200 dark:bg-gray-700'
              }`}
            >
              {t('common.debug')}
            </button>
          </div>
        </div>
      </header>

      <main className="max-w-7xl mx-auto p-6">
        {/* Welcome Section */}
        <section className={`mb-8 p-6 rounded-lg ${
          themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
        }`}>
          <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
            {t('messages.welcome')}
          </h2>
          <p className={`${fontSizeClasses[fontSize]} mb-4`}>
            {t('features.multi_platform')} - {t('features.responsive_design')} - {t('features.offline_support')}
          </p>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">{t('features.dark_mode')}</h3>
              <p className="text-sm opacity-75">{t('appearance.theme.dark')}</p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">{t('features.light_mode')}</h3>
              <p className="text-sm opacity-75">{t('appearance.theme.light')}</p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">{t('features.system_theme')}</h3>
              <p className="text-sm opacity-75">{t('appearance.theme.system')}</p>
            </div>
          </div>
        </section>

        {/* Platform Information */}
        <section className={`mb-8 p-6 rounded-lg ${
          themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
        }`}>
          <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
            {t('platform.' + platform.name + '.title')}
          </h2>

          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">{t('platform.' + platform.name + '.version')}</h3>
              <p className="text-sm opacity-75">{platform.version || 'Unknown'}</p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Architecture</h3>
              <p className="text-sm opacity-75">{process.arch}</p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Package Manager</h3>
              <p className="text-sm opacity-75">{platform.packageManager}</p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">{t('platform.' + platform.name + '.path')}</h3>
              <p className="text-sm opacity-75 truncate">{platform.features?.home || '/home'}</p>
            </div>
          </div>
        </section>

        {/* Internationalization Demo */}
        <section className={`mb-8 p-6 rounded-lg ${
          themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
        }`}>
          <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
            {t('appearance.title')}
          </h2>

          <div className="mb-4">
            <h3 className={`font-medium mb-2 ${fontSizeClasses[fontSize]}`}>
              {t('appearance.font.title')}
            </h3>
            <div className="flex gap-2">
              <button
                onClick={() => handleFontSizeChange('sm')}
                className={`px-3 py-1 rounded text-sm ${
                  fontSize === 'sm'
                    ? 'bg-blue-500 text-white'
                    : 'bg-gray-200 dark:bg-gray-700'
                }`}
              >
                A
              </button>
              <button
                onClick={() => handleFontSizeChange('md')}
                className={`px-3 py-1 rounded ${
                  fontSize === 'md'
                    ? 'bg-blue-500 text-white'
                    : 'bg-gray-200 dark:bg-gray-700'
                }`}
              >
                A
              </button>
              <button
                onClick={() => handleFontSizeChange('lg')}
                className={`px-3 py-1 rounded text-lg ${
                  fontSize === 'lg'
                    ? 'bg-blue-500 text-white'
                    : 'bg-gray-200 dark:bg-gray-700'
                }`}
              >
                A
              </button>
            </div>
          </div>

          <div className={`p-4 rounded ${
            themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
          }`}>
            <p className="mb-2">
              <strong>Current Locale:</strong> {localeInfo?.code || 'pt-BR'}
            </p>
            <p className="mb-2">
              <strong>Current Language:</strong> {localeInfo?.name || 'Português (Brasil)'}
            </p>
            <p className="mb-2">
              <strong>Currency:</strong> {localeInfo?.currency || 'BRL'}
            </p>
          </div>
        </section>

        {/* Financial Demo */}
        <section className={`mb-8 p-6 rounded-lg ${
          themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
        }`}>
          <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
            Financial Information
          </h2>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Revenue</h3>
              <p className="text-2xl font-bold text-green-500">
                {formatNumber(125000.99)}
              </p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Expenses</h3>
              <p className="text-2xl font-bold text-red-500">
                {formatNumber(45000.50)}
              </p>
            </div>
          </div>
        </section>

        {/* Date/Time Demo */}
        <section className={`mb-8 p-6 rounded-lg ${
          themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
        }`}>
          <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
            Date & Time
          </h2>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Current Date</h3>
              <p className="text-lg">
                {formatDate(new Date())}
              </p>
            </div>
            <div className={`p-4 rounded ${
              themeMode === 'dark' ? 'bg-gray-700' : 'bg-gray-100'
            }`}>
              <h3 className="font-medium mb-2">Project Deadline</h3>
              <p className="text-lg">
                {formatDate(new Date('2024-12-31T23:59:59'))}
              </p>
            </div>
          </div>
        </section>

        {/* Debug Information */}
        {showDebug && (
          <section className={`mb-8 p-6 rounded-lg ${
            themeMode === 'dark' ? 'bg-gray-800' : 'bg-white'
          }`}>
            <h2 className={`text-xl font-semibold mb-4 ${fontSizeClasses[fontSize]}`}>
              Debug Information
            </h2>

            <div className="text-sm font-mono space-y-2">
              <p><strong>Environment:</strong> {config.environment}</p>
              <p><strong>Theme Mode:</strong> {themeMode}</p>
              <p><strong>Current Locale:</strong> {currentLocale}</p>
              <p><strong>Platform:</strong> {platform.name}</p>
              <p><strong>Package Manager:</strong> {platform.packageManager}</p>
              <p><strong>Debug Mode:</strong> {config.development.debugMode}</p>
              <p><strong>Auto Theme:</strong> {config.theme.autoDetect}</p>
              <p><strong>Auto Locale:</strong> {config.i18n.autoDetect}</p>
              <p><strong>Font Size:</strong> {fontSize}</p>
            </div>
          </section>
        )}
      </main>

      <footer className={`p-4 border-t ${
        themeMode === 'dark' ? 'border-gray-700' : 'border-gray-200'
      }`}>
        <div className="max-w-7xl mx-auto text-center text-sm opacity-75">
          <p>{t('features.multi_platform')} - {t('features.responsive_design')} - {t('features.offline_support')}</p>
        </div>
      </footer>
    </div>
  );
};

// Wrapper component with theme provider
export const MultiplatformExampleWrapper: React.FC = () => {
  return (
    <ThemeProvider>
      <MultiplatformExample />
    </ThemeProvider>
  );
};

export default MultiplatformExampleWrapper;