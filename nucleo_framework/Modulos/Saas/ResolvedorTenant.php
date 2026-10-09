<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Saas;

use Nucleo\Http\Requisicao;

/**
 * Resolvedor de Locatários (Multi-Tenancy) em tempo constante O(1).
 * 
 * Inspeciona a requisição HTTP e extrai a identidade do tenant
 * a partir de Headers, Subdomínios ou Parâmetros de consulta.
 */
class ResolvedorTenant
{
    /**
     * Subdomínios do sistema que não devem ser interpretados como empresas.
     * @var list<string>
     */
    private const SUBDOMINIOS_RESERVADOS = ['www', 'api', 'app', 'painel', 'admin', 'mail'];

    /**
     * Resolve o identificador do tenant (slug ou ID) a partir da requisição.
     * 
     * Prioridade de Resolução:
     * 1. Header 'X-Tenant-ID' ou 'X-Tenant-Slug' (Chamadas de API diretas)
     * 2. Parâmetro de URL '?tenant=slug'
     * 3. Subdomínio HTTP (ex: 'empresa1.ne4x-framework.test')
     */
    public function resolverIdentificador(Requisicao $requisicao): ?string
    {
        // 1. Header explícito de Tenant
        $headerId = $requisicao->obterCabecalho('x-tenant-id') 
            ?? $requisicao->obterCabecalho('x-tenant-slug')
            ?? $requisicao->obterCabecalho('http_x_tenant_id')
            ?? $requisicao->obterCabecalho('http-x-tenant-id');
        if ($headerId !== null && trim($headerId) !== '') {
            return trim($headerId);
        }

        // 2. Parâmetro de Query String
        $paramTenant = $requisicao->obterParametro('tenant');
        if (is_string($paramTenant) && trim($paramTenant) !== '') {
            return trim($paramTenant);
        }

        // 3. Resolução por Subdomínio
        $host = $requisicao->obterCabecalho('host') ?? ($_SERVER['HTTP_HOST'] ?? '');
        return $this->extrairSubdominio($host);
    }

    /**
     * Extrai o subdomínio correspondente à empresa a partir do host HTTP.
     */
    public function extrairSubdominio(string $host): ?string
    {
        $limpo = strtolower(explode(':', $host)[0]);

        // Ignora localhost, IPs puros ou domínios vazios
        if ($limpo === 'localhost' || filter_var($limpo, FILTER_VALIDATE_IP) !== false || $limpo === '') {
            return null;
        }

        $partes = explode('.', $limpo);

        // Se tiver pelo menos subdominio + dominio + tld (ex: empresa.site.com ou empresa.ne4x-framework.test)
        if (count($partes) >= 2) {
            $candidato = $partes[0];

            if (!in_array($candidato, self::SUBDOMINIOS_RESERVADOS, true) && count($partes) >= 3) {
                return $candidato;
            }

            // Tratamento especial para domínios locais do Herd: empresa.test
            if (count($partes) === 2 && $partes[1] === 'test' && $partes[0] !== 'ne4x-framework') {
                return $partes[0];
            }
        }

        return null;
    }
}
