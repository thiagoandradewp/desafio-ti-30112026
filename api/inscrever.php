<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/jogo.php';

api(function () {
    exigir_metodo('POST');
    $p = inscrever((string) param('nome', ''), (string) param('escola', ''), ip_cliente());
    // Token também em cookie (além do localStorage do celular), válido por 1 dia.
    setcookie('dti_token', $p['token'], [
        'expires' => time() + 86400, 'path' => '/', 'httponly' => false, 'samesite' => 'Lax',
        'secure' => (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off'),
    ]);
    return ['ok' => true] + $p;
});
