import { spawnSync } from 'node:child_process';
import { existsSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = fileURLToPath(new URL('../', import.meta.url));
const argumentos = [join(raiz, 'bin', 'mcp.php'), ...process.argv.slice(2)];
const opcoes = { cwd: raiz, stdio: 'inherit' };
const phpConfigurado = process.env.NE4X_PHP;
let resultado = spawnSync(phpConfigurado || 'php', argumentos, opcoes);

if (!phpConfigurado && process.platform === 'win32' && resultado.error?.code === 'ENOENT') {
    const pastaPhp = join(process.env.SystemDrive || 'C:', '/laragon/bin/php');
    if (existsSync(pastaPhp)) {
        const versoes = readdirSync(pastaPhp)
            .filter((nome) => /^php-\d+\.\d+\.\d+(?:-|$)/.test(nome))
            .sort((a, b) => b.localeCompare(a, 'en', { numeric: true }));
        const versaoConfigurada = versoes.find((nome) => {
            const pasta = join(pastaPhp, nome);
            return existsSync(join(pasta, 'php.exe')) && existsSync(join(pasta, 'php.ini'));
        });
        if (versaoConfigurada) {
            resultado = spawnSync(join(pastaPhp, versaoConfigurada, 'php.exe'), argumentos, opcoes);
        }
    }
}

if (resultado.error) {
    console.error(`[ne4x-mcp] Falha ao iniciar PHP. Configure NE4X_PHP ou adicione PHP ao PATH. ${resultado.error.message}`);
}
process.exitCode = resultado.status ?? 1;
