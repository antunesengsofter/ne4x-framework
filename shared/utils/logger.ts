const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  yellow: '\x1b[33m',
  blue: '\x1b[34m',
  red: '\x1b[31m',
  gray: '\x1b[90m'
};

export function logInfo(msg: string) {
  console.log(`${colors.gray}[${new Date().toISOString()}]${colors.reset} ${colors.blue}[INFO]${colors.reset} ${msg}`);
}

export function logSuccess(msg: string) {
  console.log(`${colors.gray}[${new Date().toISOString()}]${colors.reset} ${colors.green}[SUCESSO]${colors.reset} ${msg}`);
}

export function logWarn(msg: string) {
  console.log(`${colors.gray}[${new Date().toISOString()}]${colors.reset} ${colors.yellow}[AVISO]${colors.reset} ${msg}`);
}

export function logError(msg: string) {
  console.log(`${colors.gray}[${new Date().toISOString()}]${colors.reset} ${colors.red}[ERRO]${colors.reset} ${msg}`);
}
