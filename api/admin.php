<?php
declare(strict_types=1);

/**
 * Ações do professor. Exige sessão de admin e token CSRF (cabeçalho X-CSRF-Token ou campo csrf).
 */

require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/jogo.php';

api(function () {
    exigir_metodo('POST');
    if (!admin_logado()) {
        throw new ErroJogo('Faça login no painel.', 401, 'login');
    }
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? param('csrf');
    if (!csrf_valido(is_string($csrf) ? $csrf : null)) {
        throw new ErroJogo('Token CSRF inválido. Recarregue a página.', 403, 'csrf');
    }
    renovar_sessao();
    session_write_close(); // libera a sessão para requisições paralelas do painel

    $acao = (string) param('acao', '');
    $int = fn(string $n) => (int) param($n, 0);

    switch ($acao) {
        case 'estado':
            return estado_admin((bool) param('com_perguntas', false));

        case 'abrir_inscricoes': acao_abrir_inscricoes(); break;
        case 'fechar_inscricoes': acao_fechar_inscricoes(); break;
        case 'iniciar': acao_iniciar(); break;
        case 'proxima': acao_proxima(); break;
        case 'encerrar_tempo': acao_encerrar_tempo(); break;
        case 'revelar': acao_revelar(); break;
        case 'placar': acao_placar(); break;
        case 'podio': acao_podio(); break;
        case 'voltar': acao_voltar(); break;

        case 'ajustar_pontos':
            acao_ajustar_pontos($int('equipe_id'), $int('pontos'), (string) param('motivo', ''));
            break;
        case 'mover_participante':
            acao_mover_participante($int('participante_id'), $int('equipe_id'));
            break;
        case 'remover_participante':
            acao_remover_participante($int('participante_id'));
            break;
        case 'renomear_equipe':
            acao_renomear_equipe($int('equipe_id'), (string) param('nome', ''));
            break;
        case 'definir_equipes':
            acao_definir_equipes($int('quantidade'));
            break;
        case 'reiniciar': acao_reiniciar(); break;
        case 'apagar_dados': acao_apagar_dados(); break;
        case 'modo_plaquinhas':
            acao_modo_plaquinhas((bool) $int('ligado'));
            break;
        case 'importar_lista':
            return ['ok' => true] + acao_importar_lista((string) param('lista_b', ''), (string) param('lista_m', ''));

        case 'importar_perguntas':
            $n = acao_importar_perguntas(dirname(__DIR__) . '/data/perguntas.json');
            return ['ok' => true, 'mensagem' => "$n perguntas importadas."];
        case 'salvar_pergunta':
            return ['ok' => true, 'id' => acao_salvar_pergunta(entrada())];
        case 'excluir_pergunta':
            acao_excluir_pergunta($int('id'));
            break;
        case 'mover_pergunta':
            acao_mover_pergunta($int('id'), $int('direcao'));
            break;
        case 'enviar_imagem':
            return ['ok' => true, 'imagem' => acao_enviar_imagem($int('id'), $_FILES['imagem'] ?? [])];

        default:
            throw new ErroJogo('Ação desconhecida.', 400, 'acao');
    }
    return ['ok' => true];
});

/** Visão completa para o painel (inclui respostas certas). */
function estado_admin(bool $comPerguntas): array
{
    $t = estado_telao();
    $j = jogo();
    $out = [
        'ok' => true,
        'versao' => $t['versao'],
        'estado' => $t['estado'],
        'plaquinhas' => $t['plaquinhas'],
        'num_equipes' => $j['num_equipes'],
        'contadores' => $t['contadores'],
        'restante_ms' => $j['estado_efetivo'] === 'pergunta_aberta' ? max(0, (int) $j['restante_ms']) : 0,
        'placar' => placar_com_variacao(),
    ];
    $equipes = [];
    foreach (q_todos('SELECT id, numero, nome, cor, pontos_manuais FROM equipes ORDER BY numero') as $e) {
        $equipes[(int) $e['id']] = ['id' => (int) $e['id'], 'numero' => (int) $e['numero'], 'nome' => $e['nome'], 'cor' => $e['cor'],
            'pontos_manuais' => (int) $e['pontos_manuais'], 'membros' => []];
    }
    foreach (q_todos("SELECT id, nome, escola_id, equipe_id, ultimo_acesso > NOW(3) - INTERVAL 60 SECOND AS online FROM participantes ORDER BY nome") as $p) {
        if (isset($equipes[(int) $p['equipe_id']])) {
            $equipes[(int) $p['equipe_id']]['membros'][] = ['id' => (int) $p['id'], 'nome' => $p['nome'],
                'escola' => sigla_escola((int) $p['escola_id']), 'online' => (bool) $p['online']];
        }
    }
    $out['equipes'] = array_values($equipes);

    if ($j['pergunta_atual_id'] && ($p = pergunta($j['pergunta_atual_id']))) {
        $out['pergunta'] = pergunta_publica($p) + ['correta' => $p['correta']];
        $out['respondidas'] = total_respostas((int) $p['id']);
        $out['distribuicao'] = distribuicao((int) $p['id']);
        $prox = proxima_pergunta_apos($j);
        $out['tem_proxima'] = $prox !== null;
    } else {
        $out['pergunta'] = null;
        $out['tem_proxima'] = (bool) q_valor('SELECT COUNT(*) FROM perguntas WHERE ativa = 1');
    }
    $out['ajustes'] = q_todos('SELECT a.id, e.numero, a.pontos, a.motivo, a.criado_em FROM ajustes_pontos a
                               JOIN equipes e ON e.id = a.equipe_id ORDER BY a.id DESC LIMIT 15');
    if ($comPerguntas) {
        $out['perguntas'] = q_todos('SELECT * FROM perguntas ORDER BY ordem, id');
    }
    return $out;
}
