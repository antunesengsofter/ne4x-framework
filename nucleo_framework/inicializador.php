<?php

declare(strict_types=1);

/**
 * Ponto de Inicialização, Carregador .env e Autoloader PSR-4 Multi-Camada do ne4x-framework.
 *
 * Resolve namespaces tanto no núcleo (Nucleo\*) quanto nos diretórios físicos da raiz:
 * - dados/    (Dados\*)
 * - regras/   (Regras\*)
 * - backend/  (Backend\*)
 * - frontend/ (Frontend\*)
 */

if (!defined('CAMINHO_RAIZ_PROJETO')) {
    define('CAMINHO_RAIZ_PROJETO', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}

if (!defined('CAMINHO_NUCLEO')) {
    define('CAMINHO_NUCLEO', __DIR__ . DIRECTORY_SEPARATOR);
}

if (!defined('CAMINHO_PUBLICO')) {
    define('CAMINHO_PUBLICO', CAMINHO_RAIZ_PROJETO . 'public_html' . DIRECTORY_SEPARATOR . 'api_app' . DIRECTORY_SEPARATOR);
}

if (!defined('CAMINHO_ARMAZENAMENTO')) {
    define('CAMINHO_ARMAZENAMENTO', CAMINHO_NUCLEO . 'Armazenamento' . DIRECTORY_SEPARATOR);
}

// 1. Carregador Nativo de Variáveis de Ambiente (.env) em O(1)
(static function (string $caminhoArquivoEnv): void {
    if (!is_file($caminhoArquivoEnv)) {
        return;
    }

    $linhasEnv = file($caminhoArquivoEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($linhasEnv)) {
        return;
    }

    foreach ($linhasEnv as $linhaBruta) {
        $linhaLimpa = trim($linhaBruta);
        if ($linhaLimpa === '' || str_starts_with($linhaLimpa, '#') || !str_contains($linhaLimpa, '=')) {
            continue;
        }

        [$nomeVariavel, $valorBruto] = explode('=', $linhaLimpa, 2);
        $nomeVariavel = trim($nomeVariavel);
        $valorLimpo = trim($valorBruto, " \t\n\r\0\x0B\"'");

        if ($nomeVariavel !== '' && getenv($nomeVariavel) === false) {
            putenv("{$nomeVariavel}={$valorLimpo}");
            $_ENV[$nomeVariavel] = $valorLimpo;
        }
    }
})(CAMINHO_RAIZ_PROJETO . '.env');

// 2. Fuso Horário e Codificação Padrão
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo');
mb_internal_encoding('UTF-8');

// 3. Autoloader PSR-4 Multi-Camada (Raiz + Núcleo)
spl_autoload_register(static function (string $nomeClasseCompleta): void {
    $mapaCamadasRaiz = [
        'Dados\\' => CAMINHO_RAIZ_PROJETO . 'dados' . DIRECTORY_SEPARATOR,
        'Regras\\' => CAMINHO_RAIZ_PROJETO . 'regras' . DIRECTORY_SEPARATOR,
        'Backend\\' => CAMINHO_RAIZ_PROJETO . 'backend' . DIRECTORY_SEPARATOR,
        'Frontend\\' => CAMINHO_RAIZ_PROJETO . 'frontend' . DIRECTORY_SEPARATOR,
    ];

    foreach ($mapaCamadasRaiz as $prefixoCamada => $diretorioCamada) {
        if (str_starts_with($nomeClasseCompleta, $prefixoCamada)) {
            $classeRelativaCamada = substr($nomeClasseCompleta, strlen($prefixoCamada));
            if ($nomeClasseCompleta === 'Backend\\OrquestradorMain') {
                $caminhoMain = $diretorioCamada . 'main.php';
                if (is_file($caminhoMain)) {
                    require_once $caminhoMain;
                    return;
                }
            }
            $caminhoArquivoCamada = $diretorioCamada . str_replace('\\', DIRECTORY_SEPARATOR, $classeRelativaCamada) . '.php';
            if (is_file($caminhoArquivoCamada)) {
                require_once $caminhoArquivoCamada;
                return;
            }
        }
    }

    $prefixoNucleo = 'Nucleo\\';
    if (!str_starts_with($nomeClasseCompleta, $prefixoNucleo)) {
        return;
    }

    $classeRelativa = substr($nomeClasseCompleta, strlen($prefixoNucleo));

    if (str_starts_with($classeRelativa, 'Dados\\')) {
        $subClasse = substr($classeRelativa, 6);
        $caminhoBanco = CAMINHO_NUCLEO . 'Banco' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $subClasse) . '.php';
        if (is_file($caminhoBanco)) {
            require_once $caminhoBanco;
            $classeOriginal = 'Nucleo\\Banco\\' . $subClasse;
            if (class_exists($classeOriginal) && !class_exists($nomeClasseCompleta, false)) {
                class_alias($classeOriginal, $nomeClasseCompleta);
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
foreach ([CAMINHO_ARMAZENAMENTO . 'Cache' . DIRECTORY_SEPARATOR . 'Visoes', CAMINHO_ARMAZENAMENTO . 'Logs'] as $diretorioCritico) {
    if (!is_dir($diretorioCritico)) {
        mkdir($diretorioCritico, 0755, true);
    }
}
