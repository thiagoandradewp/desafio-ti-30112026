<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auth.php';

iniciar_sessao_admin();
$erro = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $erro = 'Sessão expirada. Tente de novo.';
    } elseif (tentar_login((string) ($_POST['senha'] ?? ''))) {
        header('Location: index.php');
        exit;
    } else {
        $erro = 'Senha incorreta.';
    }
}
if (admin_logado()) {
    header('Location: index.php');
    exit;
}
cabecalhos_html();
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Entrar · Painel do professor · Desafio TI</title>
<?= fontes_google('family=IBM+Plex+Sans:wght@400;600&family=Rubik:wght@700') ?>
<link rel="stylesheet" href="<?= h(asset('assets/css/admin.css')) ?>">
</head>
<body class="tela-login">
<main class="login-caixa">
  <h1>Desafio TI</h1>
  <p>Painel do professor</p>
  <?php if ($erro): ?><p class="alerta erro" role="alert"><?= h($erro) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required autofocus>
    <button type="submit" class="btn btn-principal">Entrar</button>
  </form>
</main>
</body>
</html>
