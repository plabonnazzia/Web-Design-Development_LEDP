<?php
/**
 * Day 35 - PDO connection factory.
 *
 * Credentials come from environment variables so nothing secret is committed.
 * The repo-root docker-compose.yml supplies the same demo values.
 */

declare(strict_types=1);

/**
 * Return a shared PDO connection (created on first call).
 *
 * @throws PDOException when the server is unreachable or credentials are wrong.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $name = getenv('DB_NAME') ?: 'webdesign_demo';
    $user = getenv('DB_USER') ?: 'demo';
    $pass = getenv('DB_PASS') ?: 'demo';
    $port = getenv('DB_PORT') ?: '3306';

    // charset in the DSN is essential: without it Bangla text can be mangled
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw instead of silent false
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows as clean arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real server-side prepares
        PDO::ATTR_STRINGIFY_FETCHES  => false,                  // keep ints as ints
    ]);

    return $pdo;
}

/**
 * Escape a value for HTML output (output escaping, not input cleaning).
 */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
