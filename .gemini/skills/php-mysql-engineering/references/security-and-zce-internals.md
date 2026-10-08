# Segurança Defensiva (OWASP) & PHP Internals (ZCE)

Este guia sintetiza as diretrizes de segurança da informação (OWASP Top 10), mitigação de vulnerabilidades comuns em PHP e aprofundamentos da arquitetura interna do **Zend Engine** e certificação **Zend Certified Engineer (ZCE)**.

---

## 1. Defesas Contra OWASP Top 10 em PHP

### A01: Broken Access Control (Controle de Acesso Quebrado / IDOR)
Nunca confie em IDs enviados pelo cliente sem validar a propriedade do recurso:
```php
// Inseguro: Qualquer usuário pode deletar a conta de outro passando id=5
// Seguro: Valide a autorização contra o usuário da sessão autenticada
final class DeleteAccountAction
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private AuthorizationCheckerInterface $auth
    ) {}

    public function __invoke(int $accountId, AuthenticatedUser $currentUser): void
    {
        $account = $this->accounts->findById($accountId);
        if (!$account) {
            throw new NotFoundException("Conta não encontrada.");
        }

        if (!$this->auth->canAccess($currentUser, $account)) {
            throw new ForbiddenException("Acesso negado.");
        }

        $this->accounts->delete($account);
    }
}
```

### A02: Cryptographic Failures & Gerenciamento de Senhas
Utilize sempre a API nativa de hashing com `ARGON2ID` ou `BCRYPT`:
```php
declare(strict_types=1);

// Hashing com Argon2id
$hash = password_hash($senhaPlana, PASSWORD_ARGON2ID, [
    'memory_cost' => 65536, // 64 MB
    'time_cost'   => 4,     // 4 iterações
    'threads'     => 1,     // 1 thread
]);

// Verificação em tempo constante
if (password_verify($senhaInformada, $hash)) {
    // Verifica se os parâmetros de custo foram alterados no servidor
    if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
        $novoHash = password_hash($senhaInformada, PASSWORD_ARGON2ID);
        $userRepository->updatePasswordHash($user->getId(), $novoHash);
    }
    // Login bem-sucedido
}
```

### A03: Injection (SQLi, Command Injection)
- **SQL:** Utilize exclusivamente PDO com Prepared Statements.
- **Linha de Comando:** Evite funções como `exec()`, `shell_exec()`, `system()`. Se inevitável, utilize `escapeshellarg()` ou preferencialmente a biblioteca `Symfony\Component\Process\Process`.

### A07: Identification and Authentication Failures (Session Security)
Configure o gerenciamento de sessão seguro no `php.ini` ou em runtime:
```ini
; php.ini seguro
session.use_strict_mode = 1
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = "Strict"
session.use_only_cookies = 1
session.sid_length = 48
session.sid_bits_per_character = 6
```
Ao autenticar o usuário, regenere o ID da sessão imediatamente para evitar **Session Fixation**:
```php
session_regenerate_id(true); // true remove os dados da sessão antiga
$_SESSION['user_id'] = $user->getId();
```

### A08: Software and Data Integrity Failures (Upload Seguro de Arquivos)
```php
final class SecureFileUploader
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'application/pdf' => 'pdf'
    ];

    public function upload(array $fileInfo, string $storageDir): string
    {
        if ($fileInfo['error'] !== UPLOAD_ERR_OK) {
            throw new UploadException("Falha no upload: código " . $fileInfo['error']);
        }

        // 1. Limita tamanho máximo (ex: 5MB)
        if ($fileInfo['size'] > 5 * 1024 * 1024) {
            throw new UploadException("Arquivo excede o limite de 5MB.");
        }

        // 2. Inspeciona os bytes mágicos reais do arquivo (não confie no $_FILES['type'])
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($fileInfo['tmp_name']);

        if (!array_key_exists($realMime, self::ALLOWED_MIME_TYPES)) {
            throw new UploadException("Tipo de arquivo não permitido: {$realMime}");
        }

        // 3. Gera nome aleatório e salva fora do document_root público
        $extension = self::ALLOWED_MIME_TYPES[$realMime];
        $safeName = sprintf('%s.%s', bin2hex(random_bytes(16)), $extension);
        $destination = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($fileInfo['tmp_name'], $destination)) {
            throw new UploadException("Erro ao mover arquivo para o destino.");
        }

        return $safeName;
    }
}
```

---

## 2. Zend Engine Internals & Tópicos ZCE

### Ciclo de Vida do Script PHP & Zvals
No Zend Engine, toda variável é representada por uma estrutura C chamada `zval` (Zend Value).
- **Reference Counting (refcount):** Mantém o registro de quantos símbolos apontam para o mesmo valor em memória.
- **Copy-on-Write (COW):** Ao atribuir `$b = $a;`, a memória não é duplicada imediatamente. O valor só é copiado quando uma das variáveis é modificada.
- **Garbage Collector (GC):** Detecta e desaloca referências circulares (ex: Objeto A aponta para Objeto B, que aponta de volta para Objeto A) através do algoritmo de coloração de nós em buffers do Zend Engine.

### OPcache & Preloading
O OPcache elimina a necessidade de compilar os scripts PHP a cada requisição HTTP:
1. **Lexical Analysis (Tokenizer):** Transforma o código-fonte em tokens (`T_STRING`, `T_VARIABLE`).
2. **Parsing:** Gera a Árvore Sintática Abstrata (AST - Abstract Syntax Tree).
3. **Compilation:** Compila a AST em Opcodes (instruções de máquina virtual do Zend Engine).
4. **Optimization:** Aplica otimizações de passagem única/múltipla nos opcodes.
5. **Shared Memory:** Grava os opcodes compilados na memória compartilhada (SHM).

```ini
; Configuração de Alto Desempenho para Produção
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0 ; Não checa modificação de arquivos em disco em produção
opcache.save_comments = 1
opcache.preload = /var/www/app/preload.php
```

### Streams e Wrappers Nativos
PHP trata fluxos de dados via abstração de Streams (`php://stdin`, `php://input`, `php://memory`, `php://temp`):
```php
// Leitura de payload raw em API sem carregar tudo em RAM
$stream = fopen('php://input', 'rb');
$destination = fopen('/tmp/incoming_payload.bin', 'wb');
stream_copy_to_stream($stream, $destination);
fclose($stream);
fclose($destination);
```
