/**
 * Configuração do Sistema de Internacionalização
 * Suporte a Português (Brasil), Inglês (EUA) e Espanhol (Espanha)
 */

export const SUPPORTED_LOCALES = {
  ptBR: {
    code: 'pt-BR',
    name: 'Português (Brasil)',
    flag: '🇧🇷',
    currency: 'BRL',
    dateFormat: 'DD/MM/YYYY',
    timeFormat: 'HH:mm',
    numberFormat: {
      decimal: ',',
      thousands: '.'
    }
  },
  enUS: {
    code: 'en-US',
    name: 'English (US)',
    flag: '🇺🇸',
    currency: 'USD',
    dateFormat: 'MM/DD/YYYY',
    timeFormat: 'hh:mm A',
    numberFormat: {
      decimal: '.',
      thousands: ','
    }
  },
  esES: {
    code: 'es-ES',
    name: 'Español (España)',
    flag: '🇪🇸',
    currency: 'EUR',
    dateFormat: 'DD/MM/YYYY',
    timeFormat: 'HH:mm',
    numberFormat: {
      decimal: ',',
      thousands: '.'
    }
  }
} as const;

export type Locale = keyof typeof SUPPORTED_LOCALES;
export type LocaleCode = string;

export const DEFAULT_LOCALE: Locale = 'ptBR';

// Função para detectar locale do sistema
export function detectSystemLocale(): Locale {
  if (typeof window !== 'undefined') {
    // Browser
    const browserLang = navigator.language;
    return mapBrowserLocale(browserLang);
  } else {
    // Node.js/Server
    const envLang = process.env.LANG || process.env.LANGUAGE;
    return mapSystemLocale(envLang || 'pt-BR');
  }
}

// Mapeia locale do browser para nossos códigos
function mapBrowserLocale(browserLang: string): Locale {
  const lang = browserLang.toLowerCase();

  if (lang.startsWith('pt')) return 'ptBR';
  if (lang.startsWith('en')) return 'enUS';
  if (lang.startsWith('es')) return 'esES';

  return DEFAULT_LOCALE;
}

// Mapeia locale do sistema para nossos códigos
function mapSystemLocale(systemLang: string): Locale {
  const lang = systemLang.toLowerCase().split('_')[0];

  if (lang === 'pt') return 'ptBR';
  if (lang === 'en') return 'enUS';
  if (lang === 'es') return 'esES';

  return DEFAULT_LOCALE;
}

// Função para salvar locale preferido
export function saveUserLocale(locale: Locale): void {
  if (typeof window !== 'undefined') {
    localStorage.setItem('preferred-locale', locale);
  }
  // Em server-side, salvar em cookie ou session
}

// Função para obter locale preferido do usuário
export function getUserLocale(): Locale {
  if (typeof window !== 'undefined') {
    const saved = localStorage.getItem('preferred-locale');
    if (saved && saved in SUPPORTED_LOCALES) {
      return saved as Locale;
    }
  }
  return detectSystemLocale();
}

// Função para formatar números conforme locale
export function formatNumber(
  number: number,
  locale: Locale,
  options?: Intl.NumberFormatOptions
): string {
  return new Intl.NumberFormat(
    SUPPORTED_LOCALES[locale].code,
    {
      ...SUPPORTED_LOCALES[locale].numberFormat,
      ...options
    }
  ).format(number);
}

// Função para formatar moedas
export function formatCurrency(
  amount: number,
  locale: Locale,
  currency?: string
): string {
  const currencyCode = currency || SUPPORTED_LOCALES[locale].currency;

  return new Intl.NumberFormat(
    SUPPORTED_LOCALES[locale].code,
    {
      style: 'currency',
      currency: currencyCode,
      ...SUPPORTED_LOCALES[locale].numberFormat
    }
  ).format(amount);
}

// Função para formatar datas
export function formatDate(
  date: Date | string,
  locale: Locale,
  format: 'short' | 'medium' | 'long' = 'short'
): string {
  const dateObj = typeof date === 'string' ? new Date(date) : date;

  return new Intl.DateTimeFormat(
    SUPPORTED_LOCALES[locale].code,
    {
      dateStyle: format,
      timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone
    }
  ).format(dateObj);
}

// Função para formatar horas
export function formatTime(
  date: Date | string,
  locale: Locale,
  format: 'short' | 'medium' | 'long' = 'short'
): string {
  const dateObj = typeof date === 'string' ? new Date(date) : date;

  return new Intl.DateTimeFormat(
    SUPPORTED_LOCALES[locale].code,
    {
      timeStyle: format,
      timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone
    }
  ).format(dateObj);
}

// Função para obter mensagens de tradução
export function getTranslation(
  key: string,
  locale: Locale = getUserLocale(),
  params?: Record<string, string | number>
): string {
  const translations = getTranslationsForLocale(locale);
  let message = translations[key] || key;

  // Substituir parâmetros
  if (params) {
    Object.entries(params).forEach(([key, value]) => {
      message = message.replace(new RegExp(`{{${key}}}`, 'g'), String(value));
    });
  }

  return message;
}

// Função para obter traduções específicas do locale
export function getTranslationsForLocale(locale: Locale): Record<string, string> {
  try {
    // Importar dinamicamente as traduções do locale
    const translations = require(`./locales/${locale}.json`);
    return translations;
  } catch (error) {
    console.warn(`Traduções para ${locale} não encontradas, usando padrão`);
    return getDefaultTranslations();
  }
}

// Traduções padrão (inglês como fallback)
function getDefaultTranslations(): Record<string, string> {
  return require('./locales/enUS.json');
}

// Hook React para usar internacionalização
export function useTranslation() {
  const [locale, setLocale] = useState<Locale>(getUserLocale());

  const t = useCallback((key: string, params?: Record<string, string | number>) => {
    return getTranslation(key, locale, params);
  }, [locale]);

  const setLanguage = useCallback((newLocale: Locale) => {
    setLocale(newLocale);
    saveUserLocale(newLocale);
  }, []);

  return {
    t,
    locale,
    setLanguage,
    availableLocales: Object.keys(SUPPORTED_LOCALES) as Locale[],
    localeInfo: SUPPORTED_LOCALES[locale]
  };
}