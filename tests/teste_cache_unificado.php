<?php

declare(strict_types=1);

/**
 * Suíte de Testes 15: Cache Multi-Driver O(1), Isolamento Multi-Tenant e Cache-Aside.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Armazenamento\Cache\DriverArquivoCache;
use Nucleo\Armazenamento\Cache\DriverMemoriaCache;
use Nucleo\Armazenamento\Cache\GerenciadorCache;

$inicioGeral = microtime(true);

echo "--- Iniciando Validação da Infraestrutura Core: Cache O(1) ---\n";

// 1. Validação do Driver em Memória
$driverMemoria = new DriverMemoriaCache();
assert($driverMemoria->definir('chave_teste', ['dado' => 123], 3600), "Falha ao gravar no DriverMemoria");
assert($driverMemoria->tem('chave_teste') === true, "Chave deveria existir em memória");
assert($driverMemoria->obter('chave_teste')['dado'] === 123, "Valor recuperado da memória diverge");
$driverMemoria->excluir('chave_teste');
assert($driverMemoria->tem('chave_teste') === false, "Chave excluída ainda persiste em memória");

// 2. Validação do Driver em Arquivo Atômico
$diretorioCache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ne4x-cache-teste-' . bin2hex(random_bytes(8));
$driverArquivo = new DriverArquivoCache($diretorioCache);

assert($driverArquivo->definir('artigo_100', 'Conteúdo do Artigo Corporativo', 3600), "Falha ao gravar em arquivo");
assert($driverArquivo->tem('artigo_100') === true, "Arquivo de cache não detectado em tem()");
assert($driverArquivo->obter('artigo_100') === 'Conteúdo do Artigo Corporativo', "Conteúdo lido do arquivo diverge");
assert($driverArquivo->definir('artigo_100', 'Conteúdo atualizado', 3600), "Falha ao substituir arquivo de cache");
assert($driverArquivo->obter('artigo_100') === 'Conteúdo atualizado', "Cache deveria devolver o valor atualizado");

// 3. Validação de TTL expirado no cabeçalho em O(1)
$driverArquivo->definir('chave_expira_rapido', 'valor_efemero', -10); // Expirado no passado
assert($driverArquivo->tem('chave_expira_rapido') === false, "Chave expirada não deveria existir");
assert($driverArquivo->obter('chave_expira_rapido') === null, "Obtenção de chave expirada deve retornar null");

// 4. Validação do Gerenciador de Cache com Isolamento Multi-Tenant
$gerenciador = new GerenciadorCache($driverMemoria);

$gerenciador->definir('configuracao_tema', 'dark', 3600, idTenant: 1);
$gerenciador->definir('configuracao_tema', 'light', 3600, idTenant: 2);

assert($gerenciador->obter('configuracao_tema', null, idTenant: 1) === 'dark', "Tenant 1 deve ser dark");
assert($gerenciador->obter('configuracao_tema', null, idTenant: 2) === 'light', "Tenant 2 deve ser light");

// 5. Validação do Padrão Cache-Aside: lembrar()
$execucoesGerador = 0;
$geradorPesado = function () use (&$execucoesGerador): array {
    $execucoesGerador++;
    return ['calculo_complexo' => 999 * 2];
};

$resultado1 = $gerenciador->lembrar('resultado_calculo', 3600, $geradorPesado, idTenant: 1);
$resultado2 = $gerenciador->lembrar('resultado_calculo', 3600, $geradorPesado, idTenant: 1);

assert($execucoesGerador === 1, "O gerador do lembrar() deve rodar apenas uma vez! Rodou: {$execucoesGerador}");
assert($resultado1['calculo_complexo'] === 1998, "Resultado do cálculo diverge");
assert($resultado2['calculo_complexo'] === 1998, "Resultado recuperado do cache diverge");

// 6. Validação de Invalidação por Tags em Lote
$gerenciador->salvarComTags('prod_1', 'Mouse Sem Fio', ['produtos', 'ti'], 3600, idTenant: 1);
$gerenciador->salvarComTags('prod_2', 'Teclado Mecânico', ['produtos'], 3600, idTenant: 1);

assert($gerenciador->tem('prod_1', idTenant: 1) === true, "prod_1 deveria existir");
assert($gerenciador->tem('prod_2', idTenant: 1) === true, "prod_2 deveria existir");

$gerenciador->invalidarTag('produtos');

assert($gerenciador->tem('prod_1', idTenant: 1) === false, "prod_1 deveria ser invalidado pela tag 'produtos'");
assert($gerenciador->tem('prod_2', idTenant: 1) === false, "prod_2 deveria ser invalidado pela tag 'produtos'");

$driverArquivo->limpar();
rmdir($diretorioCache);

$tempoTotalMs = (microtime(true) - $inicioGeral) * 1000;
$memoriaRamMb = memory_get_usage(true) / 1024 / 1024;
assert($memoriaRamMb < 4.0, "Consumo de memória excedeu teto de 4 MB");

echo sprintf(
    "[SUCESSO] Cache Multi-Driver O(1), Multi-Tenant e Cache-Aside validados com louvor! (RAM: %.2f MB | Tempo: %.2f ms)\n",
    $memoriaRamMb,
    $tempoTotalMs
);

