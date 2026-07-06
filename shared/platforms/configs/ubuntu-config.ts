/**
 * Configuração Específica para Ubuntu 20+
 * Configurações, paths e comandos específicos do Ubuntu
 */

import { PlatformConfig } from '../platform-manager';

// Configuração completa para Ubuntu
export const ubuntuConfig: PlatformConfig = {
  name: 'Ubuntu',
  version: '20.04+',
  arch: 'x64',
  desktop: 'gnome',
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
};

// Caminhos específicos do Ubuntu
export const ubuntuPaths = {
  system: {
    bin: '/usr/bin',
    sbin: '/usr/sbin',
    lib: '/usr/lib',
    etc: '/etc',
    var: '/var',
    tmp: '/tmp',
    opt: '/opt',
    usr: '/usr'
  },
  user: {
    home: (username: string) => `/home/${username}`,
    desktop: (username: string) => `/home/${username}/Desktop`,
    documents: (username: string) => `/home/${username}/Documents`,
    downloads: (username: string) => `/home/${username}/Downloads`,
    pictures: (username: string) => `/home/${username}/Pictures`,
    music: (username: string) => `/home/${username}/Music`,
    videos: (username: string) => `/home/${username}/Videos`,
    config: (username: string) => `/home/${username}/.config`,
    local: (username: string) => `/home/${username}/.local`,
    cache: (username: string) => `/home/${username}/.cache`,
    share: (username: string) => `/home/${username}/.local/share`
  },
  development: {
    node: '/usr/bin/node',
    npm: '/usr/bin/npm',
    python: '/usr/bin/python3',
    pip: '/usr/bin/pip3',
    java: '/usr/bin/java',
    maven: '/usr/bin/mvn',
    gradle: '/usr/bin/gradle',
    docker: '/usr/bin/docker',
    kubectl: '/usr/bin/kubectl',
    helm: '/usr/local/bin/helm',
    git: '/usr/bin/git',
    vscode: '/usr/bin/code',
    intellij: '/usr/bin/intellij-idea-ce',
    eclipse: '/usr/bin/eclipse',
    mysql: '/usr/bin/mysql',
    postgresql: '/usr/bin/psql',
    redis: '/usr/bin/redis-cli',
    mongodb: '/usr/bin/mongo'
  },
  application: {
    firefox: '/usr/bin/firefox',
    chrome: '/opt/google/chrome/google-chrome',
    vsCode: '/usr/bin/code',
    docker: '/usr/bin/docker',
    gnome: '/usr/bin/gnome-terminal',
    nautilus: '/usr/bin/nautilus'
  }
};

// Comandos Bash específicos
export const ubuntuCommands = {
  // Sistema
  systemInfo: 'uname -a',
  diskInfo: 'df -h',
  memoryInfo: 'free -h',
  cpuInfo: 'lscpu',
  processList: 'ps aux',
  serviceList: 'systemctl list-units --type=service',
  kernelInfo: 'uname -r',

  // Arquivos e diretórios
  listFiles: 'ls -la',
  createDirectory: 'mkdir',
  copyFile: 'cp',
  moveFile: 'mv',
  deleteFile: 'rm',
  searchFile: 'find',
  listContent: 'ls',
  changeDirectory: 'cd',
  printWorkingDirectory: 'pwd',

  // Redes
  ipConfig: 'ip addr show',
  networkInterfaces: 'ip link show',
  routeInfo: 'ip route',
  dnsInfo: 'cat /etc/resolv.conf',
  portScan: 'netstat -tlnp',
  ping: 'ping',
  traceroute: 'traceroute',
  whois: 'whois',

  // Pacotes
  updatePackages: 'sudo apt update',
  upgradePackages: 'sudo apt upgrade',
  installPackage: 'sudo apt install',
  removePackage: 'sudo apt remove',
  searchPackage: 'apt search',
  listInstalled: 'apt list --installed',
  cleanCache: 'sudo apt clean',

  // Processos
  killProcess: 'kill',
  killProcessForce: 'kill -9',
  backgroundProcess: '&',
  nohup: 'nohup',
  processTree: 'pstree',
  topProcess: 'top',
  htop: 'htop',

  // Usuários e grupos
  createUser: 'sudo adduser',
  deleteUser: 'sudo deluser',
  addGroup: 'sudo addgroup',
  deleteGroup: 'sudo delgroup',
  changeUser: 'su',
  sudo: 'sudo',

  // Serviços
  startService: 'sudo systemctl start',
  stopService: 'sudo systemctl stop',
  restartService: 'sudo systemctl restart',
  enableService: 'sudo systemctl enable',
  disableService: 'sudo systemctl disable',
  serviceStatus: 'sudo systemctl status',

  // Logs
  systemLog: 'journalctl',
  authLog: 'sudo tail -f /var/log/auth.log',
  syslog: 'sudo tail -f /var/log/syslog',
  kernelLog: 'dmesg',
  applicationLog: 'tail -f',

  // Permissões
  changeOwner: 'chown',
  changePermissions: 'chmod',
  changeGroup: 'chgrp',

  // Compressão
  compressTar: 'tar -czf',
  extractTar: 'tar -xzf',
  compressGzip: 'gzip',
  decompressGzip: 'gunzip',

  // Docker
  dockerPs: 'docker ps',
  dockerImages: 'docker images',
  dockerRun: 'docker run',
  dockerBuild: 'docker build',
  dockerStop: 'docker stop',
  dockerRm: 'docker rm',
  dockerRmi: 'docker rmi',

  // Git
  clone: 'git clone',
  pull: 'git pull',
  push: 'git push',
  commit: 'git commit',
  add: 'git add',
  status: 'git status',
  branch: 'git branch',
  checkout: 'git checkout',
  log: 'git log',

  // SystemD
  systemctl: 'systemctl',
  journalctl: 'journalctl'
};

