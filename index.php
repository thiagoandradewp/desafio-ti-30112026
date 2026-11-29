<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/helpers.php';

carregarConfig();
cabecalhos_html();
header('Cache-Control: no-cache');
$polling = max(1500, min(2000, (int) cfg('POLLING_ALUNO_MS', 2000)));
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0E2A47">
<title>Desafio TI</title>
<?= fontes_google('family=IBM+Plex+Sans:wght@400;600&family=Rubik:wght@700') ?>
<link rel="stylesheet" href="<?= h(asset('assets/css/aluno.css')) ?>">
</head>
<body>
<header class="topo">
  <span class="marca">Desafio <b>TI</b></span>
  <span id="topo-equipe" class="topo-equipe" hidden></span>
</header>

<div id="reconectando" class="reconectando" role="status" hidden>Reconectando…</div>

<main id="app" data-polling="<?= (int) $polling ?>" aria-live="polite">

  <section id="tela-carregando" class="tela ativa">
    <p class="centro suave">Carregando…</p>
  </section>

  <!-- 1. Inscrição -->
  <section id="tela-inscricao" class="tela">
    <h1>Entre no desafio</h1>
    <form id="form-inscricao" novalidate>
      <label for="nome">Seu nome ou da dupla</label>
      <input id="nome" name="nome" type="text" maxlength="40" minlength="2" autocomplete="off" autocapitalize="words" required>
      <fieldset class="escolas">
        <legend>Escola</legend>
        <button type="button" class="btn-escola" data-escola="B" aria-pressed="false">
          <strong>EREM Dr. Walmir Campos Bezerra</strong><span>(Belmonte)</span>
        </button>
        <button type="button" class="btn-escola" data-escola="M" aria-pressed="false">
          <strong>EREM Francisco Pires</strong><span>(Mirandiba)</span>
        </button>
      </fieldset>
      <p id="erro-inscricao" class="erro" role="alert" hidden></p>
      <button id="btn-entrar" type="submit" class="btn-principal">Entrar no desafio</button>
      <p class="lgpd">Usamos seu nome só para o jogo de hoje.</p>
    </form>
  </section>

  <section id="tela-encerradas" class="tela">
    <div class="cartao centro">
      <h1>Inscrições encerradas</h1>
      <p class="suave">Fale com o professor se você ainda não entrou.</p>
    </div>
  </section>

  <!-- 2. Espera -->
  <section id="tela-espera" class="tela">
    <div class="cartao-equipe" id="espera-cartao">
      <p>Você está na</p>
      <h1 id="espera-equipe">Equipe</h1>
    </div>
    <p class="olhe">Olhe para o telão</p>
    <div class="cartao">
      <h2>Sua equipe</h2>
      <ul id="espera-colegas" class="colegas"></ul>
    </div>
  </section>

  <!-- 3. Pergunta aberta / fechada -->
  <section id="tela-pergunta" class="tela">
    <div class="pergunta-topo">
      <span id="perg-numero" class="perg-numero"></span>
      <span id="perg-tempo" class="perg-tempo" aria-label="Tempo restante"></span>
    </div>
    <div class="barra-tempo"><div id="perg-barra"></div></div>
    <p id="perg-enunciado" class="perg-enunciado"></p>
    <div id="alternativas" class="alternativas"></div>
    <p id="perg-aviso" class="aviso" role="status" hidden></p>
  </section>

  <!-- 4. Revelada -->
  <section id="tela-revelada" class="tela">
    <div id="rev-cartao" class="cartao-resultado">
      <h1 id="rev-titulo"></h1>
      <p id="rev-pontos" class="rev-pontos"></p>
    </div>
    <div class="cartao">
      <p class="suave">Resposta certa</p>
      <p id="rev-certa" class="rev-certa"></p>
      <p id="rev-sua" class="suave"></p>
    </div>
    <div class="cartao">
      <p id="rev-equipe-pontos"></p>
      <p id="rev-posicao" class="posicao"></p>
    </div>
  </section>

  <!-- Placar -->
  <section id="tela-placar" class="tela">
    <div class="cartao centro">
      <p class="suave">Placar parcial</p>
      <p id="placar-posicao" class="posicao grande"></p>
      <p id="placar-pontos"></p>
    </div>
    <p class="olhe">Olhe para o telão</p>
  </section>

  <!-- 5. Fim -->
  <section id="tela-fim" class="tela">
    <div class="cartao-equipe" id="fim-cartao">
      <p>Sua equipe terminou em</p>
      <h1 id="fim-posicao"></h1>
      <p id="fim-pontos"></p>
    </div>
    <div class="cartao centro">
      <h2>Obrigado por participar!</h2>
      <p class="suave">Desafio TI · Visita técnica · Senac Serra Talhada</p>
    </div>
  </section>
</main>
<script src="<?= h(asset('assets/js/aluno.js')) ?>"></script>
</body>
</html>
