<?php
declare(strict_types=1);

/**
 * Testes automáticos dos critérios de aceite (item 15 de docs/REQUISITOS.md).
 * Uso:  BASE_URL=http://localhost/desafio-ti/ ADMIN_SENHA=... php tests/testes_aceite.php
 *
 * ATENÇÃO: apaga os dados dos alunos do banco configurado. Use um banco de teste
 * ou rode antes do evento e clique em "Apagar dados dos alunos" depois.
 */

require __DIR__ . '/lib.php';

echo "Desafio TI · testes de aceite em $BASE\n";

// ---------------------------------------------------------------------------
secao('1. Instalação e cabeçalhos');
$r = http('GET', '');
ok($r['status'] === 200 && str_contains($r['corpo'], 'Seu nome ou da dupla'), 'index.php abre com o formulário de inscrição');
ok(str_contains($r['corpo'], 'Usamos seu nome só para o jogo de hoje.'), 'Aviso de LGPD na tela de inscrição');
$r = http('GET', 'telao.php');
ok($r['status'] === 200 && str_contains($r['corpo'], 'Desafio TI · Visita técnica · Senac Serra Talhada · 30/11/2026'), 'telao.php abre com o rodapé');
$r = http('GET', 'api/estado.php');
ok(stripos($r['cabecalhos'], 'Content-Type: application/json; charset=utf-8') !== false, 'API responde application/json; charset=utf-8');
ok(stripos($r['cabecalhos'], 'Cache-Control: no-store') !== false, 'API responde Cache-Control: no-store');
$r = http('GET', 'admin/index.php');
ok($r['status'] === 302, 'Painel sem login redireciona para o login');
foreach (['inc/db.php', 'database/schema.sql', 'data/perguntas.json', 'config.php'] as $priv) {
    $s = http('GET', $priv)['status'];
    ok(in_array($s, [403, 404], true), "Acesso direto bloqueado: $priv", "status $s (o servidor embutido do PHP ignora .htaccess)");
}

// ---------------------------------------------------------------------------
secao('2. Segurança do painel');
$r = http('POST', 'api/admin.php', ['acao' => 'iniciar']);
ok($r['status'] === 401, 'api/admin.php sem login → 401');
login_admin();
$r = http('POST', 'api/admin.php', ['acao' => 'estado'], [], true);
ok($r['status'] === 403, 'api/admin.php sem token CSRF → 403');
$r = admin('estado');
ok(!empty($r['json']['ok']), 'api/admin.php com sessão e CSRF → ok');
ok(preg_match('/Set-Cookie: dti_admin=[^\r\n]*HttpOnly[^\r\n]*SameSite=Strict/i',
    http('GET', 'admin/login.php')['cabecalhos']) === 1, 'Cookie de sessão com HttpOnly e SameSite=Strict');

// ---------------------------------------------------------------------------
secao('3. Divisão das equipes: 39 B + 44 M em 8 equipes (sequencial)');
cenario_limpo(8);
admin('abrir_inscricoes');
$ordem = array_merge(array_fill(0, 39, 'B'), array_fill(0, 44, 'M'));
mt_srand(30112026);
shuffle($ordem);
$tokens = [];
$errosInsc = 0;
foreach ($ordem as $i => $esc) {
    $r = inscrever("Aluno $esc " . ($i + 1), $esc);
    if (!empty($r['json']['ok'])) {
        $tokens[] = ['token' => $r['json']['token'], 'equipe' => $r['json']['equipe']['numero'], 'escola' => $esc, 'nome' => "Aluno $esc " . ($i + 1)];
    } else {
        $errosInsc++;
    }
}
ok($errosInsc === 0, '83 inscrições aceitas', "$errosInsc falharam");

function conferir_equilibrio(string $rotulo): void
{
    $t = telao();
    $ok = count($t['equipes'] ?? []) === 8;
    $det = [];
    foreach ($t['equipes'] ?? [] as $e) {
        $b = count(array_filter($e['membros'], fn($m) => $m['escola'] === 'B'));
        $m = count($e['membros']) - $b;
        $tot = $b + $m;
        $det[] = "E{$e['numero']}: $tot ($b B, $m M)";
        if (!in_array($tot, [10, 11], true) || !in_array($b, [4, 5], true) || !in_array($m, [5, 6], true)) {
            $ok = false;
        }
    }
    ok($ok && ($t['contadores']['total'] ?? 0) === 83, "$rotulo: equipes de 10–11, com 4–5 B e 5–6 M", implode(' | ', $det));
    echo '      ' . implode(' | ', $det) . "\n";
}
conferir_equilibrio('Sequencial');

