# Capítulo 10: Módulos de Domínio & Arquitetura Multi-Tenancy

Bem-vindo ao guia prático de desenvolvimento de módulos de negócio no **ne4x-framework**!

Este capítulo foi escrito especialmente para desenvolvedores juniores e plenos compreenderem como criar regras de negócio corporativas blindadas contra vazamento de dados entre empresas (*Cross-Tenant Data Leakage*) e mantendo o consumo de memória abaixo de 3.0 MB por ciclo HTTP.

---

## 🎯 1. O que é Multi-Tenancy no ne4x-framework?

Imagine um prédio comercial onde várias empresas alugam salas diferentes. O encanamento, a eletricidade e a estrutura física são os mesmos (o framework), mas **nenhuma empresa tem a chave da sala da outra**.

No ne4x-framework:
- **Shared-Schema Multi-Tenancy:** Todas as empresas compartilham as mesmas tabelas no MySQL, mas todas as tabelas de negócio possuem a coluna discriminadora `id_tenant`.
- **Blindagem no Repositório:** Em vez de você ter que lembrar de escrever `WHERE id_tenant = ...` em cada consulta SQL (onde um esquecimento causaria vazamento gravíssimo de dados), o **`RepositorioTenantBase`** faz isso **automaticamente** para você.

```
       [Requisição HTTP]
               │
               ▼
      [ResolvedorTenant] ───► Extrai Tenant (Header, Subdomínio ou Query)
               │
               ▼
       [ContextoTenant] ────► Mantém ID do Tenant ativo (O(1))
               │
               ▼
   [RepositorioTenantBase] ──► Injeta compulsoriamente:
                               - WHERE id_tenant = :id_tenant (SELECT, UPDATE, DELETE)
                               - INSERT INTO ... (..., id_tenant) VALUES (..., :id_tenant)
```

---

## 🏛️ 2. Como Funciona a Resolução do Locatário (`ResolvedorTenant`)

O `ResolvedorTenant` inspeciona a requisição HTTP e identifica a empresa através de 3 fontes, por ordem de prioridade:

1. **Header HTTP (`X-Tenant-ID` / `X-Tenant-Slug`):** Usado para APIs REST e microsserviços.
   ```http
   GET /api/crm/contatos HTTP/1.1
   Host: ne4x-framework.test
   X-Tenant-ID: acme
   ```
2. **Parâmetro de URL (`?tenant=acme`):** Útil para testes rápidos ou webhooks parametrizados.
3. **Subdomínio no Laravel Herd ou Produção:**
   - `empresa1.ne4x-framework.test` ➔ Identifica `empresa1`
   - `loja.meusite.com.br` ➔ Identifica `loja`

---

## 🧱 3. Passo a Passo: Criando um Novo Módulo de Negócio

Para adicionar uma nova funcionalidade (por exemplo, um módulo de *Helpdesk/Chamados*), você segue apenas **4 passos simples**:

### Passo 1: Criar a Entidade de Domínio
Crie a classe imutável com `declare(strict_types=1)` em `nucleo_framework/Modulos/Helpdesk/Modelos/Chamado.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Helpdesk\Modelos;

final class Chamado
{
    public function __construct(
        public readonly int $id,
        public readonly int $idTenant,
        public readonly string $assunto,
        public readonly string $status = 'aberto',
        public readonly string $prioridade = 'media'
    ) {}

    public static function deArray(array $dados): self
    {
        return new self(
            id: (int) ($dados['id'] ?? 0),
            idTenant: (int) ($dados['id_tenant'] ?? 0),
            assunto: (string) ($dados['assunto'] ?? ''),
            status: (string) ($dados['status'] ?? 'aberto'),
            prioridade: (string) ($dados['prioridade'] ?? 'media')
        );
    }
}
```

