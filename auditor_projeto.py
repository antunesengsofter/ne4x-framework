# === INÍCIO DO ARQUIVO: auditor_projeto.py ===
#!/usr/bin/env python3
"""
auditor_projeto.py - Inspetor de Arquitetura, Tamanho de Arquivos e Backup
Compatível com projetos Python, TypeScript/React, PHP, Go e SQL/NoSQL.
Uso no terminal:
  python auditor_projeto.py           # Apenas audita o projeto
  python auditor_projeto.py --backup  # Cria backup .zip e audita o projeto
"""

import os
import sys
import zipfile
import logging
from datetime import datetime
from pathlib import Path

# Constantes de Governança (Nomes Claros)
PASTA_DE_BACKUPS = "backups_seguranca"
ARQUIVO_DE_LOG = "historico_sistema.log"
LIMITE_ALERTA_LINHAS = 200
LIMITE_MAXIMO_LINHAS = 300

EXTENSOES_MONITORADAS = {
    ".py", ".ts", ".tsx", ".js", ".jsx", ".php", ".go", ".sql"
}

PASTAS_IGNORADAS = {
    ".git", "node_modules", ".venv", "venv", "env", "__pycache__",
    "vendor", "dist", "build", ".next", "origem", "exemplo", ".gemini", ".agents",
    ".aiox-core", ".antigravity", ".claude", ".codex", ".cursor", ".github", ".kimi",
    "Cache", "scratch", PASTA_DE_BACKUPS
}

# Configuração do Diário de Bordo (Log)
logging.basicConfig(
    filename=ARQUIVO_DE_LOG,
    level=logging.INFO,
    format="[%(asctime)s] [%(levelname)s] [AUDITOR] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
    encoding="utf-8"
)


def criar_ponto_de_restauracao(diretorio_raiz: Path) -> Path:
    """Cria um backup .zip datado antes de alterações grandes no código."""
    pasta_destino = diretorio_raiz / PASTA_DE_BACKUPS
    pasta_destino.mkdir(exist_ok=True)

    carimbo_tempo = datetime.now().strftime("%Y%m%d_%H%M%S")
    caminho_arquivo_zip = pasta_destino / f"backup_{carimbo_tempo}.zip"

    try:
        with zipfile.ZipFile(caminho_arquivo_zip, "w", zipfile.ZIP_DEFLATED) as arquivo_zip:
            for raiz_atual, subpastas, arquivos in os.walk(diretorio_raiz):
                subpastas[:] = [p for p in subpastas if p not in PASTAS_IGNORADAS]
                for nome_arquivo in arquivos:
                    if nome_arquivo == ARQUIVO_DE_LOG or nome_arquivo == ".env" or (
                        nome_arquivo.startswith(".env.") and nome_arquivo != ".env.example"
                    ):
                        continue
                    caminho_completo = Path(raiz_atual) / nome_arquivo
                    caminho_relativo = caminho_completo.relative_to(diretorio_raiz)
                    arquivo_zip.write(caminho_completo, caminho_relativo)

        logging.info(f"Ponto de restauração criado com sucesso: {caminho_arquivo_zip.name}")
        print(f"📦 [BACKUP] Ponto de restauração salvo em: {caminho_arquivo_zip}")
        return caminho_arquivo_zip
    except Exception as erro_backup:
        logging.error(f"Falha crítica ao gerar backup: {erro_backup}")
        print(f"❌ [ERRO] Falha ao gerar backup: {erro_backup}")
        sys.exit(1)


def contar_linhas_arquivo(caminho_arquivo: Path) -> int:
    """Retorna o total de linhas de um arquivo de código-fonte."""
    try:
        with open(caminho_arquivo, "r", encoding="utf-8", errors="ignore") as arquivo:
            return sum(1 for _ in arquivo)
    except Exception as erro_leitura:
        logging.warning(f"Não foi possível ler {caminho_arquivo}: {erro_leitura}")
        return 0


def auditar_estrutura_projeto(diretorio_raiz: Path) -> int:
    """Verifica arquivos obrigatórios e audita o limite de 200-300 linhas."""
    print("\n🔍 INICIANDO AUDITORIA ARQUITETURAL DO PROJETO...")
    arquivos_em_alerta = []
    arquivos_criticos = []
    total_arquivos_auditados = 0

    # 1. Verifica Guia do Projeto e Variáveis de Ambiente
    tem_architecture = (diretorio_raiz / "ARCHITECTURE.md").exists()
    tem_env = (diretorio_raiz / ".env").exists() or (diretorio_raiz / ".env.example").exists()

    print(f"📄 Guia ARCHITECTURE.md: {'✅ Presente' if tem_architecture else '❌ AUSENTE (Criar imediatamente!)'}")
    print(f"🔐 Configuração .env:    {'✅ Presente' if tem_env else '⚠️ Ausente (.env não encontrado)'}")

    # 2. Varredura de tamanho de arquivos
    for raiz_atual, subpastas, arquivos in os.walk(diretorio_raiz):
        subpastas[:] = [p for p in subpastas if p not in PASTAS_IGNORADAS]
        for nome_arquivo in arquivos:
            caminho_completo = Path(raiz_atual) / nome_arquivo
            if nome_arquivo in {"cache_ferramentas_ia.php", "cache_modelos_ia.php"}:
                continue
            if caminho_completo.suffix in EXTENSOES_MONITORADAS:
                total_arquivos_auditados += 1
                total_linhas = contar_linhas_arquivo(caminho_completo)
                caminho_relativo = caminho_completo.relative_to(diretorio_raiz)

                if total_linhas > LIMITE_MAXIMO_LINHAS:
                    arquivos_criticos.append((str(caminho_relativo), total_linhas))
                elif total_linhas > LIMITE_ALERTA_LINHAS:
                    arquivos_em_alerta.append((str(caminho_relativo), total_linhas))

    print(f"\n📊 Total de arquivos de código auditados: {total_arquivos_auditados}")

    if arquivos_em_alerta:
        print(f"\n⚠️  ALERTA AMARELO (Entre {LIMITE_ALERTA_LINHAS + 1} e {LIMITE_MAXIMO_LINHAS} linhas - Planejar divisão):")
        for caminho, linhas in sorted(arquivos_em_alerta, key=lambda item: item[1], reverse=True):
            print(f"   - {caminho}: {linhas} linhas")

    if arquivos_criticos:
        print(f"\n🚨 VIOLAÇÃO CRÍTICA (Acima de {LIMITE_MAXIMO_LINHAS} linhas - Refatorar em camadas AGORA):")
        for caminho, linhas in sorted(arquivos_criticos, key=lambda item: item[1], reverse=True):
            print(f"   - {caminho}: {linhas} linhas")
            logging.warning(f"Arquivo gigante detectado: {caminho} ({linhas} linhas)")
        return 1

    if not tem_architecture:
        logging.warning("Auditoria reprovada: ARCHITECTURE.md ausente.")
        return 1

    logging.info(f"Auditoria aprovada! {total_arquivos_auditados} arquivos dentro do limite.")
    print("\n✅ [SUCESSO] Todos os arquivos respeitam o teto de 300 linhas e o ARCHITECTURE.md está ativo!\n")
    return 0


if __name__ == "__main__":
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    raiz_projeto = Path.cwd()
    if "--backup" in sys.argv:
        criar_ponto_de_restauracao(raiz_projeto)
    codigo_saida = auditar_estrutura_projeto(raiz_projeto)
    sys.exit(codigo_saida)
# === FIM DO ARQUIVO: auditor_projeto.py ===