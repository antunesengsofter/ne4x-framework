/**
 * Sistema Multiplataforma - Windows 10/11 e Debian 12/13 / Ubuntu 20+
 * Detecção automática e configurações específicas por plataforma
 */

import { Platform } from '../themes/theme-manager';

// Interface para configuração de plataforma
export interface PlatformConfig {
  name: string;
  version?: string;
  arch: 'x64' | 'arm64' | 'x86';
  desktop?: 'gnome' | 'kde' | 'xfce' | 'windows';
  packageManager: 'apt' | 'yum' | 'dnf' | 'winget' | 'choco';
  shell: 'powershell' | 'bash' | 'zsh';
  features: {
    darkMode: boolean;
    notifications: boolean;
    clipboard: boolean;
    fileManager: boolean;
    terminal: boolean;
    windows?: boolean;
    linux?: boolean;
    mac?: boolean;
  };
}

// Configurações específicas por plataforma
export const platformConfigs: Record<Platform, PlatformConfig> = {
  windows: {
    name: 'Windows',
    version: detectWindowsVersion(),
    arch: process.arch === 'x64' ? 'x64' : process.arch === 'arm64' ? 'arm64' : 'x86',
    desktop: 'windows',
    packageManager: 'winget',
    shell: 'powershell',
    features: {
      darkMode: true,
      notifications: true,
      clipboard: true,
      fileManager: true,
      terminal: true,
      windows: true
    }
  },
  debian: {
    name: 'Debian',
    version: detectLinuxVersion(),
    arch: process.arch === 'x64' ? 'x64' : process.arch === 'arm64' ? 'arm64' : 'x86',
    desktop: detectDesktopEnvironment(),
    packageManager: 'apt',
    shell: 'bash',
    features: {
      darkMode: true,
      notifications: true,
      clipboard: true,
      fileManager: true,
      terminal: true,
      linux: true
    }
  },
  ubuntu: {
    name: 'Ubuntu',
    version: detectLinuxVersion(),
    arch: process.arch === 'x64' ? 'x64' : process.arch === 'arm64' ? 'arm64' : 'x86',
    desktop: detectDesktopEnvironment(),
    packageManager: 'apt',
    shell: 'bash',
    features: {
      darkMode: true,
      notifications: true,
      clipboard: true,
      fileManager: true,
      terminal: true,
      linux: true
    }
  }
};

// Sistema de Detecção
export class PlatformManager {
  private currentPlatform: Platform;
  private currentConfig: PlatformConfig;
  private listeners: Set<() => void> = new Set();

  constructor() {
    this.currentPlatform = this.detectPlatform();
    this.currentConfig = platformConfigs[this.currentPlatform];
  }

  // Detecção de plataforma
  private detectPlatform(): Platform {
    // Node.js environment
    if (typeof process !== 'undefined') {
      const platform = process.platform;
      const arch = process.arch;

      if (platform === 'win32') {
        // Windows 10/11 detection
        if (process.env.OS?.includes('Windows 10') || process.env.OS?.includes('Windows 11')) {
          return 'windows';
        }
        return 'windows';
      }

      if (platform === 'linux') {
        // Linux distribution detection
        const distro = this.detectLinuxDistribution();

        if (distro === 'ubuntu') return 'ubuntu';
        if (distro === 'debian') return 'debian';

        // Fallback para Debian
        return 'debian';
      }
    }

    // Browser environment
    if (typeof navigator !== 'undefined') {
      const userAgent = navigator.userAgent.toLowerCase();

      if (userAgent.indexOf('win') !== -1) {
        return 'windows';
      }

      if (userAgent.indexOf('ubuntu') !== -1) {
        return 'ubuntu';
      }

      if (userAgent.indexOf('debian') !== -1 || userAgent.indexOf('linux') !== -1) {
        return 'debian';
      }
    }

    return 'windows'; // Default fallback
  }

  // Detecção de versão do Windows
  private detectWindowsVersion(): string {
    if (typeof process !== 'undefined' && process.platform === 'win32') {
      const version = process.env.OS;

      if (version?.includes('Windows 11')) return '11';
      if (version?.includes('Windows 10')) return '10';
      if (version?.includes('Windows 8.1')) return '8.1';
      if (version?.includes('Windows 8')) return '8';
      if (version?.includes('Windows 7')) return '7';

      return 'unknown';
    }

    // Browser detection
    if (typeof navigator !== 'undefined') {
      const userAgent = navigator.userAgent;
      if (userAgent.includes('Windows NT 10.0')) return '10';
      if (userAgent.includes('Windows NT 11.0')) return '11';
    }

    return 'unknown';
  }

