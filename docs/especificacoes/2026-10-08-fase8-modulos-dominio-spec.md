# Especificação Técnica: Módulos de Domínio e Multi-Tenancy (Fase 8)

- **Identificador:** `SPEC-mod-dominio-fase8`
- **Data:** 2026-10-08
- **Status:** Aprovado (Abordagem 1)
- **Autor:** Antigravity AI & Arquiteto Núcleo PHP
- **Alvo:** ne4x-framework (PHP 8.3+)

---

## 1. Objetivo & Visão Geral

Projetar e implementar a arquitetura modular de domínio do **ne4x-framework**, expandindo os conceitos de negócio mapeados no acervo `origem/` (SaaS, CRM, ERP, CMS, IA e Trader). 

A fundação é orientada a **Multi-Tenancy por Esquema Compartilhado (Shared-Schema com Coluna Discriminadora `id_tenant`)**, provendo isolamento estrito de dados, prevenção nativa contra vazamento cross-tenant (*Cross-Tenant Data Leakage*), verificação de limites de planos por locatário, e baixo consumo de memória (< 3.0 MB de RAM por ciclo HTTP).

---

## 2. Mapa de Capacidades (Capability Map)

| Módulo ID | Namespace | Responsabilidade | Dependências |
| :--- | :--- | :--- | :--- |
| `mod-saas` | `Nucleo\Modulos\Saas` | Gestão de Tenants, Planos, Limites de Recursos e Isolamento PDO | `Nucleo\Banco`, `Nucleo\Http` |
| `mod-crm` | `Nucleo\Modulos\Crm` | Contatos, Clientes, Leads, Oportunidades e Funil de Vendas (Pipeline) | `mod-saas` |
| `mod-erp` | `Nucleo\Modulos\Erp` | Catálogo de Produtos, Unidades e Movimentação de Estoque (Kardex) | `mod-saas` |
| `mod-cms` | `Nucleo\Modulos\Cms` | Artigos, Categorias, Slugs Únicos e Publicações | `mod-saas` |
| `mod-ia` | `Nucleo\Modulos\Ia` | Sessões de Conversação, Mensagens de Chat e Contexto de Agente | `mod-saas` |
| `mod-trader` | `Nucleo\Modulos\Trader` | Ativos Financeiros, Séries Históricas de Candles e Indicadores (SMA) | `mod-saas` |

---

## 3. Arquitetura de Multi-Tenancy (`mod-saas`)

### 3.1 Identificação e Resolução do Tenant
O `ResolvedorTenant` extrai a identidade do locatário a partir de:
1. **Subdomínio:** Ex: `empresa1.ne4x-framework.test` ou `empresa1.meusite.com`.
2. **Header HTTP:** `X-Tenant-ID` ou `X-Empresa-Slug` (ideal para chamadas de API e testes).
3. **Parâmetro de Consulta / Rota:** `?tenant=empresa1`.
4. **Modo Administrador Global:** Permite ignorar o escopo do tenant em tarefas de manutenção do sistema.

### 3.2 Isolamento de Dados via `RepositorioTenantBase`
A classe abstrata `RepositorioTenantBase extends RepositorioBase` garante que:
- Toda operação de leitura (`listar`, `buscarPorId`, `buscarUm`) anexa automaticamente a condição `AND id_tenant = :id_tenant`.
- Toda inserção (`inserir`) injeta o `id_tenant` ativo nos dados tratados antes de gravar no banco.
- Toda atualização (`atualizar`) e exclusão (`excluir`, `exclusaoLogica`) valida explicitamente o `id_tenant`, impedindo que uma empresa altere ou remova registros de outra.

### 3.3 Gestão de Planos & Limites
- **Planos Disponíveis:** `Gratuito` (1 usuário, 10 produtos), `Profissional` (5 usuários, 100 produtos), `Corporativo` (ilimitado).
- **Serviço de Verificação:** `VerificadorLimitesSaas` intercepta operações críticas e lança `ExcecaoLimiteTenant` caso a empresa atinja seu teto.

---

