/* Desafio TI · celular do aluno. JavaScript puro, sem dependências. */
(function () {
  'use strict';

  var app = document.getElementById('app');
  var POLLING = parseInt(app.getAttribute('data-polling'), 10) || 2000;
  var CHAVE = 'dti_token';
  var FORMAS = {
    A: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 22 21H2z"/></svg>',
    B: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5 22.5 12 12 22.5 1.5 12z"/></svg>',
    C: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>',
    D: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="1"/></svg>'
  };
  var NOMES_FORMA = { A: 'triângulo', B: 'losango', C: 'círculo', D: 'quadrado' };

  var token = lerToken();
  var ultimoDesenho = '';
  var estado = null;
  var prazoLocal = 0;           // performance.now() em que o tempo acaba
  var tempoTotal = 0;
  var respostaLocal = {};       // pergunta_id -> alternativa enviada (ou pendente)
  var enviando = false;
  var escolaEscolhida = '';
  var timerPoll = null;
  var falhas = 0;

  try { respostaLocal = JSON.parse(localStorage.getItem('dti_respostas') || '{}') || {}; } catch (e) { respostaLocal = {}; }

  // ---------------- token ----------------
  function lerToken() {
    var t = null;
    try { t = localStorage.getItem(CHAVE); } catch (e) { /* modo privado */ }
    if (!t) {
      var m = document.cookie.match(/(?:^|;\s*)dti_token=([a-f0-9]{32})/);
      if (m) { t = m[1]; }
    }
    return t && /^[a-f0-9]{32}$/.test(t) ? t : null;
  }
  function salvarToken(t) {
    token = t;
    try { localStorage.setItem(CHAVE, t); } catch (e) { /* ignora */ }
    document.cookie = 'dti_token=' + t + '; path=/; max-age=86400; samesite=lax';
  }
  function apagarToken() {
    token = null;
    try { localStorage.removeItem(CHAVE); localStorage.removeItem('dti_respostas'); } catch (e) { /* ignora */ }
    document.cookie = 'dti_token=; path=/; max-age=0';
    respostaLocal = {};
  }
  function guardarRespostas() {
    try { localStorage.setItem('dti_respostas', JSON.stringify(respostaLocal)); } catch (e) { /* ignora */ }
  }

  // ---------------- rede ----------------
  function requisitar(url, opcoes) {
    opcoes = opcoes || {};
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var t = ctrl ? setTimeout(function () { ctrl.abort(); }, 8000) : null;
    if (ctrl) { opcoes.signal = ctrl.signal; }
    opcoes.cache = 'no-store';
    opcoes.credentials = 'same-origin';
    return fetch(url, opcoes).then(function (r) {
      if (t) { clearTimeout(t); }
      return r.json().catch(function () { return { ok: false, erro: 'Resposta inválida do servidor.' }; })
        .then(function (dados) { dados._status = r.status; return dados; });
    }, function (err) {
      if (t) { clearTimeout(t); }
      throw err;
    });
  }
  function postar(url, campos) {
    var corpo = new URLSearchParams();
    Object.keys(campos).forEach(function (k) { corpo.append(k, campos[k]); });
    return requisitar(url, { method: 'POST', body: corpo });
  }

  function conectado(ok) {
    document.getElementById('reconectando').hidden = ok;
  }

  function poll() {
    clearTimeout(timerPoll);
    requisitar('api/estado.php' + (token ? '?token=' + token : ''))
      .then(function (d) {
        if (!d.ok) { throw new Error(d.erro || 'erro'); }
        falhas = 0;
        conectado(true);
        receber(d);
      })
      .catch(function () {
        falhas++;
        if (falhas >= 2) { conectado(false); }
      })
      .then(function () {
        timerPoll = setTimeout(poll, document.hidden ? POLLING * 2 : POLLING);
      });
  }

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });
  window.addEventListener('online', poll);

  // ---------------- estado ----------------
  function receber(d) {
    if (token && !d.participante) {
      apagarToken(); // inscrição removida pelo professor ou dados apagados
    }
    if (d.pergunta && typeof d.restante_ms === 'number') {
      prazoLocal = performance.now() + d.restante_ms;
      tempoTotal = d.pergunta.tempo_total_ms;
    }
    // Reenvia resposta pendente (se a conexão caiu durante o envio).
    if (d.tela === 'espera' && Object.keys(respostaLocal).length) {
      respostaLocal = {};
      guardarRespostas();
    }
    if (d.tela === 'pergunta' && d.pergunta && !d.resposta) {
      var pend = respostaLocal[d.pergunta.id];
      if (pend && !pend.pendente && !enviando) {
        delete respostaLocal[d.pergunta.id]; // o servidor é quem manda (ex.: jogo reiniciado)
        pend = null;
      }
      if (pend && pend.pendente && !enviando) { enviarResposta(d.pergunta.id, pend.alt); }
    }
    estado = d;
    var chave = JSON.stringify([d.tela, d.versao, d.participante, d.pergunta && d.pergunta.id, d.resposta, d.resultado, d.equipe_posicao, d.colegas]);
    if (chave !== ultimoDesenho) {
      ultimoDesenho = chave;
      desenhar(d);
    }
  }

  function mostrar(id) {
    var telas = app.querySelectorAll('.tela');
    for (var i = 0; i < telas.length; i++) {
      telas[i].classList.toggle('ativa', telas[i].id === 'tela-' + id);
    }
  }

  function txt(id, valor) { document.getElementById(id).textContent = valor; }

  function corTexto(hex) {
    var c = hex.replace('#', '');
    var rgb = [0, 2, 4].map(function (i) {
      var v = parseInt(c.substr(i, 2), 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    var l = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    return (1.05 / (l + 0.05)) >= 4.5 ? '#FFFFFF' : '#0E2A47';
  }
  function pintar(el, cor) {
    el.style.background = cor;
    el.style.color = corTexto(cor);
  }

  function desenhar(d) {
    var topo = document.getElementById('topo-equipe');
    if (d.participante) {
      var eq = d.participante.equipe;
      topo.hidden = false;
      topo.textContent = eq.nome;
      pintar(topo, eq.cor);
    } else {
      topo.hidden = true;
    }

    switch (d.tela) {
      case 'inscricao': mostrar('inscricao'); break;
      case 'encerradas': mostrar('encerradas'); break;
      case 'espera': desenharEspera(d); break;
      case 'pergunta':
      case 'fechada': desenharPergunta(d); break;
      case 'revelada': desenharRevelada(d); break;
      case 'placar': desenharPlacar(d); break;
      case 'fim': desenharFim(d); break;
      default: mostrar('carregando');
    }
  }

  function desenharEspera(d) {
    var eq = d.participante.equipe;
    txt('espera-equipe', eq.nome);
    pintar(document.getElementById('espera-cartao'), eq.cor);
    var ul = document.getElementById('espera-colegas');
    ul.textContent = '';
    var voce = document.createElement('li');
    voce.className = 'voce';
    voce.textContent = d.participante.nome + ' (você)';
    ul.appendChild(voce);
    (d.colegas || []).forEach(function (n) {
      var li = document.createElement('li');
      li.textContent = n;
      ul.appendChild(li);
    });
    mostrar('espera');
  }

  function desenharPergunta(d) {
    var p = d.pergunta;
    txt('perg-numero', 'Pergunta ' + p.numero + ' de ' + p.total);
    txt('perg-enunciado', p.enunciado);
    var escolhida = d.resposta ? d.resposta.alternativa : (respostaLocal[p.id] ? respostaLocal[p.id].alt : null);
    var bloqueado = !!escolhida || d.tela === 'fechada';
    var box = document.getElementById('alternativas');
    box.textContent = '';
    box.classList.toggle('bloqueadas', bloqueado);
    ['A', 'B', 'C', 'D'].forEach(function (L) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'alt alt-' + L + (escolhida === L ? ' escolhida' : '');
      b.disabled = bloqueado;
      b.setAttribute('aria-label', 'Alternativa ' + L + ' (' + NOMES_FORMA[L] + '): ' + p.alternativas[L]);
      var forma = document.createElement('span');
      forma.className = 'forma';
      forma.innerHTML = FORMAS[L]; // SVG fixo, sem dados do usuário
      var letra = document.createElement('span');
      letra.className = 'letra';
      letra.textContent = L;
      var t = document.createElement('span');
      t.className = 'txt';
      t.textContent = p.alternativas[L];
      b.appendChild(forma); b.appendChild(letra); b.appendChild(t);
      b.addEventListener('click', function () { escolher(p.id, L); });
      box.appendChild(b);
    });
    var aviso = document.getElementById('perg-aviso');
    if (escolhida) {
      aviso.hidden = false;
      var pend = !d.resposta && respostaLocal[p.id] && respostaLocal[p.id].pendente;
      aviso.textContent = pend ? 'Enviando resposta ' + escolhida + '…' : 'Resposta enviada (' + escolhida + '). Olhe para o telão';
    } else if (d.tela === 'fechada') {
      aviso.hidden = false;
      aviso.textContent = 'Tempo esgotado! Olhe para o telão';
    } else {
      aviso.hidden = true;
    }
    mostrar('pergunta');
    tique();
  }

  function escolher(perguntaId, alt) {
    if (respostaLocal[perguntaId] || enviando) { return; }
    respostaLocal[perguntaId] = { alt: alt, pendente: true };
    guardarRespostas();
    ultimoDesenho = '';
    desenharPergunta(estado);
    enviarResposta(perguntaId, alt);
  }

  function enviarResposta(perguntaId, alt) {
    enviando = true;
    postar('api/responder.php', { token: token, pergunta_id: perguntaId, alternativa: alt })
      .then(function (r) {
        enviando = false;
        if (r.ok || r.codigo === 'ja_respondeu') {
          respostaLocal[perguntaId] = { alt: alt, pendente: false };
        } else if (r._status >= 400 && r._status < 500) {
          // Recusada de vez (tempo esgotado, pergunta fechada…)
          delete respostaLocal[perguntaId];
          var aviso = document.getElementById('perg-aviso');
          aviso.hidden = false;
          aviso.textContent = r.erro || 'Resposta não aceita.';
        }
        guardarRespostas();
        ultimoDesenho = '';
        poll();
      }, function () {
        // Sem conexão: mantém pendente e tenta de novo no próximo ciclo.
        enviando = false;
        conectado(false);
        setTimeout(function () {
          if (respostaLocal[perguntaId] && respostaLocal[perguntaId].pendente) { enviarResposta(perguntaId, alt); }
        }, 1500);
      });
  }

  function tique() {
    if (!estado || (estado.tela !== 'pergunta' && estado.tela !== 'fechada')) { return; }
    var rest = estado.tela === 'fechada' ? 0 : Math.max(0, prazoLocal - performance.now());
    txt('perg-tempo', Math.ceil(rest / 1000) + 's');
    document.getElementById('perg-barra').style.width = (tempoTotal ? (100 * rest / tempoTotal) : 0) + '%';
    if (rest <= 0 && estado.tela === 'pergunta') {
      var box = document.getElementById('alternativas');
      box.classList.add('bloqueadas');
      var bs = box.querySelectorAll('button');
      for (var i = 0; i < bs.length; i++) { bs[i].disabled = true; }
    }
  }
  setInterval(tique, 250);

  function posicaoTexto(ep) {
    return ep && ep.posicao ? ep.posicao + 'º lugar' : '—';
  }

  function desenharRevelada(d) {
    var r = d.resultado;
    var cartao = document.getElementById('rev-cartao');
    cartao.className = 'cartao-resultado ' + (r.acertou ? 'acertou' : 'errou');
    txt('rev-titulo', r.acertou ? 'Você acertou!' : 'Não foi dessa vez');
    txt('rev-pontos', r.acertou ? '+' + r.pontos + ' pontos' : (r.sua_resposta ? '0 pontos' : 'Você não respondeu'));
    txt('rev-certa', r.correta + ') ' + r.correta_texto);
    txt('rev-sua', r.sua_resposta ? 'Sua resposta: ' + r.sua_resposta + ') ' + d.pergunta.alternativas[r.sua_resposta] : '');
    txt('rev-equipe-pontos', d.participante.equipe.nome + ' ganhou ' + r.pontos_equipe + ' pontos nesta pergunta');
    var ep = d.equipe_posicao;
    txt('rev-posicao', posicaoTexto(ep) + ' · ' + (ep ? ep.pontos : 0) + ' pontos');
    mostrar('revelada');
  }

  function desenharPlacar(d) {
    var ep = d.equipe_posicao;
    txt('placar-posicao', posicaoTexto(ep));
    txt('placar-pontos', d.participante.equipe.nome + ' · ' + (ep ? ep.pontos : 0) + ' pontos');
    mostrar('placar');
  }

  function desenharFim(d) {
    var ep = d.equipe_posicao;
    pintar(document.getElementById('fim-cartao'), d.participante.equipe.cor);
    txt('fim-posicao', posicaoTexto(ep));
    txt('fim-pontos', d.participante.equipe.nome + ' · ' + (ep ? ep.pontos : 0) + ' pontos');
    mostrar('fim');
  }

  // ---------------- inscrição ----------------
  var botoesEscola = document.querySelectorAll('.btn-escola');
  for (var i = 0; i < botoesEscola.length; i++) {
    botoesEscola[i].addEventListener('click', function () {
      escolaEscolhida = this.getAttribute('data-escola');
      for (var j = 0; j < botoesEscola.length; j++) {
        botoesEscola[j].setAttribute('aria-pressed', botoesEscola[j] === this ? 'true' : 'false');
      }
    });
  }

  document.getElementById('form-inscricao').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var erro = document.getElementById('erro-inscricao');
    var nome = document.getElementById('nome').value.replace(/\s+/g, ' ').trim();
    erro.hidden = true;
    if (nome.length < 2 || nome.length > 40) { return falhar('Digite seu nome ou o da dupla (2 a 40 letras).'); }
    if (!escolaEscolhida) { return falhar('Toque na sua escola.'); }
    var btn = document.getElementById('btn-entrar');
    btn.disabled = true;
    btn.textContent = 'Entrando…';
    postar('api/inscrever.php', { nome: nome, escola: escolaEscolhida })
      .then(function (r) {
        if (r.ok) {
          salvarToken(r.token);
          ultimoDesenho = '';
          poll();
        } else {
          falhar(r.erro || 'Não foi possível entrar.');
          if (r.codigo === 'inscricoes_fechadas') { poll(); }
        }
      }, function () { falhar('Sem conexão. Tente de novo.'); })
      .then(function () { btn.disabled = false; btn.textContent = 'Entrar no desafio'; });

    function falhar(msg) {
      erro.textContent = msg;
      erro.hidden = false;
    }
  });

  poll();
})();
