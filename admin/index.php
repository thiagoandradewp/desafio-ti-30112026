<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auth.php';

exigir_admin_pagina();
cabecalhos_html();
header('Cache-Control: no-store');
$csrf = csrf_token();
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= h($csrf) ?>">
<title>Painel do professor · Desafio TI</title>
<?= fontes_google('family=IBM+Plex+Sans:wght@400;600&family=Rubik:wght@700') ?>
<link rel="stylesheet" href="<?= h(asset('assets/css/admin.css')) ?>">
</head>
<body>
<header class="a-topo">
  <div class="a-marca">Desafio <b>TI</b> <span>· Painel do professor</span></div>
  <nav class="a-abas" role="tablist">
    <button role="tab" data-aba="jogo" aria-selected="true">Jogo</button>
    <button role="tab" data-aba="equipes" aria-selected="false">Equipes</button>
    <button role="tab" data-aba="perguntas" aria-selected="false">Perguntas</button>
    <button role="tab" data-aba="pontos" aria-selected="false">Pontuação</button>
    <button role="tab" data-aba="dados" aria-selected="false">Resultados e dados</button>
  </nav>
  <div class="a-links">
    <a href="../telao.php" target="telao" rel="noopener">Abrir telão ↗</a>
    <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button type="submit" class="link">Sair</button></form>
  </div>
</header>

<div id="aviso" class="a-aviso" role="status" hidden></div>

