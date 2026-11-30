<?php
declare(strict_types=1);

/**
 * Regras do jogo: estados, equipes, pontuação, placar.
 * Todas as consultas usam prepared statements (via q()/q_um()/...).
 * O relógio que vale é o do banco/servidor (NOW(3)), nunca o do celular.
 */

require_once __DIR__ . '/db.php';

final class ErroJogo extends RuntimeException
{
    public function __construct(string $mensagem, public readonly int $status = 400, public readonly string $codigo = 'erro')
    {
        parent::__construct($mensagem);
    }
}

// ---------------------------------------------------------------------------
// Leitura do estado
// ---------------------------------------------------------------------------

/**
 * Linha do jogo com campos calculados pelo relógio do servidor:
 * restante_ms (até o prazo) e decorrido_ms (desde a abertura).
 */
function jogo(bool $paraAtualizar = false): array
{
    $sql = 'SELECT j.*, NOW(3) AS agora,
                   TIMESTAMPDIFF(MICROSECOND, NOW(3), j.prazo_resposta) DIV 1000 AS restante_ms,
                   TIMESTAMPDIFF(MICROSECOND, j.aberta_em, NOW(3)) DIV 1000 AS decorrido_ms
              FROM jogo j WHERE j.id = 1' . ($paraAtualizar ? ' FOR UPDATE' : '');
    $j = q_um($sql);
    if (!$j) {
        throw new ErroJogo('Tabela jogo vazia: importe database/seed.sql.', 500);
    }
    $j['versao'] = (int) $j['versao'];
    $j['num_equipes'] = (int) $j['num_equipes'];
    $j['pergunta_ordem'] = (int) $j['pergunta_ordem'];
    $j['pergunta_atual_id'] = $j['pergunta_atual_id'] !== null ? (int) $j['pergunta_atual_id'] : null;
    $j['modo_plaquinhas'] = (bool) $j['modo_plaquinhas'];
    $j['restante_ms'] = $j['restante_ms'] !== null ? (int) $j['restante_ms'] : null;
    $j['decorrido_ms'] = $j['decorrido_ms'] !== null ? (int) $j['decorrido_ms'] : null;
    // Estado efetivo: pergunta aberta com prazo vencido já conta como fechada.
    $j['estado_efetivo'] = $j['estado'];
    if ($j['estado'] === 'pergunta_aberta' && $j['restante_ms'] !== null && $j['restante_ms'] <= 0) {
        $j['estado_efetivo'] = 'pergunta_fechada';
    }
    return $j;
}

