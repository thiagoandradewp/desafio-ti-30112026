<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/jogo.php';

api(function () {
    exigir_metodo('POST');
    $r = responder((string) param('token', ''), (int) param('pergunta_id', 0), (string) param('alternativa', ''));
    return ['ok' => true, 'mensagem' => 'Resposta enviada'] + $r;
});
