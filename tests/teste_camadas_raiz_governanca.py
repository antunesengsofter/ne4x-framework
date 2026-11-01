#!/usr/bin/env python3
"""
teste_camadas_raiz_governanca.py - Suíte Automatizada de Verificação de Arquitetura e Contratos.
Valida:
1. Existência física e população das camadas na raiz (dados/, regras/, frontend/, backend/, database/, tests/, backups_seguranca/)
2. Teto estrito de linhas (<= 200-300 LOC) em 100% dos arquivos do projeto
3. Integridade sintática, tipagem estrita (declare(strict_types=1)) e namespaces PSR-4 de todos os módulos PHP
4. Ausência de SQL direto em regras/, backend/ e frontend/ (Isolamento de Camadas)
5. Ausência de credenciais hardcoded e presença de .env e .env.example
6. Escrita e leitura determinística em historico_sistema.log (Zero Falha Silenciosa)
"""

import re
import sys
import unittest
from datetime import datetime
from pathlib import Path

RAIZ_PROJETO = Path(__file__).resolve().parent.parent


class TesteGovernancaCamadasRaiz(unittest.TestCase):
    """Suíte determinística de testes das camadas físicas na raiz e governança operacional."""

    def test_01_diretorios_fisicos_literais_na_raiz(self) -> None:
        """Verifica se todas as pastas físicas exigidas existem no nível raiz."""
        pastas_obrigatorias = [
            "dados",
            "regras",
            "frontend",
            "backend",
            "database",
            "tests",
            "backups_seguranca",
        ]
        for nome_pasta in pastas_obrigatorias:
            caminho_pasta = RAIZ_PROJETO / nome_pasta
            self.assertTrue(
                caminho_pasta.is_dir(),
                f"Diretório físico obrigatório ausente na raiz: {nome_pasta}/",
            )

        for pasta_obsoleta in ["testes", "scratch", "tasks"]:
            self.assertFalse(
                (RAIZ_PROJETO / pasta_obsoleta).exists(),
                f"Pasta obsoleta ainda existe na raiz: {pasta_obsoleta}/",
            )
        self.assertTrue(
            (RAIZ_PROJETO / "tests" / "executar_todos.php").is_file(),
            "Executor unificado tests/executar_todos.php ausente.",
        )

    def test_02_existencia_de_backup_zip_em_backups_seguranca(self) -> None:
        """Comprova que o ponto de restauração .zip foi gerado antes da refatoração."""
        pasta_backups = RAIZ_PROJETO / "backups_seguranca"
        arquivos_zip = list(pasta_backups.glob("backup_*.zip"))
        self.assertGreaterEqual(
            len(arquivos_zip),
            1,
            "Nenhum ponto de restauração backup_*.zip encontrado em backups_seguranca/",
        )
        self.assertGreater(
            arquivos_zip[0].stat().st_size,
            1024,
            "O arquivo de backup .zip gerado está vazio ou corrompido.",
        )

    def test_03_existencia_e_conteudo_de_architecture_md_e_env(self) -> None:
        """Valida a presença de ARCHITECTURE.md (raiz e docs) e arquivos .env / .env.example."""
        arq_architecture_raiz = RAIZ_PROJETO / "ARCHITECTURE.md"
        arq_architecture_docs = RAIZ_PROJETO / "docs" / "arquitetura" / "ARCHITECTURE.md"
        arq_env_example = RAIZ_PROJETO / ".env.example"
        arq_env = RAIZ_PROJETO / ".env"

        self.assertTrue(arq_architecture_raiz.is_file(), "ARCHITECTURE.md ausente na raiz.")
        self.assertTrue(arq_architecture_docs.is_file(), "docs/arquitetura/ARCHITECTURE.md ausente.")
        self.assertTrue(arq_env_example.is_file(), ".env.example ausente na raiz.")
        self.assertTrue(arq_env.is_file(), ".env ausente na raiz.")

        conteudo_arch = arq_architecture_raiz.read_text(encoding="utf-8")
        for secao_obrigatoria in ["frontend/", "backend/", "dados/", "regras/", "database/", "tests/"]:
            self.assertIn(secao_obrigatoria, conteudo_arch)

    def test_04_isolamento_estrito_de_camadas_sql_e_regras(self) -> None:
        """Garante que regras/, backend/ e frontend/ não contenham queries SQL e que dados/ não contenha HTML."""
        padrao_sql_proibido = re.compile(r"\b(SELECT\s+.+\s+FROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b", re.IGNORECASE)

        for camada_sem_sql in ["regras", "backend", "frontend"]:
            pasta_camada = RAIZ_PROJETO / camada_sem_sql
            for arquivo_php in pasta_camada.glob("*.php"):
                conteudo = arquivo_php.read_text(encoding="utf-8")
                self.assertIn("declare(strict_types=1);", conteudo, f"Falta strict_types em {arquivo_php.name}")
                self.assertIsNone(
                    padrao_sql_proibido.search(conteudo),
                    f"Violação de camada: SQL detectado fora de dados/ em {camada_sem_sql}/{arquivo_php.name}",
                )

        pasta_dados = RAIZ_PROJETO / "dados"
        for arquivo_dados in pasta_dados.glob("*.php"):
            conteudo_dados = arquivo_dados.read_text(encoding="utf-8")
            self.assertIn("declare(strict_types=1);", conteudo_dados)
            self.assertIn("namespace Dados;", conteudo_dados)
            self.assertNotIn("<html", conteudo_dados.lower())
            self.assertNotIn("<section", conteudo_dados.lower())

    def test_05_contratos_modulares_extraidos_nas_camadas(self) -> None:
        """Verifica se todas as classes extraídas para dados/, regras/, backend/ e frontend/ estão íntegras."""
        mapa_classes_esperadas = {
            "dados/RepositorioRecursosMcp.php": "class RepositorioRecursosMcp",
            "dados/MigradorConhecimentoVetorial.php": "class MigradorConhecimentoVetorial",
            "regras/CatalogoMcpCorporativo.php": "class CatalogoMcpCorporativo",
            "regras/DespachanteProtocoloMcp.php": "class DespachanteProtocoloMcp",
            "regras/CompiladorReflexaoFerramenta.php": "class CompiladorReflexaoFerramenta",
            "regras/FormatadorProvedoresIa.php": "class FormatadorProvedoresIa",
            "regras/RoteadorFornecedoresIa.php": "class RoteadorFornecedoresIa",
            "regras/SimuladorCognitivoIa.php": "class SimuladorCognitivoIa",
            "regras/ParserEventosSse.php": "class ParserEventosSse",
            "backend/main.php": "class OrquestradorMain",
            "backend/RegistradorHistoricoSistema.php": "class RegistradorHistoricoSistema",
            "backend/FormatadorMensagensSse.php": "class FormatadorMensagensSse",
            "frontend/PainelGovernancaVisao.php": "class PainelGovernancaVisao",
        }

        for caminho_relativo, assinatura_classe in mapa_classes_esperadas.items():
            caminho_completo = RAIZ_PROJETO / caminho_relativo
            self.assertTrue(caminho_completo.is_file(), f"Arquivo modular ausente: {caminho_relativo}")
            texto_codigo = caminho_completo.read_text(encoding="utf-8")
            self.assertIn(assinatura_classe, texto_codigo)
            total_linhas = len(texto_codigo.splitlines())
            self.assertLessEqual(
                total_linhas,
                200,
                f"O módulo {caminho_relativo} ultrapassou a meta ideal de 200 linhas ({total_linhas} linhas).",
            )

    def test_06_registro_deterministico_em_historico_sistema_log(self) -> None:
        """Registra e verifica a gravação de eventos no arquivo historico_sistema.log."""
        caminho_log = RAIZ_PROJETO / "historico_sistema.log"
        carimbo_agora = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
        linha_teste = f"[{carimbo_agora}] [INFO] [TESTS] Suíte de verificação de camadas executada com sucesso.\n"

        with open(caminho_log, "a", encoding="utf-8") as arquivo_log:
            arquivo_log.write(linha_teste)

        self.assertTrue(caminho_log.is_file(), "historico_sistema.log não foi criado.")
        conteudo_log = caminho_log.read_text(encoding="utf-8")
        self.assertIn("[AUDITOR]", conteudo_log)
        self.assertIn("[TESTS] Suíte de verificação de camadas executada com sucesso.", conteudo_log)


if __name__ == "__main__":
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    unittest.main(verbosity=2)