/** Grava o fechamento automático quando o prazo passou (idempotente). */
function fechar_se_expirou(array $j): void
{
    if ($j['estado'] === 'pergunta_aberta' && $j['estado_efetivo'] === 'pergunta_fechada') {
        q("UPDATE jogo SET estado = 'pergunta_fechada', versao = versao + 1
            WHERE id = 1 AND estado = 'pergunta_aberta' AND prazo_resposta <= NOW(3)");
    }
}

function pergunta(int $id): ?array
{
    return q_um('SELECT * FROM perguntas WHERE id = ?', [$id]);
}

/** Posição da pergunta (1..N) entre as ativas e total de ativas. */
function numero_pergunta(array $p): array
{
    $total = (int) q_valor('SELECT COUNT(*) FROM perguntas WHERE ativa = 1');
    $num = (int) q_valor('SELECT COUNT(*) FROM perguntas WHERE ativa = 1 AND (ordem < ? OR (ordem = ? AND id <= ?))',
        [$p['ordem'], $p['ordem'], $p['id']]);
    return [$num, $total];
}

/** Dados públicos da pergunta (sem a resposta certa). */
function pergunta_publica(array $p): array
{
    [$num, $total] = numero_pergunta($p);
    return [
        'id' => (int) $p['id'],
        'numero' => $num,
        'total' => $total,
        'categoria' => $p['categoria'],
        'enunciado' => $p['enunciado'],
        'imagem' => $p['imagem'] ?: null,
        'alternativas' => ['A' => $p['alt_a'], 'B' => $p['alt_b'], 'C' => $p['alt_c'], 'D' => $p['alt_d']],
        'tempo_total_ms' => (int) $p['tempo_segundos'] * 1000,
    ];
}

function escola_por_sigla(string $sigla): ?int
{
    foreach (ESCOLAS as $id => $e) {
        if ($e['sigla'] === strtoupper($sigla)) {
            return $id;
        }
    }
    return null;
}

function sigla_escola(int $id): string
{
    return ESCOLAS[$id]['sigla'] ?? '?';
}

function total_participantes(): int
{
    return (int) q_valor('SELECT COUNT(*) FROM participantes');
}

// ---------------------------------------------------------------------------
// Inscrição e divisão das equipes (item 6)
// ---------------------------------------------------------------------------

/** Valida o nome; devolve o nome limpo ou lança ErroJogo. */
function validar_nome(string $nome): string
{
    $nome = limpar_nome($nome);
    $len = mb_strlen($nome, 'UTF-8');
    if ($len < 2 || $len > 40) {
        throw new ErroJogo('O nome deve ter de 2 a 40 caracteres.', 422, 'nome_tamanho');
    }
    if (nome_improprio($nome)) {
        throw new ErroJogo('Escolha outro nome, por favor.', 422, 'nome_improprio');
    }
    return $nome;
}

/**
 * Escolhe a equipe: menos alunos da mesma escola; empate: menos alunos no total;
 * novo empate: menor número. Deve ser chamada DENTRO de uma transação que já
 * travou a linha do jogo com SELECT ... FOR UPDATE.
 */
function escolher_equipe(int $escolaId): array
{
    $e = q_um('SELECT e.id, e.numero, e.nome, e.cor,
                      COALESCE(SUM(p.escola_id = ?), 0) AS mesma_escola,
                      COUNT(p.id) AS total
                 FROM equipes e
                 LEFT JOIN participantes p ON p.equipe_id = e.id
                GROUP BY e.id, e.numero, e.nome, e.cor
                ORDER BY mesma_escola ASC, total ASC, e.numero ASC
                LIMIT 1', [$escolaId]);
    if (!$e) {
        throw new ErroJogo('Nenhuma equipe cadastrada.', 500, 'sem_equipes');
    }
    return $e;
}

/** Cria o participante (dentro de transação com o jogo travado). */
function criar_participante(string $nome, int $escolaId): array
{
    $dup = q_valor('SELECT id FROM participantes WHERE escola_id = ? AND nome = ? LIMIT 1', [$escolaId, $nome]);
    if ($dup) {
        throw new ErroJogo('Esse nome já está inscrito.', 409, 'nome_repetido');
    }
    $eq = escolher_equipe($escolaId);
    $token = bin2hex(random_bytes(16));
    q('INSERT INTO participantes (token, nome, escola_id, equipe_id, ultimo_acesso) VALUES (?, ?, ?, ?, NOW(3))',
        [$token, $nome, $escolaId, $eq['id']]);
    return [
        'id' => (int) db()->lastInsertId(),
        'token' => $token,
        'nome' => $nome,
        'escola' => sigla_escola($escolaId),
        'equipe' => ['id' => (int) $eq['id'], 'numero' => (int) $eq['numero'], 'nome' => $eq['nome'], 'cor' => $eq['cor']],
    ];
}

/** Fluxo completo da inscrição pública pelo celular. */
function inscrever(string $nomeBruto, string $sigla, string $ip): array
{
    $nome = validar_nome($nomeBruto);
    $escolaId = escola_por_sigla($sigla);
    if ($escolaId === null) {
        throw new ErroJogo('Escolha a sua escola.', 422, 'escola');
    }
    $ipHash = hash('sha256', $ip . '|' . cfg('DB_NOME', ''));
    $limite = (int) cfg('LIMITE_INSCRICOES_POR_IP', 3);

    return transacao(function () use ($nome, $escolaId, $ipHash, $limite) {
        $j = jogo(true); // trava a linha do jogo: inscrições entram uma por vez
        if ($j['estado'] !== 'inscricoes') {
            throw new ErroJogo('Inscrições encerradas.', 403, 'inscricoes_fechadas');
        }
        if ($limite > 0) {
            $n = (int) q_valor('SELECT COUNT(*) FROM limite_inscricao WHERE ip_hash = ? AND criado_em > NOW(3) - INTERVAL 1 MINUTE', [$ipHash]);
            if ($n >= $limite) {
                throw new ErroJogo('Muitas inscrições deste aparelho/rede. Aguarde um minuto e tente de novo.', 429, 'limite_ip');
            }
        }
        $p = criar_participante($nome, $escolaId);
        if ($limite > 0) {
            q('INSERT INTO limite_inscricao (ip_hash) VALUES (?)', [$ipHash]);
            q('DELETE FROM limite_inscricao WHERE criado_em < NOW(3) - INTERVAL 10 MINUTE');
        }
        q('UPDATE jogo SET versao = versao + 1 WHERE id = 1');
        return $p;
    });
}

function participante_por_token(?string $token): ?array
{
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    return q_um('SELECT p.id, p.nome, p.escola_id, p.equipe_id, p.ultimo_acesso,
                        e.numero AS equipe_numero, e.nome AS equipe_nome, e.cor AS equipe_cor
                   FROM participantes p JOIN equipes e ON e.id = p.equipe_id
                  WHERE p.token = ?', [$token]);
}

// ---------------------------------------------------------------------------
// Respostas e pontuação (item 7)
// ---------------------------------------------------------------------------

/** pontos = 500 + round(500 × tempo_restante / tempo_total) para acerto; 0 para erro. */
function calcular_pontos(bool $correta, int $restanteMs, int $totalMs): int
{
    if (!$correta || $totalMs <= 0) {
        return 0;
    }
    $restanteMs = max(0, min($restanteMs, $totalMs));
    return 500 + (int) round(500 * $restanteMs / $totalMs);
}

function responder(string $token, int $perguntaId, string $alternativa): array
{
    $alternativa = strtoupper(trim($alternativa));
    if (!in_array($alternativa, ['A', 'B', 'C', 'D'], true)) {
        throw new ErroJogo('Alternativa inválida.', 422, 'alternativa');
    }
    $p = participante_por_token($token);
    if (!$p) {
        throw new ErroJogo('Inscrição não encontrada.', 401, 'token');
    }
    // Leitura do jogo sem trava (a UNIQUE KEY garante uma resposta por pergunta).
    $j = jogo();
    if ($j['estado'] !== 'pergunta_aberta' || $j['pergunta_atual_id'] !== $perguntaId) {
        throw new ErroJogo('Esta pergunta não está aberta.', 409, 'fora_do_estado');
    }
    if ($j['restante_ms'] === null || $j['restante_ms'] <= 0) {
        throw new ErroJogo('Tempo esgotado.', 409, 'prazo');
    }
    $perg = pergunta($perguntaId);
    if (!$perg) {
        throw new ErroJogo('Pergunta não encontrada.', 404, 'pergunta');
    }
    $totalMs = (int) $perg['tempo_segundos'] * 1000;
    $certa = $alternativa === $perg['correta'];
    $pontos = calcular_pontos($certa, $j['restante_ms'], $totalMs);
    $tempo = max(0, (int) $j['decorrido_ms']);
    try {
        // A condição do prazo é conferida de novo no próprio INSERT, com o relógio do banco.
        $st = q("INSERT INTO respostas (participante_id, pergunta_id, alternativa, correta, tempo_ms, pontos)
                 SELECT ?, ?, ?, ?, ?, ? FROM jogo
                  WHERE id = 1 AND estado = 'pergunta_aberta' AND pergunta_atual_id = ? AND prazo_resposta > NOW(3)",
            [$p['id'], $perguntaId, $alternativa, $certa ? 1 : 0, $tempo, $pontos, $perguntaId]);
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new ErroJogo('Você já respondeu esta pergunta.', 409, 'ja_respondeu');
        }
        throw $e;
    }
    if ($st->rowCount() !== 1) {
        throw new ErroJogo('Tempo esgotado.', 409, 'prazo');
    }
    // Não devolve se acertou: o resultado só aparece depois de revelar.
    return ['alternativa' => $alternativa];
}

/** Membros por equipe: [equipe_id => total]. */
function membros_por_equipe(): array
{
    $r = [];
    foreach (q_todos('SELECT equipe_id, COUNT(*) n FROM participantes GROUP BY equipe_id') as $l) {
        $r[(int) $l['equipe_id']] = (int) $l['n'];
    }
    return $r;
}

/**
 * Placar: soma, por pergunta revelada, da MÉDIA dos pontos dos membros
 * (quem não respondeu conta 0) + pontos manuais.
 * Desempate: mais acertos; depois menor tempo médio de resposta.
 *
 * @param int|null $ignorarPergunta pergunta a desconsiderar (para calcular a variação de posição)
 */
function placar(?int $ignorarPergunta = null): array
{
    $membros = membros_por_equipe();
    $equipes = q_todos('SELECT id, numero, nome, cor, pontos_manuais FROM equipes ORDER BY numero');
    $dados = [];
    foreach ($equipes as $e) {
        $id = (int) $e['id'];
        $dados[$id] = [
            'id' => $id, 'numero' => (int) $e['numero'], 'nome' => $e['nome'], 'cor' => $e['cor'],
            'membros' => $membros[$id] ?? 0, 'pontos' => (int) $e['pontos_manuais'],
            'pontos_manuais' => (int) $e['pontos_manuais'], 'acertos' => 0, 'respostas' => 0, 'tempo_total' => 0,
        ];
    }
    $sql = 'SELECT p.equipe_id, r.pergunta_id, SUM(r.pontos) soma, SUM(r.correta) acertos,
                   SUM(r.tempo_ms) tempo, COUNT(*) n
              FROM respostas r
              JOIN participantes p ON p.id = r.participante_id
              JOIN rodadas ro ON ro.pergunta_id = r.pergunta_id AND ro.revelada_em IS NOT NULL';
    $params = [];
    if ($ignorarPergunta !== null) {
        $sql .= ' WHERE r.pergunta_id <> ?';
        $params[] = $ignorarPergunta;
    }
    $sql .= ' GROUP BY p.equipe_id, r.pergunta_id';
    foreach (q_todos($sql, $params) as $l) {
        $id = (int) $l['equipe_id'];
        if (!isset($dados[$id])) {
            continue;
        }
        $m = max(1, $dados[$id]['membros']);
        $dados[$id]['pontos'] += (int) round(((int) $l['soma']) / $m);
        $dados[$id]['acertos'] += (int) $l['acertos'];
        $dados[$id]['respostas'] += (int) $l['n'];
        $dados[$id]['tempo_total'] += (int) $l['tempo'];
    }
    foreach ($dados as &$d) {
        $d['tempo_medio_ms'] = $d['respostas'] > 0 ? (int) round($d['tempo_total'] / $d['respostas']) : null;
        unset($d['tempo_total']);
    }
    unset($d);
    $lista = array_values($dados);
    usort($lista, 'comparar_equipes');
    foreach ($lista as $i => &$d) {
        // empate total (pontos, acertos e tempo médio) mantém a mesma posição
        $d['posicao'] = ($i > 0 && empate_total($lista[$i - 1], $d)) ? $lista[$i - 1]['posicao'] : $i + 1;
    }
    unset($d);
    return $lista;
}

function empate_total(array $a, array $b): bool
{
    return $a['pontos'] === $b['pontos'] && $a['acertos'] === $b['acertos'] && $a['tempo_medio_ms'] === $b['tempo_medio_ms'];
}

function comparar_equipes(array $a, array $b): int
{
    if ($a['pontos'] !== $b['pontos']) {
        return $b['pontos'] <=> $a['pontos'];
    }
    if ($a['acertos'] !== $b['acertos']) {
        return $b['acertos'] <=> $a['acertos'];
    }
    $ta = $a['tempo_medio_ms'] ?? PHP_INT_MAX;
    $tb = $b['tempo_medio_ms'] ?? PHP_INT_MAX;
    if ($ta !== $tb) {
        return $ta <=> $tb;
    }
    return $a['numero'] <=> $b['numero'];
}

/** Última pergunta revelada (para variação de posição). */
function ultima_revelada(): ?int
{
    $v = q_valor('SELECT pergunta_id FROM rodadas WHERE revelada_em IS NOT NULL ORDER BY revelada_em DESC LIMIT 1');
    return $v !== null ? (int) $v : null;
}

/** Placar com variação de posição em relação à pergunta revelada anterior. */
function placar_com_variacao(): array
{
    $atual = placar();
    $ult = ultima_revelada();
    if ($ult === null) {
        foreach ($atual as &$d) {
            $d['variacao'] = 0;
        }
        return $atual;
    }
    $antes = [];
    foreach (placar($ult) as $d) {
        $antes[$d['id']] = $d['posicao'];
    }
    foreach ($atual as &$d) {
        $d['variacao'] = ($antes[$d['id']] ?? $d['posicao']) - $d['posicao']; // positivo = subiu
    }
    unset($d);
    return $atual;
}

/** Quantas respostas cada alternativa teve. */
function distribuicao(int $perguntaId): array
{
    $r = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
    foreach (q_todos('SELECT alternativa, COUNT(*) n FROM respostas WHERE pergunta_id = ? GROUP BY alternativa', [$perguntaId]) as $l) {
        $r[$l['alternativa']] = (int) $l['n'];
    }
    return $r;
}

function total_respostas(int $perguntaId): int
{
    return (int) q_valor('SELECT COUNT(*) FROM respostas WHERE pergunta_id = ?', [$perguntaId]);
}

/** Pontos da equipe numa pergunta (média por membro). */
function pontos_equipe_na_pergunta(int $equipeId, int $perguntaId): int
{
    $m = (int) q_valor('SELECT COUNT(*) FROM participantes WHERE equipe_id = ?', [$equipeId]);
    $s = (int) q_valor('SELECT COALESCE(SUM(r.pontos), 0) FROM respostas r JOIN participantes p ON p.id = r.participante_id
                         WHERE p.equipe_id = ? AND r.pergunta_id = ?', [$equipeId, $perguntaId]);
    return $m > 0 ? (int) round($s / $m) : 0;
}

// ---------------------------------------------------------------------------
// Estado do ponto de vista do aluno (api/estado.php)
// ---------------------------------------------------------------------------

function estado_aluno(?string $token): array
{
    $j = jogo();
    fechar_se_expirou($j);
    $estado = $j['estado_efetivo'];
    $out = [
        'ok' => true,
        'versao' => $j['versao'],
        'estado' => $estado,
        'plaquinhas' => $j['modo_plaquinhas'],
        'participante' => null,
    ];
    $p = participante_por_token($token);
    if (!$p) {
        $out['tela'] = $estado === 'inscricoes' ? 'inscricao' : 'encerradas';
        return $out;
    }
    q('UPDATE participantes SET ultimo_acesso = NOW(3) WHERE id = ? AND (ultimo_acesso IS NULL OR ultimo_acesso < NOW(3) - INTERVAL 30 SECOND)', [$p['id']]);
    $out['participante'] = [
        'nome' => $p['nome'],
        'escola' => sigla_escola((int) $p['escola_id']),
        'equipe' => ['numero' => (int) $p['equipe_numero'], 'nome' => $p['equipe_nome'], 'cor' => $p['equipe_cor']],
    ];

    switch ($estado) {
        case 'configuracao':
        case 'inscricoes':
        case 'aguardando':
            $out['tela'] = 'espera';
            $out['colegas'] = array_column(q_todos('SELECT nome FROM participantes WHERE equipe_id = ? AND id <> ? ORDER BY id',
                [$p['equipe_id'], $p['id']]), 'nome');
            break;

        case 'pergunta_aberta':
        case 'pergunta_fechada':
            $perg = $j['pergunta_atual_id'] ? pergunta($j['pergunta_atual_id']) : null;
            if (!$perg) {
                $out['tela'] = 'espera';
                break;
            }
            $out['tela'] = $estado === 'pergunta_aberta' ? 'pergunta' : 'fechada';
            $out['pergunta'] = pergunta_publica($perg);
            $out['restante_ms'] = max(0, (int) $j['restante_ms']);
            $resp = q_um('SELECT alternativa FROM respostas WHERE participante_id = ? AND pergunta_id = ?', [$p['id'], $perg['id']]);
            $out['resposta'] = $resp ? ['alternativa' => $resp['alternativa']] : null;
            break;

        case 'revelada':
            $perg = $j['pergunta_atual_id'] ? pergunta($j['pergunta_atual_id']) : null;
            if (!$perg) {
                $out['tela'] = 'espera';
                break;
            }
            $out['tela'] = 'revelada';
            $out['pergunta'] = pergunta_publica($perg);
            $resp = q_um('SELECT alternativa, correta, pontos FROM respostas WHERE participante_id = ? AND pergunta_id = ?', [$p['id'], $perg['id']]);
            $out['resultado'] = [
                'correta' => $perg['correta'],
                'correta_texto' => $perg['alt_' . strtolower($perg['correta'])],
                'sua_resposta' => $resp['alternativa'] ?? null,
                'acertou' => $resp ? (bool) $resp['correta'] : false,
                'pontos' => $resp ? (int) $resp['pontos'] : 0,
                'pontos_equipe' => pontos_equipe_na_pergunta((int) $p['equipe_id'], (int) $perg['id']),
            ];
            $out['equipe_posicao'] = posicao_da_equipe((int) $p['equipe_id']);
            break;

        case 'placar':
            $out['tela'] = 'placar';
            $out['equipe_posicao'] = posicao_da_equipe((int) $p['equipe_id']);
            break;

        case 'fim':
            $out['tela'] = 'fim';
            $out['equipe_posicao'] = posicao_da_equipe((int) $p['equipe_id']);
            break;
    }
    return $out;
}

function posicao_da_equipe(int $equipeId): array
{
    $lista = placar();
    foreach ($lista as $d) {
        if ($d['id'] === $equipeId) {
            return ['posicao' => $d['posicao'], 'pontos' => $d['pontos'], 'total_equipes' => count($lista)];
        }
    }
    return ['posicao' => null, 'pontos' => 0, 'total_equipes' => count($lista)];
}

// ---------------------------------------------------------------------------
// Estado do telão (api/telao.php)
// ---------------------------------------------------------------------------

function estado_telao(): array
{
    $j = jogo();
    fechar_se_expirou($j);
    $estado = $j['estado_efetivo'];
    $cont = ['total' => 0, 'B' => 0, 'M' => 0];
    foreach (q_todos('SELECT escola_id, COUNT(*) n FROM participantes GROUP BY escola_id') as $l) {
        $cont[sigla_escola((int) $l['escola_id'])] = (int) $l['n'];
        $cont['total'] += (int) $l['n'];
    }
    $out = [
        'ok' => true,
        'versao' => $j['versao'],
        'estado' => $estado,
        'plaquinhas' => $j['modo_plaquinhas'],
        'base_url' => base_url(),
        'contadores' => $cont,
    ];

    if (in_array($estado, ['configuracao', 'inscricoes', 'aguardando'], true)) {
        $equipes = [];
        foreach (q_todos('SELECT id, numero, nome, cor FROM equipes ORDER BY numero') as $e) {
            $equipes[(int) $e['id']] = ['numero' => (int) $e['numero'], 'nome' => $e['nome'], 'cor' => $e['cor'], 'membros' => []];
        }
        foreach (q_todos('SELECT id, nome, escola_id, equipe_id FROM participantes ORDER BY id') as $p) {
            if (isset($equipes[(int) $p['equipe_id']])) {
                $equipes[(int) $p['equipe_id']]['membros'][] = ['id' => (int) $p['id'], 'nome' => $p['nome'], 'escola' => sigla_escola((int) $p['escola_id'])];
            }
        }
        $out['equipes'] = array_values($equipes);
    }

    if (in_array($estado, ['pergunta_aberta', 'pergunta_fechada', 'revelada'], true) && $j['pergunta_atual_id']) {
        $perg = pergunta($j['pergunta_atual_id']);
        if ($perg) {
            $out['pergunta'] = pergunta_publica($perg);
            $out['restante_ms'] = $estado === 'pergunta_aberta' ? max(0, (int) $j['restante_ms']) : 0;
            $out['respondidas'] = total_respostas((int) $perg['id']);
            $out['total_participantes'] = $cont['total'];
            if ($estado === 'revelada') {
                $out['revelacao'] = [
                    'correta' => $perg['correta'],
                    'explicacao' => $perg['explicacao'],
                    'distribuicao' => distribuicao((int) $perg['id']),
                ];
            }
        }
    }

    if (in_array($estado, ['revelada', 'placar', 'fim'], true)) {
        $out['placar'] = placar_com_variacao();
    }
    if ($estado === 'fim') {
        // No pódio, mostra quem é de cada equipe.
        $membros = [];
        foreach (q_todos('SELECT nome, equipe_id FROM participantes ORDER BY nome') as $p) {
            $membros[(int) $p['equipe_id']][] = $p['nome'];
        }
        foreach ($out['placar'] as &$l) {
            $l['membros_nomes'] = $membros[$l['id']] ?? [];
        }
        unset($l);
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Ações do professor (máquina de estados, item 5)
// ---------------------------------------------------------------------------

function exigir_estado(array $j, array $permitidos, string $acao): void
{
    if (!in_array($j['estado_efetivo'], $permitidos, true) && !in_array($j['estado'], $permitidos, true)) {
        throw new ErroJogo(sprintf('Não é possível "%s" no estado atual (%s).', $acao, $j['estado']), 409, 'transicao');
    }
}

function definir_estado(string $estado, array $extra = []): void
{
    $sets = ['estado = ?', 'versao = versao + 1'];
    $params = [$estado];
    foreach ($extra as $campo => $valor) {
        $sets[] = "$campo = ?";
        $params[] = $valor;
    }
    q('UPDATE jogo SET ' . implode(', ', $sets) . ' WHERE id = 1', $params);
}

function tocar_versao(): void
{
    q('UPDATE jogo SET versao = versao + 1 WHERE id = 1');
}

function acao_abrir_inscricoes(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['configuracao', 'aguardando'], 'abrir inscrições');
        if ((int) q_valor('SELECT COUNT(*) FROM equipes') < MIN_EQUIPES) {
            criar_equipes((int) $j['num_equipes']);
        }
        definir_estado('inscricoes');
    });
}

function acao_fechar_inscricoes(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['inscricoes'], 'fechar inscrições');
        definir_estado('aguardando');
    });
}