  // Detecção de distribuição Linux
  private detectLinuxDistribution(): string {
    if (typeof process !== 'undefined' && process.platform === 'linux') {
      // Check environment variables
      if (process.env.DISTRO_ID) {
        const distro = process.env.DISTRO_ID.toLowerCase();
        if (distro === 'ubuntu') return 'ubuntu';
        if (distro === 'debian') return 'debian';
      }

      // Check file system markers
      const fs = require('fs');
      const os = require('os');

      try {
        // Ubuntu release file
        if (fs.existsSync('/etc/os-release')) {
          const content = fs.readFileSync('/etc/os-release', 'utf8');

          if (content.includes('ID=ubuntu')) return 'ubuntu';
          if (content.includes('ID=debian')) return 'debian';
        }

        // Debian specific files
        if (fs.existsSync('/etc/debian_version')) {
          return 'debian';
        }

        // Ubuntu specific files
        if (fs.existsSync('/etc/ubuntu-release')) {
          return 'ubuntu';
        }

        // Check hostname
        const hostname = os.hostname();
        if (hostname.toLowerCase().includes('ubuntu')) return 'ubuntu';
        if (hostname.toLowerCase().includes('debian')) return 'debian';
      } catch (error) {
        console.warn('Could not detect Linux distribution:', error);
      }
    }

    return 'debian'; // Default fallback
  }

  // Detecção de ambiente desktop
  private detectDesktopEnvironment(): 'gnome' | 'kde' | 'xfce' | 'windows' {
    if (typeof process !== 'undefined' && process.platform === 'linux') {
      const desktop = process.env.DESKTOP_SESSION || process.env.XDG_CURRENT_DESKTOP;

      if (desktop?.toLowerCase().includes('gnome')) return 'gnome';
      if (desktop?.toLowerCase().includes('kde')) return 'kde';
      if (desktop?.toLowerCase().includes('xfce')) return 'xfce';

      // Additional detection
      if (process.env.GDMSESSION?.toLowerCase().includes('gnome')) return 'gnome';
      if (process.env.GDMSESSION?.toLowerCase().includes('kde')) return 'kde';
    }

    if (typeof navigator !== 'undefined') {
      const userAgent = navigator.userAgent.toLowerCase();
      if (userAgent.includes('windows')) return 'windows';
    }

    return 'gnome'; // Default for Linux
  }

  // Obter configuração atual
  getCurrentConfig(): PlatformConfig {
    return this.currentConfig;
  }

  // Obter plataforma atual
  getCurrentPlatform(): Platform {
    return this.currentPlatform;
  }

  // Verificar se é Windows
  isWindows(): boolean {
    return this.currentPlatform === 'windows';
  }

  // Verificar se é Linux
  isLinux(): boolean {
    return this.currentPlatform === 'debian' || this.currentPlatform === 'ubuntu';
  }

  // Verificar se é Ubuntu
  isUbuntu(): boolean {
    return this.currentPlatform === 'ubuntu';
  }

  // Verificar se é Debian
  isDebian(): boolean {
    return this.currentPlatform === 'debian';
  }

  // Verificar se tem suporte a dark mode
  hasDarkMode(): boolean {
    return this.currentConfig.features.darkMode;
  }

  // Verificar se tem suporte a notificações
  hasNotifications(): boolean {
    return this.currentConfig.features.notifications;
  }

  // Verificar se tem suporte a clipboard
  hasClipboard(): boolean {
    return this.currentConfig.features.clipboard;
  }

  // Verificar se tem suporte a file manager
  hasFileManager(): boolean {
    return this.currentConfig.features.fileManager;
  }

  // Verificar se tem suporte a terminal
  hasTerminal(): boolean {
    return this.currentConfig.features.terminal;
  }

