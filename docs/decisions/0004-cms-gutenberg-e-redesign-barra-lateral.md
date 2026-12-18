# ADR-004: CMS com Renderizador Gutenberg Nativo e Redesign Vetorial da Barra Lateral

## Status
Aceito (Accepted)

## Data
2026-11-09

## Contexto
O portal corporativo e blog do framework necessitavam de uma experiência moderna, sem dependência de plataformas pesadas de terceiros (como WordPress ou headless CMS lentos), garantindo altíssima conversão, edição visual interativa e persistência relacional no MySQL 8.0+ com isolamento multi-tenant.

Além disso, a interface administrativa apresentava uma barra lateral desordenada, com emojis de sistema operacional heterogêneos, quebras de linha desalinhadas e ausência de identificação de locatário ou status do servidor MCP.

## Decisão
1. **Renderizador e Parser Gutenberg POO em `pt-BR`:**
   - Implementado em [`nucleo_framework/Modulos/Cms/Servicos/RenderizadorGutenberg.php`](file:///c:/laragon/www/ne4x-framework/nucleo_framework/Modulos/Cms/Servicos/RenderizadorGutenberg.php).
   - Processa comentários semânticos `<!-- wp:heading -->`, `<!-- wp:paragraph -->`, `<!-- wp:quote -->`, `<!-- wp:code -->`, `<!-- wp:list -->`, `<!-- wp:separator -->` e `<!-- wp:columns -->`.
   - Editor visual interativo em Alpine.js com alternância fluida entre modo visual, raw Gutenberg e live preview.
2. **Templates Prontos para Desenvolvedores:**
   - Galeria central em `GET /templates` com **Modelo 01** (SaaS B2B Tech) e **Modelo 02** (Editorial & Cursos).
3. **Redesign da Barra Lateral (Sidebar B2B Corporativa):**
   - Eliminação completa de emojis de SO em prol de **14 ícones SVG vetoriais inline** lineares (18x18px, `currentColor`).
   - Agrupamento em **4 Seções Semânticas**: *Visão Geral*, *Gestão Editorial & CMS*, *Operações B2B & CRM* e *Inteligência & Sistema*.
   - Micro-badges inline de alta densidade (`BLOCOS`, `PIX`, `v2.5`).
   - Card inferior fixo com dados do tenant (`Acme Corporation • Plano Enterprise`) e atalho com pulso verde em tempo real para `/mcp`.

## Consequências
- A interface atinge padrão de SaaS corporativo moderno (Linear, Stripe, Supabase).
- 100% de paridade trilíngue nos dicionários `pt-BR`, `en-US` e `es-ES` com 116 chaves cada.
- Homologado em [`tests/teste_frontend_cms_gutenberg.php`](file:///c:/laragon/www/ne4x-framework/tests/teste_frontend_cms_gutenberg.php) (38 asserções) e suíte completa de 21 testes com 100% de sucesso.

