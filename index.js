#!/usr/bin/env node

const fs = require('fs');
const path = require('path');

// Cores ANSI
const cores = {
  reset: '\x1b[0m',
  verde: '\x1b[32m',
  amarelo: '\x1b[33m',
  azul: '\x1b[34m',
  magenta: '\x1b[35m',
  ciano: '\x1b[36m',
  branco: '\x1b[37m',
  cinza: '\x1b[90m',
  vermelho: '\x1b[31m',
  negrito: '\x1b[1m'
};

// Banner ASCII do Hub
const BANNER = `
${cores.ciano}┌────────────────────────────────────────────────────────┐
│                                                        │
│   ${cores.verde}${cores.negrito}PROJETOS IA HUB${cores.reset}${cores.ciano} — Scaffolding & Manager             │
│   ${cores.cinza}Ambiente de Inicialização e Padronização de IA${cores.reset}${cores.ciano}      │
│                                                        │
└────────────────────────────────────────────────────────┘${cores.reset}
`;

// Helper para cópia recursiva
function copiarPasta(origem, destino) {
  if (!fs.existsSync(destino)) {
    fs.mkdirSync(destino, { recursive: true });
  }

  const itens = fs.readdirSync(origem);
  for (const item of itens) {
    const caminhoOrigem = path.join(origem, item);
    const caminhoDestino = path.join(destino, item);
    const stat = fs.statSync(caminhoOrigem);

    if (stat.isDirectory()) {
      copiarPasta(caminhoOrigem, caminhoDestino);
    } else {
      fs.copyFileSync(caminhoOrigem, caminhoDestino);
    }
  }
}

// Carregar .ay-claude.json
let configHub = {};
const caminhoConfig = path.join(__dirname, '.ay-claude.json');
if (fs.existsSync(caminhoConfig)) {
  try {
    configHub = JSON.parse(fs.readFileSync(caminhoConfig, 'utf8'));
  } catch (e) {
    // Config inválido
  }
}

// Extrair descrição simples do README do template
function obterDescricaoTemplate(caminhoTemplate) {
  const caminhoReadme = path.join(caminhoTemplate, 'README.md');
  if (fs.existsSync(caminhoReadme)) {
    const conteudo = fs.readFileSync(caminhoReadme, 'utf8');
    const linhas = conteudo.split('\n');
    for (const linha of linhas) {
      const limpa = linha.trim();
      if (limpa && !limpa.startsWith('#')) {
        return limpa.length > 80 ? limpa.substring(0, 77) + '...' : limpa;
      }
    }
  }
  return 'Sem descrição disponível no README.';
}

// 1. Comando LIST
function comandoList() {
  console.log(BANNER);
  console.log(`${cores.negrito}${cores.ciano}=== TEMPLATES DE STACKS DISPONÍVEIS ===${cores.reset}\n`);

  const pastaTemplates = path.join(__dirname, 'templates');
  if (!fs.existsSync(pastaTemplates)) {
    console.log(`${cores.vermelho}Pasta templates/ não encontrada!${cores.reset}`);
    return;
  }

  const templates = fs.readdirSync(pastaTemplates).filter(f => {
    return fs.statSync(path.join(pastaTemplates, f)).isDirectory();
  });

  for (const t of templates) {
    const meta = configHub.templates && configHub.templates[t];
    const nome = meta ? meta.name : t;
    const stack = meta ? meta.stack.join(', ') : '';
    const desc = obterDescricaoTemplate(path.join(pastaTemplates, t));

    console.log(`  ${cores.verde}${cores.negrito}${t}${cores.reset} - ${cores.branco}${nome}${cores.reset}`);
    console.log(`    ${cores.cinza}${desc}${cores.reset}`);
    if (stack) {
      console.log(`    ${cores.magenta}Stack: [ ${stack} ]${cores.reset}`);
    }
    console.log();
  }

  // Listar Bundles
  if (configHub.bundles) {
    console.log(`${cores.negrito}${cores.ciano}=== BUNDLES DISPONÍVEIS ===${cores.reset}\n`);
    for (const [key, b] of Object.entries(configHub.bundles)) {
      console.log(`  ${cores.amarelo}${cores.negrito}${key}${cores.reset} - ${cores.branco}${b.name}${cores.reset}`);
      console.log(`    ${cores.cinza}${b.description}${cores.reset}`);
      console.log(`    ${cores.cinza}Templates incluídos: ${b.templates.join(', ')}${cores.reset}\n`);
    }
  }
}

