# Módulo 04: Banco de Dados e PDO Seguro 🛡️

> **Objetivo deste módulo:** Dominar a camada de persistência de dados do **ne4x-framework**, aprendendo a criar Repositórios seguros, utilizar Prepared Statements sem exceção, prevenir vulnerabilidades de Mass Assignment e executar transações atômicas ACID sem esgotar conexões do MySQL.

---

## 1. A Filosofia de Dados da Ne4x

Em ambientes corporativos e hospedagens compartilhadas (como cPanel com LiteSpeed), o banco de dados MySQL possui duas vulnerabilidades fatais se mal gerenciado:
1. **Brechas de Injeção de SQL (SQLi):** Uma única variável concatenada no SQL pode vazar todo o banco de dados da empresa.
2. **Esgotamento de Conexões (`max_user_connections`):** Se a aplicação abrir conexões desnecessárias com o MySQL para páginas estáticas, o servidor recusa novas requisições e a plataforma cai.

Para solucionar isso, desenvolvemos dois componentes centrais em `nucleo_framework/Dados/`:
- **`ConexaoBanco`:** Gerenciador com conexão preguiçosa (**Lazy Connection**) e configurações rigorosas de PDO.
- **`RepositorioBase`:** Classe base abstrata para repositórios com proteção ativa contra **Mass Assignment**.

---

## 2. Conexão Lazy (Preguiçosa) e Não-Persistente

A classe `Nucleo\Dados\ConexaoBanco` implementa um padrão singleton com conexão sob demanda:

```php
use Nucleo\Dados\ConexaoBanco;

// Isto NÃO abre conexão com o MySQL ainda:
$banco = ConexaoBanco::instancia();

// A conexão só é aberta aqui, no momento exato em que a query é executada:
$pdo = $banco->obterPdo();
```

### 💡 Por que conexões "não-persistentes"?
Em ambientes compartilhados, conexões persistentes (`PDO::ATTR_PERSISTENT => true`) mantêm processos zumbis abertos no MySQL após o fim da requisição. No ne4x-framework, **não usamos conexões persistentes**. A conexão é encerrada de forma limpa ao final do ciclo de vida da requisição, garantindo que o pool do MySQL nunca se esgote.

### Configurações de Segurança do PDO Ativas:
1. `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: Erros no SQL disparam exceções imediatamente, impedindo falhas silenciosas.
2. `PDO::ATTR_EMULATE_PREPARES => false`: Desativa a emulação do PHP e obriga o MySQL a compilar a consulta nativamente, eliminando ataques de SQL Injection.
3. `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: Retorna arrays associativos limpos.

---

## 3. Criando um Repositório Seguro com `RepositorioBase`

Para cada tabela do seu sistema (ex: `clientes`, `pedidos`, `usuarios`), você deve criar uma classe de Repositório estendendo `RepositorioBase`.

### Exemplo: `RepositorioCliente.php`
Crie em `nucleo_framework/Dados/RepositorioCliente.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Dados;

class RepositorioCliente extends RepositorioBase
{
    /**
     * Define o nome exato da tabela no banco de dados.
     */
    protected function obterNomeTabela(): string
    {
        return 'clientes';
    }

    /**
     * LISTA BRANCA OBRIGATÓRIA (Anti-Mass-Assignment).
     * Apenas as colunas listadas aqui podem ser inseridas ou atualizadas!
     */
    protected function obterCamposPermitidos(): array
    {
        return [
            'nome',
            'email',
            'telefone',
            'status',
        ];
    }

    /**
     * Método de negócio personalizado seguro.
     */
    public function buscarPorEmail(string $email): ?array
    {
        $sql = "SELECT * FROM {$this->obterNomeTabela()} WHERE email = :email LIMIT 1";
        $resultado = $this->consultar($sql, ['email' => $email]);
        
        return $resultado[0] ?? null;
    }
}
```

---

## 4. Métodos CRUD Prontos e Nativos

Ao herdar de `RepositorioBase`, você ganha automaticamente métodos otimizados e protegidos:

