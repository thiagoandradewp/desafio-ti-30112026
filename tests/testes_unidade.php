<?php
declare(strict_types=1);

/**
 * Testes de unidade das regras puras (não precisam de servidor nem banco).
 * Uso: php tests/testes_unidade.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../inc/jogo.php';

$falhas = 0;
function confere(bool $c, string $d): void
{
    global $falhas;
    echo ($c ? "  \033[32m✔\033[0m " : "  \033[31m✘ ") . $d . ($c ? '' : "\033[0m") . "\n";
    $falhas += $c ? 0 : 1;
}

echo "Pontuação do aluno (item 7)\n";
confere(calcular_pontos(true, 30000, 30000) === 1000, 'Acerto instantâneo = 1000');
confere(calcular_pontos(true, 15000, 30000) === 750, 'Acerto com metade do tempo = 750');
confere(calcular_pontos(true, 0, 30000) === 500, 'Acerto no último instante = 500');
confere(calcular_pontos(true, 12345, 25000) === 500 + (int) round(500 * 12345 / 25000), 'Fórmula 500 + round(500 × restante / total)');
confere(calcular_pontos(false, 30000, 30000) === 0, 'Erro = 0');
confere(calcular_pontos(true, 40000, 30000) === 1000, 'Restante maior que o total é limitado');

echo "Desempate (item 7)\n";
$e = fn($n, $p, $a, $t) => ['numero' => $n, 'pontos' => $p, 'acertos' => $a, 'tempo_medio_ms' => $t];
$lista = [$e(1, 900, 3, 5000), $e(2, 900, 3, 4000), $e(3, 900, 4, 9000), $e(4, 1200, 1, 9000), $e(5, 900, 3, null)];
usort($lista, 'comparar_equipes');
confere(array_column($lista, 'numero') === [4, 3, 2, 1, 5], 'Ordem: pontos ↓, acertos ↓, tempo médio ↑ (sem respostas por último)');
confere(empate_total($e(1, 10, 1, 100), $e(2, 10, 1, 100)) && !empate_total($e(1, 10, 1, 100), $e(2, 10, 1, 101)), 'Empate total só com pontos, acertos e tempo iguais');

echo "Nomes (item 10)\n";
foreach (['Porra', 'c4r4lh0', 'Filho da Puta', 'vsf', 'Cu de Pano'] as $n) {
    confere(nome_improprio($n), "Bloqueia \"$n\"");
}
foreach (['Ana Clara', 'João Pinto', 'Computador', 'Cunha', 'Maria e Pedro', 'Pauline'] as $n) {
    confere(!nome_improprio($n), "Aceita \"$n\"");
}
confere(limpar_nome("  Ana \t  Maria\n ") === 'Ana Maria', 'Normaliza espaços');

echo "Perguntas do JSON\n";
$lista = ler_perguntas_json(__DIR__ . '/../data/perguntas.json');
confere(count($lista) === 20, '20 perguntas válidas em data/perguntas.json');
confere(count(array_filter($lista, fn($p) => $p['imagem'] !== null)) === 6, '6 perguntas com imagem');
foreach ($lista as $p) {
    if ($p['imagem'] && !is_file(__DIR__ . '/../' . $p['imagem'])) {
        confere(false, 'Imagem existe: ' . $p['imagem']);
    }
}
confere(true, 'Todas as imagens referenciadas existem em assets/img/');
$seed = file_get_contents(__DIR__ . '/../database/seed.sql');
confere(substr_count($seed, "assets/img/") === 6 && str_contains($seed, 'Random Access Memory'), 'seed.sql gerado a partir do JSON');

echo "\n" . ($falhas ? "$falhas falha(s)\n" : "Tudo ok\n");
exit($falhas ? 1 : 0);