/** Abre a pergunta $p agora (prazo = agora + tempo da pergunta). */
function abrir_pergunta(array $p): void
{
    q('DELETE FROM respostas WHERE pergunta_id = ?', [$p['id']]);
    q("UPDATE jogo SET estado = 'pergunta_aberta', pergunta_atual_id = ?, pergunta_ordem = ?,
                      aberta_em = NOW(3), prazo_resposta = NOW(3) + INTERVAL ? SECOND, versao = versao + 1
        WHERE id = 1", [$p['id'], $p['ordem'], (int) $p['tempo_segundos']]);
    q('INSERT INTO rodadas (pergunta_id, aberta_em, prazo_resposta, revelada_em)
       SELECT pergunta_atual_id, aberta_em, prazo_resposta, NULL FROM jogo WHERE id = 1
       ON DUPLICATE KEY UPDATE aberta_em = VALUES(aberta_em), prazo_resposta = VALUES(prazo_resposta), revelada_em = NULL');
}

function proxima_pergunta_apos(array $j): ?array
{
    $atualId = $j['pergunta_atual_id'] ?? 0;
    return q_um('SELECT * FROM perguntas WHERE ativa = 1 AND (ordem > ? OR (ordem = ? AND id > ?))
                 ORDER BY ordem, id LIMIT 1', [$j['pergunta_ordem'], $j['pergunta_ordem'], (int) $atualId]);
}

function acao_iniciar(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['configuracao', 'inscricoes', 'aguardando'], 'iniciar quiz');
        $p = q_um('SELECT * FROM perguntas WHERE ativa = 1 ORDER BY ordem, id LIMIT 1');
        if (!$p) {
            throw new ErroJogo('Nenhuma pergunta ativa cadastrada.', 409, 'sem_perguntas');
        }
        q('DELETE FROM respostas');
        q('DELETE FROM rodadas');
        abrir_pergunta($p);
    });
}

