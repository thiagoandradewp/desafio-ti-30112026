<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/** Conexão PDO única por requisição. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    carregarConfig();
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        cfg('DB_HOST', 'localhost'), (int) cfg('DB_PORT', 3306), cfg('DB_NOME', 'desafio_ti'));
    // Mesmo fuso do PHP na sessão do banco, para NOW(3) e DATETIME baterem.
    $offset = (new DateTime('now'))->format('P');
    try {
        $pdo = new PDO($dsn, (string) cfg('DB_USUARIO', ''), (string) cfg('DB_SENHA', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '" . $offset . "'",
        ]);
    } catch (PDOException $e) {
        error_log('Desafio TI: falha ao conectar no banco: ' . $e->getMessage());
        if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
            json_erro('Banco de dados indisponível.', 503);
        }
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Banco de dados indisponível. Confira as credenciais em config.php.';
        exit;
    }
    return $pdo;
}

/** Executa uma consulta preparada e devolve o statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_um(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_todos(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_valor(string $sql, array $params = []): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Executa $fn dentro de uma transação; refaz em caso de deadlock. */
function transacao(callable $fn): mixed
{
    $pdo = db();
    for ($tentativa = 1; ; $tentativa++) {
        $pdo->beginTransaction();
        try {
            $r = $fn($pdo);
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $deadlock = $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true);
            if ($deadlock && $tentativa < 4) {
                usleep(20000 * $tentativa);
                continue;
            }
            throw $e;
        }
    }
}
