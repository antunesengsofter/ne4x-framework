<?php

declare(strict_types=1);

use Nucleo\Http\Requisicao;
use Nucleo\Http\Resposta;
use Nucleo\Http\Roteador;

require dirname(__DIR__) . '/nucleo_framework/inicializador.php';

$roteador = new Roteador();
(require CAMINHO_NUCLEO . 'Configuracao/rotas.php')($roteador);
foreach ($roteador->obterTodasRotas() as $rota) {
    $controlador = $rota['controlador'];
    if (!str_contains($controlador, '@')) {
        continue;
    }

    [$classe, $metodo] = explode('@', $controlador, 2);
    $ref = new ReflectionMethod($classe, $metodo);
    $entrada = $ref->getParameters()[0] ?? null;
    $saida = $ref->getReturnType();
    if (!$ref->isPublic() || (string) $entrada?->getType() !== Requisicao::class
        || !in_array((string) $saida, [Resposta::class, 'array', 'string'], true)) {
        fwrite(STDERR, "Assinatura incompatível em {$controlador}\n");
        exit(1);
    }
}
echo "Contratos dos controladores HTTP verificados.\n";
