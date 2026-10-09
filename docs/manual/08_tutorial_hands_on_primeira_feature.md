# Módulo 08: Tutorial Prático: Criando sua Primeira Feature Completa 🛠️🚀

> **Objetivo deste módulo:** Colocar a mão na massa e construir, do absoluto zero, uma funcionalidade corporativa real e completa no **ne4x-framework**: o **Módulo de Captação de Leads Comerciais**.

Ao final deste tutorial, você terá criado:
1. Uma tabela otimizada no MySQL.
2. Um Repositório seguro com proteção anti-mass assignment.
3. Dicionários de tradução em Português, Inglês e Espanhol.
4. Um Controlador tratando requisições.
5. Uma Visão com layout herdado, suporte a temas e proteção XSS.
6. As rotas registradas no sistema.
7. Um teste automatizado com 100% de sucesso.

---

## 🏗️ Passo 1: Modelagem e Criação da Tabela no MySQL

Abra seu gerenciador de banco de dados (HeidiSQL, DBeaver ou CLI do MySQL) conectado em `127.0.0.1:3306` com usuário `root` e senha vazia no banco `ne4x_banco`, e execute o DDL:

```sql
CREATE TABLE IF NOT EXISTS leads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telefone VARCHAR(25) NOT NULL,
    empresa VARCHAR(100) NULL,
    origem VARCHAR(50) DEFAULT 'Site',
    status VARCHAR(30) DEFAULT 'Novo',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 🛡️ Passo 2: Criando o Repositório Seguro

Crie o arquivo `nucleo_framework/Dados/RepositorioLead.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Dados;

class RepositorioLead extends RepositorioBase
{
    protected function obterNomeTabela(): string
    {
        return 'leads';
    }

    /**
     * LISTA BRANCA: Apenas estas colunas podem ser persistidas via formulário!
     */
    protected function obterCamposPermitidos(): array
    {
        return [
            'nome',
            'email',
            'telefone',
            'empresa',
            'origem',
            'status',
        ];
    }

    /**
     * Busca lead por e-mail com Prepared Statement nativo.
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

## 🌐 Passo 3: Cadastrando as Chaves de Tradução (i18n)

Abra os arquivos em `nucleo_framework/I18n/Dicionarios/` e adicione a seção `'leads'`:

### Em `nucleo_framework/I18n/Dicionarios/pt-BR.php`:
```php
    'leads' => [
        'titulo'          => 'Gestão de Leads Comerciais',
        'subtitulo'       => 'Captação e qualificação de oportunidades',
        'novo_lead'       => 'Cadastrar Novo Lead',
        'nome'            => 'Nome Completo',
        'email'           => 'E-mail Corporativo',
        'telefone'        => 'Telefone / WhatsApp',
        'empresa'         => 'Empresa',
        'salvar'          => 'Salvar Lead',
        'sucesso'         => 'Lead cadastrado com sucesso!',
        'erro_duplicado'  => 'Este e-mail já está cadastrado em nossa base.',
    ],
```

### Em `nucleo_framework/I18n/Dicionarios/en-US.php`:
```php
    'leads' => [
        'titulo'          => 'Commercial Lead Management',
        'subtitulo'       => 'Capturing and qualifying sales opportunities',
        'novo_lead'       => 'Register New Lead',
        'nome'            => 'Full Name',
        'email'           => 'Corporate Email',
        'telefone'        => 'Phone / WhatsApp',
        'empresa'         => 'Company',
        'salvar'          => 'Save Lead',
        'sucesso'         => 'Lead registered successfully!',
        'erro_duplicado'  => 'This email is already registered in our database.',
    ],
```

### Em `nucleo_framework/I18n/Dicionarios/es-ES.php`:
```php
    'leads' => [
        'titulo'          => 'Gestión de Clientes Potenciales (Leads)',
        'subtitulo'       => 'Captación y cualificación de oportunidades',
        'novo_lead'       => 'Registrar Nuevo Lead',
        'nome'            => 'Nombre Completo',
        'email'           => 'Correo Electrónico',
        'telefone'        => 'Teléfono / WhatsApp',
        'empresa'         => 'Empresa',
        'salvar'          => 'Guardar Lead',
        'sucesso'         => '¡Lead registrado con éxito!',
        'erro_duplicado'  => 'Este correo electrónico ya está registrado.',
    ],
```

---

## 🎮 Passo 4: Construindo o Controlador

Crie o arquivo `nucleo_framework/Aplicacao/Controladores/ControladorLead.php`:

```php
<?php

declare(strict_types=1);

namespace Nucleo\Aplicacao\Controladores;

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Dados\RepositorioLead;
use Nucleo\Visao\GerenciadorVisao;
use Nucleo\I18n\Tradutor;

class ControladorLead
{
    private RepositorioLead $repositorio;
    private GerenciadorVisao $visao;

    public function __construct(
        ?RepositorioLead $repositorio = null,
        ?GerenciadorVisao $visao = null
    ) {
        $this->repositorio = $repositorio ?? new RepositorioLead();
        $this->visao = $visao ?? new GerenciadorVisao();
    }

    /**
     * Tela principal com formulário e listagem de leads.
     */
    public function index(Requisicao $requisicao): Resposta
    {
        // Sincroniza o idioma da requisição
        Tradutor::instancia()->definirIdioma($requisicao->obterIdiomaPreferido());

        $leads = $this->repositorio->listarTodos(
            ordenacao: 'id DESC',
            limite: 20
        );

        $html = $this->visao->renderizar('leads.index', [
            'titulo' => Tradutor::instancia()->traduzir('leads.titulo'),
            'leads'  => $leads,
        ]);

        return Resposta::html($html);
    }

