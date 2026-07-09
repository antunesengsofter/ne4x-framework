import { colors } from './colors';

export function printInfo(msg: string) {
  console.log(`${colors.blue}[INFO]${colors.reset} ${msg}`);
}

export function printSuccess(msg: string) {
  console.log(`${colors.green}[SUCESSO]${colors.reset} ${msg}`);
}

export function printError(msg: string) {
  console.log(`${colors.red}[ERRO]${colors.reset} ${msg}`);
}
