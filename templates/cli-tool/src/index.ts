import { showHelp } from './commands/help';
import { showVersion } from './commands/version';
import { printInfo } from './utils/logger';

function main() {
  const args = process.argv.slice(2);
  const command = args[0];

  if (!command) {
    printInfo('Bem-vindo à ferramenta CLI/TUI!');
    showHelp();
    return;
  }

  switch (command) {
    case 'help':
    case '-h':
    case '--help':
      showHelp();
      break;
    case 'version':
    case '-v':
    case '--version':
      showVersion();
      break;
    default:
      console.log(`Comando desconhecido: ${command}`);
      showHelp();
  }
}

main();