    /**
     * Endpoint para salvar um novo lead.
     */
    public function salvar(Requisicao $requisicao): Resposta
    {
        $tradutor = Tradutor::instancia();
        $tradutor->definirIdioma($requisicao->obterIdiomaPreferido());

        $nome = trim((string)$requisicao->obterDado('nome', ''));
        $email = trim((string)$requisicao->obterDado('email', ''));
        $telefone = trim((string)$requisicao->obterDado('telefone', ''));
        $empresa = trim((string)$requisicao->obterDado('empresa', ''));

        if ($nome === '' || $email === '') {
            return Resposta::json(['erro' => 'Nome e e-mail são obrigatórios.'], 422);
        }

        // Valida se já existe
        if ($this->repositorio->buscarPorEmail($email) !== null) {
            return Resposta::json(['erro' => $tradutor->traduzir('leads.erro_duplicado')], 409);
        }

        $id = $this->repositorio->inserir([
            'nome'     => $nome,
            'email'    => $email,
            'telefone' => $telefone,
            'empresa'  => $empresa,
            'status'   => 'Novo',
        ]);

        return Resposta::json([
            'mensagem' => $tradutor->traduzir('leads.sucesso'),
            'id'       => $id,
        ], 201);
    }
}
```

---

## 🖥️ Passo 5: Criando o Template da Tela

Crie o arquivo `nucleo_framework/Visao/Telas/leads/index.visao.php`:

```html
@estende('layouts/principal')

