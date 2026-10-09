# Plano de Implementação: Upgrades Cirúrgicos de Ponta a Ponta

- **Referência:** `docs/especificacoes/2026-10-09-upgrades-cirurgicos-funcionais-spec.md`
- **Data:** 2026-10-09
- **Status:** Em Execução

---

## Lista de Tarefas Ordenadas

1. [x] **Fase 1: Aliases de Compatibilidade e Métodos de Conveniência no Núcleo**
   - [x] 1.1 Atualizar `nucleo_framework/Http/Roteador.php` com métodos `get()`, `post()`, `put()`, `delete()`, `patch()` e fábrica estática `instancia()`.
   - [x] 1.2 Atualizar `nucleo_framework/Banco/ConexaoBanco.php` com alias `instancia()`.
   - [x] 1.3 Atualizar `nucleo_framework/inicializador.php` para mapear `Nucleo\Dados\*` para `Nucleo\Banco\*`.
   - [x] 1.4 Atualizar `nucleo_framework/Integracao/ClienteCmsHttp.php` com método `solicitar()`.

2. [x] **Fase 2: Persistência Real de Webhooks no MySQL**
   - [x] 2.1 Criar `nucleo_framework/Integracao/RepositorioEventosCms.php` com métodos de inserção e listagem em `eventos_cms`.
   - [x] 2.2 Atualizar `nucleo_framework/Aplicacao/Controladores/ControladorWebhookCms.php` para salvar eventos recebidos e prover endpoint `GET` de documentação.
   - [x] 2.3 Atualizar `nucleo_framework/Configuracao/rotas.php` registrando `GET /api/webhooks/cms`.

3. [x] **Fase 3: Dashboard Web e Navegação Consistente**
   - [x] 3.1 Atualizar `nucleo_framework/Visao/Telas/layouts/principal.visao.php` removendo prefixo `/api_app/` e adicionando navegação para os módulos corporativos.
   - [x] 3.2 Atualizar `nucleo_framework/Aplicacao/Controladores/ControladorDashboard.php` para buscar eventos reais no MySQL e métricas dos 6 módulos de domínio.
   - [x] 3.3 Atualizar `nucleo_framework/Visao/Telas/dashboard/inicio.visao.php` exibindo métricas reais e painel de status dos módulos de domínio.

4. [x] **Fase 4: Conector do Agente Cognitivo de IA (Gemini REST com Fallback)**
   - [x] 4.1 Atualizar `nucleo_framework/Modulos/Ia/Servicos/ServicoAgenteCognitivo.php` para integrar chamada cURL ao Gemini caso `GEMINI_API_KEY` esteja presente.

5. [x] **Fase 5: Sincronização dos Manuais do Desenvolvedor Júnior**
   - [x] 5.1 Atualizar `docs/manual/03_rotas_controladores_e_templates.md`.
   - [x] 5.2 Atualizar `docs/manual/04_banco_de_dados_pdo_seguro.md`.
   - [x] 5.3 Atualizar `docs/manual/06_integracao_cms_e_webhooks.md`.
   - [x] 5.4 Atualizar `docs/manual/08_tutorial_hands_on_primeira_feature.md`.

6. [x] **Fase 6: Validação Consolidada, Testes e Sincronização Git**
   - [x] 6.1 Executar a suíte de testes (`php testes/executar_todos.php`) e testar requisições HTTP (`/`, `/api/status`, `/api/webhooks/cms`).
   - [x] 6.2 Commit semântico e push para o repositório remoto (`origin/main`).
