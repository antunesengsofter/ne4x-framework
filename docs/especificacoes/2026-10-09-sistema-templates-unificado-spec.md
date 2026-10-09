# Especificação de Design: Sistema de Templates Unificado do ne4x-framework
**Data:** 2026-10-09  
**Status:** Aprovado para Implementação  
**Autores:** Arquiteto Principal de Soluções & Engenharia ne4x  

---

## 1. Visão Geral e Propósito

O **ne4x-framework** adota uma abordagem de alto desempenho com zero dependências externas para hospedagens compartilhadas e VPSs enxutas. O objetivo deste projeto é unificar os pontos fortes dos motores de template consagrados analisados em `origem/templates/` (Blade, Latte, Twig, Plates, Lex e Smarty) em um motor proprietário de altíssima eficiência.

### Inspirações Selecionadas:
1. **Blade (Laravel):** Diretivas limpas iniciadas por `@` (`@if`, `@foreach`, `@extends`, `@section`, `@yield`, `@include`), herança de layout hierárquica e o objeto de controle de iteração `$loop`.
2. **Latte (Nette):** Escape contextual rigoroso contra vulnerabilidades XSS e filtros aplicados via operador pipe (`|`).
3. **Twig (Symfony):** Pipeline de filtros encadeáveis e extensíveis (`{{ $preco | moeda | padrao:'R$ 0,00' }}`).
4. **Plates (The League):** Injeção elegante de dados, isolamento de escopo e suporte nativo a namespaces de templates (`crm::contatos/lista`).
5. **Lex & Smarty:** Sintaxe amigável, modificadores intuitivos e ausência de atrito no desenvolvimento.

---

## 2. Restrições e Princípios de Engenharia

- **Versão PHP:** PHP 8.2+ com tipagem estrita (`declare(strict_types=1);`).
- **Zero Dependências:** Nenhuma biblioteca de terceiros ou pacotes Composer em tempo de execução.
- **Teto de Memória:** Execução completa em < 2.0 MB de RAM.
- **Cache Transpilado de Sub-milissegundo:** Templates são convertidos em código PHP nativo armazenado em `armazenamento/Cache/Visoes/` e reexecutados via `include` com suporte total ao OPcache.
- **Invalidação Inteligente:** O cache só é recompilado quando o timestamp (`filemtime`) do template original for superior ao do arquivo em cache.
- **100% Retrocompatível:** Suporte incondicional às diretivas existentes do ne4x (`@se`, `@paracada`, `@estende`, `@secao`, `@renderiza`, `@t`) e arquivos `.visao.php`.

---

## 3. Arquitetura de Componentes

```
nucleo_framework/Visao/
├── CompiladorVisao.php      # Transpiler de sintaxe, diretivas e pipeline de filtros
├── GerenciadorVisao.php     # Ciclo de vida, resolução de namespaces e cache
├── RepositorioFiltros.php   # Catálogo e executor de filtros nativos e customizados
└── ContextoLoop.php         # Objeto $loop leve injetado nos loops @paracada / @foreach
```

### 3.1. `CompiladorVisao`
Responsável por converter código fonte `.visao.php` em código PHP nativo seguro:
- Transpilação de comentários: `{{-- ... --}}` -> `<?php /* ... */ ?>`.
- Transpilação de interpolação sem escape: `{!! $html !!}` -> `<?= $html ?>`.
- Transpilação de interpolação segura com pipeline de filtros:
  `{{ $var | filtro1 | filtro2:arg }}` -> `<?= \Nucleo\Visao\RepositorioFiltros::instancia()->aplicar(htmlspecialchars((string)($var ?? ''), ENT_QUOTES, 'UTF-8'), 'filtro1', ['filtro2', arg]) ?>`.
- Diretivas bilíngues (Português / Inglês):
  - Condicionais: `@se(...)` / `@if(...)`, `@senaose(...)` / `@elseif(...)`, `@senao` / `@else`, `@fimse` / `@endif`.
  - Loops: `@paracada(...)` / `@foreach(...)`, `@vazio` / `@empty`, `@fimparacada` / `@endforeach`.
  - Injeção automática de `$loop = new \Nucleo\Visao\ContextoLoop($colecao)`.
  - Layouts: `@estende(...)` / `@extends(...)`, `@secao(...)` / `@section(...)`, `@fimsecao` / `@endsection`, `@renderiza(...)` / `@yield(...)`.
  - Inclusão: `@inclui(...)` / `@include(...)`.
  - Tradução: `@t(...)`.

