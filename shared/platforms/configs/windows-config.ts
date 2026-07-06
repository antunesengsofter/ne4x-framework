/**
 * Configuração Específica para Windows 10/11
 * Configurações, paths e comandos específicos do Windows
 */

import { PlatformConfig } from './platform-manager';

// Configuração completa para Windows
export const windowsConfig: PlatformConfig = {
  name: 'Windows',
  version: '10/11',
  arch: 'x64',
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
};

// Caminhos específicos do Windows
export const windowsPaths = {
  system: {
    programFiles: 'C:\\Program Files',
    programFilesX86: 'C:\\Program Files (x86)',
    windows: 'C:\\Windows',
    system32: 'C:\\Windows\\System32',
    programData: 'C:\\ProgramData',
    public: 'C:\\Users\\Public'
  },
  user: {
    home: (username: string) => `C:\\Users\\${username}`,
    desktop: (username: string) => `C:\\Users\\${username}\\Desktop`,
    documents: (username: string) => `C:\\Users\\${username}\\Documents`,
    downloads: (username: string) => `C:\\Users\\${username}\\Downloads`,
    pictures: (username: string) => `C:\\Users\\${username}\\Pictures`,
    music: (username: string) => `C:\\Users\\${username}\\Music`,
    videos: (username: string) => `C:\\Users\\${username}\\Videos`,
    appData: (username: string) => `C:\\Users\\${username}\\AppData\\Roaming`,
    localAppData: (username: string) => `C:\\Users\\${username}\\AppData\\Local`,
    temp: (username: string) => `C:\\Users\\${username}\\AppData\\Local\\Temp`
  },
  development: {
    programFiles: 'C:\\Program Files',
    programFilesX86: 'C:\\Program Files (x86)',
    localAppData: 'C:\\Users\\%USERNAME%\\AppData\\Local',
    documents: 'C:\\Users\\%USERNAME%\\Documents'
  }
};

// Comandos PowerShell específicos
export const windowsCommands = {
  // Sistema
  systemInfo: 'systeminfo',
  diskInfo: 'Get-Volume',
  networkInfo: 'Get-NetAdapter',
  processList: 'Get-Process',
  serviceList: 'Get-Service',

  // Arquivos e diretórios
  listFiles: 'Get-ChildItem',
  createDirectory: 'New-Item -ItemType Directory',
  copyFile: 'Copy-Item',
  moveFile: 'Move-Item',
  deleteFile: 'Remove-Item',
  searchFile: 'Get-ChildItem -Recurse',

  // Redes
  ipConfig: 'ipconfig /all',
  ping: 'ping',
  traceRoute: 'tracert',
  netStat: 'netstat -an',

  // Processos
  taskList: 'tasklist',
  taskKill: 'taskkill /F /IM',

  // Instalação de software
  wingetInstall: 'winget install --id',
  wingetSearch: 'winget search',
  wingetList: 'winget list',

  // Registro do Windows
  registryQuery: 'reg query',
  registryAdd: 'reg add',
  registryDelete: 'reg delete',

  // Variáveis de ambiente
  getEnv: 'Get-ChildItem Env:',
  setEnv: '[Environment]::SetEnvironmentVariable',

  // Serviços do Windows
  startService: 'Start-Service',
  stopService: 'Stop-Service',
  restartService: 'Restart-Service',

  // Logs do Windows
  eventViewer: 'Get-WinEvent',
  eventLog: 'Get-EventLog'
};

// Variáveis de ambiente do Windows
export const windowsEnvironment = {
  PATH: 'PATH',
  USERPROFILE: 'USERPROFILE',
  APPDATA: 'APPDATA',
  LOCALAPPDATA: 'LOCALAPPDATA',
  PROGRAMFILES: 'PROGRAMFILES',
  PROGRAMFILESX86: 'PROGRAMFILES(X86)',
  WINDIR: 'WINDIR',
  SYSTEMROOT: 'SYSTEMROOT',
  COMPUTERNAME: 'COMPUTERNAME',
  USERNAME: 'USERNAME',
  HOMEPATH: 'HOMEPATH',
  HOMEDRIVE: 'HOMEDRIVE',
  TEMP: 'TEMP',
  TMP: 'TMP'
};

// Extensões de arquivo do Windows
export const windowsExtensions = {
  executables: ['.exe', '.msi', '.bat', '.cmd', '.ps1'],
  libraries: ['.dll', '.so', '.dylib'],
  documents: ['.doc', '.docx', '.pdf', '.txt', '.rtf'],
  images: ['.jpg', '.jpeg', '.png', '.gif', '.bmp', '.svg'],
  videos: ['.mp4', '.avi', '.mkv', '.mov', '.wmv'],
  audio: ['.mp3', '.wav', '.flac', '.aac', '.ogg'],
  archives: ['.zip', '.rar', '.7z', '.tar', '.gz'],
  code: ['.js', '.ts', '.py', '.java', '.cpp', '.c', '.cs', '.php'],
  config: ['.json', '.xml', '.yaml', '.yml', '.ini', '.conf']
};

