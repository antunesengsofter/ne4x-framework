<?php

declare(strict_types=1);

namespace Regras;

use Backend\RegistradorHistoricoSistema;

trait CacheCatalogoModelos
{

    /**
     * Salva o catálogo compilado em formato PHP serializado O(1).
     *
     * @param array<string, array<string, mixed>> $catalogo
     */
    public function salvarCacheEmDisco(array $catalogo, ?int $tenantId = null): void
    {
        $destino = $this->caminhoCachePorEmpresa($tenantId);
        $diretorio = dirname($destino);
        if (!is_dir($diretorio) && !@mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
            return;
        }

        $dadosExportados = [
            'atualizado_em' => date('Y-m-d H:i:s'),
            'total' => count($catalogo),
            'modelos' => $catalogo,
        ];

        $codigoPhp = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($dadosExportados, true) . ";\n";
        $temporario = tempnam($diretorio, '.catalogo-');
        if ($temporario === false) {
            return;
        }
        try {
            if (file_put_contents($temporario, $codigoPhp, LOCK_EX) !== false && !rename($temporario, $destino)) {
                RegistradorHistoricoSistema::registrarEvento('IA_CATALOGO', 'AVISO', 'Falha ao publicar cache.');
            }
        } finally {
            if (is_file($temporario)) {
                unlink($temporario);
            }
        }
    }

    /**
     * @return array{atualizado_em: string, total: int, modelos: array<string, array<string, mixed>>}|null
     */
    public function carregarCacheDoDisco(?int $tenantId = null): ?array
    {
        $caminho = $this->caminhoCachePorEmpresa($tenantId);
        if (!is_file($caminho)) {
            return null;
        }

        $dados = require $caminho;
        return is_array($dados) ? $dados : null;
    }
    private function caminhoCachePorEmpresa(?int $tenantId): string
    {
        return $tenantId === null ? $this->caminhoCache
            : dirname($this->caminhoCache) . '/Cache/Modelos/empresa-' . $tenantId . '.php';
    }

}
