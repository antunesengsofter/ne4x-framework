---
name: "Sandbox Controller"
description: "Motor isolado de execução para scripts e chamadas sistêmicas com restrições."
---

# Sandbox Controller (Skill)

Skill mandatória provida para o `Execution Agent`. O núcleo de tudo que é ação executável real.

## Funções Providas
- `run_command(cmd, timeout)`: Executa um comando simples de shell encapsulado numa imagem Docker ou cgroup eBPF padrão.
- `write_sandboxed_file(path, content)`: Escreve no sistema de arquivos do contêiner, nunca na árvore nativa local (exceto quando mapeado explicitamente pelo usuário host em um volume específico).
- `run_python_script(script_text)`: Instancia um micro-runtime de Python para rodar a string e devolver stdout/stderr, sem acesso à internet externa.

## Hardening
O Controller impõe timeouts rígidos (ex: scripts travados são mortos após 30 segundos) e não repassa *environment variables* locais ou chaves SSH ao ambiente da sandbox de forma não explícita.