// ---------------------------------------------------------------------------
secao('4. Inscrições simultâneas não quebram o equilíbrio');
cenario_limpo(8);
admin('abrir_inscricoes');
$handles = [];
foreach ($ordem as $i => $esc) {
    $handles[$i] = preparar('POST', 'api/inscrever.php', ['nome' => "Par $esc " . ($i + 1), 'escola' => $esc], ['X-Forwarded-For: ' . ip_falso()]);
}
$aceitas = 0;
foreach (array_chunk($handles, 30, true) as $lote) {   // 30 requisições ao mesmo tempo
    foreach (paralelo($lote) as $res) {
        $aceitas += !empty($res['json']['ok']) ? 1 : 0;
    }
}
ok($aceitas === 83, '83 inscrições em paralelo aceitas', "$aceitas aceitas");
conferir_equilibrio('Paralelo (lotes de 30)');
$par = paralelo([
    preparar('POST', 'api/inscrever.php', ['nome' => 'Gêmeo Um', 'escola' => 'B'], ['X-Forwarded-For: ' . ip_falso()]),
    preparar('POST', 'api/inscrever.php', ['nome' => 'Gêmeo Dois', 'escola' => 'B'], ['X-Forwarded-For: ' . ip_falso()]),
]);
ok(!empty($par[0]['json']['ok']) && !empty($par[1]['json']['ok']) && $par[0]['json']['equipe']['numero'] !== $par[1]['json']['equipe']['numero'],
    'Duas inscrições da mesma escola no mesmo instante vão para equipes diferentes');

// ---------------------------------------------------------------------------
secao('5. Regras da inscrição');
$r = inscrever('Gêmeo Um', 'B');
ok($r['status'] === 409 && ($r['json']['erro'] ?? '') === 'Esse nome já está inscrito.', 'Nome repetido na mesma escola é recusado');
$r = inscrever('gêmeo um', 'M');
ok(!empty($r['json']['ok']), 'Mesmo nome em outra escola é aceito');
$r = inscrever('Caralho', 'B');
ok($r['status'] === 422, 'Nome impróprio é bloqueado');
$r = inscrever('X', 'B');
ok($r['status'] === 422, 'Nome com menos de 2 caracteres é recusado');
$r = inscrever('<script>alert(1)</script>', 'M');
$t = http('GET', 'api/telao.php')['corpo'];
ok(!empty($r['json']['ok']) && str_contains($t, '"nome":"<script>alert(1)</script>"'),
    'Nome com HTML é guardado como texto (o JS exibe com textContent)');
$ip = ip_falso();
$st = [];
for ($i = 1; $i <= 4; $i++) {
    $st[] = inscrever("Mesmo IP $i", 'M', $ip)['status'];
}
ok($st === [200, 200, 200, 429], 'Limite de 3 inscrições por IP por minuto', implode(',', $st));

// ---------------------------------------------------------------------------
secao('6. Nome aparece no telão em até 3 s / recarregar mantém a equipe');
$t0 = microtime(true);
$r = inscrever('Recém Chegado', 'M');
$achou = false;
while (microtime(true) - $t0 < 3) {
    foreach (telao()['equipes'] ?? [] as $e) {
        foreach ($e['membros'] as $m) {
            if ($m['nome'] === 'Recém Chegado') {
                $achou = true;
                break 3;
            }
        }
    }
    usleep(200000);
}
$dt = microtime(true) - $t0;
ok($achou, sprintf('Nome no api/telao.php em %.2f s (o telão consulta a cada 1,5 s → ≤ %.1f s na tela)', $dt, $dt + 1.5));
$tok = $r['json']['token'];
$eq = $r['json']['equipe']['numero'];
$e1 = estado($tok);
$e2 = http('GET', 'api/estado.php', [], ['Cookie: dti_token=' . $tok])['json'];
ok(($e1['participante']['equipe']['numero'] ?? 0) === $eq && ($e2['participante']['equipe']['numero'] ?? 0) === $eq,
    'Com o token (localStorage ou cookie) o aluno volta para a mesma equipe');
ok(($e1['tela'] ?? '') === 'espera' && is_array($e1['colegas'] ?? null), 'Tela de espera com a equipe e os colegas');

