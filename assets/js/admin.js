/* Desafio TI · painel do professor. */
(function () {
  'use strict';

  var CSRF = document.querySelector('meta[name=csrf]').getAttribute('content');
  var PERMITIDOS = {
    abrir_inscricoes: ['configuracao', 'aguardando'],
    fechar_inscricoes: ['inscricoes'],
    iniciar: ['configuracao', 'inscricoes', 'aguardando'],
    proxima: ['aguardando', 'revelada', 'placar'],
    encerrar_tempo: ['pergunta_aberta'],
    revelar: ['pergunta_aberta', 'pergunta_fechada'],
    placar: ['revelada', 'aguardando', 'fim'],
    podio: ['revelada', 'placar', 'aguardando'],
    voltar: ['pergunta_aberta', 'pergunta_fechada', 'revelada', 'placar', 'fim']
  };
  var NOMES_ESTADO = {
    configuracao: 'Configuração', inscricoes: 'Inscrições abertas', aguardando: 'Aguardando (inscrições fechadas)',
    pergunta_aberta: 'Pergunta aberta', pergunta_fechada: 'Pergunta fechada (tempo esgotado)', revelada: 'Resposta revelada',
    placar: 'Placar no telão', fim: 'Pódio final'
  };

  var estado = null;
  var prazoLocal = 0;
  var chaveEquipes = '';
  var chavePlacar = '';
  var perguntas = [];
  var ocupado = false;

  function $(id) { return document.getElementById(id); }
  function el(tag, cls, texto) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texto !== undefined && texto !== null) { e.textContent = texto; }
    return e;
  }

  var timerAviso = null;
  function avisar(msg, erro) {
    var a = $('aviso');
    a.textContent = msg;
    a.className = 'a-aviso' + (erro ? ' erro' : '');
    a.hidden = false;
    clearTimeout(timerAviso);
    timerAviso = setTimeout(function () { a.hidden = true; }, erro ? 6000 : 2500);
  }

  // ---------------- API ----------------
  function api(acao, campos, arquivo) {
    var corpo = new FormData();
    corpo.append('acao', acao);
    Object.keys(campos || {}).forEach(function (k) { corpo.append(k, campos[k]); });
    if (arquivo) { corpo.append('imagem', arquivo); }
    return fetch('../api/admin.php', {
      method: 'POST', body: corpo, credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-CSRF-Token': CSRF }
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, erro: 'Resposta inválida do servidor.' }; });
    }).then(function (d) {
      if (d.codigo === 'login') { location.href = 'login.php'; }
      if (!d.ok) { throw new Error(d.erro || 'Erro'); }
      return d;
    });
  }

  function executar(acao, campos, msgOk) {
    if (ocupado) { return Promise.resolve(); }
    ocupado = true;
    return api(acao, campos).then(function (d) {
      if (msgOk !== false) { avisar(d.mensagem || msgOk || 'Feito.'); }
      return atualizar().then(function () { return d; });
    }).catch(function (e) {
      avisar(e.message, true);
    }).then(function (d) { ocupado = false; return d; });
  }

  // ---------------- abas ----------------
  var abas = document.querySelectorAll('[data-aba]');
  for (var i = 0; i < abas.length; i++) {
    abas[i].addEventListener('click', function () { abrirAba(this.getAttribute('data-aba')); });
  }
  function abrirAba(nome) {
    for (var i = 0; i < abas.length; i++) { abas[i].setAttribute('aria-selected', abas[i].getAttribute('data-aba') === nome ? 'true' : 'false'); }
    var secs = document.querySelectorAll('.aba');
    for (var j = 0; j < secs.length; j++) { secs[j].classList.toggle('ativa', secs[j].id === 'aba-' + nome); }
    if (nome === 'perguntas') { carregarPerguntas(); }
  }

  // ---------------- estado ----------------
  function atualizar() {
    return api('estado', {}).then(function (d) {
      estado = d;
      prazoLocal = performance.now() + (d.restante_ms || 0);
      desenhar(d);
    }).catch(function (e) { avisar('Sem conexão com o servidor: ' + e.message, true); });
  }

  function desenhar(d) {
    $('j-estado').textContent = NOMES_ESTADO[d.estado] || d.estado;
    $('j-plaquinhas').hidden = !d.plaquinhas;
    $('chk-plaquinhas').checked = !!d.plaquinhas;
    $('j-total').textContent = d.contadores.total;
    $('j-b').textContent = d.contadores.B;
    $('j-m').textContent = d.contadores.M;

    var botoes = document.querySelectorAll('.a-controles [data-acao]');
    for (var i = 0; i < botoes.length; i++) {
      var a = botoes[i].getAttribute('data-acao');
      var ok = PERMITIDOS[a] ? PERMITIDOS[a].indexOf(d.estado) >= 0 : true;
      if (a === 'proxima' && !d.tem_proxima) { ok = false; }
      botoes[i].disabled = !ok;
    }

    var p = d.pergunta;
    var mostra = p && ['pergunta_aberta', 'pergunta_fechada', 'revelada', 'placar', 'fim'].indexOf(d.estado) >= 0;
    $('j-pergunta').hidden = !mostra;
    if (mostra) {
      $('j-perg-num').textContent = 'Pergunta ' + p.numero + ' de ' + p.total + ' · ' + p.categoria;
      $('j-perg-txt').textContent = p.enunciado;
      var ol = $('j-alts');
      ol.textContent = '';
      ['A', 'B', 'C', 'D'].forEach(function (L) {
        var li = el('li', p.correta === L ? 'certa' : '');
        li.appendChild(document.createTextNode(p.alternativas[L] + ' '));
        li.appendChild(el('small', null, '(' + (d.distribuicao ? d.distribuicao[L] : 0) + ')'));
        ol.appendChild(li);
      });
      var tot = d.contadores.total;
      $('j-respondidas').textContent = d.respondidas + ' de ' + tot + ' responderam' + (tot > 0 && d.respondidas >= tot ? ' · TODOS responderam' : '');
    }
    tique();

    var cp = JSON.stringify(d.placar) + d.plaquinhas;
    if (cp !== chavePlacar) { chavePlacar = cp; desenharPlacar(d); }
    var ce = JSON.stringify([d.equipes, d.estado, d.contadores, d.num_equipes]);
    if (ce !== chaveEquipes && !editandoDentro($('aba-equipes'))) { chaveEquipes = ce; desenharEquipes(d); }
    desenharAjustes(d);
  }

  function editandoDentro(box) {
    var a = document.activeElement;
    return a && box.contains(a) && (a.tagName === 'INPUT' || a.tagName === 'TEXTAREA' || a.tagName === 'SELECT');
  }

  function tique() {
    if (!estado) { return; }
    var t = $('j-tempo');
    if (estado.estado === 'pergunta_aberta') {
      t.textContent = '⏱ ' + Math.ceil(Math.max(0, prazoLocal - performance.now()) / 1000) + ' s ·';
    } else {
      t.textContent = '';
    }
  }
  setInterval(tique, 250);

  function desenharPlacar(d) {
    var tb = $('j-placar');
    tb.textContent = '';
    d.placar.forEach(function (e) {
      var tr = el('tr');
      tr.appendChild(el('td', null, e.posicao + 'º'));
      var td = el('td');
      var cor = el('span', 'cor');
      cor.style.background = e.cor;
      td.appendChild(cor);
      td.appendChild(document.createTextNode(e.nome));
      tr.appendChild(td);
      tr.appendChild(el('td', null, String(e.membros)));
      tr.appendChild(el('td', null, String(e.acertos)));
      tr.appendChild(el('td', null, e.pontos.toLocaleString('pt-BR') + (e.pontos_manuais ? ' (' + (e.pontos_manuais > 0 ? '+' : '') + e.pontos_manuais + ' manual)' : '')));
      var acoes = el('td', 'acoes');
      [[1, '+1'], [-1, '−1']].forEach(function (par) {
        var b = el('button', 'btn btn-mini', par[1]);
        b.type = 'button';
        b.addEventListener('click', function () {
          executar('ajustar_pontos', { equipe_id: e.id, pontos: par[0], motivo: 'Plaquinhas' }, false);
        });
        acoes.appendChild(b);
      });
      tr.appendChild(acoes);
      tb.appendChild(tr);
    });
    var sel = $('aj-equipe');
    var atual = sel.value;
    sel.textContent = '';
    d.equipes.forEach(function (e) {
      var o = el('option', null, e.nome);
      o.value = e.id;
      sel.appendChild(o);
    });
    if (atual) { sel.value = atual; }
  }

  function desenharAjustes(d) {
    var tb = $('lista-ajustes');
    tb.textContent = '';
    (d.ajustes || []).forEach(function (a) {
      var tr = el('tr');
      tr.appendChild(el('td', null, (a.criado_em || '').substr(11, 8)));
      tr.appendChild(el('td', null, 'Equipe ' + a.numero));
      tr.appendChild(el('td', null, (a.pontos > 0 ? '+' : '') + a.pontos));
      tr.appendChild(el('td', null, a.motivo || ''));
      tb.appendChild(tr);
    });
  }

  // ---------------- equipes ----------------
  function desenharEquipes(d) {
    var sel = $('qtd-equipes');
    if (!sel.options.length) {
      for (var n = 2; n <= 12; n++) { var o = el('option', null, String(n)); o.value = n; sel.appendChild(o); }
    }
    sel.value = d.num_equipes;
    var podeMudar = d.estado === 'configuracao' && d.contadores.total === 0;
    sel.disabled = !podeMudar;
    $('form-qtd').querySelector('button').disabled = !podeMudar;

    var box = $('lista-equipes');
    box.textContent = '';
    d.equipes.forEach(function (e) {
      var card = el('div', 'a-equipe');
      var cab = el('div', 'a-equipe-cab');
      cab.style.background = e.cor;
      var inp = el('input');
      inp.value = e.nome;
      inp.maxLength = 40;
      inp.setAttribute('aria-label', 'Nome da equipe ' + e.numero);
      inp.addEventListener('change', function () { executar('renomear_equipe', { equipe_id: e.id, nome: inp.value }, 'Equipe renomeada.'); });
      cab.appendChild(inp);
      var nb = e.membros.filter(function (m) { return m.escola === 'B'; }).length;
      var info = el('small', null, e.membros.length + ' (' + nb + 'B/' + (e.membros.length - nb) + 'M)');
      info.style.color = '#fff';
      info.style.textShadow = '0 0 3px #000';
      cab.appendChild(info);
      card.appendChild(cab);
      var ul = el('ul');
      e.membros.forEach(function (m) {
        var li = el('li');
        var on = el('span', 'on' + (m.online ? ' sim' : ''));
        on.title = m.online ? 'Conectado agora' : 'Sem acesso no último minuto';
        li.appendChild(on);
        li.appendChild(el('span', 'esc', m.escola));
        li.appendChild(el('span', 'nm', m.nome));
        var mover = el('select');
        mover.setAttribute('aria-label', 'Mover ' + m.nome);
        var o0 = el('option', null, 'Mover…'); o0.value = '';
        mover.appendChild(o0);
        d.equipes.forEach(function (e2) {
          if (e2.id !== e.id) { var o = el('option', null, e2.nome); o.value = e2.id; mover.appendChild(o); }
        });
        mover.addEventListener('change', function () {
          if (mover.value) {
            var destino = mover.value;
            mover.blur();
            executar('mover_participante', { participante_id: m.id, equipe_id: destino }, 'Aluno movido.');
          }
        });
        li.appendChild(mover);
        var rem = el('button', 'btn btn-mini', '✕');
        rem.type = 'button';
        rem.title = 'Remover inscrição';
        rem.setAttribute('aria-label', 'Remover ' + m.nome);
        rem.addEventListener('click', function () {
          if (confirm('Remover a inscrição de "' + m.nome + '"? As respostas dele também serão apagadas.')) {
            executar('remover_participante', { participante_id: m.id }, 'Inscrição removida.');
          }
        });
        li.appendChild(rem);
        ul.appendChild(li);
      });
      card.appendChild(ul);
      box.appendChild(card);
    });
  }

  $('form-qtd').addEventListener('submit', function (ev) {
    ev.preventDefault();
    executar('definir_equipes', { quantidade: $('qtd-equipes').value }, 'Quantidade de equipes atualizada.');
  });

  $('form-lista').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var b = $('lista-b').value, m = $('lista-m').value;
    if (!b.trim() && !m.trim()) { return avisar('Cole pelo menos uma lista.', true); }
    executar('importar_lista', { lista_b: b, lista_m: m }, false).then(function (d) {
      if (!d) { return; }
      var msg = d.criados + ' alunos distribuídos.';
      if (d.erros && d.erros.length) { msg += ' Ignorados: ' + d.erros.join('; '); }
      avisar(msg, d.erros && d.erros.length > 0);
      $('lista-b').value = '';
      $('lista-m').value = '';
    });
  });

  // ---------------- botões de ação ----------------
  var acoes = document.querySelectorAll('[data-acao]');
  for (var k = 0; k < acoes.length; k++) {
    acoes[k].addEventListener('click', function () {
      var conf = this.getAttribute('data-confirmar');
      if (conf && !confirm(conf)) { return; }
      executar(this.getAttribute('data-acao'), {});
    });
  }

  $('chk-plaquinhas').addEventListener('change', function () {
    executar('modo_plaquinhas', { ligado: this.checked ? 1 : 0 }, this.checked ? 'Modo plaquinhas ligado.' : 'Modo plaquinhas desligado.');
  });

  $('btn-apagar').addEventListener('click', function () {
    var r = prompt('Isso apaga TODOS os alunos e respostas (as perguntas ficam). Digite APAGAR para confirmar.');
    if (r === null) { return; }
    if (r.trim().toUpperCase() === 'APAGAR') {
      executar('apagar_dados', {}, 'Dados dos alunos apagados.').then(function () { chaveEquipes = ''; atualizar(); });
    } else {
      avisar('Nada foi apagado: digite APAGAR para confirmar.', true);
    }
  });

  // Atalhos: → próxima, Espaço revelar, P placar.
  document.addEventListener('keydown', function (ev) {
    var t = ev.target;
    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) { return; }
    if (ev.ctrlKey || ev.altKey || ev.metaKey || !estado) { return; }
    var acao = null;
    if (ev.key === 'ArrowRight') { acao = 'proxima'; }
    else if (ev.key === ' ' || ev.code === 'Space') { acao = 'revelar'; }
    else if (ev.key === 'p' || ev.key === 'P') { acao = 'placar'; }
    if (!acao) { return; }
    ev.preventDefault();
    if (PERMITIDOS[acao].indexOf(estado.estado) >= 0) { executar(acao, {}); }
  });

  // ---------------- pontuação manual ----------------
  $('form-ajuste').addEventListener('submit', function (ev) {
    ev.preventDefault();
    executar('ajustar_pontos', { equipe_id: $('aj-equipe').value, pontos: $('aj-pontos').value, motivo: $('aj-motivo').value }, 'Pontos lançados.')
      .then(function () { $('aj-motivo').value = ''; });
  });

  // ---------------- perguntas ----------------
  function carregarPerguntas() {
    return api('estado', { com_perguntas: 1 }).then(function (d) {
      perguntas = d.perguntas || [];
      desenharPerguntas();
    }).catch(function (e) { avisar(e.message, true); });
  }

  function desenharPerguntas() {
    var tb = $('lista-perguntas');
    tb.textContent = '';
    perguntas.forEach(function (p, idx) {
      var tr = el('tr', p.ativa == 1 ? '' : 'inativa');
      tr.appendChild(el('td', null, String(p.ordem)));
      tr.appendChild(el('td', null, p.categoria));
      tr.appendChild(el('td', null, p.enunciado));
      tr.appendChild(el('td', null, p.correta + ') ' + p['alt_' + p.correta.toLowerCase()]));
      tr.appendChild(el('td', null, p.tempo_segundos + ' s'));
      var tdImg = el('td');
      if (p.imagem) { var im = el('img'); im.src = '../' + p.imagem; im.alt = ''; tdImg.appendChild(im); }
      tr.appendChild(tdImg);
      tr.appendChild(el('td', null, p.ativa == 1 ? 'Sim' : 'Não'));
      var ac = el('td', 'acoes');
      botao(ac, '↑', 'Subir', idx === 0, function () { executar('mover_pergunta', { id: p.id, direcao: -1 }, false).then(carregarPerguntas); });
      botao(ac, '↓', 'Descer', idx === perguntas.length - 1, function () { executar('mover_pergunta', { id: p.id, direcao: 1 }, false).then(carregarPerguntas); });
      botao(ac, 'Editar', 'Editar', false, function () { editar(p); });
      botao(ac, 'Excluir', 'Excluir', false, function () {
        if (confirm('Excluir a pergunta ' + p.ordem + '?')) { executar('excluir_pergunta', { id: p.id }, 'Pergunta excluída.').then(carregarPerguntas); }
      });
      tr.appendChild(ac);
      tb.appendChild(tr);
    });
  }
  function botao(pai, texto, rotulo, desab, fn) {
    var b = el('button', 'btn btn-mini', texto);
    b.type = 'button';
    b.disabled = desab;
    b.setAttribute('aria-label', rotulo);
    b.addEventListener('click', fn);
    pai.appendChild(b);
  }

  var form = $('form-pergunta');
  function editar(p) {
    $('editor').hidden = false;
    $('editor-titulo').textContent = p ? 'Editar pergunta ' + p.ordem : 'Nova pergunta';
    form.reset();
    ['id', 'categoria', 'enunciado', 'alt_a', 'alt_b', 'alt_c', 'alt_d', 'correta', 'tempo_segundos', 'explicacao', 'imagem'].forEach(function (c) {
      form.elements[c].value = p ? (p[c] === null ? '' : p[c]) : (c === 'tempo_segundos' ? 30 : (c === 'correta' ? 'A' : ''));
    });
    form.elements.ativa.checked = p ? p.ativa == 1 : true;
    $('arquivo-imagem').value = '';
    form.elements.categoria.focus();
    $('editor').scrollIntoView({ behavior: 'smooth' });
  }
  $('btn-nova').addEventListener('click', function () { editar(null); });
  $('btn-cancelar').addEventListener('click', function () { $('editor').hidden = true; });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var campos = {};
    ['id', 'categoria', 'enunciado', 'alt_a', 'alt_b', 'alt_c', 'alt_d', 'correta', 'tempo_segundos', 'explicacao', 'imagem'].forEach(function (c) { campos[c] = form.elements[c].value; });
    if (form.elements.ativa.checked) { campos.ativa = 1; }
    var arquivo = $('arquivo-imagem').files[0];
    api('salvar_pergunta', campos).then(function (d) {
      if (arquivo) { return api('enviar_imagem', { id: d.id }, arquivo); }
      return d;
    }).then(function () {
      avisar('Pergunta salva.');
      $('editor').hidden = true;
      carregarPerguntas();
      atualizar();
    }).catch(function (e) { avisar(e.message, true); });
  });
  $('btn-importar').addEventListener('click', function () {
    if (confirm('Importar data/perguntas.json? Isso SUBSTITUI todas as perguntas atuais e apaga as respostas.')) {
      executar('importar_perguntas', {}).then(carregarPerguntas);
    }
  });

  atualizar();
  setInterval(function () { if (!document.hidden && !ocupado) { atualizar(); } }, 2000);
})();
