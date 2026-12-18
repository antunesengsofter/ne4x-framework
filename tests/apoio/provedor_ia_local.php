<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    return;
}
$entrada = json_decode((string) file_get_contents('php://input'), true, 64, JSON_THROW_ON_ERROR);
$uso = ['total_tokens' => 81];
if (empty($entrada['stream'])) {
    header('Content-Type: application/json');
    echo json_encode(['choices' => [['message' => ['content' => 'Resposta local']]], 'usage' => $uso], JSON_THROW_ON_ERROR);
    return;
}
header('Content-Type: text/event-stream');
$eventos = [
    ['choices' => [['delta' => ['content' => 'Resposta local']]]],
    ['choices' => [['finish_reason' => 'stop']]],
];
if (($entrada['stream_options']['include_usage'] ?? false) === true) {
    $eventos[] = ['choices' => [], 'usage' => $uso];
}
foreach ($eventos as $evento) {
    echo 'data: ' . json_encode($evento, JSON_THROW_ON_ERROR) . "\n\n";
    flush();
}
echo "data: [DONE]\n\n";