// ---------------------------------------------------------------------------
secao('7. Perguntas, prazo do servidor e respostas');
cenario_limpo(3);
admin('abrir_inscricoes');
$alunos = [];
foreach ([['Ana', 'B'], ['Bruno', 'M'], ['Carla', 'B'], ['Davi', 'M'], ['Elis', 'B'], ['Fábio', 'M'], ['Gabi', 'M']] as [$n, $e]) {
    $r = inscrever($n, $e);
    $alunos[$n] = ['token' => $r['json']['token'], 'equipe' => $r['json']['equipe']['id'], 'numero' => $r['json']['equipe']['numero']];
}
admin('fechar_inscricoes');
$r = inscrever('Atrasado', 'B');
ok($r['status'] === 403 && estado('')['tela'] === 'encerradas', 'Inscrições fechadas: recusa e mostra "Inscrições encerradas"');

// pergunta 1 com 5 s para testar o prazo de verdade
$perg = admin('estado', ['com_perguntas' => 1])['json']['perguntas'];
$p1 = $perg[0];
admin('salvar_pergunta', array_merge($p1, ['tempo_segundos' => 5]));
admin('iniciar');
$respostasCelular = [];
$e = estado($alunos['Ana']['token']);
$respostasCelular[] = $e;
ok($e['tela'] === 'pergunta' && $e['pergunta']['id'] === (int) $p1['id'] && $e['restante_ms'] > 3000, 'Celular recebe a pergunta aberta com o tempo restante do servidor');
$certa1 = $p1['correta'];
$errada1 = $certa1 === 'A' ? 'B' : 'A';
$r = responder($alunos['Ana']['token'], (int) $p1['id'], $certa1);
ok(!empty($r['json']['ok']), 'Resposta dentro do prazo é aceita');
ok(!tem_chave($r['json'], ['correta', 'acertou', 'pontos']), 'Resposta ao enviar não diz se acertou');
$r = responder($alunos['Ana']['token'], (int) $p1['id'], $errada1);
ok($r['status'] === 409 && ($r['json']['codigo'] ?? '') === 'ja_respondeu', 'Segunda resposta para a mesma pergunta é recusada');
$r = responder($alunos['Bruno']['token'], (int) $p1['id'] + 1, 'A');
ok($r['status'] === 409, 'Resposta para pergunta que não é a atual é recusada');
$r = responder($alunos['Bruno']['token'], (int) $p1['id'], 'E');
ok($r['status'] === 422, 'Alternativa inválida é recusada');
$t = telao();
ok(($t['respondidas'] ?? -1) === 1 && ($t['total_participantes'] ?? 0) === 7, 'Telão mostra "1 de 7 já responderam"');
ok(!isset($t['revelacao']) && !tem_chave($t, ['correta']), 'Telão não recebe a resposta certa antes de revelar');
sleep(6);
$r = responder($alunos['Bruno']['token'], (int) $p1['id'], $certa1);
ok($r['status'] === 409 && ($r['json']['codigo'] ?? '') === 'prazo', 'Resposta depois do prazo (5 s) é recusada');
$e = estado($alunos['Bruno']['token']);
$respostasCelular[] = $e;
ok($e['estado'] === 'pergunta_fechada' && $e['tela'] === 'fechada', 'Prazo vencido fecha a pergunta automaticamente');
admin('revelar');
$e = estado($alunos['Ana']['token']);
ok(($e['resultado']['acertou'] ?? null) === true && $e['resultado']['correta'] === $certa1, 'Depois de revelar: "Você acertou!" com a alternativa certa');
ok($e['resultado']['pontos'] >= 500 && $e['resultado']['pontos'] <= 1000, 'Pontos do acerto entre 500 e 1000 (' . $e['resultado']['pontos'] . ')');
$e = estado($alunos['Bruno']['token']);
ok(($e['resultado']['acertou'] ?? null) === false && $e['resultado']['pontos'] === 0, 'Quem não respondeu: 0 pontos');

