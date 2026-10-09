# Módulo 03: Rotas, Controladores e Motor de Templates 🎨

> **Objetivo deste módulo:** Aprender a registrar novas rotas na aplicação, criar controladores limpos e construir interfaces web ricas e seguras utilizando nosso motor de templates nativo com herança, proteção automática contra XSS e a diretiva de tradução `@t`.

---

## 1. Como Registrar Novas Rotas

Todas as rotas da aplicação são configuradas em um único lugar: `nucleo_framework/Configuracao/rotas.php`.

O roteador aceita qualquer verbo HTTP e suporta tanto **métodos de classes controladoras** quanto **funções anônimas (Closures)**:

```php
<?php

declare(strict_types=1);

use Nucleo\Http\Roteador;
use Nucleo\Aplicacao\Controladores\ControladorDashboard;
use Nucleo\Aplicacao\Controladores\ControladorClientes;

// O arquivo rotas.php exporta uma função que recebe o $roteador (ou você pode obter via Roteador::instancia())
return static function (Roteador $roteador): void {
    // 1. Rota Web retornando HTML através de um Controlador
    $roteador->get('/', [ControladorDashboard::class, 'inicio']); // alias de obter()

    // 2. Rotas de API RESTful (aceita get, post, put, delete, patch)
    $roteador->get('/api/clientes', [ControladorClientes::class, 'listar']);
    $roteador->post('/api/clientes', [ControladorClientes::class, 'criar']);
    $roteador->put('/api/clientes', [ControladorClientes::class, 'atualizar']);
    $roteador->delete('/api/clientes', [ControladorClientes::class, 'excluir']);

    // 3. Rota rápida via Closure (ideal para health checks simples)
    $roteador->get('/api/ping', static function () {
        return \Nucleo\Http\Resposta::json(['pong' => true]);
    });
};
```

---

## 2. Construindo um Controlador (Controller)

Um controlador é responsável exclusivamente por:
1. Receber o objeto `Requisicao`.
2. Validar os dados de entrada.
3. Chamar a camada de dados ou de regras de negócio.
4. Retornar um objeto `Resposta`.

### Exemplo de Controlador Corporativo:
Crie seu arquivo em `nucleo_framework/Aplicacao/Controladores/ControladorClientes.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Visao\GerenciadorVisao;

class ControladorClientes
{
    private GerenciadorVisao $visao;

    public function __construct(?GerenciadorVisao $visao = null)
    {
        $this->visao = $visao ?? new GerenciadorVisao();
    }

    /**
     * Exibe a página com a lista de clientes.
     */
    public function index(Requisicao $requisicao): Resposta
    {
        $clientes = [
            ['id' => 1, 'nome' => 'Acme Corporation', 'status' => 'Ativo'],
            ['id' => 2, 'nome' => 'Global Logistics', 'status' => 'Pendente'],
        ];

        // Renderiza o template 'clientes/index.visao.php' passando os dados
        $html = $this->visao->renderizar('clientes.index', [
            'titulo' => 'Gestão de Clientes',
            'clientes' => $clientes,
        ]);

        return Resposta::html($html);
    }

    /**
     * Endpoint de API para criar um novo cliente.
     */
    public function criar(Requisicao $requisicao): Resposta
    {
        $nome = trim((string)$requisicao->obterDado('nome', ''));

        if ($nome === '') {
            return Resposta::json(['erro' => 'O nome do cliente é obrigatório'], 422);
        }

        // Salvaria no banco aqui...

        return Resposta::json([
            'mensagem' => 'Cliente cadastrado com sucesso!',
            'dados' => ['nome' => $nome]
        ], 201);
    }
}
```

---

## 3. O Motor de Templates Unificado (`.visao.php`)

Nosso motor de templates combina o que há de melhor nos motores mais aclamados do ecossistema PHP (**Laravel Blade, Nette Latte, Symfony Twig e Plates**), mantendo os pilares essenciais do ne4x-framework: **100% nativo, zero pacotes Composer externos, consumo inferior a 2.0 MB de RAM e tempo de execução sub-milissegundo**!

- **Onde as telas ficam:** `nucleo_framework/Visao/Telas/` (ou nos módulos via namespaces como `crm::`, `saas::`, etc.)
- **Extensão padrão:** `.visao.php` (ex: `dashboard/inicio.visao.php` ou `Modulos/Crm/Visoes/contatos/lista.visao.php`)
- **Como referenciar:** Usando notação de ponto ou barra (`'dashboard.inicio'` / `'dashboard/inicio'`) ou namespaces modulares (`'crm::contatos/lista'`).

### Como o Cache Inteligente Funciona:
Quando você chama `$visao->renderizar('clientes.index')`, o `GerenciadorVisao` compara o `filemtime` (data de modificação) do template original com o arquivo compilado em `armazenamento/Cache/Visoes/`.
- Se o arquivo não mudou, o template compilado é executado em cerca de **0.3 ms**.
- Se você editou o arquivo `.visao.php`, ele recompila instantaneamente na próxima requisição.

---

## 4. Sintaxe das Diretivas e Filtros de Template

### 4.1 Herança de Layout e Seções
Em vez de duplicar cabeçalhos e rodapés, definimos um Layout Mestre e estendemos nas telas filhas (suportando tanto português quanto inglês):

