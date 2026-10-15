# Especificação Técnica — Ne4x IA Gateway Unificado & Streaming SSE Nativo

## 1. Visão Geral e Objetivos

O **Ne4x IA Gateway** transforma o `ne4x-framework` em uma plataforma corporativa *AI-First*, permitindo que módulos internos (CRM, ERP, CMS, Trader, SaaS) e aplicações externas consumam provedores de inteligência artificial de forma padronizada, segura e com custo de infraestrutura previsível.

### Objetivos Primários:
1. **Roteamento Inteligente e Multi-Provedor:** Suportar modelo no formato unificado `provedor/modelo` (ex.: `google/gemini-2.5-flash`, `openai/gpt-4o-mini`, `anthropic/claude-3-5-sonnet`), desacoplando as aplicações dos detalhes de cada API.
2. **Streaming em Tempo Real com Generators (`yield`):** Transmissão Server-Sent Events (SSE) pacote a pacote utilizando `curl_multi` e `yield` do PHP 8.2+, contornando timeouts (`max_execution_time`) e represamento de buffer em servidores LiteSpeed, Apache e CloudLinux sem estourar o limite de memória.
3. **Governança Multi-Tenant e Tarifação de Tokens:** Integração direta com `ContextoTenant` e `VerificadorLimitesSaas`, bloqueando locatários que excedam a cota de tokens contratada antes de realizar a chamada externa.
4. **Dupla Interface de Consumo:**
   - **Interna (PHP):** Injeção direta da classe `ServicoGatewayIa` dentro dos módulos de negócio.
   - **Externa (HTTP API):** Endpoint padrão `/v1/chat/completions` (compatível com a API da OpenAI) protegido por chave corporativa (`NE4X_INTERNAL_API_KEY`).
5. **Zero Dependências de Runtime:** 100% PHP nativo (`ext-curl`, `PDO`, `Generator`), mantendo o consumo de memória `< 4.0 MB` (repouso típico: 2.0 MB).

---

## 2. Decisões Arquiteturais (ADR-008)

- **ADR-008.1 — Formato de Identificação de Modelos:** Adoção da convenção `fornecedor/modelo` (inspirada no Lovable AI Gateway e OpenRouter), permitindo alternância entre fornecedores sem alteração no código cliente.
- **ADR-008.2 — Desativação de Buffering em Hospedagem Compartilhada:** Envio mandatório dos cabeçalhos `X-Accel-Buffering: no`, `Content-Encoding: none` e descarregamento explícito via `ob_implicit_flush(true)` com envio inicial de 2 KB de comentário SSE para abrir o canal TCP imediatamente.
- **ADR-008.3 — Interrupção Ativa do cURL na Desconexão:** Monitoramento contínuo de `connection_aborted() === 1` na closure do `CURLOPT_WRITEFUNCTION`, interrompendo imediatamente o tráfego e o consumo de tokens caso o usuário feche a aba ou cancele a requisição.
- **ADR-008.4 — Autenticação em Tempo Constante:** Validação de tokens corporativos com `hash_equals()` para neutralizar vulnerabilidades de timing attack.
- **ADR-008.5 — Fallback Cognitivo Seguro:** Disponibilização de resposta sintética quando nenhuma credencial externa estiver presente, garantindo funcionamento dos testes e pipelines locais mesmo sem acesso à internet.

---

## 3. Topologia dos Componentes

```
[Requisição Externa HTTP]                [Chamada Interna PHP]
       │                                         │
       ▼                                         ▼
[ControladorIa.php] ───────────────► [ServicoGatewayIa.php]
                                                 │
                   ┌─────────────────────────────┼─────────────────────────────┐
                   ▼                             ▼                             ▼
         [ContextoTenant]             [ClienteStreamIa]               [RepositorioChat]
        [VerificadorSaas]                        │                            (PDO)
     (Governança & Cotas)                        ▼
                                         [EmissorSse.php]
                                                 │
                                                 ▼
                                     [Provedores de IA Externos]
                                     (OpenAI / Gemini / Anthropic)
```

---

## 4. Matriz de Entregáveis e Contratos

| Arquivo | Namespace | Responsabilidade |
| :--- | :--- | :--- |
| `nucleo_framework/Configuracao/ia.php` | N/A | Dicionário de configuração de credenciais, provedores, tempos limites e cotas. |
| `nucleo_framework/Integracao/ClienteStreamIa.php` | `Nucleo\Integracao` | Cliente cURL SSE não-bloqueante com `yield` e recomposição de pacotes TCP fragmentados. |
| `nucleo_framework/Http/EmissorSse.php` | `Nucleo\Http` | Emissor HTTP SSE com desativação de buffer LiteSpeed e flush implícito. |
| `nucleo_framework/Modulos/Saas/Modelos/Plano.php` | `Nucleo\Modulos\Saas\Modelos` | Adição da propriedade `$limiteTokensIa` no plano SaaS. |
| `nucleo_framework/Modulos/Saas/Servicos/VerificadorLimitesSaas.php` | `Nucleo\Modulos\Saas\Servicos` | Verificação do teto de consumo de tokens do plano do locatário ativo. |
| `nucleo_framework/Modulos/Ia/Servicos/ServicoGatewayIa.php` | `Nucleo\Modulos\Ia\Servicos` | Motor do gateway: autenticação, roteamento `provedor/modelo`, validação de cotas e log. |
| `nucleo_framework/Modulos/Ia/Controladores/ControladorIa.php` | `Nucleo\Modulos\Ia\Controladores` | Endpoints `/v1/chat/completions` (síncrono e streaming) e `/v1/health`. |
| `nucleo_framework/Configuracao/rotas.php` | N/A | Registro declarativo das novas rotas do gateway. |
| `testes/teste_gateway_ia.php` | N/A | Suíte completa de testes automatizados com validação de RAM (< 4.0 MB). |

---

## 5. Critérios de Aceite e Verificação

1. **Zero Dependências Externas:** Nenhuma biblioteca externa via Composer deve ser utilizada.
2. **Consumo de Memória:** O pico de alocação de memória durante chamadas síncronas e com streaming deve permanecer `< 4.0 MB`.
3. **Compatibilidade de API:** O endpoint `/v1/chat/completions` deve aceitar payloads no formato da especificação OpenAI (`model`, `messages`, `temperature`, `stream`).
4. **Streaming SSE Íntegro:** Quando `stream: true`, os eventos devem ser emitidos no formato `data: {"choices":[{"delta":{"content":"..."}}]}\n\n`, finalizando com `data: [DONE]\n\n`.
5. **Bloqueio por Limite de Cotas:** Se o consumo de tokens exceder o plano do tenant, deve retornar `429 Too Many Requests` ou lançar `ExcecaoLimiteTenant`.
6. **Suíte de Testes Aprovada:** `php testes/teste_gateway_ia.php` deve passar com 100% de sucesso.