<main>
  <!-- ================= JOGO ================= -->
  <section id="aba-jogo" class="aba ativa" role="tabpanel">
    <div class="a-grade">
      <div class="a-cartao a-status">
        <div class="a-estado-linha">
          <span>Estado:</span> <strong id="j-estado">—</strong>
          <span id="j-plaquinhas" class="a-tag" hidden>Modo plaquinhas</span>
        </div>
        <div class="a-contagem">
          <span><b id="j-total">0</b> inscritos</span>
          <span><b id="j-b">0</b> Belmonte</span>
          <span><b id="j-m">0</b> Mirandiba</span>
        </div>
        <div id="j-pergunta" class="a-pergunta" hidden>
          <p class="a-perg-num" id="j-perg-num"></p>
          <p class="a-perg-txt" id="j-perg-txt"></p>
          <ol id="j-alts" class="a-alts" type="A"></ol>
          <p class="a-perg-info"><span id="j-tempo"></span> <span id="j-respondidas"></span></p>
        </div>
      </div>

      <div class="a-cartao a-controles">
        <h2>Controle do jogo</h2>
        <div class="a-botoes">
          <button class="btn" data-acao="abrir_inscricoes">Abrir inscrições</button>
          <button class="btn" data-acao="fechar_inscricoes">Fechar inscrições</button>
          <button class="btn btn-principal" data-acao="iniciar" data-confirmar="Iniciar o quiz agora? (abre a pergunta 1)">Iniciar quiz</button>
          <button class="btn btn-principal" data-acao="proxima">Abrir próxima pergunta <kbd>→</kbd></button>
          <button class="btn" data-acao="encerrar_tempo">Encerrar tempo agora</button>
          <button class="btn btn-certo" data-acao="revelar">Revelar resposta <kbd>Espaço</kbd></button>
          <button class="btn" data-acao="placar">Mostrar placar <kbd>P</kbd></button>
          <button class="btn" data-acao="podio" data-confirmar="Mostrar o pódio final?">Mostrar pódio</button>
          <button class="btn btn-alerta" data-acao="voltar" data-confirmar="Voltar uma pergunta? As respostas da pergunta atual serão descartadas.">Voltar uma pergunta</button>
        </div>
        <label class="a-chave"><input type="checkbox" id="chk-plaquinhas"> Modo plaquinhas (plano B, sem celular)</label>
      </div>

      <div class="a-cartao">
        <h2>Placar</h2>
        <table class="a-tabela">
          <thead><tr><th>#</th><th>Equipe</th><th>Membros</th><th>Acertos</th><th>Pontos</th><th>Plano B</th></tr></thead>
          <tbody id="j-placar"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ================= EQUIPES ================= -->
  <section id="aba-equipes" class="aba" role="tabpanel">
    <div class="a-cartao">
      <h2>Quantidade de equipes</h2>
      <form id="form-qtd" class="a-linha">
        <label for="qtd-equipes">Equipes</label>
        <select id="qtd-equipes"></select>
        <button class="btn" type="submit">Aplicar</button>
        <span class="a-dica">Só antes de abrir as inscrições e sem alunos inscritos.</span>
      </form>
    </div>
    <div id="lista-equipes" class="a-equipes"></div>
    <div class="a-cartao">
      <h2>Plano B: montar equipes colando a lista de nomes</h2>
      <p class="a-dica">Um nome por linha. Usa o mesmo algoritmo da inscrição pelo celular (mistura as escolas).</p>
      <form id="form-lista" class="a-duas">
        <div><label for="lista-b">EREM Dr. Walmir Campos Bezerra (Belmonte)</label><textarea id="lista-b" rows="8"></textarea></div>
        <div><label for="lista-m">EREM Francisco Pires (Mirandiba)</label><textarea id="lista-m" rows="8"></textarea></div>
        <div><button class="btn btn-principal" type="submit">Distribuir nas equipes</button></div>
      </form>
    </div>
  </section>

  <!-- ================= PERGUNTAS ================= -->
  <section id="aba-perguntas" class="aba" role="tabpanel">
    <div class="a-cartao a-linha">
      <button class="btn" id="btn-nova">+ Nova pergunta</button>
      <button class="btn" id="btn-importar">Importar data/perguntas.json</button>
      <span class="a-dica">A importação substitui todas as perguntas.</span>
    </div>
    <div class="a-cartao" id="editor" hidden>
      <h2 id="editor-titulo">Pergunta</h2>
      <form id="form-pergunta" class="a-form">
        <input type="hidden" name="id">
        <label>Categoria <input name="categoria" maxlength="60" required></label>
        <label>Enunciado <textarea name="enunciado" maxlength="300" rows="2" required></textarea></label>
        <div class="a-duas">
          <label>A) <input name="alt_a" maxlength="150" required></label>
          <label>B) <input name="alt_b" maxlength="150" required></label>
          <label>C) <input name="alt_c" maxlength="150" required></label>
          <label>D) <input name="alt_d" maxlength="150" required></label>
        </div>
        <div class="a-linha">
          <label>Correta
            <select name="correta"><option>A</option><option>B</option><option>C</option><option>D</option></select>
          </label>
          <label>Tempo (s) <input name="tempo_segundos" type="number" min="5" max="300" value="30" required></label>
          <label class="a-chave"><input type="checkbox" name="ativa" value="1" checked> Ativa</label>
        </div>
        <label>Explicação (aparece ao revelar) <textarea name="explicacao" maxlength="400" rows="2" required></textarea></label>
        <label>Imagem (caminho) <input name="imagem" maxlength="200" placeholder="assets/img/memoria-ram.png"></label>
        <div class="a-linha">
          <label>Enviar imagem (PNG, JPG ou WebP) <input type="file" id="arquivo-imagem" accept="image/png,image/jpeg,image/webp"></label>
        </div>
        <div class="a-linha">
          <button class="btn btn-principal" type="submit">Salvar</button>
          <button class="btn" type="button" id="btn-cancelar">Cancelar</button>
        </div>
      </form>
    </div>
    <div class="a-cartao">
      <table class="a-tabela">
        <thead><tr><th>#</th><th>Categoria</th><th>Enunciado</th><th>Certa</th><th>Tempo</th><th>Imagem</th><th>Ativa</th><th>Ações</th></tr></thead>
        <tbody id="lista-perguntas"></tbody>
      </table>
    </div>
  </section>

  <!-- ================= PONTUAÇÃO ================= -->
  <section id="aba-pontos" class="aba" role="tabpanel">
    <div class="a-cartao">
      <h2>Pontuação manual (plano B)</h2>
      <form id="form-ajuste" class="a-linha">
        <label>Equipe <select id="aj-equipe"></select></label>
        <label>Pontos <input id="aj-pontos" type="number" step="1" value="100"></label>
        <label>Motivo <input id="aj-motivo" maxlength="120" placeholder="opcional"></label>
        <button class="btn btn-principal" type="submit">Lançar</button>
      </form>
      <p class="a-dica">Use número negativo para tirar pontos. No modo plaquinhas use os botões +1 / −1 do placar na aba Jogo.</p>
    </div>
    <div class="a-cartao">
      <h2>Últimos ajustes</h2>
      <table class="a-tabela"><thead><tr><th>Quando</th><th>Equipe</th><th>Pontos</th><th>Motivo</th></tr></thead><tbody id="lista-ajustes"></tbody></table>
    </div>
  </section>

  <!-- ================= DADOS ================= -->
  <section id="aba-dados" class="aba" role="tabpanel">
    <div class="a-cartao">
      <h2>Exportar resultados (CSV)</h2>
      <div class="a-linha">
        <a class="btn" href="exportar.php?tipo=respostas">Participantes, equipes e respostas</a>
        <a class="btn" href="exportar.php?tipo=placar">Placar das equipes</a>
      </div>
    </div>
    <div class="a-cartao">
      <h2>Reiniciar</h2>
      <p>Zera respostas e pontos e volta ao estado inicial. Mantém perguntas, equipes e alunos inscritos.</p>
      <button class="btn btn-alerta" data-acao="reiniciar" data-confirmar="Zerar todas as respostas e pontos?">Reiniciar jogo</button>
    </div>
    <div class="a-cartao a-perigo">
      <h2>Apagar todos os dados dos alunos (LGPD)</h2>
      <p>Remove todos os participantes, respostas e ajustes. Faça isso depois do evento (exporte o CSV antes, se precisar).</p>
      <button class="btn btn-perigo" id="btn-apagar">Apagar dados dos alunos</button>
    </div>
  </section>
</main>
<script src="<?= h(asset('assets/js/admin.js')) ?>"></script>
</body>
</html>
