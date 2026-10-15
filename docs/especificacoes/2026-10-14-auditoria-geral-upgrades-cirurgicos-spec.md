# Especificação Técnica — Auditoria Geral e Upgrades Cirúrgicos de Operação

**Identificador:** `SPEC-auditoria-geral-upgrades-2026-10-14`  
**Data:** 14 de Outubro de 2026  
**Status:** Aprovado  
**Alvo:** ne4x-framework (PHP 8.2+ / MySQL 8.4+ InnoDB / Laravel Herd / cPanel LiteSpeed)

---

## 1. Visão Geral e Objetivos

Esta especificação define os upgrades cirúrgicos identificados na **Auditoria Geral de Ponta a Ponta** do `ne4x-framework` (da Fundação e Orquestração até o Lançamento, Monitoramento e Evolução).

O objetivo é eliminar discrepâncias entre a documentação/contratos e a execução real, mantendo 100% da arquitetura atual intacta:
1. **Zero Dependências em Runtime (Zero Composer)**.
2. **Banco de Dados Exclusivo:** MySQL / MariaDB (InnoDB).
3. **Teto de Memória:** Alocação de RAM estritamente inferior a 4.0 MB (típico 2.0 MB).
4. **Resolução de Alta Velocidade:** $O(1)$ em roteamento, tradução e resolução de ferramentas.

---

## 2. Diagnóstico da Auditoria e Upgrades Cirúrgicos

### 2.1 Ponto de Entrada Web e Compatibilidade com Laravel Herd & cPanel
- **Problema:** Apenas existia `public_html/api_app/index.php`. No Laravel Herd (Nginx), ao acessar `http://ne4x-framework.test/`, o servidor busca `public/index.php`, `public_html/index.php` ou a raiz `index.php`. Na ausência destes, o Herd retorna 403/404. Em cPanel, o docroot padrão é `public_html/`.
- **Upgrade:**
  - Criar `index.php` na raiz do projeto delegando a `public_html/api_app/index.php`.
  - Criar `public_html/index.php` delegando a `api_app/index.php`.
  - Ajustar `Requisicao::capturar()` para normalizar rotas tanto sob `/`, `/api_app/` ou hosts virtuais Herd.

### 2.2 Alias `pdo()` no Gerenciador Singleton `ConexaoBanco`
- **Problema:** `ConexaoBanco` apenas definia `public function obterPdo(): PDO`. No entanto, componentes internos e chamadas externas invocavam `ConexaoBanco::obterInstancia()->pdo()`, disparando `Call to undefined method` que era mascarado por blocos `catch (Throwable)`.
- **Upgrade:** Adicionar o método canônico `public function pdo(): PDO { return $this->obterPdo(); }` em `ConexaoBanco.php`.

### 2.3 Correção de Colunas no Catálogo MCP (`ServidorMcp.php`)
- **Problema:**
  - O recurso `ne4x://cms/artigos` consultava a coluna inexistente `data_publicacao`, enquanto a tabela MySQL `cms_artigos` possui a coluna `publicado_em`.
  - A falha de SQL fazia o recurso retornar um catálogo vazio com a nota de erro.
- **Upgrade:**
  - Corrigir a consulta SQL para `publicado_em AS data_publicacao, publicado_em`.
  - Adicionar o recurso corporativo `ne4x://crm/pipeline` com métricas consolidadas do funil de vendas.

### 2.4 Persistência de Cotas de Tokens de IA no MySQL (`saas_planos`)
- **Problema:** A entidade `Plano` e o `VerificadorLimitesSaas` implementam a governança de tokens de IA (`limite_tokens_ia`), mas a tabela MySQL `saas_planos` ainda não continha a coluna física, forçando fallback estático de 50.000 tokens.
- **Upgrade:**
  - Adicionar coluna `limite_tokens_ia INT NOT NULL DEFAULT 50000` em `saas_planos`.
  - Atualizar plano Starter para `50000` e Enterprise para `-1` (ilimitado).
  - Incluir `'limite_tokens_ia'` em `$camposPermitidos` no `RepositorioPlanos.php`.

### 2.5 Resolução de Locatário Flexível e Links Reativos do Dashboard
- **Problema:** Ao clicar nos links do Dashboard (`/api/erp/produtos`, `/api/crm/contatos`, etc.) em um navegador comum, o usuário recebia `HTTP 400 Tenant não inicializado`, pois o browser não envia cabeçalhos customizados `X-Tenant-Id`.
- **Upgrade:**
  - No `ResolvedorTenant.php`: aceitar parâmetros `tenant_id` e `id_tenant`, cookies `tenant` e permitir fallback para tenant padrão `1` em ambiente local/desenvolvimento.
  - Na view `inicio.visao.php`: atualizar os links dos cards para apontar para `?tenant=1`, permitindo navegação imediata.

### 2.6 Observabilidade Real do Banco de Dados no Endpoint `/api/status`
- **Problema:** `/api/status` apenas reportava métricas de PHP e memória, sem atestar a saúde da conexão MySQL.
- **Upgrade:** Conectar ao banco via `ConexaoBanco` no `ControladorApiStatus.php`, executando `SELECT 1` e reportando status `banco_dados` (conectado, latência e driver).

---

## 3. Matriz de Entregáveis

| Arquivo | Ação | Responsabilidade |
| :--- | :--- | :--- |
| `index.php` | Criar | Ponto de entrada raiz compatível com Laravel Herd. |
| `public_html/index.php` | Criar | Ponto de entrada padrão para cPanel / LiteSpeed. |
| `nucleo_framework/Banco/ConexaoBanco.php` | Modificar | Adicionar alias `public function pdo(): PDO`. |
| `nucleo_framework/Mcp/ServidorMcp.php` | Modificar | Corrigir coluna `publicado_em` e adicionar recurso CRM. |
| `nucleo_framework/Modulos/Saas/Repositorios/RepositorioPlanos.php` | Modificar | Adicionar `'limite_tokens_ia'` em `$camposPermitidos`. |
| `nucleo_framework/Modulos/Saas/ResolvedorTenant.php` | Modificar | Suporte a `tenant_id`, cookies e fallback gracioso. |
| `nucleo_framework/Visao/Telas/dashboard/inicio.visao.php` | Modificar | Atualizar links dos módulos para `?tenant=1`. |
| `nucleo_framework/Aplicacao/Controladores/ControladorApiStatus.php` | Modificar | Injetar telemetria e teste de liveness do MySQL. |
| `testes/teste_auditoria_geral.php` | Criar | Suíte automatizada validando todos os 6 upgrades. |
| `testes/executar_todos.php` | Modificar | Registrar a 13ª suíte de testes. |
