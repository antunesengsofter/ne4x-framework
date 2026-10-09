<?php

declare(strict_types=1);

/**
 * Ponto de Inicialização e Autoloader PSR-4 Nativo do ne4x-framework.
 * 
 * Projetado para operar com zero dependências externas em runtime,
 * garantindo carregamento instantâneo e compatibilidade total com
 * servidores cPanel, LiteSpeed e CloudLinux.
 */

// 1. Definição de Constantes Estruturais Canônicas
if (!defined('CAMINHO_NUCLEO')) {
    define('CAMINHO_NUCLEO', __DIR__ . DIRECTORY_SEPARATOR);
}

if (!defined('CAMINHO_PUBLICO')) {
    define('CAMINHO_PUBLICO', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public_html' . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR);
}

if (!defined('CAMINHO_ARMAZENAMENTO')) {
    define('CAMINHO_ARMAZENAMENTO', CAMINHO_NUCLEO . 'Armazenamento' . DIRECTORY_SEPARATOR);
}

// 2. Fuso Horário e Codificação Padrão
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

// 3. Autoloader PSR-4 Nativo (Sem Composer em Runtime)
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Nucleo\\';
    $tamanhoPrefixo = strlen($prefixo);

    if (strncmp($prefixo, $classe, $tamanhoPrefixo) !== 0) {
        return;
    }

    $classeRelativa = substr($classe, $tamanhoPrefixo);

    // Mapeamento de retrocompatibilidade para tutoriais e código com Nucleo\Dados\*
    if (str_starts_with($classeRelativa, 'Dados\\')) {
        $subClasse = substr($classeRelativa, 6);
        $caminhoBanco = CAMINHO_NUCLEO . 'Banco' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $subClasse) . '.php';
        if (is_file($caminhoBanco)) {
            require_once $caminhoBanco;
            $classeOriginal = 'Nucleo\\Banco\\' . $subClasse;
            if (class_exists($classeOriginal) && !class_exists($classe, false)) {
                class_alias($classeOriginal, $classe);
            }
            return;
        }
    }

    $caminhoArquivo = CAMINHO_NUCLEO . str_replace('\\', DIRECTORY_SEPARATOR, $classeRelativa) . '.php';

    if (is_file($caminhoArquivo)) {
        require_once $caminhoArquivo;
    }
});

// 4. Criação dos Diretórios Críticos de Armazenamento se não existirem
$diretoriosArmazenamento = [
    CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'Visoes',
    CAMINHO_ARMAZENAMENTO . 'Logs',
];

foreach ($diretoriosArmazenamento as $diretorio) {
    if (!is_dir($diretorio)) {
        mkdir($diretorio, 0755, true);
    }
}
