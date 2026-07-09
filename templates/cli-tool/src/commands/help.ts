import { printSuccess } from '../utils/logger';

export function showHelp() {
  printSuccess('\nComandos Disponíveis:\n');
  console.log('  help, -h, --help      Mostra esta ajuda');
  console.log('  version, -v, --version  Mostra a versão da ferramenta\n');
}
