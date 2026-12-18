<?php

declare(strict_types=1);

namespace Regras;

final class ConfiguracaoProvedoresEmpresa
{
    public static function carregar(string $empresa): array
    {
        $config = require CAMINHO_NUCLEO . 'Configuracao/ia.php';
        $todas = json_decode(getenv('NE4X_IA_PROVIDER_KEYS') ?: '{}', true);
        $chaves = is_array($todas) ? ($todas[$empresa] ?? []) : [];
        $config['chave_interna'] = '';
        foreach ($config['fornecedores'] as $nome => &$provedor) {
            $chave = is_array($chaves) ? ($chaves[$nome] ?? '') : '';
            $provedor['chave_api'] = is_string($chave) ? $chave : '';
        }
        unset($provedor);
        return $config;
    }
}
