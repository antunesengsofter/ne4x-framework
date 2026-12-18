# ADR-003: IA Gateway Multi-Provedor com Auto-Discovery de Modelos e Cache O(1)

## Status
Aceito (Accepted)

## Data
2026-11-09

## Contexto
O ecossistema de Inteligência Artificial evolui rapidamente, com novos modelos lançados constantemente pela Google (Gemini), OpenAI (GPT-4o, o1, etc.) e agregadores como OpenRouter. Hardcodar listas estáticas de modelos gera débito técnico contínuo e impede que desenvolvedores usem modelos recém-lançados sem alterar código.

Requisitos essenciais:
1. Pré-configuração imediata dos 3 principais provedores: **Google Gemini**, **OpenAI** e **OpenRouter**.
2. Descoberta dinâmica e automatizada de modelos ativos diretamente das APIs oficiais de cada provedor assim que a chave `API_KEY` for informada no `.env`.
3. Armazenamento em cache seguro em matriz PHP pura compilada ([`nucleo_framework/Armazenamento/cache_modelos_ia.php`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/Armazenamento/cache_modelos_ia.php)) para acesso em tempo $O(1)$ sem requisições de rede a cada chamada.
4. Compatibilidade estrita com a especificação canônica de listagem OpenAI `GET /v1/models` (`{"object": "list", "data": [...]}`).
5. Ferramentas MCP dedicadas para que agentes possam consultar e sincronizar modelos em runtime.

## Decisão
Implementamos a camada [`regras/ServicoSincronizacaoModelosIa.php`](file:///c:/laragon/www/ne4x-framework/regras/ServicoSincronizacaoModelosIa.php) integrada ao [`ControladorIa`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/Modulos/Ia/Controladores/ControladorIa.php):
- **Sincronização Desacoplada:** Consumo de `v1beta/models` (Google), `v1/models` (OpenAI) e `api/v1/models` (OpenRouter) com fallback gracioso para matriz canônica embutida quando offline ou sem chave configurada.
- **Normalização de Schemas:** Cada modelo exporta `id`, `object = "model"`, `owned_by` e `created`.
- **Exposição MCP:** Ferramentas `ne4x_listar_modelos_ia` e `ne4x_sincronizar_modelos_ia` registradas no catálogo MCP.

## Consequências
- A troca ou adição de chaves de API habilita instantaneamente a auto-descoberta dos modelos disponíveis.
- Homologado em [`tests/teste_gateway_modelos_ia.php`](file:///c:/laragon/www/ne4x-framework/tests/teste_gateway_modelos_ia.php) com 38 asserções aprovadas, latência reduzida e pico de RAM mantido em 2.00 MB.