  // Obter caminhos específicos da plataforma
  getPaths(): Record<string, string> {
    const basePaths: Record<string, string> = {
      home: '',
      temp: '',
      downloads: '',
      documents: '',
      pictures: '',
      music: '',
      videos: '',
      apps: ''
    };

    if (this.isWindows()) {
      const userProfile = process.env.USERPROFILE || 'C:\\Users\\Default';
      const appData = process.env.APPDATA || `${userProfile}\\AppData\\Roaming`;

      return {
        ...basePaths,
        home: userProfile,
        temp: process.env.TEMP || `${userProfile}\\AppData\\Local\\Temp`,
        downloads: `${userProfile}\\Downloads`,
        documents: `${userProfile}\\Documents`,
        pictures: `${userProfile}\\Pictures`,
        music: `${userProfile}\\Music`,
        videos: `${userProfile}\\Videos`,
        apps: process.env.PROGRAMFILES || 'C:\\Program Files',
        appData: appData,
        localAppData: process.env.LOCALAPPDATA || `${userProfile}\\AppData\\Local`
      };
    }

    // Linux paths
    const homeDir = process.env.HOME || '/home/user';

    return {
      ...basePaths,
      home: homeDir,
      temp: '/tmp',
      downloads: `${homeDir}/Downloads`,
      documents: `${homeDir}/Documents`,
      pictures: `${homeDir}/Pictures`,
      music: `${homeDir}/Music`,
      videos: `${homeDir}/Videos`,
      apps: '/usr/local/bin',
      localShare: `${homeDir}/.local/share`,
      config: `${homeDir}/.config`,
      cache: `${homeDir}/.cache`,
      tmp: '/tmp'
    };
  }

  // Obter comandos específicos da plataforma
  getCommands(): Record<string, string> {
    if (this.isWindows()) {
      return {
        copy: 'copy',
        move: 'move',
        delete: 'del',
        mkdir: 'mkdir',
        rmdir: 'rmdir',
        list: 'dir',
        clear: 'cls',
        echo: 'echo',
        ping: 'ping',
        ipconfig: 'ipconfig',
        tasklist: 'tasklist',
        taskkill: 'taskkill'
      };
    }

    // Linux commands
    return {
      copy: 'cp',
      move: 'mv',
      delete: 'rm',
      mkdir: 'mkdir',
      rmdir: 'rmdir',
      list: 'ls',
      clear: 'clear',
      echo: 'echo',
      ping: 'ping',
      ipconfig: 'ip a',
      tasklist: 'ps aux',
      taskkill: 'kill',
      apt: 'apt',
      dpkg: 'dpkg',
      service: 'systemctl',
      journalctl: 'journalctl'
    };
  }

  // Obter extensões de arquivo específicas
  getFileExtensions(): Record<string, string> {
    if (this.isWindows()) {
      return {
        executable: '.exe',
        script: '.bat',
        scriptPS: '.ps1',
        dll: '.dll',
        sys: '.sys',
        zip: '.zip',
        rar: '.rar',
        msi: '.msi',
        reg: '.reg',
        cmd: '.cmd'
      };
    }

    // Linux extensions
    return {
      executable: '',
      script: '.sh',
      scriptPS: '',
      library: '.so',
      zip: '.zip',
      tar: '.tar.gz',
      deb: '.deb',
      rpm: '.rpm',
      AppImage: '.AppImage'
    };
  }

  // Obter variáveis de ambiente específicas
  getEnvironmentVariables(): Record<string, string> {
    const baseVars: Record<string, string> = {};

    if (this.isWindows()) {
      return {
        ...baseVars,
        PATH: process.env.PATH || '',
        USERPROFILE: process.env.USERPROFILE || '',
        APPDATA: process.env.APPDATA || '',
        LOCALAPPDATA: process.env.LOCALAPPDATA || '',
        PROGRAMFILES: process.env.PROGRAMFILES || '',
        PROGRAMFILESX86: process.env.PROGRAMFILES(X86) || '',
        WINDIR: process.env.WINDIR || '',
        SYSTEMROOT: process.env.SYSTEMROOT || '',
        COMPUTERNAME: process.env.COMPUTERNAME || '',
        USERNAME: process.env.USERNAME || ''
      };
    }

    // Linux environment variables
    return {
      ...baseVars,
      PATH: process.env.PATH || '',
      HOME: process.env.HOME || '',
      USER: process.env.USER || '',
      LOGNAME: process.env.LOGNAME || '',
      DISPLAY: process.env.DISPLAY || '',
      XDG_SESSION_TYPE: process.env.XDG_SESSION_TYPE || '',
      XDG_CURRENT_DESKTOP: process.env.XDG_CURRENT_DESKTOP || '',
      DESKTOP_SESSION: process.env.DESKTOP_SESSION || '',
      SHELL: process.env.SHELL || '',
      EDITOR: process.env.EDITOR || 'nano',
      PAGER: process.env.PAGER || 'less',
      LANG: process.env.LANG || 'en_US.UTF-8',
            LANGUAGE: process.env.LANGUAGE || 'en_US:en'
      };
  }

