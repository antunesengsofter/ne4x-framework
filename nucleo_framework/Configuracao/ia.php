<?php

declare(strict_types=1);

/**
 * Configuração Central do Ne4x IA Gateway.
 * 
 * Centraliza credenciais de fornecedores externos de IA, chaves internas de autenticação,
 * modelos padrão e regras de governança e cotas por Tenant.
 */

return [
    // 1. Chave Corporativa Interna para autenticar sistemas e chamadas externas no Gateway
    'chave_interna' => getenv('NE4X_INTERNAL_API_KEY') ?: 'ne4x_segredo_corporativo_2026',

    // 2. Modelo padrão unificado no formato 'fornecedor/modelo' (estilo Lovable / OpenRouter)
    'modelo_padrao' => 'google/gemini-2.5-flash',

    // 3. Parâmetros de inferência padrão
    'temperatura_padrao' => 0.7,
    'max_tokens_padrao' => 2048,

    // 4. Tempo limite (em segundos) para conexões e streaming HTTP
    'tempo_limite' => 60,
    'tempo_limite_inatividade_stream' => 45,

    // 5. Caminho de auditoria e telemetria de consumo de tokens
    'caminho_log' => dirname(__DIR__) . '/Armazenamento/Logs/gateway_ia.log',

    // 6. Catálogo de Fornecedores Externos Conectados (Pré-Configurados para Gemini, OpenAI e OpenRouter)
    'fornecedores' => [
        'google' => [
            'nome' => 'Google Gemini (OpenAI Endpoint)',
            'chave_api' => getenv('GEMINI_API_KEY') ?: '',
            // O Google Gemini disponibiliza compatibilidade direta com a especificação da OpenAI
            'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
            'endpoint_modelos' => 'https://generativelanguage.googleapis.com/v1beta/models',
            'protocolo' => 'openai',
            'modelos_disponiveis' => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-1.5-pro'],
            'modelos_padrao' => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-1.5-pro'],
        ],
        'openai' => [
            'nome' => 'OpenAI',
            'chave_api' => getenv('OPENAI_API_KEY') ?: '',
            'endpoint' => 'https://api.openai.com/v1/chat/completions',
            'endpoint_modelos' => 'https://api.openai.com/v1/models',
            'protocolo' => 'openai',
            'modelos_disponiveis' => ['gpt-4o', 'gpt-4o-mini', 'o1', 'o1-mini', 'o3-mini', 'chatgpt-4o-latest'],
            'modelos_padrao' => ['gpt-4o', 'gpt-4o-mini', 'o1', 'o1-mini', 'o3-mini', 'chatgpt-4o-latest'],
        ],
        'openrouter' => [
            'nome' => 'OpenRouter',
            'chave_api' => getenv('OPENROUTER_API_KEY') ?: '',
            'endpoint' => 'https://openrouter.ai/api/v1/chat/completions',
            'endpoint_modelos' => 'https://openrouter.ai/api/v1/models',
            'protocolo' => 'openai',
            'modelos_disponiveis' => ['deepseek/deepseek-r1', 'deepseek/deepseek-chat', 'meta-llama/llama-3.3-70b-instruct', 'anthropic/claude-3.5-sonnet', 'google/gemini-2.5-flash'],
            'modelos_padrao' => ['deepseek/deepseek-r1', 'deepseek/deepseek-chat', 'meta-llama/llama-3.3-70b-instruct', 'anthropic/claude-3.5-sonnet', 'google/gemini-2.5-flash'],
        ],
        'anthropic' => [
            'nome' => 'Anthropic Claude',
            'chave_api' => getenv('ANTHROPIC_API_KEY') ?: '',
            'endpoint' => 'https://api.anthropic.com/v1/messages',
            'endpoint_modelos' => 'https://api.anthropic.com/v1/models',
            'protocolo' => 'anthropic',
            'modelos_disponiveis' => ['claude-3-5-sonnet-20241022', 'claude-3-5-haiku-20241022'],
            'modelos_padrao' => ['claude-3-5-sonnet-20241022', 'claude-3-5-haiku-20241022'],
        ],
        'groq' => [
            'nome' => 'Groq Cloud (Fast LPU)',
            'chave_api' => getenv('GROQ_API_KEY') ?: '',
            'endpoint' => 'https://api.groq.com/openai/v1/chat/completions',
            'endpoint_modelos' => 'https://api.groq.com/openai/v1/models',
            'protocolo' => 'openai',
            'modelos_disponiveis' => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'mixtral-8x7b-32768'],
            'modelos_padrao' => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'mixtral-8x7b-32768'],
        ],
    ],

    // 7. Governança e Tarifação SaaS Multi-Tenant
    'saas' => [
        'modulo_obrigatorio' => 'ia',
        'limite_padrao_tokens_mensal' => 50000,
        'debito_automatico_tokens' => true,
    ],
];
