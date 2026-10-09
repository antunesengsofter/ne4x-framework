<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Visao\GerenciadorVisao;

/**
 * Controlador do Dashboard Administrativo Corporativo.
 */
class ControladorDashboard
{
    private GerenciadorVisao $gerenciadorVisao;

    public function __construct(?GerenciadorVisao $gerenciadorVisao = null)
    {
        $this->gerenciadorVisao = $gerenciadorVisao ?? new GerenciadorVisao();
    }

    /**
     * Renderiza o painel principal com métricas operacionais do LiteSpeed e do PHP.
     */
    public function inicio(Requisicao $requisicao): Resposta
    {
        $idioma = $requisicao->obterIdiomaPreferido();
        \Nucleo\I18n\Tradutor::instancia()->definirIdioma($idioma);

        $inicio = microtime(true);

        $dadosDashboard = [
            'titulo' => 'Painel de Controle — ne4x-framework',
            'memoria_atual' => sprintf('%.2f', memory_get_usage(true) / 1024 / 1024),
            'latencia_ms' => sprintf('%.2f', (microtime(true) - $inicio) * 1000),
            'eventos' => [
                [
                    'origem' => 'WordPress (Blog Corporativo)',
                    'evento' => 'artigo_publicado',
                    'status' => 'Concluído',
                    'metodo_cripto' => 'HMAC-SHA256 (hash_equals)',
                    'data_hora' => date('Y-m-d H:i:s'),
                ],
                [
                    'origem' => 'Drupal (Portal Intranet)',
                    'evento' => 'usuario_sincronizado',
                    'status' => 'Concluído',
                    'metodo_cripto' => 'HMAC-SHA256 (hash_equals)',
                    'data_hora' => date('Y-m-d H:i:s', time() - 3600),
                ],
                [
                    'origem' => 'Joomla (Base de Conhecimento)',
                    'evento' => 'categoria_atualizada',
                    'status' => 'Concluído',
                    'metodo_cripto' => 'HMAC-SHA256 (hash_equals)',
                    'data_hora' => date('Y-m-d H:i:s', time() - 7200),
                ],
            ],
        ];

        $html = $this->gerenciadorVisao->renderizar('dashboard.inicio', $dadosDashboard);
        return Resposta::html($html);
    }
}