  // Obter informações do sistema
  getSystemInfo(): Record<string, any> {
    const uptime = process.uptime ? process.uptime() : 0;
    const memInfo = process.memoryUsage ? process.memoryUsage() : {};

    return {
      platform: this.currentPlatform,
      platformName: this.currentConfig.name,
      arch: this.currentConfig.arch,
      version: this.currentConfig.version,
      desktop: this.currentConfig.desktop,
      packageManager: this.currentConfig.packageManager,
      shell: this.currentConfig.shell,
      uptime: uptime,
      memory: memInfo,
      features: this.currentConfig.features,
      paths: this.getPaths(),
      commands: this.getCommands(),
      extensions: this.getFileExtensions(),
      environment: this.getEnvironmentVariables()
    };
  }

  // Subscribe to platform changes
  subscribe(listener: () => void): () => void {
    this.listeners.add(listener);
    return () => this.listeners.delete(listener);
  }

  // Notify listeners
  private notifyListeners(): void {
    this.listeners.forEach(listener => listener());
  }
}

// Global instance
export const platformManager = new PlatformManager();

// Hook React para usar plataforma
export function usePlatform() {
  const [platform, setPlatform] = useState(platformManager.getCurrentPlatform());
  const [config, setConfig] = useState(platformManager.getCurrentConfig());

  useEffect(() => {
    const updatePlatform = () => {
      setPlatform(platformManager.getCurrentPlatform());
      setConfig(platformManager.getCurrentConfig());
    };

    const unsubscribe = platformManager.subscribe(updatePlatform);

    return unsubscribe;
  }, []);

  return {
    platform,
    config,
    isWindows: platformManager.isWindows(),
    isLinux: platformManager.isLinux(),
    isUbuntu: platformManager.isUbuntu(),
    isDebian: platformManager.isDebian(),
    hasDarkMode: platformManager.hasDarkMode(),
    hasNotifications: platformManager.hasNotifications(),
    hasClipboard: platformManager.hasClipboard(),
    hasFileManager: platformManager.hasFileManager(),
    hasTerminal: platformManager.hasTerminal(),
    getPaths: platformManager.getPaths,
    getCommands: platformManager.getCommands,
    getFileExtensions: platformManager.getFileExtensions,
    getEnvironmentVariables: platformManager.getEnvironmentVariables,
    getSystemInfo: platformManager.getSystemInfo
  };
}

// Platform-specific utilities
export const platformUtils = {
  // Open file manager in specific path
  openFileManager: (path: string): void => {
    if (platformManager.isWindows()) {
      require('child_process').exec(`start explorer "${path}"`);
    } else {
      require('child_process').exec(`xdg-open "${path}"`);
    }
  },

  // Open terminal in specific path
  openTerminal: (path: string): void => {
    if (platformManager.isWindows()) {
      require('child_process').exec(`start cmd /k "cd /d ${path}"`);
    } else {
      require('child_process').exec(`gnome-terminal --working-directory="${path}"`);
    }
  },

  // Copy text to clipboard
  copyToClipboard: (text: string): Promise<void> => {
    return new Promise((resolve, reject) => {
      if (platformManager.hasClipboard()) {
        if (platformManager.isWindows()) {
          require('child_process').exec(`echo ${text} | clip`, (error: any) => {
            if (error) reject(error);
            else resolve();
          });
        } else {
          require('child_process').exec(`echo "${text}" | xclip -selection clipboard`, (error: any) => {
            if (error) reject(error);
            else resolve();
          });
        }
      } else {
        reject(new Error('Clipboard not supported'));
      }
    });
  },

  // Show notification
  showNotification: (title: string, message: string): void => {
    if (!platformManager.hasNotifications()) return;

    if (platformManager.isWindows()) {
      // Windows notifications
      const options = {
        title: title,
        body: message,
        silent: false,
        soundName: 'Default'
      };
      require('node-notifier').notify(options);
    } else {
      // Linux notifications
      require('child_process').exec(`notify-send "${title}" "${message}"`);
    }
  },

  // Check if app is installed
  isAppInstalled: (appName: string): boolean => {
    if (platformManager.isWindows()) {
      try {
        require('child_process').execSync(`where ${appName}`);
        return true;
      } catch {
        return false;
      }
    } else {
      try {
        require('child_process').execSync(`which ${appName}`);
        return true;
      } catch {
        return false;
      }
    }
  },

  // Get system logs
  getSystemLogs: (): string => {
    if (platformManager.isWindows()) {
      try {
        return require('child_process').execSync('eventvw System -fo csv').toString();
      } catch {
        return 'Could not retrieve Windows logs';
      }
    } else {
      try {
        return require('child_process').execSync('journalctl -n 100').toString();
      } catch {
        return 'Could not retrieve Linux logs';
      }
    }
  }
};

// Export types and constants
export type { Platform } from './theme-manager';
export { platformConfigs, platformManager };