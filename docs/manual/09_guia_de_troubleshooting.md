# Módulo 09: Guia de Troubleshooting & Diagnóstico de Erros 🩺🔍

> **Objetivo deste módulo:** Fornecer um guia rápido e definitivo de resolução dos problemas e erros mais comuns enfrentados durante o desenvolvimento no **ne4x-framework**, ensinando você a debugar como um sênior.

---

## 1. A Mentalidade Sênior de Diagnóstico

Quando algo quebra, programadores inexperientes tentam mudar linhas de código aleatoriamente na esperança de que funcione. Desenvolvedores maduros seguem um método científico:

1. **Leia a Mensagem Exata do Erro:** O PHP 8.2+ diz exatamente o arquivo, a linha e o motivo da falha.
2. **Isole o Problema:** O erro é de Rota? De Banco? De Template? De Tipagem?
3. **Inspecione os Logs:** Verifique `nucleo_framework/Armazenamento/Logs/`.
4. **Rode o Teste Automatizado:** Execute `php testes/executar_todos.php` para verificar se o núcleo está íntegro.

---

## 2. Matriz dos 15 Erros Mais Comuns e Suas Soluções

### 1. `Erro 404: Rota não encontrada`
- **Causa Raiz:** A URL acessada não foi registrada em `nucleo_framework/Configuracao/rotas.php` ou o verbo HTTP está diferente (ex: rota registrada como `post()`, mas você fez uma requisição `GET` pelo navegador).
- **Como Resolver:** Verifique se a rota está registrada exatamente como chamada e se o método HTTP corresponde. Se estiver usando subpastas no cPanel, certifique-se de que a rota não inclua o prefixo `/api_app/`.

---

### 2. `Template de visão [x] não encontrado`
- **Causa Raiz:** O arquivo `.visao.php` não existe no diretório correto ou foi digitado com erro de digitação.
- **Como Resolver:** Se você chamou `$visao->renderizar('clientes.lista')`, certifique-se de que o arquivo físico exista em:
  `nucleo_framework/Visao/Telas/clientes/lista.visao.php`.
  *(Atenção: No Linux/cPanel, os nomes de arquivos diferenciam maiúsculas e minúsculas!)*

---

### 3. `Class "Nucleo\..." not found`
- **Causa Raiz:** Quebra da convenção PSR-4 do Autoloader.
- **Como Resolver:**
  1. Verifique se o namespace no topo do arquivo corresponde exatamente à pasta (ex: `namespace Nucleo\Dados;` para arquivos dentro de `nucleo_framework/Dados/`).
  2. Verifique se o nome da classe é idêntico ao nome do arquivo (ex: `class RepositorioLead` deve estar em `RepositorioLead.php`).

---

### 4. `PDOException: Connection refused (SQLSTATE[HY000] [2002])`
- **Causa Raiz:** O serviço do MySQL local não está rodando ou a porta `3306` está inacessível.
- **Como Resolver:**
  1. Abra o **Laravel Herd** e verifique se os serviços locais estão ativos.
  2. Verifique se o MySQL em `C:\database\mysql` está iniciado.
  3. No terminal, teste: `Test-NetConnection -ComputerName 127.0.0.1 -Port 3306`.

---

### 5. `PDOException: Access denied for user 'root'@'localhost'`
- **Causa Raiz:** A senha configurada no seu MySQL local é diferente do padrão.
- **Como Resolver:** Por padrão, o framework usa `root` sem senha (`""`). Se você configurou uma senha no seu MySQL, defina as variáveis de ambiente `DB_USERNAME` e `DB_PASSWORD` ou ajuste em `nucleo_framework/Configuracao/banco.php`.

---

### 6. `Campo enviado no formulário não é salvo no banco`
- **Causa Raiz:** Proteção Anti-Mass-Assignment ativada.
- **Como Resolver:** Abra o seu repositório (ex: `RepositorioLead.php`) e adicione o novo campo na lista branca do método `obterCamposPermitidos()`. O framework descarta silenciosamente qualquer campo não autorizado para sua segurança!

---

### 7. `Fatal Error: Uncaught TypeError: ... must be of type ...`
- **Causa Raiz:** Violação de `declare(strict_types=1);`.
- **Como Resolver:** O PHP estrito não converte `"123"` (string) para `123` (int) automaticamente. Se o método espera `int`, faça a conversão explícita: `(int)$requisicao->obterDado('idade')`.

---

### 8. `A tela exibe o próprio nome da chave (ex: menu.financeiro)`
- **Causa Raiz:** A chave de tradução não foi cadastrada no dicionário padrão (`pt-BR.php`).
- **Como Resolver:** Abra `nucleo_framework/I18n/Dicionarios/pt-BR.php` e adicione a chave correspondente. O motor utiliza a própria chave como último fallback para não quebrar a tela.

