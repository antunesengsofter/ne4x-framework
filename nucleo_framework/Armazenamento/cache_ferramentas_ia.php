<?php

declare(strict_types=1);

return array (
  'erp_resumo_financeiro_estoque' => 
  array (
    'nome' => 'erp_resumo_financeiro_estoque',
    'descricao' => 'Calcula o resumo financeiro, total de peças e valoração do estoque de produtos no ERP.',
    'modulo' => 'erp',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Modulos\\Erp\\Servicos\\ServicoEstoque',
    'metodo' => 'calcularResumoFinanceiroEstoque',
    'requer_tenant_id' => false,
    'parametros_ordem' => 
    array (
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
      ),
    ),
  ),
  'erp_consultar_produto_sku' => 
  array (
    'nome' => 'erp_consultar_produto_sku',
    'descricao' => 'Consulta detalhes, saldo de estoque atual e preço de venda de um produto através do seu código SKU.',
    'modulo' => 'erp',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Modulos\\Erp\\Servicos\\ServicoEstoque',
    'metodo' => 'consultarProdutoPorSku',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
      1 => 
      array (
        'nome' => 'sku',
        'tipo_php' => 'string',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'sku' => 
        array (
          'type' => 'string',
          'description' => 'Código SKU do produto (ex: PRD-100)',
        ),
      ),
      'required' => 
      array (
        0 => 'sku',
      ),
    ),
  ),
  'crm_consultar_assinatura' => 
  array (
    'nome' => 'crm_consultar_assinatura',
    'descricao' => 'Consulta os detalhes, valor mensal, dia de vencimento, cliente e situação de um contrato de assinatura recorrente no CRM.',
    'modulo' => 'crm',
    'somente_leitura' => true,
    'classe' => 'Regras\\ServicoAssinaturasRecorrentes',
    'metodo' => 'consultarAssinatura',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
      1 => 
      array (
        'nome' => 'idAssinatura',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'idAssinatura' => 
        array (
          'type' => 'integer',
          'description' => 'Identificador numérico único da assinatura a consultar',
        ),
      ),
      'required' => 
      array (
        0 => 'idAssinatura',
      ),
    ),
  ),
  'crm_gerar_cobranca_pix_assinatura' => 
  array (
    'nome' => 'crm_gerar_cobranca_pix_assinatura',
    'descricao' => 'Emite o código PIX Copia-e-Cola padrão BACEN para uma assinatura ativa no CRM e persiste o código da fatura.',
    'modulo' => 'crm',
    'somente_leitura' => false,
    'classe' => 'Regras\\ServicoAssinaturasRecorrentes',
    'metodo' => 'gerarCobrancaPixIa',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
      1 => 
      array (
        'nome' => 'idAssinatura',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
      2 => 
      array (
        'nome' => 'chavePix',
        'tipo_php' => 'string',
        'obrigatorio' => false,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'idAssinatura' => 
        array (
          'type' => 'integer',
          'description' => 'Identificador numérico da assinatura ativa',
        ),
        'chavePix' => 
        array (
          'type' => 'string',
          'description' => 'Chave PIX do recebedor (opcional, usa a chave cadastrada na assinatura se omitida)',
        ),
      ),
      'required' => 
      array (
        0 => 'idAssinatura',
      ),
    ),
  ),
  'ne4x_obter_info_sistema' => 
  array (
    'nome' => 'ne4x_obter_info_sistema',
    'descricao' => 'Retorna informações do ambiente de execução do ne4x-framework, incluindo versão do PHP, extensões ativas, limites e consumo de memória RAM, versão do MySQL InnoDB e contexto do tenant.',
    'modulo' => 'sistema',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'obterInfoSistema',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
      ),
    ),
  ),
  'ne4x_listar_rotas' => 
  array (
    'nome' => 'ne4x_listar_rotas',
    'descricao' => 'Lista todas as rotas HTTP registradas no roteador do framework (estáticas e dinâmicas), controladores vinculados e métodos aceitos.',
    'modulo' => 'sistema',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'listarRotas',
    'requer_tenant_id' => false,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'filtroMetodo',
        'tipo_php' => 'string',
        'obrigatorio' => false,
        'padrao' => '',
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'filtroMetodo' => 
        array (
          'type' => 'string',
          'description' => 'Filtro opcional por método HTTP (ex: GET, POST, DELETE)',
        ),
      ),
    ),
  ),
  'ne4x_obter_logs_auditoria' => 
  array (
    'nome' => 'ne4x_obter_logs_auditoria',
    'descricao' => 'Lê as últimas linhas do arquivo de log de auditoria e erros do framework (historico_sistema.log) para diagnóstico de incidentes.',
    'modulo' => 'sistema',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'obterLogsAuditoria',
    'requer_tenant_id' => false,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'limiteLinhas',
        'tipo_php' => 'int',
        'obrigatorio' => false,
        'padrao' => 50,
      ),
      1 => 
      array (
        'nome' => 'filtroNivel',
        'tipo_php' => 'string',
        'obrigatorio' => false,
        'padrao' => '',
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'limiteLinhas' => 
        array (
          'type' => 'integer',
          'description' => 'Quantidade máxima de linhas recentes a retornar (padrão 50)',
        ),
        'filtroNivel' => 
        array (
          'type' => 'string',
          'description' => 'Filtro textual opcional (ex: ERRO, ALERTA, INFO)',
        ),
      ),
    ),
  ),
  'ne4x_listar_modelos_ia' => 
  array (
    'nome' => 'ne4x_listar_modelos_ia',
    'descricao' => 'Lista todos os modelos de IA disponíveis no gateway (Google Gemini, OpenAI, OpenRouter), com limites de contexto e status ativo.',
    'modulo' => 'ia',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'listarModelosIa',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'provedor',
        'tipo_php' => 'string',
        'obrigatorio' => false,
        'padrao' => '',
      ),
      1 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'provedor' => 
        array (
          'type' => 'string',
          'description' => 'Filtro opcional pelo provedor (ex: google, openai, openrouter)',
        ),
      ),
    ),
  ),
  'ne4x_sincronizar_modelos_ia' => 
  array (
    'nome' => 'ne4x_sincronizar_modelos_ia',
    'descricao' => 'Dispara a sincronização dinâmica do catálogo de modelos de IA com as APIs externas (Google, OpenAI, OpenRouter) e atualiza o cache compilado O(1).',
    'modulo' => 'ia',
    'somente_leitura' => false,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'sincronizarModelosIa',
    'requer_tenant_id' => true,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tenantId',
        'tipo_php' => 'int',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
      ),
    ),
  ),
  'ne4x_obter_schema_banco' => 
  array (
    'nome' => 'ne4x_obter_schema_banco',
    'descricao' => 'Inspeciona o banco MySQL InnoDB em tempo real retornando tabelas existentes ou colunas, tipos de dados, chaves primárias e constraints de uma tabela específica.',
    'modulo' => 'sistema',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'obterSchemaBanco',
    'requer_tenant_id' => false,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'tabela',
        'tipo_php' => 'string',
        'obrigatorio' => false,
        'padrao' => '',
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'tabela' => 
        array (
          'type' => 'string',
          'description' => 'Nome da tabela para detalhamento (deixe vazio para listar todas as tabelas)',
        ),
      ),
    ),
  ),
  'ne4x_consultar_banco_leitura' => 
  array (
    'nome' => 'ne4x_consultar_banco_leitura',
    'descricao' => 'Executa consulta somente-leitura (SELECT, SHOW, EXPLAIN, DESCRIBE) no MySQL com mascaramento automático de credenciais e proteção transacional contra escrita.',
    'modulo' => 'sistema',
    'somente_leitura' => true,
    'classe' => 'Nucleo\\Mcp\\Ferramentas\\FerramentasIntrospeccaoSistema',
    'metodo' => 'consultarBancoLeitura',
    'requer_tenant_id' => false,
    'parametros_ordem' => 
    array (
      0 => 
      array (
        'nome' => 'querySql',
        'tipo_php' => 'string',
        'obrigatorio' => true,
        'padrao' => NULL,
      ),
      1 => 
      array (
        'nome' => 'limite',
        'tipo_php' => 'int',
        'obrigatorio' => false,
        'padrao' => 50,
      ),
    ),
    'schema_json' => 
    array (
      'type' => 'object',
      'properties' => 
      array (
        'querySql' => 
        array (
          'type' => 'string',
          'description' => 'Instrução SQL de leitura a ser executada',
        ),
        'limite' => 
        array (
          'type' => 'integer',
          'description' => 'Limite máximo de linhas a retornar (padrão 50, máx 100)',
        ),
      ),
      'required' => 
      array (
        0 => 'querySql',
      ),
    ),
  ),
);