function acao_proxima(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['aguardando', 'revelada', 'placar'], 'abrir próxima pergunta');
        $p = $j['estado'] === 'aguardando' && !$j['pergunta_atual_id']
            ? q_um('SELECT * FROM perguntas WHERE ativa = 1 ORDER BY ordem, id LIMIT 1')
            : proxima_pergunta_apos($j);
        if (!$p) {
            throw new ErroJogo('Não há mais perguntas. Mostre o pódio.', 409, 'fim_perguntas');
        }
        abrir_pergunta($p);
    });
}

function acao_encerrar_tempo(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['pergunta_aberta'], 'encerrar tempo');
        q("UPDATE jogo SET estado = 'pergunta_fechada', prazo_resposta = LEAST(prazo_resposta, NOW(3)), versao = versao + 1 WHERE id = 1");
        q('UPDATE rodadas SET prazo_resposta = LEAST(prazo_resposta, NOW(3)) WHERE pergunta_id = ?', [$j['pergunta_atual_id']]);
    });
}

function acao_revelar(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['pergunta_aberta', 'pergunta_fechada'], 'revelar resposta');
        q("UPDATE jogo SET estado = 'revelada', prazo_resposta = LEAST(prazo_resposta, NOW(3)), versao = versao + 1 WHERE id = 1");
        q('UPDATE rodadas SET prazo_resposta = LEAST(prazo_resposta, NOW(3)), revelada_em = NOW(3) WHERE pergunta_id = ?', [$j['pergunta_atual_id']]);
    });
}

