<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/helpers.php';

carregarConfig();
cabecalhos_html();
header('Cache-Control: no-cache');
$polling = max(1500, min(2000, (int) cfg('POLLING_TELAO_MS', 1500)));
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Telão · Desafio TI</title>
<?= fontes_google('family=IBM+Plex+Sans:wght@400;600&family=Rubik:wght@500;700;800') ?>
<link rel="stylesheet" href="<?= h(asset('assets/css/telao.css')) ?>">
</head>
<body data-polling="<?= (int) $polling ?>" data-base-url="<?= h(base_url()) ?>">
<header class="t-topo">
  <div class="t-marca">Desafio <b>TI</b></div>
  <div id="t-status" class="t-status"></div>
  <div id="t-conexao" class="t-conexao" hidden>Reconectando…</div>
</header>

<main class="t-palco">

  <!-- Inscrições / espera -->
  <section id="s-inscricoes" class="t-sec">
    <aside class="t-qr-col">
      <div id="qr-bloco" class="t-qr-bloco">
        <p class="t-chamada">Aponte a câmera do celular</p>
        <div id="qr" class="t-qr" role="img" aria-label="QR code para entrar no desafio"></div>
        <p id="qr-url" class="t-url"></p>
      </div>
      <div id="msg-bloco" class="t-msg-bloco" hidden>
        <p id="msg-titulo" class="t-msg-titulo"></p>
        <p id="msg-sub" class="t-msg-sub"></p>
      </div>
      <div class="t-contadores">
        <div><span id="c-total">0</span><small>inscritos</small></div>
        <div><span id="c-b">0</span><small>Belmonte</small></div>
        <div><span id="c-m">0</span><small>Mirandiba</small></div>
      </div>
    </aside>
    <div id="equipes" class="t-equipes"></div>
  </section>

  <!-- Pergunta aberta / fechada / revelada -->
  <section id="s-pergunta" class="t-sec">
    <div class="t-perg-cab">
      <span id="p-categoria" class="t-chip"></span>
      <span id="p-numero" class="t-perg-num"></span>
      <div id="p-relogio" class="t-relogio" aria-live="off"><span id="p-tempo"></span></div>
    </div>
    <h1 id="p-enunciado" class="t-enunciado"></h1>
    <div id="p-corpo" class="t-perg-corpo">
      <div id="p-midia" class="t-midia">
        <img id="p-imagem" alt="Imagem da peça" hidden>
        <div id="p-grafico" class="t-grafico" hidden></div>
      </div>
      <div id="p-alternativas" class="t-alternativas"></div>
    </div>
    <div class="t-perg-rodape">
      <div id="p-respostas" class="t-respostas"></div>
      <p id="p-explicacao" class="t-explicacao" hidden></p>
    </div>
  </section>

  <!-- Placar -->
  <section id="s-placar" class="t-sec">
    <h1 class="t-titulo-sec">Placar</h1>
    <ol id="placar-lista" class="t-placar"></ol>
  </section>

  <!-- Pódio -->
  <section id="s-podio" class="t-sec">
    <h1 class="t-titulo-sec">Pódio final</h1>
    <div id="podio" class="t-podio"></div>
    <ol id="podio-demais" class="t-demais"></ol>
  </section>
</main>

<footer class="t-rodape">Desafio TI · Visita técnica · Senac Serra Talhada · 30/11/2026</footer>

<script src="<?= h(asset('assets/js/vendor/qrcode.js')) ?>"></script>
<script src="<?= h(asset('assets/js/telao.js')) ?>"></script>
</body>
</html>
