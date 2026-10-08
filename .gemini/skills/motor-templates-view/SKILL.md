---
name: motor-templates-view
description: Cria e gerencia o motor de templates proprietário (estilo Blade/Twig) compilado para PHP nativo com layouts e componentes de dashboard.
---

## Objective
Desenvolver o motor de renderização visual server-driven do framework, convertendo sintaxe intuitiva de tags em arquivos PHP cacheados de alta velocidade, fornecendo templates para dashboards e sistemas corporativos.

## Step-by-step Instructions
1. Implementar o `CompiladorTemplate`:
   - Converter `{{ $variavel }}` em `<?= htmlspecialchars((string)($variavel), ENT_QUOTES, 'UTF-8') ?>` (proteção XSS automática).
   - Converter `{!! $variavel !!}` em `<?= $variavel ?>` (saída sem escape).
   - Converter `@se(...)`, `@senao`, `@fimse` em estruturas condicionais nativas PHP.
   - Converter `@paracada(...)`, `@fimparacada` em laços `foreach`.
   - Implementar herança de telas: `@estende('layout')`, `@secao('nome')` e `@fimsecao`.
2. Implementar o `GerenciadorVisao`:
   - Validar se o arquivo original foi modificado antes de recompilar o cache.
   - Armazenar templates compilados em pasta protegida fora do acesso web (`armazenamento/cache/visoes/`).
3. Construir os templates corporativos de Dashboard (cards com KPI, tabelas paginadas, alertas, menu lateral).

## Rules
- A compilação deve ocorrer apenas se o arquivo fonte tiver timestamp superior ao arquivo em cache.
- O motor deve ser totalmente desacoplado da lógica de banco de dados.
- O design gerado deve ser limpo e corporativo, compatível com CSS leve sem requerer NodeJS/Webpack no servidor compartilhado.

## Output Format
Classes PHP do compilador e arquivos `.visao.php` exemplificando telas corporativas e layouts pai/filho.