// 2. Comando CREATE
function comandoCreate(template, nomeProjeto) {
  if (!template || !nomeProjeto) {
    console.log(`${cores.vermelho}Erro: Sintaxe incorreta. Use: projetos-ia create <template> <nome-do-projeto>${cores.reset}`);
    return;
  }

  const pastaOrigem = path.join(__dirname, 'templates', template);
  const pastaDestino = path.join(__dirname, 'projects', nomeProjeto);

  if (!fs.existsSync(pastaOrigem)) {
    console.log(`${cores.vermelho}Erro: Template "${template}" não encontrado na pasta templates/.${cores.reset}`);
    return;
  }

  if (fs.existsSync(pastaDestino)) {
    console.log(`${cores.vermelho}Erro: Projeto "${nomeProjeto}" já existe na pasta projects/.${cores.reset}`);
    return;
  }

  console.log(`🚀 Criando projeto "${nomeProjeto}" a partir de "${template}"...`);
  try {
    copiarPasta(pastaOrigem, pastaDestino);
    console.log(`${cores.verde}✔ Pasta criada com sucesso!${cores.reset}`);

    // Configurar .env se tiver .env.example
    const envEx = path.join(pastaDestino, '.env.example');
    const envReal = path.join(pastaDestino, '.env');
    if (fs.existsSync(envEx) && !fs.existsSync(envReal)) {
      fs.copyFileSync(envEx, envReal);
      console.log(`${cores.verde}✔ Arquivo de ambiente .env gerado a partir do .env.example.${cores.reset}`);
    }

    console.log(`\n${cores.verde}${cores.negrito}🎉 Projeto criado com sucesso!${cores.reset}`);
    console.log(`\nPróximos Passos:`);
    console.log(`  1. Acesse a pasta do projeto: ${cores.ciano}cd projects/${nomeProjeto}${cores.reset}`);
    console.log(`  2. Customize seu arquivo ${cores.ciano}.env${cores.reset}`);
    console.log(`  3. Instale as dependências e inicie o desenvolvimento!`);
  } catch (err) {
    console.error(`${cores.vermelho}Erro ao copiar arquivos: ${err.message}${cores.reset}`);
  }
}

// Detectar a tecnologia do projeto pelo conteúdo dos arquivos
function detectarTecnologiaProjeto(caminhoProjeto) {
  if (fs.existsSync(path.join(caminhoProjeto, 'pubspec.yaml'))) return 'Flutter (Mobile)';
  if (fs.existsSync(path.join(caminhoProjeto, 'go.mod'))) return 'Go (gRPC)';
  if (fs.existsSync(path.join(caminhoProjeto, 'requirements.txt'))) return 'Python (FastAPI)';
  if (fs.existsSync(path.join(caminhoProjeto, 'vite.config.ts'))) return 'Vue.js 3 (TypeScript)';
  if (fs.existsSync(path.join(caminhoProjeto, 'package.json'))) {
    const pkg = JSON.parse(fs.readFileSync(path.join(caminhoProjeto, 'package.json'), 'utf8'));
    if (pkg.bin) return 'Node.js (CLI)';
    return 'Node.js (Web)';
  }
  return 'Padrão / Desconhecido';
}

// 3. Comando STATUS
function comandoStatus() {
  console.log(BANNER);
  console.log(`${cores.negrito}${cores.ciano}=== STATUS DO HUB ===${cores.reset}\n`);

  const pastaTemplates = path.join(__dirname, 'templates');
  const pastaProjects = path.join(__dirname, 'projects');

  const numTemplates = fs.existsSync(pastaTemplates) 
    ? fs.readdirSync(pastaTemplates).filter(f => fs.statSync(path.join(pastaTemplates, f)).isDirectory()).length 
    : 0;

  const numProjetos = fs.existsSync(pastaProjects) 
    ? fs.readdirSync(pastaProjects).filter(f => fs.statSync(path.join(pastaProjects, f)).isDirectory()).length 
    : 0;

  const numBundles = configHub.bundles ? Object.keys(configHub.bundles).length : 0;

  console.log(`  Templates de Stacks: ${cores.verde}${numTemplates}${cores.reset}`);
  console.log(`  Bundles Definidos:   ${cores.amarelo}${numBundles}${cores.reset}`);
  console.log(`  Projetos Criados:    ${cores.ciano}${numProjetos}${cores.reset}\n`);

  if (numProjetos > 0) {
    console.log(`${cores.negrito}${cores.ciano}=== SEUS PROJETOS ===${cores.reset}\n`);
    const projetos = fs.readdirSync(pastaProjects).filter(f => fs.statSync(path.join(pastaProjects, f)).isDirectory());
    for (const p of projetos) {
      const tech = detectarTecnologiaProjeto(path.join(pastaProjects, p));
      console.log(`  • ${cores.branco}${cores.negrito}${p}${cores.reset} - ${cores.cinza}${tech}${cores.reset}`);
    }
    console.log();
  } else {
    console.log(`${cores.cinza}Nenhum projeto criado na pasta projects/ ainda.${cores.reset}\n`);
  }
}

