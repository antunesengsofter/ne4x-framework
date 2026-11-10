<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'nucleo_framework' . DIRECTORY_SEPARATOR . 'inicializador.php';

use Nucleo\Banco\ConexaoBanco;

$pdo = ConexaoBanco::obterInstancia()->obterPdo();

echo "======================================================================\n";
echo "🔍 EVIDÊNCIA DETERMINÍSTICA: SCHEMA FÍSICO NO MYSQL (DESCRIBE com_assinaturas)\n";
echo "======================================================================\n";

$colunas = $pdo->query("DESCRIBE com_assinaturas")->fetchAll(PDO::FETCH_ASSOC);
foreach ($colunas as $col) {
    printf("%-20s | %-18s | %-6s | %-4s | %-20s | %s\n", 
        $col['Field'], 
        $col['Type'], 
        $col['Null'], 
        $col['Key'], 
        (string)$col['Default'], 
        $col['Extra']
    );
}

echo "\n======================================================================\n";
echo "📊 REGISTROS FÍSICOS PERSISTIDOS NO MYSQL (SELECT * FROM com_assinaturas)\n";
echo "======================================================================\n";

$registros = $pdo->query("SELECT id, id_tenant, id_cliente, titulo_plano, valor_mensal, dia_vencimento, situacao, chave_pix, excluido_em FROM com_assinaturas ORDER BY id ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

foreach ($registros as $r) {
    printf("ID: #%-3d | Tenant: %-2d | Cliente: #%-3d | Plano: %-32s | R$ %-8.2f | Dia: %-2d | Situação: %-9s | Excluído: %s\n",
        $r['id'],
        $r['id_tenant'],
        $r['id_cliente'],
        substr($r['titulo_plano'], 0, 32),
        (float)$r['valor_mensal'],
        $r['dia_vencimento'],
        $r['situacao'],
        $r['excluido_em'] ?? 'NULL (Ativo)'
    );
}
echo "======================================================================\n";