**Arquivo Filho (`clientes/index.visao.php`):**
```html
@estende('layouts/principal') {{-- ou @extends('layouts/principal') --}}

@secao('conteudo') {{-- ou @section('conteudo') --}}
    <div class="card-painel">
        <h2>@t('menu.clientes')</h2>
        
        <table class="tabela-dados">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Saldo</th>
                    <th>Cadastrado em</th>
                </tr>
            </thead>
            <tbody>
                @paracada($clientes as $c) {{-- ou @foreach($clientes as $c) --}}
                <tr class="{{ $loop->par ? 'linha-par' : 'linha-impar' }}">
                    <td>{{ $loop->iteracao }}</td>
                    <td>
                        <strong>{{ $c['nome'] | maiusculo }}</strong>
                        @se($loop->primeiro)<span class="badge">Novo</span>@fimse
                    </td>
                    <td>{{ $c['saldo'] | moeda }}</td>
                    <td>{{ $c['criado_em'] | data:'d/m/Y' }}</td>
                </tr>
                @fimparacada {{-- ou @endforeach --}}
            </tbody>
        </table>
    </div>
@fimsecao {{-- ou @endsection --}}
```

**Arquivo Pai (`layouts/principal.visao.php`):**
```html
<!DOCTYPE html>
<html lang="<?= $idiomaAtual ?? 'pt-BR' ?>" data-tema="sistema">
<head>
    <title>{{ $titulo ?? 'Painel Ne4x' }}</title>
</head>
<body>
    <header>...</header>
    
    <main>
        <!-- Injeta o conteúdo da tela filha -->
        @renderiza('conteudo') {{-- ou @yield('conteudo') --}}
    </main>

    <footer>...</footer>
</body>
</html>
```

### 4.2 Escape Automático contra XSS e Pipeline de Filtros

| Diretiva / Exemplo | Descrição e Inspiração |
| :--- | :--- |
| `{{ $variavel }}` | **Escape Automático XSS.** Sanitiza contra injeção de `<script>` usando `ENT_QUOTES` UTF-8. |
| `{!! $htmlBruto !!}` | **Saída Bruta.** Renderiza HTML sem escape para dados confiáveis. |
| `{{ $titulo \| maiusculo }}` | Converte texto para MAIÚSCULAS com suporte UTF-8 (estilo Twig/Latte). |
| `{{ $descricao \| limitar:50 }}` | Trunca o texto em 50 caracteres adicionando reticências. |
| `{{ $preco \| moeda }}` | Formata valor numérico no padrão monetário brasileiro (`R$ 1.500,00`). |
| `{{ $data \| data:'d/m/Y' }}` | Formata objetos `DateTime` ou timestamps para formato legível. |
| `{{ $obs \| padrao:'Nenhum' }}` | Exibe valor padrão caso a variável seja nula ou vazia. |
| `{{ $json \| json }}` | Codifica array/objeto para JSON seguro no HTML. |

> **Nota:** Filtros podem ser encadeados livremente: `{{ $produto['nome'] | minusculo | limitar:20 | padrao:'Sem nome' }}`.

### 4.3 O Objeto Contextual de Repetição `$loop`
Dentro de qualquer `@paracada(...)` ou `@foreach(...)`, a variável `$loop` fica disponível automaticamente:

- `$loop->indice`: Índice atual iniciando em 0.
- `$loop->iteracao`: Iteração atual iniciando em 1.
- `$loop->primeiro`: `true` se for a primeira volta.
- `$loop->ultimo`: `true` se for o último elemento da lista.
- `$loop->total`: Total de registros na coleção.
- `$loop->par`: `true` se a iteração for número par.
- `$loop->impar`: `true` se a iteração for número ímpar.
- `$loop->pai`: Referência ao loop pai em repetições aninhadas.

### 4.4 Inclusão de Parciais (`@inclui` / `@include`)
Permite reaproveitar fragmentos de interface passando variáveis:
```html
@inclui('componentes/cartao_kpi', ['titulo' => 'Faturamento', 'valor' => 54000.00 | moeda])
```

### 4.5 Namespaces Modulares de Telas (`modulo::visao`)
Para evitar sobrecarregar a pasta central de visões, os 6 módulos de domínio possuem seus próprios namespaces automáticos:
- `crm::contatos/lista` $\rightarrow$ `nucleo_framework/Modulos/Crm/Visoes/contatos/lista.visao.php`
- `saas::painel/tenants` $\rightarrow$ `nucleo_framework/Modulos/Saas/Visoes/painel/tenants.visao.php`
- `ia::chat/conversa` $\rightarrow$ `nucleo_framework/Modulos/Ia/Visoes/chat/conversa.visao.php`

### 4.6 A Diretiva `@t` de Internacionalização
```html
<!-- Tradução simples com detecção O(1) -->
<h1>@t('comum.titulo_painel')</h1>

<!-- Tradução com interpolação de variáveis -->
<span>@t('metricas.conexoes_valor', ['total' => 5])</span>
```

---

## 5. Certo vs. Errado

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Escrever textos em português puro fixos no HTML (ex: `<h1>Painel Principal</h1>`). | Usar a diretiva `@t`: `<h1>@t('menu.painel')</h1>`. | Permite que a interface alterne entre Português, Inglês e Espanhol sem duplicar telas. |
| Imprimir dados do usuário com `{!! $dado !!}`. | Imprimir sempre com `{{ $dado }}`. | Impede que invasores injetem scripts maliciosos (XSS) no painel administrativo. |
| Fazer consultas SQL dentro do arquivo de visão (`.visao.php`). | Fazer a consulta no Controller/Repositório e passar os dados prontos no array de renderização. | Mantém a separação de responsabilidades (Clean MVC) e evita lentidão na renderização. |

---

## 6. Próximo Passo
Agora que você já sabe criar telas e rotas, aprenda a salvar e consultar dados no banco com máxima proteção no [Módulo 04: Banco de Dados e PDO Seguro](04_banco_de_dados_pdo_seguro.md).
