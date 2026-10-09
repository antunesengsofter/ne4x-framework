<?php

declare(strict_types=1);

/**
 * Teste de Validação de Configuração do Ambiente Herd e MySQL Local.
 */

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

echo "▶ [TESTE] Validando Ambiente Herd e Configurações Padrão de Banco de Dados...\n";

// 1. Validar existência e conteúdo de ambiente.php
$caminhoAmbiente = CAMINHO_NUCLEO . 'Configuracao/ambiente.php';
assert(is_file($caminhoAmbiente), "O arquivo de configuração do ambiente deve existir em: {$caminhoAmbiente}");

$configAmbiente = require $caminhoAmbiente;
assert(is_array($configAmbiente), "A configuração de ambiente deve retornar um array");
assert(($configAmbiente['herd_executavel'] ?? '') === 'C:\\Program Files\\Herd\\Herd.exe', "Caminho do Herd inválido");
assert(($configAmbiente['herd_projetos'] ?? '') === 'C:\\Users\\Antunes\\Herd', "Diretório de projetos Herd inválido");
assert(($configAmbiente['mysql_diretorio'] ?? '') === 'C:\\database\\mysql', "Diretório do MySQL inválido");

// 2. Validar credenciais padrão em banco.php
// Limpar variáveis de ambiente para testar os defaults
putenv('DB_USERNAME');
putenv('DB_PASSWORD');

$configBanco = require CAMINHO_NUCLEO . 'Configuracao/banco.php';
assert(is_array($configBanco), "A configuração de banco deve retornar um array");
assert($configBanco['usuario'] === 'root', "O usuário padrão do banco de dados deve ser 'root'");
assert($configBanco['senha'] === '', "A senha padrão do banco de dados deve ser vazia ''");
assert($configBanco['host'] === '127.0.0.1', "O host padrão deve ser 127.0.0.1");
assert($configBanco['porta'] === 3306, "A porta padrão deve ser 3306");

echo "   [SUCESSO] Configurações de Ambiente Herd e MySQL local validadas com sucesso!\n";
