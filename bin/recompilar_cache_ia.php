<?php

declare(strict_types=1);

/**
 * Utilitário de Compilação Estática do Catálogo de Ferramentas de IA em O(1).
 *
 * Mapeia os atributos #[FerramentaIa] e salva o mapa serializado em cache_ferramentas_ia.php.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Mcp\Ferramentas\FerramentasIntrospeccaoSistema;
use Nucleo\Modulos\Erp\Servicos\ServicoEstoque;
use Nucleo\Modulos\Ia\RegistroFerramentasIa;
use Regras\ServicoAssinaturasRecorrentes;

echo "Compilando catálogo estático de Ferramentas IA para o Servidor MCP...\n";

$registro = new RegistroFerramentasIa();

// 1. Registra serviços de domínio e sistema
$registro->registrarServico(ServicoEstoque::class);
$registro->registrarServico(ServicoAssinaturasRecorrentes::class);
$registro->registrarServico(FerramentasIntrospeccaoSistema::class);

$caminhoCache = CAMINHO_ARMAZENAMENTO . 'cache_ferramentas_ia.php';
$registro->salvarCacheCompilado($caminhoCache);

$ferramentas = array_keys($registro->obterMapaFerramentas());

echo "Sucesso! Total de ferramentas compiladas: " . count($ferramentas) . "\n";
foreach ($ferramentas as $f) {
    echo "  - {$f}\n";
}
echo "Arquivo salvo em: {$caminhoCache}\n";