### 3.2. `ContextoLoop`
Objeto de dados leve provido dentro de cada repetição:
- `$loop->indice`: Índice atual começando em 0.
- `$loop->iteracao`: Iteração atual começando em 1.
- `$loop->primeiro`: `true` se for o primeiro item.
- `$loop->ultimo`: `true` se for o último item.
- `$loop->total`: Contagem total de itens no array/iterável.
- `$loop->par`: `true` se a iteração for par.
- `$loop->impar`: `true` se a iteração for ímpar.

### 3.3. `RepositorioFiltros`
Centraliza a execução e o registro dinâmico de filtros:
- **Texto:**
  - `maiusculo`: Converte para caixa alta com suporte UTF-8 (`mb_strtoupper`).
  - `minusculo`: Converte para caixa baixa com suporte UTF-8 (`mb_strtolower`).
  - `capitalizar`: Primeira letra de cada palavra em maiúscula (`mb_convert_case`).
  - `limitar:N`: Trunca string em N caracteres adicionando reticências (`mb_substr`).
  - `padrao:valor`: Substitui strings vazias pelo valor padrão especificado.
- **Finanças & Números:**
  - `moeda`: Formata número em Real brasileiro (`R$ 1.250,00`).
  - `numero:decimais`: Formata casas decimais com separador brasileiro (`1.250,50`).
  - `porcentagem:decimais`: Formata percentuais (`15,5%`).
- **Datas:**
  - `data:formato`: Formata data/timestamp (padrão: `d/m/Y H:i`).
  - `tempo_atras`: Formatação relativa humana (ex: "há 2 minutos", "há 3 dias").
- **Estruturação:**
  - `json`: Codifica valores em JSON legível com flags seguras.
  - `br`: Aplica quebras de linha HTML (`nl2br`).
- **Extensibilidade:**
  - Método `adicionarFiltro(string $nome, callable $funcao): void`.

### 3.4. `GerenciadorVisao`
Gerencia a resolução e renderização:
- Resolução de caminhos convencionais: `dashboard/inicio` ou `dashboard.inicio`.
- Resolução de namespaces: `crm::contatos/lista` -> busca no diretório registrado para o prefixo `crm`.
- Registro automático de namespaces para os 6 módulos do framework:
  - `saas::` -> `nucleo_framework/Modulos/Saas/Visoes/`
  - `crm::` -> `nucleo_framework/Modulos/Crm/Visoes/`
  - `erp::` -> `nucleo_framework/Modulos/Erp/Visoes/`
  - `cms::` -> `nucleo_framework/Modulos/Cms/Visoes/`
  - `ia::` -> `nucleo_framework/Modulos/Ia/Visoes/`
  - `trader::` -> `nucleo_framework/Modulos/Trader/Visoes/`
- Método para inclusão de visões parciais: `incluir(string $visao, array $dados = []): string`.

---

## 4. Estratégia de Testes

A suíte será criada em `testes/teste_motor_templates_unificado.php` cobrindo:
1. Interpolação simples e escape XSS contra ataques com `<script>` e aspas.
2. Interpolação crua `{!! $html !!}`.
3. Pipeline completo de filtros encadeados (`|maiusculo|limitar:10`).
4. Filtros de moeda, número e data.
5. Filtro customizado registrado via `adicionarFiltro()`.
6. Estrutura condicional `@se` / `@senao` e `@if` / `@else`.
7. Estrutura de repetição `@paracada` / `@foreach` com objeto `$loop` funcional (`$loop->primeiro`, `$loop->ultimo`, etc.).
8. Herança de telas com layout mestre `@estende` e seções `@secao` / `@renderiza`.
9. Resolução de namespaces de módulos (`crm::...`).
10. Inclusão de templates parciais `@inclui` / `@include`.
11. Verificação de benchmark: tempo de renderização < 10ms e uso de memória < 2.0 MB.
