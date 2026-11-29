<?php
/**
 * Gera database/seed.sql a partir de data/perguntas.json.
 * Uso (linha de comando):  php database/gerar_seed.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../inc/helpers.php';


$dados = json_decode((string) file_get_contents(__DIR__ . '/../data/perguntas.json'), true, 512, JSON_THROW_ON_ERROR);

/** Literal SQL seguro (só para este gerador offline). */
function lit(mixed $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    if (is_int($v)) {
        return (string) $v;
    }
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'";
}

$sql = [];
$sql[] = '-- Desafio TI · dados iniciais';
$sql[] = '-- GERADO por database/gerar_seed.php a partir de data/perguntas.json. Não edite à mão.';
$sql[] = '-- Importar DEPOIS do schema.sql.';
$sql[] = '';
$sql[] = 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;';
$sql[] = '';
$sql[] = 'INSERT INTO jogo (id, estado, num_equipes) VALUES (1, \'configuracao\', 8);';
$sql[] = '';
$sql[] = 'INSERT INTO escolas (id, sigla, nome, cidade) VALUES';
$linhas = [];
foreach (ESCOLAS as $id => $e) {
    $linhas[] = sprintf('  (%d, %s, %s, %s)', $id, lit($e['sigla']), lit($e['nome']), lit($e['cidade']));
}
$sql[] = implode(",\n", $linhas) . ';';
$sql[] = '';
$sql[] = 'INSERT INTO equipes (numero, nome, cor) VALUES';
$linhas = [];
for ($i = 1; $i <= 8; $i++) {
    $linhas[] = sprintf('  (%d, %s, %s)', $i, lit('Equipe ' . $i), lit(CORES_EQUIPES[$i - 1]));
}
$sql[] = implode(",\n", $linhas) . ';';
$sql[] = '';
$sql[] = 'INSERT INTO perguntas (ordem, categoria, enunciado, imagem, alt_a, alt_b, alt_c, alt_d, correta, explicacao, tempo_segundos, ativa) VALUES';
$linhas = [];
foreach ($dados as $i => $p) {
    $c = strtoupper($p['correta']);
    if (!in_array($c, ['A', 'B', 'C', 'D'], true)) {
        fwrite(STDERR, "Pergunta {$p['numero']}: correta inválida\n");
        exit(1);
    }
    $linhas[] = sprintf("  (%d, %s, %s, %s, %s, %s, %s, %s, %s, %s, %d, 1)",
        (int) ($p['numero'] ?? $i + 1), lit($p['categoria']), lit($p['pergunta']), lit($p['imagem'] ?? null),
        lit($p['alternativas']['A']), lit($p['alternativas']['B']), lit($p['alternativas']['C']), lit($p['alternativas']['D']),
        lit($c), lit($p['explicacao']), (int) ($p['tempo_segundos'] ?? 30));
}
$sql[] = implode(",\n", $linhas) . ';';
$sql[] = '';

file_put_contents(__DIR__ . '/seed.sql', implode("\n", $sql));
echo 'seed.sql gerado com ' . count($dados) . " perguntas.\n";