---

### 9. `Assinatura de Webhook inválida (HTTP 401 Unauthorized)`
- **Causa Raiz:**
  1. A chave secreta compartilhada está divergente entre o emissor e o receptor.
  2. O corpo da requisição foi alterado ou formatado antes do cálculo do hash.
- **Como Resolver:** O hash deve ser calculado estritamente sobre `$requisicao->corpoBruto`, sem aplicar `trim()` ou decodificar para array antes do cálculo.

---

### 10. `Flash of Unstyled Content (A página pisca em branco antes do Modo Escuro)`
- **Causa Raiz:** O micro-script inline no `<head>` foi removido ou movido para o final da página.
- **Como Resolver:** Garanta que o script de leitura do `localStorage` esteja no `<head>` do layout mestre `principal.visao.php`, antes de qualquer elemento visual do `<body>`.

---

### 11. `Alterações no arquivo .visao.php não aparecem no navegador`
- **Causa Raiz:** Cache do navegador ou permissão de modificação de data do arquivo.
- **Como Resolver:**
  1. Dê um `Ctrl + F5` no navegador para ignorar o cache local de assets.
  2. Limpe a pasta de visões compiladas rodando no PowerShell:
     ```powershell
     Get-ChildItem -Path nucleo_framework/Armazenamento/Cache/Visoes/*.php | Remove-Item -Force
     ```

---

### 12. `cURL error 28: Operation timed out after 3000 milliseconds`
- **Causa Raiz:** A API externa (WordPress, CRM, etc.) demorou mais de 3 segundos para responder.
- **Como Resolver:** Isso é um comportamento de segurança intencional do `ClienteCmsHttp` para não travar seu servidor! Se a API externa for reconhecidamente lenta, você pode aumentar pontualmente o timeout no construtor ou tratar a falha exibindo uma mensagem amigável para o usuário.

---

### 13. `Caracteres acentuados corrompidos (ex: "ConfiguraÃ§Ã£o")`
- **Causa Raiz:** Arquivo salvo com codificação diferente de UTF-8.
- **Como Resolver:** Certifique-se de que todos os arquivos `.php` e `.visao.php` estejam salvos como **UTF-8 (without BOM)** no seu editor (VS Code / Antigravity). No banco de dados, certifique-se de que a tabela use `utf8mb4`.

---

### 14. `Allowed memory size of ... bytes exhausted`
- **Causa Raiz:** Consulta SQL retornando milhões de registros sem paginação ou laço infinito `while (true)`.
- **Como Resolver:**
  1. Nunca faça `SELECT * FROM tabela` sem `LIMIT` em tabelas volumosas.
  2. Utilize sempre o método `listarTodos(..., limite: 50, deslocamento: 0)` do `RepositorioBase`.

---

### 15. `Erro 500 no cPanel após subir os arquivos`
- **Causa Raiz:**
  1. Permissão incorreta de pastas (pastas devem ser `0755` e arquivos `0644`).
  2. Falta das pastas de cache ou logs.
- **Como Resolver:** O `inicializador.php` cria automaticamente as pastas de cache se elas não existirem, mas você deve garantir que o usuário do Apache/LiteSpeed tenha permissão de escrita em `nucleo_framework/Armazenamento/`.

---

## 3. Comandos Úteis do Dia a Dia

```powershell
# 1. Executar a suíte de testes
php testes/executar_todos.php

# 2. Iniciar servidor local
php -S 127.0.0.1:8000 -t public_html/api_app

# 3. Limpar cache de templates compilados
Get-ChildItem -Path nucleo_framework/Armazenamento/Cache/Visoes/*.php | Remove-Item -Force

# 4. Verificar sintaxe de um arquivo sem executá-lo (Linter)
php -l nucleo_framework/Aplicacao/Controladores/MeuController.php
```

---

## 4. Checklist Pré-Pull Request (O que o Sênior vai checar)

Antes de solicitar revisão de código para a equipe sênior, confira se seu trabalho atende a estes 6 itens:

- [ ] Todos os arquivos PHP possuem `declare(strict_types=1);` no topo.
- [ ] Nenhum SQL utiliza concatenação de variáveis (100% Prepared Statements).
- [ ] O repositório declara a lista branca em `obterCamposPermitidos()`.
- [ ] Todas as novas strings da interface usam `@t` e estão cadastradas nos 3 idiomas (`pt-BR`, `en-US`, `es-ES`).
- [ ] O novo código possui um teste automatizado em `testes/`.
- [ ] O comando `php testes/executar_todos.php` passa com 100% de sucesso sem nenhum aviso (Notice/Warning).
