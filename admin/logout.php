<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auth.php';

iniciar_sessao_admin();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && csrf_valido($_POST['csrf'] ?? null)) {
    sair();
}
header('Location: login.php');
