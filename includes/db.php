<?php
/**
 * PDO connection (lazy, shared). Always use prepared statements with bound values.
 */
defined('APP_ROOT') || exit;

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c   = config('db');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Run a prepared statement. Integers are bound as PARAM_INT (needed for LIMIT/OFFSET). */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $name = is_int($key) ? $key + 1 : ':' . ltrim($key, ':');
        if (is_int($value)) {
            $stmt->bindValue($name, $value, PDO::PARAM_INT);
        } elseif ($value === null) {
            $stmt->bindValue($name, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue($name, (string) $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    return $stmt;
}

function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_value(string $sql, array $params = [])
{
    return db_query($sql, $params)->fetchColumn();
}
