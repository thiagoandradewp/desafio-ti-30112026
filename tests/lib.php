<?php
declare(strict_types=1);

/**
 * Utilitários dos testes (linha de comando, sem dependências além da extensão curl).
 *
 * Variáveis de ambiente:
 *   BASE_URL     endereço do sistema (padrão http://localhost/desafio-ti/)
 *   ADMIN_SENHA  senha do painel (padrão troque-esta-senha)
 *
 * O servidor de teste deve ter CONFIAR_X_FORWARDED_FOR = true no config.php
 * (os testes simulam vários celulares mandando IPs diferentes nesse cabeçalho).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$BASE = rtrim(getenv('BASE_URL') ?: 'http://localhost/desafio-ti/', '/') . '/';
$ADMIN_SENHA = getenv('ADMIN_SENHA') ?: 'troque-esta-senha';
$COOKIES = sys_get_temp_dir() . '/dti_teste_cookies_' . getmypid() . '.txt';
$CSRF = null;
$FALHAS = 0;
$OKS = 0;

register_shutdown_function(function () use ($COOKIES) { @unlink($COOKIES); });

function ip_falso(): string
{
    return '10.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254);
}

/** Monta um handle curl. */
function preparar(string $metodo, string $caminho, array $campos = [], array $cab = [], bool $admin = false)
{
    global $BASE, $COOKIES;
    $ch = curl_init();
    $url = $BASE . ltrim($caminho, '/');
    if ($metodo === 'GET' && $campos) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($campos);
    }
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $cab,
    ]);
    if ($metodo === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($campos));
    }
    if ($admin) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $COOKIES);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $COOKIES);
    }
    return $ch;
}

function decodificar($ch, string $bruto): array
{
    $tamCab = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $cab = substr($bruto, 0, $tamCab);
    $corpo = substr($bruto, $tamCab);
    return [
        'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
        'cabecalhos' => $cab,
        'corpo' => $corpo,
        'json' => json_decode($corpo, true),
        'tempo_ms' => curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000,
    ];
}

function http(string $metodo, string $caminho, array $campos = [], array $cab = [], bool $admin = false): array
{
    $ch = preparar($metodo, $caminho, $campos, $cab, $admin);
    $bruto = curl_exec($ch);
    if ($bruto === false) {
        return ['status' => 0, 'cabecalhos' => '', 'corpo' => curl_error($ch), 'json' => null, 'tempo_ms' => 0];
    }
    return decodificar($ch, $bruto);
}

/** Executa várias requisições ao mesmo tempo (curl_multi). */
function paralelo(array $handles): array
{
    $mh = curl_multi_init();
    foreach ($handles as $h) {
        curl_multi_add_handle($mh, $h);
    }
    do {
        $st = curl_multi_exec($mh, $ativos);
        if ($ativos) {
            curl_multi_select($mh, 0.5);
        }
    } while ($ativos && $st === CURLM_OK);
    $res = [];
    foreach ($handles as $k => $h) {
        $res[$k] = decodificar($h, (string) curl_multi_getcontent($h));
        curl_multi_remove_handle($mh, $h);
    }
    curl_multi_close($mh);
    return $res;
}

function login_admin(): void
{
    global $CSRF, $ADMIN_SENHA;
    $r = http('GET', 'admin/login.php', [], [], true);
    if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $r['corpo'], $m)) {
        throw new RuntimeException('Não achei o CSRF do login.');
    }
    http('POST', 'admin/login.php', ['csrf' => $m[1], 'senha' => $ADMIN_SENHA], [], true);
    $r = http('GET', 'admin/index.php', [], [], true);
    if (!preg_match('/name="csrf" content="([a-f0-9]+)"/', $r['corpo'], $m)) {
        throw new RuntimeException('Login no painel falhou (confira ADMIN_SENHA).');
    }
    $CSRF = $m[1];
}

function admin(string $acao, array $campos = [], bool $exigirOk = true): array
{
    global $CSRF;
    $r = http('POST', 'api/admin.php', ['acao' => $acao] + $campos, ['X-CSRF-Token: ' . $CSRF], true);
    if ($exigirOk && empty($r['json']['ok'])) {
        throw new RuntimeException("Ação $acao falhou: " . $r['corpo']);
    }
    return $r;
}

function inscrever(string $nome, string $escola, ?string $ip = null): array
{
    return http('POST', 'api/inscrever.php', ['nome' => $nome, 'escola' => $escola], ['X-Forwarded-For: ' . ($ip ?? ip_falso())]);
}

function estado(string $token): array
{
    return http('GET', 'api/estado.php', ['token' => $token])['json'] ?? [];
}

function telao(): array
{
    return http('GET', 'api/telao.php')['json'] ?? [];
}

function responder(string $token, int $perguntaId, string $alt): array
{
    return http('POST', 'api/responder.php', ['token' => $token, 'pergunta_id' => $perguntaId, 'alternativa' => $alt]);
}

/** Zera tudo: apaga alunos, define N equipes e reimporta as perguntas. */
function cenario_limpo(int $equipes = 8): void
{
    admin('apagar_dados');
    admin('modo_plaquinhas', ['ligado' => 0]);
    admin('definir_equipes', ['quantidade' => $equipes]);
    admin('importar_perguntas');
}

// ---------------- asserções ----------------
function ok(bool $cond, string $descricao, string $detalhe = ''): bool
{
    global $FALHAS, $OKS;
    if ($cond) {
        $OKS++;
        echo "  \033[32m✔\033[0m $descricao\n";
    } else {
        $FALHAS++;
        echo "  \033[31m✘ $descricao\033[0m" . ($detalhe !== '' ? "\n      → $detalhe" : '') . "\n";
    }
    return $cond;
}

function secao(string $titulo): void
{
    echo "\n\033[1m$titulo\033[0m\n";
}

/** Procura recursivamente uma chave no JSON. */
function tem_chave(mixed $dados, array $chaves): bool
{
    if (!is_array($dados)) {
        return false;
    }
    foreach ($dados as $k => $v) {
        if (is_string($k) && in_array($k, $chaves, true)) {
            return true;
        }
        if (tem_chave($v, $chaves)) {
            return true;
        }
    }
    return false;
}
