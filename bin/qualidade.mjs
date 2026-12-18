import { readdirSync } from 'node:fs';
import { join } from 'node:path';
import { spawnSync } from 'node:child_process';

const php = process.env.NE4X_PHP || 'php';
const pastaCache = 'nucleo_framework/Armazenamento/Cache';

function executar(binario, argumentos, silencioso = false) {
    const retorno = spawnSync(binario, argumentos, { encoding: 'utf8', stdio: silencioso ? 'pipe' : 'inherit' });
    if (retorno.error || retorno.status !== 0) {
        if (retorno.stdout && silencioso) process.stderr.write(retorno.stdout);
        if (retorno.stderr && silencioso) process.stderr.write(retorno.stderr);
        if (retorno.error) console.error(retorno.error.message);
        process.exit(retorno.status || 1);
    }
}

function* fontes(diretorio) {
    for (const item of readdirSync(diretorio, { withFileTypes: true })) {
        if (['Armazenamento', '__pycache__'].includes(item.name)) continue;
        const caminho = join(diretorio, item.name);
        if (item.isDirectory()) yield* fontes(caminho);
        else if (caminho.endsWith('.php')) yield caminho;
    }
}

switch (process.argv[2]) {
    case 'lint': {
        let total = 0;
        for (const pasta of ['backend', 'bin', 'dados', 'frontend', 'nucleo_framework', 'public_html', 'regras', 'tests']) {
            for (const arquivo of fontes(pasta)) {
                executar(php, ['-l', arquivo], true);
                total++;
            }
        }
        for (const arquivo of readdirSync(pastaCache, { withFileTypes: true })) {
            if (!arquivo.isFile() || !arquivo.name.endsWith('.php')) continue;
            executar(php, ['-l', join(pastaCache, arquivo.name)], true);
            total++;
        }
        for (const script of ['administracao.js', 'tema-publico.js']) {
            executar(process.execPath, ['--check', join('public_html', 'ativos', script)]);
        }
        console.log(total + ' arquivos PHP e os scripts públicos passaram na verificação de sintaxe.');
        break;
    }
    case 'typecheck':
        executar(php, ['bin/verificar_contratos_http.php']);
        break;
    case 'test':
        if (process.env.APP_ENV !== 'testing' || !/^ne4x_saas_verificacao_[a-z0-9_]+$/.test(process.env.DB_DATABASE ?? '')) {
            console.error('Configure APP_ENV=testing e um banco descartável ne4x_saas_verificacao_*. As suítes alteram fixtures.');
            process.exit(2);
        }
        executar(php, ['-d', 'zend.assertions=1', 'tests/executar_todos.php']);
        break;
    case 'build':
        executar(php, ['bin/ne4x.php', 'ambiente:verificar']);
        executar(php, ['bin/ne4x.php', 'rotas:auditar']);
        executar(php, ['tests/teste_autorizacao_rotas.php']);
        break;
    default:
        process.exit(2);
}
