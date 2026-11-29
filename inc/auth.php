<?php
declare(strict_types=1);

/**
 * Sessão e autenticação do painel do professor (senha única com password_hash) + CSRF.
 */

require_once __DIR__ . '/helpers.php';

function iniciar_sessao_admin(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    carregarConfig();
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
    session_name('dti_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function admin_logado(): bool
{
    iniciar_sessao_admin();
    return !empty($_SESSION['admin']) && ($_SESSION['admin_expira'] ?? 0) > time();
}

function renovar_sessao(): void
{
    $_SESSION['admin_expira'] = time() + 8 * 3600;
}

function csrf_token(): string
{
    iniciar_sessao_admin();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    iniciar_sessao_admin();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function tentar_login(string $senha): bool
{
    iniciar_sessao_admin();
    $hash = (string) cfg('ADMIN_SENHA_HASH', '');
    if ($hash !== '' && password_verify($senha, $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        renovar_sessao();
        return true;
    }
    usleep(800000); // atrasa tentativas por força bruta
    return false;
}

function sair(): void
{
    iniciar_sessao_admin();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    }
    session_destroy();
}

/** Para páginas HTML do painel: redireciona ao login. */
function exigir_admin_pagina(): void
{
    if (!admin_logado()) {
        header('Location: login.php');
        exit;
    }
    renovar_sessao();
}
