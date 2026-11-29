<?php
declare(strict_types=1);

/**
 * Teste de carga simples (item 15): N celulares consultando api/estado.php a cada 2 s
 * por D segundos, com 1 telão a cada 1,5 s e o professor avançando o jogo.
 * Os celulares respondem cada pergunta aberta (uma vez).
 *
 * Uso: BASE_URL=... ADMIN_SENHA=... php tests/carga.php [clientes=150] [segundos=300]
 * Critério: nenhum erro e tempo médio de resposta abaixo de 200 ms.
 * ATENÇÃO: apaga os dados dos alunos do banco configurado.
 */

require __DIR__ . '/lib.php';

$N = (int) ($argv[1] ?? 150);
$DURACAO = (int) ($argv[2] ?? 300);
$INTERVALO = 2.0;

echo "Carga: $N clientes, polling a cada {$INTERVALO}s por {$DURACAO}s em $BASE\n";
login_admin();
cenario_limpo(8);
admin('abrir_inscricoes');

// Inscreve os N clientes (em paralelo, 25 por vez).
$tokens = [];
$hs = [];
for ($i = 0; $i < $N; $i++) {
    $hs[$i] = preparar('POST', 'api/inscrever.php', ['nome' => 'Carga ' . ($i + 1), 'escola' => $i % 2 ? 'M' : 'B'], ['X-Forwarded-For: ' . ip_falso()]);
}
foreach (array_chunk($hs, 25, true) as $lote) {
    foreach (paralelo($lote) as $k => $r) {
        if (!empty($r['json']['token'])) {
            $tokens[$k] = $r['json']['token'];
        }
    }
}
echo count($tokens) . " clientes inscritos\n";
admin('fechar_inscricoes');

$mh = curl_multi_init();
$emVoo = [];            // id do handle => [tipo, cliente, inicio]
$proximo = [];
$inicio = microtime(true);
foreach (array_keys($tokens) as $c) {
    $proximo[$c] = $inicio + mt_rand(0, 2000) / 1000;
}
$proximoTelao = $inicio;
$ocupado = [];
$respondeu = [];        // "cliente:pergunta"
$lat = ['estado' => [], 'telao' => [], 'responder' => []];
$erros = ['estado' => 0, 'telao' => 0, 'responder' => 0];
$exemplosErro = [];
$fim = $inicio + $DURACAO;
$roteiro = ['iniciar', 'revelar', 'placar', 'proxima', 'revelar', 'proxima', 'encerrar_tempo', 'revelar', 'placar'];
$passo = 0;
$proximaAcao = $inicio + 10;
$ultimoLog = $inicio;

function lancar($mh, array &$emVoo, string $tipo, int $cliente, $ch): void
{
    curl_multi_add_handle($mh, $ch);
    $emVoo[spl_object_id($ch)] = [$tipo, $cliente, microtime(true), $ch];
}

while (true) {
    $agora = microtime(true);
    if ($agora >= $fim && !$emVoo) {
        break;
    }
    if ($agora < $fim) {
        foreach ($proximo as $c => $t) {
            if ($t <= $agora && empty($ocupado[$c])) {
                $ocupado[$c] = true;
                lancar($mh, $emVoo, 'estado', $c, preparar('GET', 'api/estado.php', ['token' => $tokens[$c]]));
                $proximo[$c] = $t + $INTERVALO;
            }
        }
        if ($proximoTelao <= $agora && empty($ocupado[-1])) {
            $ocupado[-1] = true;
            lancar($mh, $emVoo, 'telao', -1, preparar('GET', 'api/telao.php'));
            $proximoTelao += 1.5;
        }
        if ($agora >= $proximaAcao) {
            $acao = $roteiro[$passo % count($roteiro)];
            $r = admin($acao, [], false);
            if (empty($r['json']['ok']) && $acao === 'proxima') { // acabaram as perguntas: recomeça
                admin('voltar', [], false);
                admin('reiniciar', [], false);
                $r = admin('iniciar', [], false);
                $respondeu = [];
            }
            $passo++;
            $proximaAcao = $agora + 12;
        }
    }
    do {
        $st = curl_multi_exec($mh, $ativos);
    } while ($st === CURLM_CALL_MULTI_PERFORM);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        [$tipo, $c, $t0] = $emVoo[spl_object_id($ch)];
        unset($emVoo[spl_object_id($ch)]);
        $r = decodificar($ch, (string) curl_multi_getcontent($ch));
        curl_multi_remove_handle($mh, $ch);
        $ms = (microtime(true) - $t0) * 1000;
        $lat[$tipo][] = $ms;
        $okResp = $r['status'] === 200 && !empty($r['json']['ok']);
        if ($tipo === 'responder') {
            // 409 (tempo esgotado) é resposta válida do sistema, não erro de servidor.
            $okResp = in_array($r['status'], [200, 409], true);
        }
        if (!$okResp) {
            $erros[$tipo]++;
            if (count($exemplosErro) < 5) {
                $exemplosErro[] = "$tipo HTTP {$r['status']}: " . substr($r['corpo'], 0, 120);
            }
        }
        if ($tipo !== 'responder') {
            $ocupado[$c] = false;
        }
        if ($tipo === 'estado' && ($r['json']['tela'] ?? '') === 'pergunta' && empty($r['json']['resposta'])) {
            $pid = $r['json']['pergunta']['id'];
            if (empty($respondeu["$c:$pid"]) && mt_rand(1, 100) <= 90) {
                $respondeu["$c:$pid"] = true;
                lancar($mh, $emVoo, 'responder', $c, preparar('POST', 'api/responder.php',
                    ['token' => $tokens[$c], 'pergunta_id' => $pid, 'alternativa' => ['A', 'B', 'C', 'D'][mt_rand(0, 3)]]));
            }
        }
    }
    if ($agora - $ultimoLog >= 30) {
        $ultimoLog = $agora;
        $todas = array_merge(...array_values($lat));
        printf("  %3ds: %d requisições, média %.1f ms, erros %d\n", $agora - $inicio, count($todas),
            $todas ? array_sum($todas) / count($todas) : 0, array_sum($erros));
    }
    curl_multi_select($mh, 0.01);
}

function resumo(array $v): string
{
    if (!$v) {
        return 'sem dados';
    }
    sort($v);
    $p = fn($q) => $v[min(count($v) - 1, (int) floor($q * count($v)))];
    return sprintf('%d req · média %.1f ms · p50 %.1f · p95 %.1f · máx %.1f', count($v), array_sum($v) / count($v), $p(.5), $p(.95), end($v));
}

echo "\nResultados ({$DURACAO}s, $N clientes):\n";
foreach ($lat as $tipo => $v) {
    echo str_pad($tipo, 10) . ': ' . resumo($v) . " · erros {$erros[$tipo]}\n";
}
$todas = array_merge(...array_values($lat));
$media = array_sum($todas) / max(1, count($todas));
$totalErros = array_sum($erros);
$taxa = count($lat['estado']) / $DURACAO;
printf("Geral: %d requisições (%.1f/s), média %.1f ms, erros %d\n", count($todas), count($todas) / $DURACAO, $media, $totalErros);
foreach ($exemplosErro as $e) {
    echo "  erro: $e\n";
}
$ok = $totalErros === 0 && $media < 200;
echo $ok ? "\033[32m✔ Critério atendido (0 erros e média < 200 ms)\033[0m\n" : "\033[31m✘ Critério NÃO atendido\033[0m\n";
cenario_limpo(8);
exit($ok ? 0 : 1);