@secao('conteudo')
<div style="display: grid; grid-template-columns: 350px 1fr; gap: 24px;">
    <!-- Formulário de Cadastro -->
    <div class="card-metrica" style="height: fit-content;">
        <h3 style="margin-bottom: 16px; color: var(--destaque-azul);">@t('leads.novo_lead')</h3>
        
        <form method="POST" action="/api_app/api/leads" style="display: flex; flex-direction: column; gap: 12px;">
            <div>
                <label style="font-size: 0.8rem; color: var(--texto-secundario);">@t('leads.nome')</label>
                <input type="text" name="nome" required style="width: 100%; padding: 8px 12px; background: var(--bg-principal); border: 1px solid var(--bg-borda); color: var(--texto-principal); border-radius: 6px;">
            </div>
            <div>
                <label style="font-size: 0.8rem; color: var(--texto-secundario);">@t('leads.email')</label>
                <input type="email" name="email" required style="width: 100%; padding: 8px 12px; background: var(--bg-principal); border: 1px solid var(--bg-borda); color: var(--texto-principal); border-radius: 6px;">
            </div>
            <div>
                <label style="font-size: 0.8rem; color: var(--texto-secundario);">@t('leads.telefone')</label>
                <input type="text" name="telefone" style="width: 100%; padding: 8px 12px; background: var(--bg-principal); border: 1px solid var(--bg-borda); color: var(--texto-principal); border-radius: 6px;">
            </div>
            <div>
                <label style="font-size: 0.8rem; color: var(--texto-secundario);">@t('leads.empresa')</label>
                <input type="text" name="empresa" style="width: 100%; padding: 8px 12px; background: var(--bg-principal); border: 1px solid var(--bg-borda); color: var(--texto-principal); border-radius: 6px;">
            </div>
            <button type="submit" style="background: var(--destaque-azul); color: #000; font-weight: 600; padding: 10px; border: none; border-radius: 6px; cursor: pointer; margin-top: 8px;">
                @t('leads.salvar')
            </button>
        </form>
    </div>

    <!-- Tabela de Leads Existentes -->
    <div class="secao-tabela">
        <div class="tabela-header">
            <h2>@t('leads.titulo')</h2>
        </div>
        <table class="tabela-dados">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>@t('leads.nome')</th>
                    <th>@t('leads.email')</th>
                    <th>@t('leads.telefone')</th>
                    <th>@t('leads.empresa')</th>
                </tr>
            </thead>
            <tbody>
                @se(!empty($leads))
                    @paracada($leads as $lead)
                    <tr>
                        <td>#{{ $lead['id'] }}</td>
                        <td><strong>{{ $lead['nome'] }}</strong></td>
                        <td>{{ $lead['email'] }}</td>
                        <td>{{ $lead['telefone'] }}</td>
                        <td>{{ $lead['empresa'] ?? '-' }}</td>
                    </tr>
                    @fimparacada
                @senao
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--texto-secundario); padding: 24px;">
                            Nenhum lead cadastrado até o momento.
                        </td>
                    </tr>
                @fimse
            </tbody>
        </table>
    </div>
</div>
@fimsecao
```

---

## 🚦 Passo 6: Registrando as Rotas em `rotas.php`

Abra `nucleo_framework/Configuracao/rotas.php` e adicione:

```php
use Nucleo\Aplicacao\Controladores\ControladorLead;

// Página Web de Leads
$roteador->get('/leads', [ControladorLead::class, 'index']);

// API de Cadastro de Lead
$roteador->post('/api/leads', [ControladorLead::class, 'salvar']);
```

---

## 🧪 Passo 7: Escrevendo o Teste Automatizado

Crie o arquivo `testes/teste_modulo_lead.php`:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../nucleo_framework/inicializador.php';

use Nucleo\Http\Requisicao;
use Nucleo\Aplicacao\Controladores\ControladorLead;
use Nucleo\Dados\RepositorioLead;

echo "▶ [TESTE] Validando Módulo de Leads...\n";

$inicio = microtime(true);

$repo = new RepositorioLead();
$controlador = new ControladorLead($repo);

// 1. Testar Validação de Campos Obrigatórios
$reqInvalida = Requisicao::criarSimulada('POST', '/api/leads', [], ['nome' => '']);
$respInvalida = $controlador->salvar($reqInvalida);
assert($respInvalida->status === 422, "Deveria retornar 422 se nome estiver vazio");

// 2. Testar Renderização da Tela em Português
$reqTela = Requisicao::criarSimulada('GET', '/leads', ['lang' => 'pt-BR']);
$respTela = $controlador->index($reqTela);
assert($respTela->status === 200, "A tela deve retornar 200 OK");
assert(str_contains($respTela->conteudo, 'Gestão de Leads Comerciais'), "Tela deve conter o título traduzido");

// 3. Telemetria
$tempoMs = (microtime(true) - $inicio) * 1000;
$memoriaMb = memory_get_peak_usage(true) / 1024 / 1024;

assert($memoriaMb < 4.0, "Consumo de memória deve ser menor que 4.0 MB");

echo sprintf("   [SUCESSO] Módulo de Leads aprovado! (Tempo: %.2f ms | RAM: %.2f MB)\n", $tempoMs, $memoriaMb);
```

Execute o teste:
```powershell
php testes/teste_modulo_lead.php
```

---

## 🏆 Conclusão do Tutorial
**Parabéns!** Você acabou de construir uma funcionalidade completa, do banco à tela, seguindo 100% dos padrões de arquitetura corporativa da Ne4x!

Avance agora para o [Módulo 09: Guia de Troubleshooting](09_guia_de_troubleshooting.md) para aprender a diagnosticar rapidamente os erros mais comuns do dia a dia.