// ---------------------------------------------------------------------------
secao('8. Pergunta 2: média por membro, gráfico e "encerrar tempo"');
admin('proxima');
$t = telao();
$p2 = $t['pergunta'];
$p2full = $perg[1];
$c2 = $p2full['correta'];
$err = array_values(array_diff(['A', 'B', 'C', 'D'], [$c2]));
$enviadas = ['Ana' => $c2, 'Bruno' => $c2, 'Carla' => $err[0], 'Davi' => $c2, 'Elis' => $err[1], 'Fábio' => $err[0]]; // Gabi não responde
foreach ($enviadas as $n => $alt) {
    $r = responder($alunos[$n]['token'], $p2['id'], $alt);
    usleep(150000);
}
foreach (['Ana', 'Gabi'] as $n) {
    $respostasCelular[] = estado($alunos[$n]['token']);
}
$t = telao();
ok($t['respondidas'] === 6 && $t['total_participantes'] === 7, 'Telão: "6 de 7 já responderam"');
admin('encerrar_tempo');
$r = responder($alunos['Gabi']['token'], $p2['id'], $c2);
ok($r['status'] === 409, 'Depois de "encerrar tempo agora" a resposta é recusada');
$respostasCelular[] = estado($alunos['Gabi']['token']);
$semCerta = true;
foreach ($respostasCelular as $rc) {
    if (tem_chave($rc, ['correta', 'correta_texto', 'acertou', 'resultado', 'explicacao'])) {
        $semCerta = false;
    }
}
ok($semCerta, 'A alternativa correta não aparece em nenhuma resposta do celular antes de revelar');
admin('revelar');
$t = telao();
$esperado = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
foreach ($enviadas as $alt) {
    $esperado[$alt]++;
}
ok(($t['revelacao']['distribuicao'] ?? []) === $esperado, 'Gráfico por alternativa bate com as respostas enviadas', json_encode($t['revelacao']['distribuicao'] ?? null));
ok(($t['revelacao']['correta'] ?? '') === $c2 && !empty($t['revelacao']['explicacao']), 'Telão recebe resposta certa e explicação depois de revelar');

// média por membro: soma dos pontos dos membros / total de membros (inclui quem não respondeu)
$somaPorEquipe = [];
$membros = [];
$ptsQ2 = [];
foreach ($alunos as $n => $a) {
    $e = estado($a['token']);
    $somaPorEquipe[$a['equipe']] = ($somaPorEquipe[$a['equipe']] ?? 0) + $e['resultado']['pontos'];
    $membros[$a['equipe']] = ($membros[$a['equipe']] ?? 0) + 1;
    $ptsQ2[$a['equipe']] = $e['resultado']['pontos_equipe'];
}
$okMedia = true;
foreach ($somaPorEquipe as $eqId => $soma) {
    if ((int) round($soma / $membros[$eqId]) !== $ptsQ2[$eqId]) {
        $okMedia = false;
    }
}
ok($okMedia, 'Pontos da equipe na pergunta = round(soma dos membros / total de membros)', json_encode([$somaPorEquipe, $membros, $ptsQ2]));

// placar = soma das perguntas reveladas (P1 + P2)
$placar = [];
foreach ($t['placar'] as $l) {
    $placar[$l['id']] = $l['pontos'];
}
$q1 = [];
admin('voltar');  // volta para P1 revelada (descarta P2) só para conferir… e refaz P2
$tv = telao();
ok($tv['estado'] === 'revelada' && $tv['pergunta']['id'] === (int) $p1['id'], '"Voltar uma pergunta" retorna para a pergunta anterior');
foreach ($tv['placar'] as $l) {
    $q1[$l['id']] = $l['pontos'];
}
admin('proxima');
foreach ($enviadas as $n => $alt) {
    responder($alunos[$n]['token'], $p2['id'], $alt);
}
admin('revelar');
$somaOk = true;
$t = telao();
foreach ($t['placar'] as $l) {
    $esperadoEq = $q1[$l['id']] + (int) round(array_sum(array_map(fn($n) => estado($alunos[$n]['token'])['resultado']['pontos'],
        array_keys(array_filter($alunos, fn($a) => $a['equipe'] === $l['id'])))) / $membros[$l['id']]);
    if ($esperadoEq !== $l['pontos']) {
        $somaOk = false;
    }
}
ok($somaOk, 'Placar = soma das médias das perguntas reveladas');