### Passo 2: Criar o Repositório Herdando de `RepositorioTenantBase`
Crie o repositório em `nucleo_framework/Modulos/Helpdesk/Repositorios/RepositorioChamados.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Helpdesk\Repositorios;

use Nucleo\Modulos\Saas\RepositorioTenantBase;
use Nucleo\Modulos\Helpdesk\Modelos\Chamado;

class RepositorioChamados extends RepositorioTenantBase
{
    protected string $tabela = 'helpdesk_chamados';

    // Anti-Mass Assignment: apenas estas colunas são aceitas em INSERT/UPDATE
    protected array $camposPermitidos = [
        'assunto',
        'status',
        'prioridade',
    ];

    public function listarChamadosAbertos(): array
    {
        // O WHERE id_tenant = :tenant já é injetado automaticamente!
        $linhas = $this->buscarTodos(['status' => 'aberto']);
        return array_map(static fn($l) => Chamado::deArray($l), $linhas);
    }
}
```

> **Atenção:** Você **nunca** precisa passar `id_tenant` no método `inserir()` ou `atualizar()`. O `RepositorioTenantBase` descobre o tenant do contexto e injeta o ID correto para você!

### Passo 3: Criar o Serviço de Negócio ou Controlador
Crie em `nucleo_framework/Modulos/Helpdesk/Controladores/ControladorChamados.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Modulos\Helpdesk\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Modulos\Helpdesk\Repositorios\RepositorioChamados;
use Nucleo\Modulos\Saas\ContextoTenant;

class ControladorChamados
{
    public function __construct(
        private readonly RepositorioChamados $repositorio = new RepositorioChamados()
    ) {}

    public function listar(Requisicao $req): Resposta
    {
        if (!ContextoTenant::temTenantAtivo()) {
            return Resposta::json(['sucesso' => false, 'erro' => 'Tenant não informado'], 400);
        }

        $chamados = $this->repositorio->listarChamadosAbertos();
        return Resposta::json([
            'sucesso' => true,
            'tenant' => ContextoTenant::obterAtivo()->slug,
            'total' => count($chamados),
            'chamados' => $chamados,
        ]);
    }
}
```

### Passo 4: Registrar a Rota em `rotas.php`
No arquivo `nucleo_framework/Configuracao/rotas.php`:

```php
$roteador->obter('/api/helpdesk/chamados', [\Nucleo\Modulos\Helpdesk\Controladores\ControladorChamados::class, 'listar']);
```

---

## 📦 4. Catálogo dos 6 Módulos Nativos Prontos

O framework já inclui 6 módulos de referência prontos para uso em produção:

| Módulo | Namespace | Entidades Principais | Funcionalidades |
| :--- | :--- | :--- | :--- |
| **SaaS** | `Nucleo\Modulos\Saas` | `Tenant`, `Plano` | Isolamento PDO, verificação de limites e planos. |
| **CRM** | `Nucleo\Modulos\Crm` | `Contato`, `Negocio` | Gestão de contatos, pipeline comercial e funil com taxas de conversão. |
| **ERP** | `Nucleo\Modulos\Erp` | `Produto`, `MovimentacaoEstoque` | Catálogo de produtos, movimentações Kardex (entradas/saídas) e valor do estoque. |
| **CMS** | `Nucleo\Modulos\Cms` | `Categoria`, `Artigo` | Publicação editorial, geração de slugs e proteção contra ataques XSS. |
| **IA** | `Nucleo\Modulos\Ia` | `SessaoChat`, `MensagemChat` | Sessões de chat com agentes cognitivos, janela de contexto e estimativa de tokens O(1). |
| **Trader** | `Nucleo\Modulos\Trader` | `Ativo`, `Candle` | Séries temporais financeiras (OHLCV), cálculo de Médias Móveis (SMA) e amplitude. |

---

## 🔒 5. Checklist de Boas Práticas do Desenvolvedor

- [ ] Toda classe de repositório de cliente herda de `RepositorioTenantBase`.
- [ ] Todo arquivo PHP começa com `declare(strict_types=1);`.
- [ ] Todas as colunas graváveis estão na lista protegida `$camposPermitidos`.
- [ ] O código utiliza `htmlspecialchars()` ou métodos de sanitização antes de cuspir HTML.
- [ ] Nunca faça bypass de `$this->colunaTenant` sem autorização arquitetural explícita.
