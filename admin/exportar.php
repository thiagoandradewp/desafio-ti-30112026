<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/jogo.php';

exigir_admin_pagina();

/** Evita injeção de fórmulas ao abrir no Excel/Calc. */
function celula(mixed $v): string
{
    $s = (string) ($v ?? '');
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($s)) {
        $s = "'" . $s;
    }
    return $s;
}

$tipo = ($_GET['tipo'] ?? 'respostas') === 'placar' ? 'placar' : 'respostas';
header('Content-Type: text/csv; charset=utf-8');
header('Cache-Control: no-store');
header('Content-Disposition: attachment; filename="desafio-ti-' . $tipo . '-' . date('Ymd-His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM para o Excel reconhecer UTF-8

if ($tipo === 'placar') {
    fputcsv($out, ['posicao', 'equipe_numero', 'equipe_nome', 'membros', 'pontos', 'pontos_manuais', 'acertos', 'tempo_medio_ms'], ';');
    foreach (placar() as $e) {
        fputcsv($out, array_map('celula', [$e['posicao'], $e['numero'], $e['nome'], $e['membros'], $e['pontos'], $e['pontos_manuais'], $e['acertos'], $e['tempo_medio_ms']]), ';');
    }
} else {
    fputcsv($out, ['participante_id', 'participante', 'escola', 'equipe_numero', 'equipe_nome', 'pergunta_ordem', 'pergunta', 'alternativa', 'acertou', 'tempo_ms', 'pontos', 'respondida_em'], ';');
    $st = q('SELECT p.id, p.nome, s.nome AS escola, e.numero, e.nome AS equipe, pg.ordem, pg.enunciado,
                    r.alternativa, r.correta, r.tempo_ms, r.pontos, r.respondida_em
               FROM participantes p
               JOIN escolas s ON s.id = p.escola_id
               JOIN equipes e ON e.id = p.equipe_id
               LEFT JOIN respostas r ON r.participante_id = p.id
               LEFT JOIN perguntas pg ON pg.id = r.pergunta_id
              ORDER BY e.numero, p.nome, pg.ordem');
    while ($l = $st->fetch()) {
        fputcsv($out, array_map('celula', [$l['id'], $l['nome'], $l['escola'], $l['numero'], $l['equipe'], $l['ordem'], $l['enunciado'],
            $l['alternativa'], $l['correta'] === null ? '' : ($l['correta'] ? 'sim' : 'não'), $l['tempo_ms'], $l['pontos'], $l['respondida_em']]), ';');
    }
}
fclose($out);
