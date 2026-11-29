<?php
declare(strict_types=1);

/**
 * Funções utilitárias e constantes compartilhadas.
 */

const CORES_EQUIPES = [
    '#F28C28', '#1D6FD1', '#1E8E5A', '#C2387A', '#7A4FD1', '#0E9AA7',
    '#B0560A', '#5A6B7D', '#D14B3C', '#3B7D23', '#8A6D1F', '#2F4F9E',
];

const ESCOLAS = [
    1 => ['sigla' => 'B', 'nome' => 'EREM Dr. Walmir Campos Bezerra', 'cidade' => 'São José do Belmonte', 'curto' => 'Belmonte'],
    2 => ['sigla' => 'M', 'nome' => 'EREM Francisco Pires', 'cidade' => 'Mirandiba', 'curto' => 'Mirandiba'],
];

const ESTADOS_JOGO = ['configuracao', 'inscricoes', 'aguardando', 'pergunta_aberta', 'pergunta_fechada', 'revelada', 'placar', 'fim'];

const MIN_EQUIPES = 2;
const MAX_EQUIPES = 12;

/** Carrega config.php (fora do Git). */
function carregarConfig(): void
{
    static $ok = false;
    if ($ok) {
        return;
    }
    $arq = dirname(__DIR__) . '/config.php';
    if (!is_file($arq)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "config.php não encontrado. Copie config.example.php para config.php e ajuste banco, senha e BASE_URL.";
        exit;
    }
    require_once $arq;
    date_default_timezone_set(defined('FUSO_HORARIO') ? FUSO_HORARIO : 'America/Recife');
    $ok = true;
}

function cfg(string $nome, mixed $padrao = null): mixed
{
    return defined($nome) ? constant($nome) : $padrao;
}

/** Escapa texto para HTML. */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Envia JSON com os cabeçalhos exigidos e encerra. */
function json_out(array $dados, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_erro(string $mensagem, int $status = 400, array $extra = []): never
{
    json_out(['ok' => false, 'erro' => $mensagem] + $extra, $status);
}

function exigir_metodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $metodo) {
        header('Allow: ' . $metodo);
        json_erro('Método não permitido.', 405);
    }
}

/** Lê parâmetros do corpo: aceita form-urlencoded, multipart ou JSON. */
function entrada(): array
{
    static $dados = null;
    if ($dados !== null) {
        return $dados;
    }
    $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipo, 'application/json') !== false) {
        $bruto = file_get_contents('php://input', false, null, 0, 1_000_000);
        $dec = json_decode((string) $bruto, true);
        $dados = is_array($dec) ? $dec : [];
    } else {
        $dados = $_POST;
    }
    return $dados;
}

function param(string $nome, mixed $padrao = null): mixed
{
    $e = entrada();
    return $e[$nome] ?? $padrao;
}

/** IP do cliente (só confia em X-Forwarded-For se configurado). */
function ip_cliente(): string
{
    if (cfg('CONFIAR_X_FORWARDED_FOR', false) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $partes = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($partes[0]);
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Normaliza espaços e remove caracteres de controle. */
function limpar_nome(string $nome): string
{
    $nome = preg_replace('/[\p{C}]+/u', '', $nome) ?? '';
    $nome = preg_replace('/\s+/u', ' ', $nome) ?? '';
    return trim($nome);
}

/** Remove acentos e troca números comuns de "leet" para comparar palavrões. */
function normalizar_para_filtro(string $s): string
{
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's',
    ]);
    return $s;
}

/** Lista curta de palavrões (item 10). O professor também pode remover nomes pelo painel. */
function nome_improprio(string $nome): bool
{
    $n = normalizar_para_filtro($nome);
    // Trechos que bloqueiam mesmo dentro de outras palavras.
    $trechos = ['caralh', 'porra', 'buceta', 'boceta', 'piroca', 'arrombad', 'fodase', 'foda-se', 'merda',
        'putinha', 'cacete', 'xoxota', 'punheta', 'vagabund', 'viado', 'veado', 'bosta',
        'otario', 'desgracad', 'filhodaputa', 'babaca', 'retardad', 'corno', 'vadia', 'piranha'];
    $compacto = preg_replace('/[^a-z]/', '', $n) ?? '';
    foreach ($trechos as $t) {
        if (str_contains($compacto, str_replace('-', '', $t))) {
            return true;
        }
    }
    // Palavras curtas: só bloqueiam como palavra inteira.
    $inteiras = ['puta', 'puto', 'cu', 'cuzao', 'foda', 'fdp', 'pqp', 'krl', 'vsf', 'tnc', 'tmnc', 'pau', 'rola', 'cuzinho', 'bct', 'prr'];
    $palavras = preg_split('/[^a-z]+/', $n, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach ($palavras as $p) {
        if (in_array($p, $inteiras, true)) {
            return true;
        }
    }
    return false;
}

/** URL base pública (para QR code e links). */
function base_url(): string
{
    return rtrim((string) cfg('BASE_URL', ''), '/') . '/';
}

/** Caminho relativo até a raiz do sistema a partir do script atual (para assets). */
function raiz_rel(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $raiz = str_replace('\\', '/', dirname(__DIR__));
    $rel = trim(substr(dirname($script), strlen($raiz)), '/');
    return $rel === '' ? '' : str_repeat('../', substr_count($rel, '/') + 1);
}

/** Versão dos arquivos estáticos (evita cache velho no dia do evento). */
function asset(string $caminho): string
{
    $arq = dirname(__DIR__) . '/' . $caminho;
    $v = is_file($arq) ? filemtime($arq) : 1;
    return raiz_rel() . $caminho . '?v=' . $v;
}

function fontes_google(string $familias): string
{
    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . h($familias) . '&display=swap">';
}

/** Cabeçalhos de segurança para páginas HTML. */
function cabecalhos_html(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}
