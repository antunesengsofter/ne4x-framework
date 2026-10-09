<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Cms\Servicos;

use Nucleo\Modulos\Cms\Repositorios\RepositorioArtigos;

/**
 * Serviço de Publicação de Conteúdo e Higienização Editorial.
 */
class ServicoPublicacao
{
    public function __construct(
        private readonly RepositorioArtigos $repositorioArtigos
    ) {
    }

    /**
     * Converte um título em slug amigável para SEO.
     */
    public function gerarSlug(string $titulo): string
    {
        $slug = mb_strtolower(trim($titulo), 'UTF-8');
        // Transliteração básica de caracteres acentuados comuns
        $mapaAcentos = [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e',
            'í' => 'i', 'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ];
        $slug = strtr($slug, $mapaAcentos);
        // Remove tudo que não for alfanumérico ou espaço
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug) ?? '';
        // Substitui múltiplos espaços por hífen
        $slug = preg_replace('/[\s-]+/', '-', $slug) ?? '';
        return trim($slug, '-');
    }

    /**
     * Publica um artigo gravando o timestamp corrente.
     */
    public function publicar(int $artigoId): bool
    {
        $agora = date('Y-m-d H:i:s');
        return $this->repositorioArtigos->definirPublicado($artigoId, $agora);
    }

    /**
     * Sanitiza conteúdo HTML para prevenir injeções maliciosas (Anti-XSS).
     */
    public function sanitizarHtml(string $html): string
    {
        // Remove tags perigosas de script, iframe, object e manipuladores de eventos onclick/onload
        $semTagsPerigosas = preg_replace('#<(script|iframe|object|embed|applet)[^>]*>.*?</\1>#is', '', $html) ?? '';
        $semEventos = preg_replace('#\s+on[a-z]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)#i', '', $semTagsPerigosas) ?? '';
        return strip_tags($semEventos, '<p><br><b><strong><i><em><u><a><ul><ol><li><h1><h2><h3><h4><blockquote><code><pre>');
    }
}