## 4. Estrutura de Arquivos no Framework

```text
nucleo_framework/
├── Modulos/
│   ├── Saas/
│   │   ├── ContextoTenant.php
│   │   ├── ResolvedorTenant.php
│   │   ├── RepositorioTenantBase.php
│   │   ├── Modelos/
│   │   │   ├── Tenant.php
│   │   │   └── Plano.php
│   │   ├── Repositorios/
│   │   │   ├── RepositorioTenants.php
│   │   │   └── RepositorioPlanos.php
│   │   ├── Servicos/
│   │   │   └── VerificadorLimitesSaas.php
│   │   └── Controladores/
│   │       └── ControladorTenant.php
│   ├── Crm/
│   │   ├── Modelos/
│   │   │   ├── Contato.php
│   │   │   └── Negocio.php
│   │   ├── Repositorios/
│   │   │   ├── RepositorioContatos.php
│   │   │   └── RepositorioNegocios.php
│   │   ├── Servicos/
│   │   │   └── ServicoPipelineVendas.php
│   │   └── Controladores/
│   │       └── ControladorCrm.php
│   ├── Erp/
│   │   ├── Modelos/
│   │   │   ├── Produto.php
│   │   │   └── MovimentacaoEstoque.php
│   │   ├── Repositorios/
│   │   │   ├── RepositorioProdutos.php
│   │   │   └── RepositorioEstoque.php
│   │   ├── Servicos/
│   │   │   └── ServicoEstoque.php
│   │   └── Controladores/
│   │       └── ControladorErp.php
│   ├── Cms/
│   │   ├── Modelos/
│   │   │   ├── Artigo.php
│   │   │   └── Categoria.php
│   │   ├── Repositorios/
│   │   │   ├── RepositorioArtigos.php
│   │   │   └── RepositorioCategorias.php
│   │   ├── Servicos/
│   │   │   └── ServicoPublicacao.php
│   │   └── Controladores/
│   │       └── ControladorCms.php
│   ├── Ia/
│   │   ├── Modelos/
│   │   │   ├── SessaoChat.php
│   │   │   └── MensagemChat.php
│   │   ├── Repositorios/
│   │   │   └── RepositorioChat.php
│   │   ├── Servicos/
│   │   │   └── ServicoAgenteCognitivo.php
│   │   └── Controladores/
│   │       └── ControladorIa.php
│   └── Trader/
│       ├── Modelos/
│       │   ├── Ativo.php
│       │   └── Candle.php
│       ├── Repositorios/
│       │   └── RepositorioTrader.php
│       ├── Servicos/
│       │   └── ServicoAnaliseGrafica.php
│       └── Controladores/
│           └── ControladorTrader.php
```

---

## 5. Convenções de Código e Segurança

1. **Tipagem Estrita:** Todos os arquivos contêm `declare(strict_types=1);`.
2. **Nomenclatura PT-BR:** Classes, métodos e propriedades 100% em português claro e expressivo.
3. **Prevenção de Injeção SQL:** 100% das consultas utilizam Prepared Statements PDO vinculados via tokens.
4. **Anti-Mass-Assignment:** Nenhuma entidade aceita colunas arbitrárias sem estar listada em `$camposPermitidos`.
5. **Anti-FOUC & Escapamento:** Saídas HTML escapadas via `htmlspecialchars()`.

---

## 6. Critérios de Sucesso e Verificação

- [x] O autoloader nativo carrega todas as classes `Nucleo\Modulos\*` sem composer em runtime.
- [x] Teste de isolamento comprova que o `Tenant A` **nunca** acessa contatos, produtos, artigos ou dados do `Tenant B`.
- [x] Teste de limites bloqueia inserções quando o plano estiver saturado.
- [x] Teste dos 6 módulos passa com 100% de sucesso.
- [x] Suíte consolidada (`php testes/executar_todos.php`) roda com pico de memória inferior a 4.0 MB (alvo de ~2.0 MB).
- [x] Manual do desenvolvedor júnior atualizado com o guia de criação de módulos (`07_modulos_de_dominio.md`).
