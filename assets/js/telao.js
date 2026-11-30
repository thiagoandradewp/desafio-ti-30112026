/* Desafio TI · telão. JavaScript puro; polling em api/telao.php. */
(function () {
  'use strict';

  var POLLING = parseInt(document.body.getAttribute('data-polling'), 10) || 1500;
  var BASE_URL = document.body.getAttribute('data-base-url') || location.href;
  var FORMAS = {
    A: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 22 21H2z"/></svg>',
    B: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5 22.5 12 12 22.5 1.5 12z"/></svg>',
    C: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>',
    D: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="1"/></svg>'
  };
  var STATUS = {
    configuracao: 'Preparando o desafio',
    inscricoes: 'Inscrições abertas',
    aguardando: 'Equipes formadas',
    pergunta_aberta: 'Responda pelo celular!',
    pergunta_fechada: 'Tempo esgotado',
    revelada: 'Resposta certa',
    placar: 'Placar',
    fim: 'Fim do desafio'
  };

  var conhecidos = null;   // ids de participantes já exibidos (para destacar os novos)
  var ultimo = '';
  var dados = null;
  var prazoLocal = 0;
  var falhas = 0;
  var qrFeito = '';

  function $(id) { return document.getElementById(id); }
  function el(tag, cls, texto) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texto !== undefined && texto !== null) { e.textContent = texto; }
    return e;
  }
  function corTexto(hex) {
    var c = hex.replace('#', '');
    var rgb = [0, 2, 4].map(function (i) {
      var v = parseInt(c.substr(i, 2), 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    var l = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    return (1.05 / (l + 0.05)) >= 4.5 ? '#FFFFFF' : '#0E2A47';
  }

  function mostrar(id) {
    var secs = document.querySelectorAll('.t-sec');
    for (var i = 0; i < secs.length; i++) { secs[i].classList.toggle('ativa', secs[i].id === id); }
  }

  // ---------------- polling ----------------
  function poll() {
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var t = ctrl ? setTimeout(function () { ctrl.abort(); }, 6000) : null;
    fetch('api/telao.php', { cache: 'no-store', signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { throw new Error(d.erro); }
        falhas = 0;
        $('t-conexao').hidden = true;
        receber(d);
      })
      .catch(function () {
        falhas++;
        if (falhas >= 2) { $('t-conexao').hidden = false; }
      })
      .then(function () {
        if (t) { clearTimeout(t); }
        setTimeout(poll, POLLING);
      });
  }

  function receber(d) {
    if (typeof d.restante_ms === 'number') { prazoLocal = performance.now() + d.restante_ms; }
    dados = d;
    var copia = JSON.parse(JSON.stringify(d));
    delete copia.restante_ms;
    var chave = JSON.stringify(copia);
    if (chave === ultimo) { return; }
    ultimo = chave;
    desenhar(d);
  }

  function desenhar(d) {
    $('t-status').textContent = d.plaquinhas && d.estado === 'pergunta_aberta' ? 'Levante a plaquinha!' : (STATUS[d.estado] || '');
    switch (d.estado) {
      case 'configuracao':
      case 'inscricoes':
      case 'aguardando':
        desenharInscricoes(d); break;
      case 'pergunta_aberta':
      case 'pergunta_fechada':
      case 'revelada':
        if (d.pergunta) { desenharPergunta(d); } else { desenharInscricoes(d); }
        break;
      case 'placar': desenharPlacar(d); break;
      case 'fim': desenharPodio(d); break;
    }
  }

  // ---------------- inscrições ----------------
  function gerarQr() {
    if (qrFeito === BASE_URL || typeof qrcode === 'undefined') { return; }
    var qr = qrcode(0, 'M');
    qr.addData(BASE_URL);
    qr.make();
    var img = new Image();
    img.alt = '';
    img.src = qr.createDataURL(12, 4);
    var box = $('qr');
    box.textContent = '';
    box.appendChild(img);
    $('qr-url').textContent = BASE_URL.replace(/^https?:\/\//, '').replace(/\/$/, '');
    qrFeito = BASE_URL;
  }

  function desenharInscricoes(d) {
    var c = d.contadores;
    $('c-total').textContent = c.total;
    $('c-b').textContent = c.B;
    $('c-m').textContent = c.M;
    var abertas = d.estado === 'inscricoes' && !d.plaquinhas;
    $('qr-bloco').hidden = !abertas;
    $('msg-bloco').hidden = abertas;
    if (abertas) {
      gerarQr();
    } else if (d.estado === 'configuracao') {
      $('msg-titulo').textContent = 'O desafio já vai começar';
      $('msg-sub').textContent = 'Aguarde o professor abrir as inscrições.';
    } else {
      $('msg-titulo').textContent = 'Prepare-se!';
      $('msg-sub').textContent = d.plaquinhas ? 'Separe as plaquinhas A, B, C e D.' : 'Inscrições encerradas. A primeira pergunta vem aí.';
    }

    var box = $('equipes');
    var equipes = d.equipes || [];
    box.className = 't-equipes n-' + equipes.length;
    var maior = 0;
    equipes.forEach(function (e) { maior = Math.max(maior, e.membros.length); });
    if (maior > (equipes.length > 8 ? 8 : 12)) { box.className += ' n-many'; }
    var primeira = conhecidos === null;
    var novos = {};
    box.textContent = '';
    equipes.forEach(function (e) {
      var card = el('div', 't-equipe');
      var cab = el('div', 't-equipe-cab');
      cab.style.background = e.cor;
      cab.style.color = corTexto(e.cor);
      cab.appendChild(el('span', null, e.nome));
      cab.appendChild(el('small', null, e.membros.length + (e.membros.length === 1 ? ' aluno' : ' alunos')));
      card.appendChild(cab);
      var ul = el('ul', 't-membros');
      e.membros.forEach(function (m) {
        var li = el('li');
        var esc = el('span', 'esc', m.escola);
        esc.title = m.escola === 'B' ? 'Belmonte' : 'Mirandiba';
        li.appendChild(esc);
        li.appendChild(document.createTextNode(m.nome));
        if (!primeira && !conhecidos[m.id]) { li.className = 'novo'; }
        novos[m.id] = true;
        ul.appendChild(li);
      });
      card.appendChild(ul);
      box.appendChild(card);
    });
    conhecidos = novos;
    mostrar('s-inscricoes');
  }

  // ---------------- pergunta ----------------
  function desenharPergunta(d) {
    var p = d.pergunta;
    var rev = d.estado === 'revelada' ? d.revelacao : null;
    $('p-categoria').textContent = p.categoria;
    $('p-numero').textContent = 'Pergunta ' + p.numero + ' de ' + p.total;
    $('p-enunciado').textContent = p.enunciado;
    $('p-relogio').hidden = !!rev;

    // Mídia: imagem da peça (aberta) ou gráfico (revelada).
    var img = $('p-imagem');
    var graf = $('p-grafico');
    var mostrarGrafico = rev && !d.plaquinhas;
    var temImagem = !!p.imagem && !mostrarGrafico;
    img.hidden = !temImagem;
    if (temImagem && img.getAttribute('src') !== p.imagem) { img.src = p.imagem; }
    graf.hidden = !mostrarGrafico;
    $('p-corpo').classList.toggle('sem-midia', !temImagem && !mostrarGrafico);
    if (mostrarGrafico) { desenharGrafico(rev); }

    var box = $('p-alternativas');
    box.textContent = '';
    ['A', 'B', 'C', 'D'].forEach(function (L) {
      var a = el('div', 't-alt ' + L);
      if (rev) { a.className += rev.correta === L ? ' certa' : ' apagada'; }
      var f = el('span', 'forma');
      f.innerHTML = FORMAS[L]; // SVG fixo
      a.appendChild(f);
      a.appendChild(el('span', 'letra', L));
      a.appendChild(el('span', 'txt', p.alternativas[L]));
      if (rev && rev.correta === L) { a.appendChild(el('span', 'selo', 'Resposta certa')); }
      box.appendChild(a);
    });

    var resp = $('p-respostas');
    resp.hidden = !!d.plaquinhas;
    resp.textContent = '';
    var tot = d.total_participantes || 0;
    var b = el('b', null, String(d.respondidas || 0));
    resp.appendChild(b);
    resp.appendChild(document.createTextNode(' de ' + tot + (tot === 1 ? ' já respondeu' : ' já responderam')));
    resp.classList.toggle('todos', tot > 0 && d.respondidas >= tot && !rev);
    if (tot > 0 && d.respondidas >= tot && !rev) { resp.appendChild(document.createTextNode(' · Todos responderam!')); }

    var exp = $('p-explicacao');
    exp.hidden = !rev;
    exp.textContent = rev ? rev.explicacao : '';
    mostrar('s-pergunta');
    tique();
  }

  function desenharGrafico(rev) {
    var g = $('p-grafico');
    g.textContent = '';
    var dist = rev.distribuicao;
    var max = Math.max(1, dist.A, dist.B, dist.C, dist.D);
    ['A', 'B', 'C', 'D'].forEach(function (L) {
      var col = el('div', 't-barra ' + L + (rev.correta === L ? '' : ' errada'));
      col.appendChild(el('span', 'valor', String(dist[L])));
      var barra = el('div', 'coluna');
      barra.style.height = '0%';
      col.appendChild(barra);
      var rot = el('span', 'rotulo');
      var f = el('span');
      f.innerHTML = FORMAS[L];
      rot.appendChild(f);
      rot.appendChild(document.createTextNode(L));
      col.appendChild(rot);
      g.appendChild(col);
      requestAnimationFrame(function () {
        requestAnimationFrame(function () { barra.style.height = Math.round(78 * dist[L] / max) + '%'; });
      });
    });
  }

  function tique() {
    if (!dados || !dados.pergunta || dados.estado === 'revelada') { return; }
    var total = dados.pergunta.tempo_total_ms;
    var rest = dados.estado === 'pergunta_aberta' ? Math.max(0, prazoLocal - performance.now()) : 0;
    var seg = Math.ceil(rest / 1000);
    var rel = $('p-relogio');
    $('p-tempo').textContent = String(seg);
    rel.style.setProperty('--p', (total ? 100 * rest / total : 0) + '%');
    rel.classList.toggle('urgente', rest > 0 && seg <= 5);
  }
  setInterval(tique, 200);

  // ---------------- placar ----------------
  function desenharPlacar(d) {
    var ol = $('placar-lista');
    ol.textContent = '';
    var lista = d.placar || [];
    var max = 1;
    lista.forEach(function (e) { max = Math.max(max, e.pontos); });
    lista.forEach(function (e, i) {
      var li = el('li', 't-linha');
      li.style.animationDelay = (i * 0.08) + 's';
      li.appendChild(el('span', 'pos', e.posicao + 'º'));
      var v = e.variacao || 0;
      li.appendChild(el('span', 'var ' + (v > 0 ? 'sobe' : (v < 0 ? 'desce' : 'igual')), v > 0 ? '▲ ' + v : (v < 0 ? '▼ ' + (-v) : '–')));
      var nome = el('span', 'nome');
      var cor = el('i');
      cor.style.background = e.cor;
      nome.appendChild(cor);
      nome.appendChild(document.createTextNode(e.nome));
      li.appendChild(nome);
      var barra = el('div', 'barra');
      var dentro = el('div');
      dentro.style.background = e.cor;
      dentro.style.width = '0%';
      barra.appendChild(dentro);
      li.appendChild(barra);
      li.appendChild(el('span', 'pts', e.pontos.toLocaleString('pt-BR')));
      ol.appendChild(li);
      setTimeout(function () { dentro.style.width = Math.max(0, Math.round(100 * e.pontos / max)) + '%'; }, 60);
    });
    mostrar('s-placar');
  }

  // ---------------- pódio ----------------
  function desenharPodio(d) {
    var lista = d.placar || [];
    var podio = $('podio');
    podio.textContent = '';
    [1, 0, 2].forEach(function (idx) {
      var e = lista[idx];
      if (!e) { return; }
      var deg = el('div', 't-degrau p' + (idx + 1));
      var quem = el('div', 'quem');
      quem.appendChild(el('strong', null, e.nome));
      quem.appendChild(el('span', null, e.pontos.toLocaleString('pt-BR') + ' pontos · ' + e.acertos + (e.acertos === 1 ? ' acerto' : ' acertos')));
      deg.appendChild(quem);
      var bloco = el('div', 'bloco');
      bloco.style.background = e.cor;
      bloco.style.color = corTexto(e.cor);
      bloco.appendChild(el('span', 'lugar', e.posicao + 'º'));
      var ul = el('ul', 'membros');
      (e.membros_nomes || []).forEach(function (n) { ul.appendChild(el('li', null, n)); });
      bloco.appendChild(ul);
      deg.appendChild(bloco);
      podio.appendChild(deg);
    });
    var demais = $('podio-demais');
    demais.textContent = '';
    lista.slice(3).forEach(function (e) {
      var li = el('li');
      li.appendChild(el('b', null, e.posicao + 'º '));
      li.appendChild(document.createTextNode(e.nome + ' · ' + e.pontos.toLocaleString('pt-BR')));
      demais.appendChild(li);
    });
    mostrar('s-podio');
  }

  poll();
})();
