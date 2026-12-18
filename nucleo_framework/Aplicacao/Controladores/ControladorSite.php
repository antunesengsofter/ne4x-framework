<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\I18n\Tradutor;
use Nucleo\Visao\GerenciadorVisao;

/**
 * Controlador de Páginas Públicas e Templates do Framework (POO pt-BR).
 */
class ControladorSite
{
    private GerenciadorVisao $gerenciadorVisao;

    public function __construct(?GerenciadorVisao $gerenciadorVisao = null)
    {
        $this->gerenciadorVisao = $gerenciadorVisao ?? new GerenciadorVisao();
    }

    /**
     * Landing Page Oficial do ne4x-framework (GET /).
     */
    public function inicio(Requisicao $requisicao): Resposta
    {
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $html = $this->gerenciadorVisao->renderizar('site/inicio_framework', [
            'titulo' => 'ne4x-framework — Framework PHP para SaaS B2B',
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    public function documentacao(Requisicao $requisicao): Resposta
    {
        return Resposta::html($this->gerenciadorVisao->renderizar('site/documentacao', [
            'titulo' => 'Documentação | ne4x-framework',
        ]));
    }

    /**
     * Galeria Central de Templates para Desenvolvedores (GET /templates).
     */
    public function galeriaTemplates(Requisicao $requisicao): Resposta
    {
        $idioma = $requisicao->obterIdiomaPreferido();
        Tradutor::instancia()->definirIdioma($idioma);

        $html = $this->gerenciadorVisao->renderizar('templates/galeria', [
            'titulo' => 'Galeria de Templates para Desenvolvedores — ne4x-framework',
            'idiomaAtual' => $idioma,
        ]);

        return Resposta::html($html);
    }

    /**
     * Visualização do Modelo 01: Corporativo SaaS / Tech / FinTech (GET /templates/modelo-01).
     */
    public function modelo01(Requisicao $requisicao): Resposta
    {
        $html = $this->gerenciadorVisao->renderizar('templates/modelo_01', [
            'titulo' => 'Template 01: Ne4x Tech & SaaS — ne4x-framework',
        ]);

        return Resposta::html($html);
    }

    /**
     * Visualização do Modelo 02: Editorial / Cursos / Blog ("Professor Bob") (GET /templates/modelo-02).
     */
    public function modelo02(Requisicao $requisicao): Resposta
    {
        $html = $this->gerenciadorVisao->renderizar('templates/modelo_02', [
            'titulo' => 'Template 02: Professor Bob (Editorial & Cursos) — ne4x-framework',
        ]);

        return Resposta::html($html);
    }
}

