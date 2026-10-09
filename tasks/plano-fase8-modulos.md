# Plano de Implementação: Fase 8 — Módulos de Domínio & Multi-Tenancy

- **Documento de Referência:** `docs/especificacoes/2026-10-08-fase8-modulos-dominio-spec.md`
- **Data de Início:** 2026-10-08
- **Meta:** Implementar e validar a expansão dos 6 módulos de negócio (SaaS, CRM, ERP, CMS, IA, Trader) mantendo isolamento de tenant e memória < 3.0 MB.

---

## Fases de Execução

### 1. Fundação Multi-Tenant (`mod-saas`)
- [ ] **Tarefa 1.1:** Criar `ContextoTenant` e `ResolvedorTenant` para identificação de locatário O(1) via Header, Subdomínio e Parâmetro.
- [ ] **Tarefa 1.2:** Criar `RepositorioTenantBase` herdando de `RepositorioBase` com injeção de filtro `id_tenant` em todas as operações de banco.
- [ ] **Tarefa 1.3:** Criar modelos e repositórios de `Tenant` e `Plano`.
- [ ] **Tarefa 1.4:** Criar `VerificadorLimitesSaas` e `ControladorTenant`.

### 2. Módulo CRM (`mod-crm`)
- [ ] **Tarefa 2.1:** Criar entidades `Contato` e `Negocio`.
- [ ] **Tarefa 2.2:** Criar `RepositorioContatos` e `RepositorioNegocios` estendendo `RepositorioTenantBase`.
- [ ] **Tarefa 2.3:** Criar `ServicoPipelineVendas` e `ControladorCrm`.

### 3. Módulo ERP (`mod-erp`)
- [ ] **Tarefa 3.1:** Criar entidades `Produto` e `MovimentacaoEstoque`.
- [ ] **Tarefa 3.2:** Criar `RepositorioProdutos` e `RepositorioEstoque` estendendo `RepositorioTenantBase`.
- [ ] **Tarefa 3.3:** Criar `ServicoEstoque` (entradas, saídas e Kardex) e `ControladorErp`.

### 4. Módulo CMS (`mod-cms`)
- [ ] **Tarefa 4.1:** Criar entidades `Artigo` e `Categoria`.
- [ ] **Tarefa 4.2:** Criar `RepositorioArtigos` e `RepositorioCategorias` estendendo `RepositorioTenantBase`.
- [ ] **Tarefa 4.3:** Criar `ServicoPublicacao` com proteção XSS e `ControladorCms`.

### 5. Módulo IA (`mod-ia`)
- [ ] **Tarefa 5.1:** Criar entidades `SessaoChat` e `MensagemChat`.
- [ ] **Tarefa 5.2:** Criar `RepositorioChat` estendendo `RepositorioTenantBase`.
- [ ] **Tarefa 5.3:** Criar `ServicoAgenteCognitivo` (janela de contexto, prompts) e `ControladorIa`.

### 6. Módulo Trader (`mod-trader`)
- [ ] **Tarefa 6.1:** Criar entidades `Ativo` e `Candle`.
- [ ] **Tarefa 6.2:** Criar `RepositorioTrader` estendendo `RepositorioTenantBase`.
- [ ] **Tarefa 6.3:** Criar `ServicoAnaliseGrafica` (agregação e média móvel simples SMA) e `ControladorTrader`.

### 7. Roteamento & Suíte de Testes
- [ ] **Tarefa 7.1:** Mapear rotas dos 6 módulos no `public_html/api_app/index.php`.
- [ ] **Tarefa 7.2:** Criar suíte automatizada `testes/teste_modulos_dominio.php` cobrindo isolamento cross-tenant e fluxos de negócio.
- [ ] **Tarefa 7.3:** Integrar a nova suíte no consolidado `testes/executar_todos.php` e validar 100% de sucesso com RAM < 4.0 MB.

### 8. Documentação
- [ ] **Tarefa 8.1:** Criar `docs/manual/07_modulos_de_dominio.md` no Manual do Desenvolvedor Júnior.
- [ ] **Tarefa 8.2:** Atualizar `project_context.md` e `README.md`.
