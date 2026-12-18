<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Banco\ConexaoBanco;
use Nucleo\Comum\ExcecaoBanco;
use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use PDOException;

final class ControladorApiStatus
{
    public function status(Requisicao $requisicao): Resposta
    {
        try {
            ConexaoBanco::obterInstancia()->obterPdo()->query('SELECT 1');
            return Resposta::json(['status' => 'operacional']);
        } catch (ExcecaoBanco | PDOException $erro) {
            \Backend\RegistradorHistoricoSistema::registrarExcecao('STATUS', $erro);
            return Resposta::json(['status' => 'degradado'], 503);
        }
    }
}
