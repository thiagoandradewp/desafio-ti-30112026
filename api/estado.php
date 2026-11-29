<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/jogo.php';

api(function () {
    $token = $_GET['token'] ?? ($_COOKIE['dti_token'] ?? null);
    return estado_aluno(is_string($token) ? $token : null);
});