// ---------------------------------------------------------------------------
secao('9. Placar, pódio e desempate');
admin('placar');
$t = telao();
ok($t['estado'] === 'placar' && count($t['placar']) === 3 && isset($t['placar'][0]['variacao']), 'Placar com equipes ordenadas e variação de posição');
$e = estado($alunos['Ana']['token']);
ok($e['tela'] === 'placar' && $e['equipe_posicao']['posicao'] >= 1, 'Celular mostra a posição da equipe no placar');
// Iguala os pontos de todas as equipes com ajuste manual para forçar o desempate.
$max = max(array_column($t['placar'], 'pontos')) + 100;
foreach ($t['placar'] as $l) {
    admin('ajustar_pontos', ['equipe_id' => $l['id'], 'pontos' => $max - $l['pontos'], 'motivo' => 'teste de desempate']);
}
admin('podio');
$t = telao();
$lista = $t['placar'];
$todosIguais = count(array_unique(array_column($lista, 'pontos'))) === 1;
$ordemOk = true;
for ($i = 1; $i < count($lista); $i++) {
    $a = $lista[$i - 1];
    $b = $lista[$i];
    if ($a['acertos'] < $b['acertos'] || ($a['acertos'] === $b['acertos'] && ($a['tempo_medio_ms'] ?? PHP_INT_MAX) > ($b['tempo_medio_ms'] ?? PHP_INT_MAX))) {
        $ordemOk = false;
    }
}
ok($todosIguais && $ordemOk && $t['estado'] === 'fim', 'Pódio com pontos empatados desempata por acertos e depois por menor tempo médio',
    json_encode(array_map(fn($l) => [$l['nome'], $l['pontos'], $l['acertos'], $l['tempo_medio_ms'], $l['posicao']], $lista), JSON_UNESCAPED_UNICODE));
echo '      ' . implode(' | ', array_map(fn($l) => "{$l['posicao']}º {$l['nome']} ({$l['pontos']} pts, {$l['acertos']} acertos, {$l['tempo_medio_ms']} ms)", $lista)) . "\n";
$e = estado($alunos['Ana']['token']);
ok($e['tela'] === 'fim' && $e['equipe_posicao']['posicao'] >= 1, 'Celular mostra a posição final da equipe');

// ---------------------------------------------------------------------------
secao('10. Exportação CSV e plano B');
$r = http('GET', 'admin/exportar.php?tipo=respostas', [], [], true);
ok($r['status'] === 200 && str_contains($r['cabecalhos'], 'text/csv') && substr_count($r['corpo'], "\n") >= 8, 'CSV de participantes, equipes e respostas');
$r = http('GET', 'admin/exportar.php?tipo=placar', [], [], true);
ok($r['status'] === 200 && substr_count($r['corpo'], "\n") === 4, 'CSV do placar');
admin('reiniciar');
$t = telao();
ok($t['estado'] === 'configuracao' && $t['contadores']['total'] === 7, 'Reiniciar zera o jogo e mantém os alunos');
ok(array_sum(array_map(fn($e) => count($e['membros']), $t['equipes'])) === 7, 'Equipes mantidas depois de reiniciar');
admin('apagar_dados');
admin('modo_plaquinhas', ['ligado' => 1]);
$r = admin('importar_lista', ['lista_b' => "Ana B\nBia B\nCaio B", 'lista_m' => "Dani M\nEdu M\nFlor M\nGil M"]);
ok(($r['json']['criados'] ?? 0) === 7, 'Plano B: equipes montadas colando as listas de nomes');
admin('iniciar');
$t = telao();
ok($t['plaquinhas'] === true && $t['estado'] === 'pergunta_aberta', 'Telão funciona sozinho no modo plaquinhas');
admin('revelar');
$antes = telao()['placar'];
admin('ajustar_pontos', ['equipe_id' => $antes[2]['id'], 'pontos' => 1, 'motivo' => 'Plaquinhas']);
admin('ajustar_pontos', ['equipe_id' => $antes[2]['id'], 'pontos' => 1, 'motivo' => 'Plaquinhas']);
$depois = telao()['placar'];
ok($depois[0]['id'] === $antes[2]['id'] && $depois[0]['pontos'] === 2, 'Pontos manuais +1 entram no placar');
admin('modo_plaquinhas', ['ligado' => 0]);

// ---------------------------------------------------------------------------
secao('11. LGPD: apagar dados dos alunos');
cenario_limpo(8);
admin('abrir_inscricoes');
$r = inscrever('Para Apagar', 'B');
$tok = $r['json']['token'];
admin('apagar_dados');
$t = telao();
$e = estado($tok);
ok($t['contadores']['total'] === 0 && $e['participante'] === null, '"Apagar dados dos alunos" remove participantes e respostas');

// restaura o estado inicial
cenario_limpo(8);

echo "\nResultado: $OKS ok, $FALHAS falha(s)\n";
exit($FALHAS > 0 ? 1 : 0);
