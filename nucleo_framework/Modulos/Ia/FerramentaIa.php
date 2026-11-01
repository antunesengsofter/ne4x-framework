<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Ia;

use Attribute;

/**
 * Atributo PHP 8.2+ para declarar métodos de domínio (CRM, ERP, CMS, Trader, SaaS)
 * como Ferramentas invocáveis por Agentes de IA (Tool Calling / Function Calling / MCP Tools).
 *
 * O método anotado tem sua assinatura compilada uma única vez para array estático
 * em cache (OPcache), garantindo resolução e despacho em O(1) sem peso de Reflection em produção.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class FerramentaIa
{
    /**
     * @param string                $nome                 Nome único da ferramenta (ex: 'erp_consultar_estoque')
     * @param string                $descricao            Instrução clara para o LLM sobre o que a função faz
     * @param string                $modulo               Módulo proprietário ('crm', 'erp', 'cms', 'trader', 'saas', 'ia')
     * @param array<string, string> $descricoesParametros Mapa [nomeParametro => descricaoSemantica]
     * @param bool                  $somenteLeitura       True se apenas consulta dados; False se altera estado no banco
     */
    public function __construct(
        public readonly string $nome,
        public readonly string $descricao,
        public readonly string $modulo = 'geral',
        public readonly array $descricoesParametros = [],
        public readonly bool $somenteLeitura = true
    ) {
    }
}
