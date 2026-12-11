<?php
/**
 * Day 36 - shared bootstrapping: PDO factory, escaping helper, CSRF helpers.
 * Same connection logic as day 35; CSRF helpers are new here.
 */

declare(strict_types=1);

session_start();

/**
 * Shared PDO connection (env-configurable, exceptions on, no emulation).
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

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name);

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/** Escape for HTML output. */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/** Token created once per session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Constant-time comparison of the submitted token. */
function csrf_ok(): bool
{
    $given = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
    return $given !== '' && hash_equals(csrf_token(), $given);
}

/** Hidden input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** One-time flash message. */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

/** Allowed sort keys -> SQL ORDER BY (never take these from user input directly). */
function sort_clause(string $key): string
{
    $allowed = [
        'newest' => 'created_at DESC',
        'title'  => 'title ASC',
        'fee'    => 'fee ASC',
    ];
    return $allowed[$key] ?? $allowed['newest'];
}

/** Allowed modes for validation. */
const ALLOWED_MODES = ['offline', 'online', 'hybrid'];