// Software comuns no Windows
export const windowsSoftware = {
  development: {
    visualStudio: 'Microsoft.VisualStudio.2022.Community',
    visualCode: 'Microsoft.VisualStudioCode',
    nodeJs: 'OpenJS.NodeJS.LTS',
    python: 'Python.Python.3.10',
    git: 'Git.Git',
    docker: 'Docker.DockerDesktop',
    vscode: 'Microsoft.VisualStudioCode',
    intellij: 'JetBrains.IntelliJIDEA.Community',
    eclipse: 'EclipseFoundation.Eclipse',
    mysql: 'Oracle.MySQLConnectorPython',
    postgresql: 'PostgreSQL.PostgreSQL',
    redis: 'Redis.Redis',
    mongodb: 'MongoDB.MongoDB Compass'
  },
  utilities: {
    chrome: 'Google.Chrome',
    firefox: 'Mozilla.Firefox',
    edge: 'Microsoft.Edge',
    office: 'Microsoft.Office',
    vlc: 'VideoLAN.VLC',
    7zip: '7zip.7zip',
    notepadPlus: 'Notepad++.NotepadPlusPlus'
  },
  design: {
    photoshop: 'Adobe.Photoshop',
    illustrator: 'Adobe.Illustrator',
    figma: 'Figma.Figma',
    sketch: 'Sketch.Sketch'
  }
};

// Funções utilitárias específicas do Windows
export const windowsUtils = {
  // Abrir arquivo/explorador
  openFile: (path: string) => {
    const { exec } = require('child_process');
    exec(`start "" "${path}"`);
  },

  // Abrir pasta no Explorer
  openFolder: (path: string) => {
    const { exec } = require('child_process');
    exec(`explorer "${path}"`);
  },

  // Abrir terminal no caminho
  openTerminal: (path: string) => {
    const { exec } = require('child_process');
    exec(`start cmd /k "cd /d ${path}"`);
  },

  // Abrir PowerShell no caminho
  openPowerShell: (path: string) => {
    const { exec } = require('child_process');
    exec(`start powershell -NoExit -Command "cd ${path}"`);
  },

  // Buscar arquivo no Explorer
  searchFile: (pattern: string) => {
    const { exec } = require('child_process');
    exec(`start explorer.exe "search-ms:query=${pattern}"`);
  },

  // Verificar se um software está instalado
  isSoftwareInstalled: (softwareId: string): boolean => {
    try {
      const { execSync } = require('child_process');
      const result = execSync(`winget list --id ${softwareId}`, { encoding: 'utf8' });
      return result.includes(softwareId);
    } catch {
      return false;
    }
  },

  // Instalar software via winget
  installSoftware: async (softwareId: string): Promise<boolean> => {
    try {
      const { exec } = require('child_process');
      return new Promise((resolve) => {
        exec(`winget install --id ${softwareId} --silent`, (error: any) => {
          resolve(!error);
        });
      });
    } catch {
      return false;
    }
  },

  // Obter informações do sistema
  getSystemInfo: () => {
    const { execSync } = require('child_process');
    const os = require('os');

    return {
      platform: 'windows',
      arch: process.arch,
      release: os.release(),
      hostname: os.hostname(),
      uptime: os.uptime(),
      totalMemory: os.totalmem(),
      freeMemory: os.freemem(),
      cpus: os.cpus().length,
      networkInterfaces: os.networkInterfaces()
    };
  },

  // Copiar para clipboard do Windows
  copyToClipboard: (text: string): Promise<void> => {
    return new Promise((resolve, reject) => {
      const { exec } = require('child_process');
      exec(`echo ${text} | clip`, (error: any) => {
        if (error) reject(error);
        else resolve();
      });
    });
  },

  // Obter informações do Windows
  getWindowsInfo: () => {
    const { execSync } = require('child_process');

    try {
      const systemInfo = execSync('systeminfo /fo csv').toString();
      const osInfo = execSync('ver').toString();

      return {
        systemInfo,
        osInfo,
        windowsVersion: osInfo.trim()
      };
    } catch (error) {
      return {
        error: error.message,
        systemInfo: 'Could not retrieve system info'
      };
    }
  },

  // Checkar permissões de administrador
  isAdmin: (): boolean => {
    const os = require('os');
    return os.userInfo().uid === 0;
  },

  // Executar como administrador
  runAsAdmin: (command: string): Promise<boolean> => {
    return new Promise((resolve) => {
      const { exec } = require('child_process');
      exec(`powershell -Command "Start-Process powershell -ArgumentList '-Command \"${command}\"' -Verb RunAs"`,
        (error: any) => {
          resolve(!error);
        });
    });
  }
};

// Configuração de registro (Windows Registry)
export const windowsRegistry = {
  // Caminhos do registro
  paths: {
    currentVersion: 'HKEY_LOCAL_MACHINE\\SOFTWARE\\Microsoft\\Windows\\CurrentVersion',
    currentUser: 'HKEY_CURRENT_USER\\SOFTWARE',
    localMachine: 'HKEY_LOCAL_MACHINE\\SOFTWARE',
    system: 'HKEY_LOCAL_MACHINE\\SYSTEM',
    software: 'HKEY_LOCAL_MACHINE\\SOFTWARE'
  },

  // Funções de registro
  get: (key: string): string => {
    try {
      const { execSync } = require('child_process');
      return execSync(`reg query "${key}" /s`).toString();
    } catch {
      return '';
    }
  },

  set: (key: string, value: string, type: string = 'REG_SZ'): boolean => {
    try {
      const { execSync } = require('child_process');
      execSync(`reg add "${key}" /v Value /t ${type} /d "${value}" /f`);
      return true;
    } catch {
      return false;
    }
  },

  delete: (key: string): boolean => {
    try {
      const { execSync } = require('child_process');
      execSync(`reg delete "${key}" /f`);
      return true;
    } catch {
      return false;
    }
  }
};

export default windowsConfig;