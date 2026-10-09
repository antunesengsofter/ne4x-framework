# Plano de Implementação: Sistema de Templates Unificado do ne4x-framework

**Status:** Em Execução  
**Especificação:** [`docs/especificacoes/2026-10-09-sistema-templates-unificado-spec.md`](file:///c:/Users/Antunes/Herd/ne4x-framework/docs/especificacoes/2026-10-09-sistema-templates-unificado-spec.md)  
**Meta:** Unificar o melhor de Blade, Latte, Twig, Plates, Lex e Smarty mantendo zero dependências e memória < 2.0 MB.

---

## Lista de Tarefas

### Fase 1: Componentes de Apoio do Motor
- [x] **Tarefa 1.1:** Criar `nucleo_framework/Visao/ContextoLoop.php` com propriedades `$indice`, `$iteracao`, `$primeiro`, `$ultimo`, `$total`, `$par`, `$impar`.
- [x] **Tarefa 1.2:** Criar `nucleo_framework/Visao/RepositorioFiltros.php` com filtros nativos (`maiusculo`, `minusculo`, `capitalizar`, `limitar`, `padrao`, `moeda`, `numero`, `porcentagem`, `data`, `tempo_atras`, `json`, `br`) e método `adicionarFiltro()`.

### Fase 2: Evolução do Compilador e Gerenciador de Visão
- [x] **Tarefa 2.1:** Evoluir `nucleo_framework/Visao/CompiladorVisao.php`:
  - Parser robusto de interpolações com filtros encadeados (`{{ $var | filtro1 | filtro2:param }}`).
  - Suporte a diretivas bilíngues (`@if`/`@se`, `@elseif`/`@senaose`, `@else`/`@senao`, `@endif`/`@fimse`).
  - Suporte a repetição bilíngue com injeção automática de `$loop`: `@paracada(...)` / `@foreach(...)`, `@vazio` / `@empty`, `@fimparacada` / `@endforeach`.
  - Suporte a layouts bilíngues: `@extends`/`@estende`, `@section`/`@secao`, `@endsection`/`@fimsecao`, `@yield`/`@renderiza`.
  - Suporte a parciais bilíngues: `@include(...)` / `@inclui(...)`.
- [x] **Tarefa 2.2:** Evoluir `nucleo_framework/Visao/GerenciadorVisao.php`:
  - Suporte a namespaces de módulos (`modulo::arquivo`).
  - Auto-registro dos namespaces dos 6 módulos corporativos (`saas`, `crm`, `erp`, `cms`, `ia`, `trader`).
  - Método `$this->incluir(string $visao, array $dados = [])` para parciais.
  - Injeção das instâncias utilitárias no escopo do template.

### Fase 3: Suíte de Testes Automatizados
- [x] **Tarefa 3.1:** Criar `testes/teste_motor_templates_unificado.php` com 11 asserções cobrindo todos os recursos.
- [x] **Tarefa 3.2:** Integrar o teste em `testes/executar_todos.php` e validar 100% de sucesso nas 9 suítes.

### Fase 4: Documentação e Sincronização
- [x] **Tarefa 4.1:** Atualizar `docs/manual/03_rotas_controladores_e_templates.md` documentando os novos recursos, filtros, diretivas bilíngues, `$loop` e namespaces.
- [x] **Tarefa 4.2:** Atualizar `README.md` destacando o motor de templates híbrido unificado.

### Fase 5: Versionamento e Conclusão
- [ ] **Tarefa 5.1:** `git add -A` e commit semântico.
- [ ] **Tarefa 5.2:** `git push origin main`.
- [ ] **Tarefa 5.3:** Finalização com o marcador `<!-- GOAL_COMPLETE -->`.
