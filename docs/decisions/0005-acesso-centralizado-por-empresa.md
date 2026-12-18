# ADR 0005 — Acesso centralizado por empresa

**Estado:** implementado no núcleo. Homologação de produção pendente.

## Contexto

A área SaaS precisa interpretar empresa, credencial, papel, plano e propriedade da mesma forma em cada ponto de entrada. A engenharia reversa de Slim 4, CodeIgniter 4, Phalcon, Vokuro e ClassroomBookings mostrou exemplos de filtros anteriores ao despacho, ACL e políticas dependentes do recurso. Consulte o [inventário de engenharia reversa](../relatorios/engenharia-reversa-saas/00-inventario-geral.md).

## Decisão

1. Resolver a definição de rota antes de construir o controlador. Vincular o contexto protegido à conta identificada ou à credencial de integração.
2. Consultar as permissões e o plano atuais em lote e verificar o escopo de credenciais antes de chamar operações de negócio.
3. Usar chaves compostas nos vínculos de acesso em MySQL e consultar conversas por empresa e por proprietário.
4. Proteger mutações por sessão com CSRF. Manter credenciais operacionais específicas e revogáveis.
5. Tornar todas as políticas visíveis na CLI. Durante a migração, validar a integridade dos dados antes de aplicar as restrições.

## Consequências

Os antigos clientes devem atualizar a identificação da empresa e as credenciais. O uso do painel em produção exige uma empresa ativa e papéis provisionados. A comparação de desempenho entre versões e a implantação em hospedagem permanecem critérios de homologação. As etapas estão no [guia de migração](../manual/15-migrar-projetos-existentes.md).
