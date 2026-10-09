# Módulo 01: Onboarding, Setup Local & Ambiente Herd 💻

> **Objetivo deste módulo:** Configurar seu ambiente de desenvolvimento local no Windows utilizando o **Laravel Herd**, conectar ao MySQL local e entender a estrutura física de segurança do **ne4x-framework**.

---

## 1. Visão Geral do Nosso Ambiente Local

Na Ne4x, padronizamos o ambiente de desenvolvimento local no Windows utilizando o **Laravel Herd**. O Herd gerencia binários nativos de PHP (PHP 8.2, 8.3 e 8.4) sem a lentidão de containers Docker ou a complexidade de máquinas virtuais, entregando tempo de resposta instantâneo.

### 📌 Parâmetros e Caminhos Oficiais do Workspace

| Componente | Caminho / Parâmetro | Observação |
| :--- | :--- | :--- |
| **Executável do Laravel Herd** | `C:\Program Files\Herd\Herd.exe` | Gerenciador de serviços e PHP |
| **Diretório Raiz dos Projetos** | `C:\Users\Antunes\Herd` | Onde os repositórios são clonados |
| **Instalação do MySQL** | `C:\database\mysql` | Instalação do banco local |
| **Host do Banco de Dados** | `127.0.0.1` | Loopback local seguro |
| **Porta do MySQL** | `3306` | Porta padrão de conexão |
| **Usuário Padrão** | `root` | Ambiente de desenvolvimento |
| **Senha Padrão** | `""` (vazia) | Sem senha no ambiente local |
| **Banco Padrão** | `ne4x_banco` | Base utilizada pelo framework |

---

## 2. A Arquitetura de Isolamento Físico de Pastas

Uma das principais falhas de segurança cometidas por programadores iniciantes em PHP é colocar todos os arquivos do projeto dentro da pasta pública (`public_html` ou `htdocs`). Se o servidor web sofrer uma falha de configuração ou não processar o PHP, arquivos com senhas, configurações de banco e regras de negócio podem ser baixados em texto puro por qualquer visitante!

No **ne4x-framework**, nós aplicamos **Isolamento Físico Absoluto**:

```
C:\Users\Antunes\Herd\ne4x-framework\
├── nucleo_framework/                 🔒 ZONA PROTEGIDA (FORA DA WEB)
│   ├── Aplicacao/                    ├── NUNCA é servida diretamente pelo Apache/LiteSpeed
│   ├── Configuracao/                 ├── Contém credenciais, regras de negócio e templates
│   ├── Dados/                        └── Inacessível via navegador (Retorna 403 / Fora do root)
│   ├── Http/
│   ├── I18n/
│   ├── Visao/
│   └── inicializador.php             <-- Autoloader PSR-4 nativo
│
└── public_html/
    └── api_app/                      🌐 ZONA PÚBLICA (DOCUMENT ROOT)
        ├── .htaccess                 ├── Única pasta exposta publicamente na Internet
        └── index.php                 └── Ponto de entrada único (Front Controller)
```

### Por que fazemos assim?
1. **Proteção Total contra Vazamento de Código:** Mesmo que o motor PHP pare de funcionar no servidor, ninguém consegue ver o código dentro de `nucleo_framework/` porque o servidor web só enxerga `public_html/api_app/`.
2. **Compatibilidade com cPanel:** Servidores compartilhados usam `public_html/` como raiz. Ao subir o projeto, a pasta `nucleo_framework/` fica um nível acima da raiz pública (`/home/usuario/nucleo_framework/`), garantindo segurança bancária.

---

## 3. Passo a Passo de Instalação e Execução

### Passo 1: Clonar ou Navegar para o Repositório
Abra o PowerShell no diretório do Herd:
```powershell
cd C:\Users\Antunes\Herd\ne4x-framework
```

### Passo 2: Validar o Arquivo de Configuração de Ambiente
O framework lê os parâmetros do Herd em `nucleo_framework/Configuracao/ambiente.php`:
```php
<?php

declare(strict_types=1);

return [
    'herd_executavel' => 'C:\\Program Files\\Herd\\Herd.exe',
    'herd_projetos'   => 'C:\\Users\\Antunes\\Herd',
    'mysql_diretorio' => 'C:\\database\\mysql',
];
```

### Passo 3: Executar a Suíte de Validação
Antes de iniciar qualquer código, valide se todo o ecossistema está verde:
```powershell
php testes/executar_todos.php
```

A saída esperada deve ser:
```text
🎉 TODAS AS SUÍTES PASSARAM COM 100% DE SUCESSO!
Ambiente pronto para produção em cPanel / LiteSpeed / CloudLinux.
```

### Passo 4: Servir a Aplicação no Navegador
Para testar a interface gráfica com temas e internacionalização, você pode iniciar o servidor embutido do PHP apontando para o diretório público:
```powershell
php -S 127.0.0.1:8000 -t public_html/api_app
```
Agora abra seu navegador e acesse:
- Painel Corporativo: `http://127.0.0.1:8000/`
- Em Inglês: `http://127.0.0.1:8000/?lang=en-US`
- Em Espanhol: `http://127.0.0.1:8000/?lang=es-ES`
- Endpoint de Status: `http://127.0.0.1:8000/api/status`

---

## 4. Certo vs. Errado (Guia Anti-Falhas para Juniores)

| ❌ Errado (Anti-Pattern) | ✅ Certo (Padrão Ne4x) | Por que faz a diferença? |
| :--- | :--- | :--- |
| Criar novos arquivos `.php` diretamente dentro de `public_html/api_app/` (ex: `cadastro.php`). | Criar um Controller em `nucleo_framework/Aplicacao/Controladores/` e registrar a rota em `rotas.php`. | Mantém o ponto de entrada único (`index.php`), protege o código contra acesso direto e garante o ciclo HTTP. |
| Escrever senhas ou dados de conexão fixos (hardcoded) dentro dos arquivos do framework. | Usar `nucleo_framework/Configuracao/banco.php` com variáveis de ambiente e fallbacks seguros. | Evita subir senhas de produção para o controle de versão (Git). |
| Instalar bibliotecas pesadas via `composer require` sem aprovação do time sênior. | Utilizar as classes e utilitários nativos que o framework já disponibiliza. | Preserva o teto de 4.0 MB de memória e a velocidade de execução sem dependências em runtime. |

---

## 5. Próximo Passo
Com o ambiente configurado e testado, avance para o [Módulo 02: Ciclo de Vida HTTP e Kernel](02_arquitetura_e_ciclo_de_vida_http.md) para compreender o que acontece por baixo do capô a cada clique no navegador.
