<?php

declare(strict_types=1);

namespace Nucleo\Filas;

/**
 * Contrato canônico para trabalhos em segundo plano do ne4x-framework.
 */
interface ContratoTrabalhoFila
{
    /**
     * Recebe o payload serializado do trabalho.
     * 
     * @param array<string, mixed> $payload
     */
    public function __construct(array $payload);

    /**
     * Executa a rotina do trabalho de forma autônoma.
     * 
     * @return bool True se executado com êxito, False em caso de falha controlada.
     */
    public function executar(): bool;
}

