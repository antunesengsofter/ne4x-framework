<?php

declare(strict_types=1);

// Cache gerado automaticamente pelo RegistroFerramentasIa (O(1) OPcache)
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
);