// Variáveis de ambiente do Ubuntu
export const ubuntuEnvironment = {
  PATH: 'PATH',
  HOME: 'HOME',
  USER: 'USER',
  SHELL: 'SHELL',
  LANG: 'LANG',
  LANGUAGE: 'LANGUAGE',
  DISPLAY: 'DISPLAY',
  XDG_SESSION_TYPE: 'XDG_SESSION_TYPE',
  XDG_CURRENT_DESKTOP: 'XDG_CURRENT_DESKTOP',
  DESKTOP_SESSION: 'DESKTOP_SESSION',
  EDITOR: 'EDITOR',
  PAGER: 'PAGER',
  TERM: 'TERM',
  TMPDIR: 'TMPDIR',
  TMP: 'TMP'
};

// Extensões de arquivo do Ubuntu
export const ubuntuExtensions = {
  executables: ['', '.bin', '.run'],
  libraries: ['.so', '.a', '.o'],
  documents: ['.pdf', '.txt', '.md', '.doc', '.docx', '.odt'],
  images: ['.jpg', '.jpeg', '.png', '.gif', '.svg', '.bmp', '.webp'],
  videos: ['.mp4', '.avi', '.mkv', '.mov', '.wmv', '.flv'],
  audio: ['.mp3', '.wav', '.flac', '.aac', '.ogg', '.m4a'],
  archives: ['.tar', '.gz', '.bz2', '.xz', '.zip', '.rar', '.7z'],
  code: ['.py', '.js', '.ts', '.java', '.cpp', '.c', '.h', '.cs', '.php', '.rb', '.go', '.rs'],
  config: ['.json', '.xml', '.yaml', '.yml', '.ini', '.conf', '.toml', '.cfg'],
  scripts: ['.sh', '.bash', '.zsh', '.fish'],
  packages: ['.deb', '.rpm', '.snap', '.flatpak', '.appimage']
};

// Software comum no Ubuntu
export const ubuntuSoftware = {
  development: {
    buildEssential: 'build-essential',
    git: 'git',
    nodeJs: 'nodejs',
    npm: 'npm',
    python: 'python3',
    pythonPip: 'python3-pip',
    java: 'default-jdk',
    maven: 'maven',
    gradle: 'gradle',
    docker: 'docker.io',
    dockerCompose: 'docker-compose',
    kubectl: 'kubectl',
    helm: 'helm',
    vim: 'vim',
    emacs: 'emacs',
    code: 'code',
    intellij: 'intellij-idea-community',
    eclipse: 'eclipse',
    mysql: 'mysql-server',
    postgresql: 'postgresql',
    redis: 'redis-server',
    mongodb: 'mongodb'
  },
  utilities: {
    firefox: 'firefox',
    chromium: 'chromium-browser',
    chrome: 'google-chrome-stable',
    edge: 'microsoft-edge-stable',
    office: 'libreoffice',
    vlc: 'vlc',
    gimp: 'gimp',
    inkscape: 'inkscape',
    teamViewer: 'teamviewer',
    anyDesk: 'anydesk',
    htop: 'htop',
    ncdu: 'ncdu',
    tmux: 'tmux',
    ranger: 'ranger'
  },
  developmentTools: {
    make: 'make',
    cmake: 'cmake',
    gcc: 'gcc',
    g++: 'g++',
    gdb: 'gdb',
    valgrind: 'valgrind',
    strace: 'strace',
    ltrace: 'ltrace',
    wireshark: 'wireshark',
    tcpdump: 'tcpdump',
    nmap: 'nmap',
    netcat: 'netcat',
    ssh: 'openssh-server',
    rsync: 'rsync',
    curl: 'curl',
    wget: 'wget',
    jq: 'jq'
  }
};