function acao_placar(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['revelada', 'aguardando', 'fim'], 'mostrar placar');
        definir_estado('placar');
    });
}

function acao_podio(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['revelada', 'placar', 'aguardando'], 'mostrar pódio');
        definir_estado('fim');
    });
}

/**
 * Voltar (erro do professor):
 * - em placar/pódio: volta para a pergunta atual revelada;
 * - com pergunta aberta/fechada/revelada: descarta a pergunta atual (respostas
 *   e rodada) e volta para a anterior no estado em que ela estava.
 */
function acao_voltar(): void
{
    transacao(function () {
        $j = jogo(true);
        exigir_estado($j, ['pergunta_aberta', 'pergunta_fechada', 'revelada', 'placar', 'fim'], 'voltar');
        if (in_array($j['estado'], ['placar', 'fim'], true)) {
            $rev = $j['pergunta_atual_id']
                ? q_valor('SELECT revelada_em FROM rodadas WHERE pergunta_id = ?', [$j['pergunta_atual_id']]) : null;
            definir_estado($rev ? 'revelada' : 'aguardando');
            return;
        }
        $atual = (int) $j['pergunta_atual_id'];
        q('DELETE FROM respostas WHERE pergunta_id = ?', [$atual]);
        q('DELETE FROM rodadas WHERE pergunta_id = ?', [$atual]);
        $ant = q_um('SELECT r.*, p.ordem FROM rodadas r JOIN perguntas p ON p.id = r.pergunta_id ORDER BY r.aberta_em DESC LIMIT 1');
        if (!$ant) {
            q("UPDATE jogo SET estado = 'aguardando', pergunta_atual_id = NULL, pergunta_ordem = 0,
                              aberta_em = NULL, prazo_resposta = NULL, versao = versao + 1 WHERE id = 1");
            return;
        }
        q('UPDATE jogo SET estado = ?, pergunta_atual_id = ?, pergunta_ordem = ?, aberta_em = ?, prazo_resposta = ?, versao = versao + 1 WHERE id = 1',
            [$ant['revelada_em'] ? 'revelada' : 'pergunta_fechada', $ant['pergunta_id'], $ant['ordem'], $ant['aberta_em'], $ant['prazo_resposta']]);
    });
}

function acao_ajustar_pontos(int $equipeId, int $pontos, string $motivo): void
{
    if ($pontos === 0 || abs($pontos) > 100000) {
        throw new ErroJogo('Informe um valor de pontos válido.', 422);
    }
    transacao(function () use ($equipeId, $pontos, $motivo) {
        if (!q_valor('SELECT id FROM equipes WHERE id = ?', [$equipeId])) {
            throw new ErroJogo('Equipe não encontrada.', 404);
        }
        q('INSERT INTO ajustes_pontos (equipe_id, pontos, motivo) VALUES (?, ?, ?)',
            [$equipeId, $pontos, mb_substr(limpar_nome($motivo), 0, 120) ?: null]);
        q('UPDATE equipes SET pontos_manuais = pontos_manuais + ? WHERE id = ?', [$pontos, $equipeId]);
        tocar_versao();
    });
}

function acao_mover_participante(int $participanteId, int $equipeId): void
{
    transacao(function () use ($participanteId, $equipeId) {
        jogo(true);
        if (!q_valor('SELECT id FROM equipes WHERE id = ?', [$equipeId])) {
            throw new ErroJogo('Equipe não encontrada.', 404);
        }
        if (!q_valor('SELECT id FROM participantes WHERE id = ?', [$participanteId])) {
            throw new ErroJogo('Participante não encontrado.', 404);
        }
        q('UPDATE participantes SET equipe_id = ? WHERE id = ?', [$equipeId, $participanteId]);
        tocar_versao();
    });
}

function acao_remover_participante(int $participanteId): void
{
    transacao(function () use ($participanteId) {
        jogo(true);
        q('DELETE FROM participantes WHERE id = ?', [$participanteId]);
        tocar_versao();
    });
}

function acao_renomear_equipe(int $equipeId, string $nome): void
{
    $nome = limpar_nome($nome);
    if (mb_strlen($nome) < 1 || mb_strlen($nome) > 40) {
        throw new ErroJogo('Nome da equipe deve ter de 1 a 40 caracteres.', 422);
    }
    q('UPDATE equipes SET nome = ? WHERE id = ?', [$nome, $equipeId]);
    tocar_versao();
}

function criar_equipes(int $n): void
{
    q('DELETE FROM equipes');
    for ($i = 1; $i <= $n; $i++) {
        q('INSERT INTO equipes (numero, nome, cor) VALUES (?, ?, ?)', [$i, 'Equipe ' . $i, CORES_EQUIPES[$i - 1]]);
    }
}

function acao_definir_equipes(int $n): void
{
    if ($n < MIN_EQUIPES || $n > MAX_EQUIPES) {
        throw new ErroJogo(sprintf('A quantidade de equipes deve ser de %d a %d.', MIN_EQUIPES, MAX_EQUIPES), 422);
    }
    transacao(function () use ($n) {
        $j = jogo(true);
        exigir_estado($j, ['configuracao'], 'definir quantidade de equipes');
        if (total_participantes() > 0) {
            throw new ErroJogo('Já há inscritos. Apague os dados dos alunos antes de mudar a quantidade de equipes.', 409);
        }
        q('DELETE FROM ajustes_pontos');
        criar_equipes($n);
        q('UPDATE jogo SET num_equipes = ?, versao = versao + 1 WHERE id = 1', [$n]);
    });
}

/** Zera respostas e pontos, mantendo perguntas e participantes. */
function acao_reiniciar(): void
{
    transacao(function () {
        jogo(true);
        q('DELETE FROM respostas');
        q('DELETE FROM rodadas');
        q('DELETE FROM ajustes_pontos');
        q('UPDATE equipes SET pontos_manuais = 0');
        q("UPDATE jogo SET estado = 'configuracao', pergunta_atual_id = NULL, pergunta_ordem = 0,
                          aberta_em = NULL, prazo_resposta = NULL, versao = versao + 1 WHERE id = 1");
    });
}

/** LGPD: apaga participantes, respostas e registros ligados aos alunos. */
function acao_apagar_dados(): void
{
    transacao(function () {
        jogo(true);
        q('DELETE FROM respostas');
        q('DELETE FROM participantes');
        q('DELETE FROM rodadas');
        q('DELETE FROM ajustes_pontos');
        q('DELETE FROM limite_inscricao');
        q('UPDATE equipes SET pontos_manuais = 0');
        q("UPDATE jogo SET estado = 'configuracao', pergunta_atual_id = NULL, pergunta_ordem = 0,
                          aberta_em = NULL, prazo_resposta = NULL, versao = versao + 1 WHERE id = 1");
    });
}

function acao_modo_plaquinhas(bool $ligado): void
{
    q('UPDATE jogo SET modo_plaquinhas = ?, versao = versao + 1 WHERE id = 1', [$ligado ? 1 : 0]);
}

/**
 * Plano B: monta equipes a partir de listas de nomes (um por linha),
 * com o mesmo algoritmo da inscrição. Alterna as escolas para manter a proporção.
 */
function acao_importar_lista(string $textoB, string $textoM): array
{
    $separar = fn(string $t) => array_values(array_filter(array_map('limpar_nome', preg_split('/\R/u', $t) ?: []), fn($n) => $n !== ''));
    $listas = [1 => $separar($textoB), 2 => $separar($textoM)];
    $criados = 0;
    $erros = [];
    transacao(function () use ($listas, &$criados, &$erros) {
        jogo(true);
        $max = max(count($listas[1]), count($listas[2]));
        for ($i = 0; $i < $max; $i++) {
            foreach ([1, 2] as $esc) {
                if (!isset($listas[$esc][$i])) {
                    continue;
                }
                $nome = $listas[$esc][$i];
                try {
                    criar_participante(validar_nome($nome), $esc);
                    $criados++;
                } catch (ErroJogo $e) {
                    $erros[] = $nome . ': ' . $e->getMessage();
                }
            }
        }
        tocar_versao();
    });
    return ['criados' => $criados, 'erros' => $erros];
}

// ---------------------------------------------------------------------------
// Perguntas
// ---------------------------------------------------------------------------

/** Lê data/perguntas.json no formato do repositório. */
function ler_perguntas_json(string $arquivo): array
{
    $dados = json_decode((string) @file_get_contents($arquivo), true);
    if (!is_array($dados)) {
        throw new ErroJogo('Arquivo de perguntas inválido ou não encontrado.', 422);
    }
    $lista = [];
    foreach ($dados as $i => $p) {
        $alt = $p['alternativas'] ?? [];
        $item = [
            'ordem' => (int) ($p['numero'] ?? $i + 1),
            'categoria' => (string) ($p['categoria'] ?? ''),
            'enunciado' => (string) ($p['pergunta'] ?? ''),
            'imagem' => !empty($p['imagem']) ? (string) $p['imagem'] : null,
            'alt_a' => (string) ($alt['A'] ?? ''),
            'alt_b' => (string) ($alt['B'] ?? ''),
            'alt_c' => (string) ($alt['C'] ?? ''),
            'alt_d' => (string) ($alt['D'] ?? ''),
            'correta' => strtoupper((string) ($p['correta'] ?? '')),
            'explicacao' => (string) ($p['explicacao'] ?? ''),
            'tempo_segundos' => (int) ($p['tempo_segundos'] ?? 30),
            'ativa' => 1,
        ];
        validar_pergunta($item);
        $lista[] = $item;
    }
    usort($lista, fn($a, $b) => $a['ordem'] <=> $b['ordem']);
    return $lista;
}

function validar_pergunta(array $p): void
{
    $limites = ['categoria' => 60, 'enunciado' => 300, 'alt_a' => 150, 'alt_b' => 150, 'alt_c' => 150, 'alt_d' => 150, 'explicacao' => 400];
    foreach ($limites as $campo => $max) {
        $len = mb_strlen(trim((string) ($p[$campo] ?? '')));
        if ($len < 1 || $len > $max) {
            throw new ErroJogo(sprintf('Campo "%s" deve ter de 1 a %d caracteres.', $campo, $max), 422);
        }
    }
    if (!in_array($p['correta'] ?? '', ['A', 'B', 'C', 'D'], true)) {
        throw new ErroJogo('Alternativa correta deve ser A, B, C ou D.', 422);
    }
    $t = (int) ($p['tempo_segundos'] ?? 0);
    if ($t < 5 || $t > 300) {
        throw new ErroJogo('Tempo deve ficar entre 5 e 300 segundos.', 422);
    }
    if (!empty($p['imagem']) && !preg_match('#^assets/img/[A-Za-z0-9._-]+\.(png|jpe?g|webp|svg)$#', (string) $p['imagem'])) {
        throw new ErroJogo('Caminho de imagem inválido (use assets/img/arquivo.png).', 422);
    }
}

function jogo_em_pergunta(): bool
{
    return in_array(jogo()['estado'], ['pergunta_aberta', 'pergunta_fechada', 'revelada'], true);
}

function acao_importar_perguntas(string $arquivo): int
{
    $lista = ler_perguntas_json($arquivo);
    transacao(function () use ($lista) {
        $j = jogo(true);
        if (in_array($j['estado'], ['pergunta_aberta', 'pergunta_fechada', 'revelada'], true)) {
            throw new ErroJogo('Não é possível importar perguntas com uma pergunta em andamento.', 409);
        }
        q('DELETE FROM respostas');
        q('DELETE FROM rodadas');
        q('DELETE FROM perguntas');
        foreach ($lista as $p) {
            q('INSERT INTO perguntas (ordem, categoria, enunciado, imagem, alt_a, alt_b, alt_c, alt_d, correta, explicacao, tempo_segundos, ativa)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$p['ordem'], $p['categoria'], $p['enunciado'], $p['imagem'], $p['alt_a'], $p['alt_b'], $p['alt_c'], $p['alt_d'],
                    $p['correta'], $p['explicacao'], $p['tempo_segundos']]);
        }
        q("UPDATE jogo SET pergunta_atual_id = NULL, pergunta_ordem = 0, versao = versao + 1,
                          estado = IF(estado IN ('placar','fim'), 'aguardando', estado) WHERE id = 1");
    });
    renumerar_perguntas();
    return count($lista);
}

function renumerar_perguntas(): void
{
    $i = 0;
    foreach (q_todos('SELECT id FROM perguntas ORDER BY ordem, id') as $p) {
        q('UPDATE perguntas SET ordem = ? WHERE id = ?', [++$i, $p['id']]);
    }
    q('UPDATE jogo j LEFT JOIN perguntas p ON p.id = j.pergunta_atual_id SET j.pergunta_ordem = COALESCE(p.ordem, 0) WHERE j.id = 1');
}

function acao_salvar_pergunta(array $d): int
{
    $p = [
        'categoria' => limpar_nome((string) ($d['categoria'] ?? '')),
        'enunciado' => trim((string) ($d['enunciado'] ?? '')),
        'imagem' => trim((string) ($d['imagem'] ?? '')) ?: null,
        'alt_a' => trim((string) ($d['alt_a'] ?? '')),
        'alt_b' => trim((string) ($d['alt_b'] ?? '')),
        'alt_c' => trim((string) ($d['alt_c'] ?? '')),
        'alt_d' => trim((string) ($d['alt_d'] ?? '')),
        'correta' => strtoupper(trim((string) ($d['correta'] ?? ''))),
        'explicacao' => trim((string) ($d['explicacao'] ?? '')),
        'tempo_segundos' => (int) ($d['tempo_segundos'] ?? 30),
        'ativa' => !empty($d['ativa']) ? 1 : 0,
    ];
    validar_pergunta($p);
    $id = (int) ($d['id'] ?? 0);
    $j = jogo();
    if ($id > 0 && $id === $j['pergunta_atual_id'] && in_array($j['estado'], ['pergunta_aberta', 'pergunta_fechada', 'revelada'], true)
        && $p['correta'] !== q_valor('SELECT correta FROM perguntas WHERE id = ?', [$id])) {
        throw new ErroJogo('Não dá para trocar a resposta certa da pergunta em andamento.', 409);
    }
    $campos = array_keys($p);
    if ($id > 0) {
        $sets = implode(', ', array_map(fn($c) => "$c = ?", $campos));
        q("UPDATE perguntas SET $sets WHERE id = ?", [...array_values($p), $id]);
    } else {
        $ordem = (int) q_valor('SELECT COALESCE(MAX(ordem), 0) + 1 FROM perguntas');
        q('INSERT INTO perguntas (ordem, ' . implode(', ', $campos) . ') VALUES (?' . str_repeat(', ?', count($campos)) . ')',
            [$ordem, ...array_values($p)]);
        $id = (int) db()->lastInsertId();
    }
    tocar_versao();
    return $id;
}

function acao_excluir_pergunta(int $id): void
{
    $j = jogo();
    if ($id === $j['pergunta_atual_id'] && in_array($j['estado'], ['pergunta_aberta', 'pergunta_fechada', 'revelada'], true)) {
        throw new ErroJogo('Não dá para excluir a pergunta em andamento.', 409);
    }
    if ($id === $j['pergunta_atual_id']) {
        q('UPDATE jogo SET pergunta_atual_id = NULL WHERE id = 1');
    }
    q('DELETE FROM perguntas WHERE id = ?', [$id]);
    renumerar_perguntas();
    tocar_versao();
}

function acao_mover_pergunta(int $id, int $direcao): void
{
    renumerar_perguntas();
    $p = q_um('SELECT id, ordem FROM perguntas WHERE id = ?', [$id]);
    if (!$p) {
        throw new ErroJogo('Pergunta não encontrada.', 404);
    }
    $vizinha = q_um($direcao < 0
        ? 'SELECT id, ordem FROM perguntas WHERE ordem < ? ORDER BY ordem DESC LIMIT 1'
        : 'SELECT id, ordem FROM perguntas WHERE ordem > ? ORDER BY ordem ASC LIMIT 1', [$p['ordem']]);
    if ($vizinha) {
        transacao(function () use ($p, $vizinha) {
            q('UPDATE perguntas SET ordem = ? WHERE id = ?', [$vizinha['ordem'], $p['id']]);
            q('UPDATE perguntas SET ordem = ? WHERE id = ?', [$p['ordem'], $vizinha['id']]);
        });
        renumerar_perguntas();
        tocar_versao();
    }
}

/** Recebe imagem enviada pelo painel e associa à pergunta. */
function acao_enviar_imagem(int $perguntaId, array $arquivo): string
{
    if (!q_valor('SELECT id FROM perguntas WHERE id = ?', [$perguntaId])) {
        throw new ErroJogo('Pergunta não encontrada.', 404);
    }
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $arquivo['tmp_name'])) {
        throw new ErroJogo('Falha no envio da imagem.', 422);
    }
    if ((int) $arquivo['size'] > (int) cfg('IMAGEM_MAX_BYTES', 3 * 1024 * 1024)) {
        throw new ErroJogo('Imagem muito grande.', 422);
    }
    $info = @getimagesize((string) $arquivo['tmp_name']);
    $tipos = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipos[$info[2]])) {
        throw new ErroJogo('Envie uma imagem PNG, JPG ou WebP.', 422);
    }
    $nome = 'pergunta-' . $perguntaId . '-' . bin2hex(random_bytes(4)) . '.' . $tipos[$info[2]];
    $destino = dirname(__DIR__) . '/assets/img/' . $nome;
    if (!move_uploaded_file((string) $arquivo['tmp_name'], $destino)) {
        throw new ErroJogo('Não foi possível salvar a imagem (permissão da pasta assets/img/).', 500);
    }
    @chmod($destino, 0644);
    $caminho = 'assets/img/' . $nome;
    q('UPDATE perguntas SET imagem = ? WHERE id = ?', [$caminho, $perguntaId]);
    tocar_versao();
    return $caminho;
}

// ---------------------------------------------------------------------------
// Execução dos endpoints JSON
// ---------------------------------------------------------------------------

/** Roda o endpoint convertendo erros em JSON. */
function api(callable $fn): never
{
    carregarConfig();
    try {
        $r = $fn();
        json_out(is_array($r) ? $r : ['ok' => true]);
    } catch (ErroJogo $e) {
        json_erro($e->getMessage(), $e->status, ['codigo' => $e->codigo]);
    } catch (Throwable $e) {
        error_log('Desafio TI: ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
        json_erro('Erro interno no servidor.', 500);
    }
}