// 4. Comando INFO
function comandoInfo(template) {
  if (!template) {
    console.log(`${cores.vermelho}Erro: Especifique o nome do template. Ex: projetos-ia info python-fastapi${cores.reset}`);
    return;
  }

  const pastaTemplate = path.join(__dirname, 'templates', template);
  const caminhoReadme = path.join(pastaTemplate, 'README.md');

  if (!fs.existsSync(pastaTemplate)) {
    console.log(`${cores.vermelho}Erro: Template "${template}" não encontrado.${cores.reset}`);
    return;
  }

  console.log(BANNER);
  console.log(`${cores.negrito}${cores.ciano}=== INFORMAÇÕES DO TEMPLATE: ${template.toUpperCase()} ===${cores.reset}\n`);

  if (fs.existsSync(caminhoReadme)) {
    const readme = fs.readFileSync(caminhoReadme, 'utf8');
    // Colorir títulos markdown simples
    const linhas = readme.split('\n').map(linha => {
      if (linha.startsWith('# ')) return `${cores.verde}${cores.negrito}${linha}${cores.reset}`;
      if (linha.startsWith('## ')) return `${cores.ciano}${cores.negrito}${linha}${cores.reset}`;
      if (linha.startsWith('### ')) return `${cores.amarelo}${cores.negrito}${linha}${cores.reset}`;
      if (linha.startsWith('```')) return `${cores.cinza}${linha}${cores.reset}`;
      return linha;
    });
    console.log(linhas.join('\n'));
  } else {
    console.log(`${cores.cinza}Nenhum arquivo README.md encontrado para este template.${cores.reset}`);
  }
}

// 5. Comando HELP
function comandoHelp() {
  console.log(BANNER);
  console.log(`${cores.negrito}${cores.ciano}Comandos Disponíveis:${cores.reset}\n`);
  console.log(`  ${cores.verde}list${cores.reset} | ${cores.verde}ls${cores.reset}                   Lista todos os templates e bundles do hub.`);
  console.log(`  ${cores.verde}create <temp> <name>${cores.reset} | ${cores.verde}new${cores.reset}    Cria um novo projeto baseado em um template.`);
  console.log(`  ${cores.verde}status${cores.reset} | ${cores.verde}st${cores.reset}                Exibe estatísticas do hub e seus projetos.`);
  console.log(`  ${cores.verde}info <template>${cores.reset}             Mostra detalhes e documentação de um template.`);
  console.log(`  ${cores.verde}help${cores.reset} | ${cores.verde}-h${cores.reset} | ${cores.verde}--help${cores.reset}          Exibe este menu de ajuda.`);
  console.log('\nExemplos de uso:');
  console.log(`  projetos-ia list`);
  console.log(`  projetos-ia create python-fastapi meu-chatbot`);
  console.log(`  projetos-ia status`);
  console.log(`  projetos-ia info vue-web\n`);
}

// Router Principal de CLI
function main() {
  const args = process.argv.slice(2);
  const comando = args[0];

  switch (comando) {
    case 'list':
    case 'ls':
      comandoList();
      break;
    case 'create':
    case 'new':
      comandoCreate(args[1], args[2]);
      break;
    case 'status':
    case 'st':
      comandoStatus();
      break;
    case 'info':
      comandoInfo(args[1]);
      break;
    case 'help':
    case '-h':
    case '--help':
      comandoHelp();
      break;
    default:
      if (comando) {
        console.log(`${cores.vermelho}Erro: Comando "${comando}" desconhecido.${cores.reset}`);
      }
      comandoHelp();
  }
}

main();