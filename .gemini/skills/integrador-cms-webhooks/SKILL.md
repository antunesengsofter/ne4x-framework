---
name: integrador-cms-webhooks
description: Conecta o framework a plataformas CMS (WordPress, Drupal, Joomla) via chamadas HTTP desacopladas e recepção segura de webhooks.
---

## Objective
Realizar integração assíncrona ou sob demanda com WordPress, Drupal e Joomla sem carregar o código dos CMSs (`wp-load.php`) nem dividir conexões de banco de dados diretamente.

## Step-by-step Instructions
1. Implementar o `ClienteCmsHttp`:
   - Configurar cURL nativo com `CURLOPT_TIMEOUT` rígido entre 2 e 3 segundos.
   - Tratar falhas de conectividade com fallback gracioso (evitando que lentidão no CMS congestione o PHP-FPM).
2. Implementar o `ReceptorGancho` (Webhooks):
   - Validar assinaturas HMAC SHA-256 no cabeçalho usando `hash_equals` para evitar ataques de temporização.
   - Extrair e validar payload de eventos enviados pelo CMS (ex: criação de usuário, alteração de status).
3. Disponibilizar endpoints no roteador para ingestão assíncrona de eventos.

## Rules
- Nenhuma dependência direta dos arquivos ou banco de dados do CMS.
- Tratamento de timeout obrigatório para proteger o limite de processos do servidor compartilhado.

## Output Format
Classes PHP de transporte HTTP e receptores de eventos criptografados.