### 1. Inserir Registro (`inserir`)
```php
$repositorio = new RepositorioCliente();

$novoId = $repositorio->inserir([
    'nome' => 'Maria Silva',
    'email' => 'maria@exemplo.com',
    'telefone' => '11999998888',
    'status' => 'ativo',
    // Se alguém enviar 'is_admin' => 1 aqui, o framework DESCARTA silenciosamente!
]);
```

### 2. Buscar por ID (`buscarPorId`)
```php
$cliente = $repositorio->buscarPorId(42);
if ($cliente === null) {
    // Cliente não encontrado
}
```

### 3. Listar com Filtros e Paginação (`listarTodos`)
```php
$ativos = $repositorio->listarTodos(
    filtros: ['status' => 'ativo'],
    ordenacao: 'nome ASC',
    limite: 20,
    deslocamento: 0
);
```

### 4. Atualizar Registro (`atualizar`)
```php
$sucesso = $repositorio->atualizar(42, [
    'telefone' => '11988887777',
]);
```

### 5. Excluir Registro (`excluir`)
```php
$excluido = $repositorio->excluir(42);
```

---

## 5. Proteção Ativa Anti-Mass-Assignment

Imagine que sua tabela de usuários tenha os campos `nome`, `email` e `nivel_acesso` (onde `1 = comum` e `9 = administrador`).

Se você receber os dados brutos de um formulário e passar direto para o banco, um atacante pode enviar via DevTools:
```json
{
    "nome": "Hacker",
    "email": "hacker@evil.com",
    "nivel_acesso": 9
}
```

No **ne4x-framework**, isso é **impossível**, porque o método `filtrarCamposPermitidos` do `RepositorioBase` filtra os dados comparando com o array `obterCamposPermitidos()`. Qualquer campo que não esteja na lista é removido antes do SQL ser montado!

---

## 6. Transações Atômicas ACID

Se você precisa executar duas ou mais operações interdependentes (por exemplo, criar um pedido e dar baixa no estoque), utilize sempre transações:

```php
try {
    $repositorioPedido->iniciarTransacao();

    // 1. Cria o pedido
    $idPedido = $repositorioPedido->inserir([
        'cliente_id' => $clienteId,
        'valor_total' => 150.00,
    ]);

    // 2. Registra os itens
    $repositorioItem->inserir([
        'pedido_id' => $idPedido,
        'produto_id' => 10,
        'quantidade' => 2,
    ]);

    // Se chegou até aqui sem erros, confirma as alterações no disco
    $repositorioPedido->confirmarTransacao();

} catch (\Throwable $e) {
    // Se qualquer query falhou, desfaz TUDO!
    $repositorioPedido->reverterTransacao();
    
    // Registra o erro ou devolve resposta amigável
    throw $e;
}
```

---

## 7. Certo vs. Errado

| ❌ Errado (Anti-Pattern Gravíssimo) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Concatenação de string:  <br>`$sql = "SELECT * FROM users WHERE id = " . $id;` | Prepared Statement com parâmetro nomeado:  <br>`$sql = "SELECT * FROM users WHERE id = :id";` <br>`$this->consultar($sql, ['id' => $id]);` | **Zero risco de SQL Injection.** O MySQL trata o valor estritamente como dado, nunca como comando executável. |
| Abrir conexão com `new PDO(...)` manualmente dentro de cada Controller. | Usar `$this->consultar()` dentro de classes que herdam de `RepositorioBase`. | Reutiliza a instância única de `ConexaoBanco` e garante a política lazy. |
| Não usar transação ao alterar tabelas relacionadas (ex: pedido e itens). | Envolver em bloco `try` com `iniciarTransacao()`, `confirmarTransacao()` e `reverterTransacao()`. | Evita dados órfãos e corrupção de banco caso o servidor caia no meio da operação. |

---

## 8. Próximo Passo
Com a persistência segura compreendida, aprenda como internacionalizar seu sistema e aplicar temas dinâmicos no [Módulo 05: Internacionalização e Temas CSS](05_internacionalizacao_e_temas.md).