// Funções utilitárias específicas do Ubuntu
export const ubuntuUtils = {
  // Abrir arquivo/explorador
  openFile: (path: string) => {
    const { exec } = require('child_process');
    exec(`xdg-open "${path}"`);
  },

  // Abrir pasta no explorador
  openFolder: (path: string) => {
    const { exec } = require('child_process');
    exec(`xdg-open "${path}"`);
  },

  // Abrir terminal no caminho
  openTerminal: (path: string) => {
    const { exec } = require('child_process');
    exec(`gnome-terminal --working-directory="${path}"`);
  },

  // Abrir aplicativo
  openApp: (appName: string) => {
    const { exec } = require('child_process');
    exec(`nohup ${appName} > /dev/null 2>&1 &`);
  },

  // Buscar arquivo
  searchFile: (pattern: string) => {
    const { exec } = require('child_process');
    exec(`find /home -name "*${pattern}*" 2>/dev/null`);
  },

  // Verificar se um pacote está instalado
  isPackageInstalled: (packageName: string): boolean => {
    try {
      const { execSync } = require('child_process');
      const result = execSync(`dpkg -l | grep -i ${packageName}`, { encoding: 'utf8' });
      return result.includes(packageName);
    } catch {
      return false;
    }
  },

  // Instalar pacote via apt
  installPackage: async (packageName: string): Promise<boolean> => {
    try {
      const { exec } = require('child_process');
      return new Promise((resolve) => {
        exec(`sudo apt install -y ${packageName}`, (error: any) => {
          resolve(!error);
        });
      });
    } catch {
      return false;
    }
  },

  // Remover pacote
  removePackage: async (packageName: string): Promise<boolean> => {
    try {
      const { exec } = require('child_process');
      return new Promise((resolve) => {
        exec(`sudo apt remove -y ${packageName}`, (error: any) => {
          resolve(!error);
        });
      });
    } catch {
      return false;
    }
  },

  // Atualizar sistema
  updateSystem: async (): Promise<boolean> => {
    try {
      const { exec } = require('child_process');
      return new Promise((resolve) => {
        exec('sudo apt update && sudo apt upgrade -y', (error: any) => {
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

    try {
      const distInfo = execSync('lsb_release -a').toString();
      const kernelInfo = execSync('uname -r').toString();
      const cpuInfo = execSync('lscpu | grep "Model name" | cut -d":" -f2').toString();
      const memoryInfo = execSync('free -h').toString();

      return {
        distInfo,
        kernelInfo,
        cpuInfo,
        memoryInfo,
        arch: process.arch,
        hostname: os.hostname(),
        uptime: os.uptime(),
        cpus: os.cpus().length,
        totalMemory: os.totalmem(),
        freeMemory: os.freememory()
      };
    } catch (error) {
      return {
        error: error.message
      };
    }
  },

  // Copiar para clipboard do Ubuntu
  copyToClipboard: (text: string): Promise<void> => {
    return new Promise((resolve, reject) => {
      const { exec } = require('child_process');
      exec(`echo "${text}" | xclip -selection clipboard`, (error: any) => {
        if (error) reject(error);
        else resolve();
      });
    });
  },

  // Checar permissões de root
  isRootUser: (): boolean => {
    const os = require('os');
    return os.userInfo().uid === 0;
  },

  // Executar como root
  runAsRoot: (command: string): Promise<boolean> => {
    return new Promise((resolve) => {
      const { exec } = require('child_process');
      exec(`sudo ${command}`, (error: any) => {
        resolve(!error);
      });
    });
  },

  // Obter versão do kernel
  getKernelVersion: (): string => {
    try {
      const { execSync } = require('child_process');
      return execSync('uname -r').toString().trim();
    } catch {
      return 'unknown';
    }
  },

  // Checar se é Ubuntu
  isUbuntu: (): boolean => {
    try {
      const { execSync } = require('child_process');
      const result = execSync('lsb_release -si').toString().trim().toLowerCase();
      return result === 'ubuntu';
    } catch {
      return false;
    }
  },

  // Obter versão do Ubuntu
  getUbuntuVersion: (): string => {
    try {
      const { execSync } = require('child_process');
      const result = execSync('lsb_release -rs').toString().trim();
      return result;
    } catch {
      return 'unknown';
    }
  },

  // Checar se é desktop ou servidor
  isDesktop: (): boolean => {
    return process.env.DESKTOP_SESSION !== undefined ||
           process.env.XDG_CURRENT_DESKTOP !== undefined ||
           process.env.GNOME_DESKTOP_SESSION_ID !== undefined;
  },

  // Obter ambiente desktop
  getDesktopEnvironment: (): string => {
    const desktop = process.env.DESKTOP_SESSION || process.env.XDG_CURRENT_DESKTOP || '';
    if (desktop.toLowerCase().includes('gnome')) return 'gnome';
    if (desktop.toLowerCase().includes('kde')) return 'kde';
    if (desktop.toLowerCase().includes('xfce')) return 'xfce';
    if (desktop.toLowerCase().includes('ubuntu')) return 'ubuntu';
    return 'unknown';
  }
};

export default ubuntuConfig;