<?php
// config.php — PDO connection, session, CSRF, flash, auth guard
declare(strict_types=1);

session_start();

define('BASE_URL', '/CatchME');

function dbDsn(): string
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3307';
    $name = getenv('DB_NAME') ?: 'catchme';
    return "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
}

function dbUser(): string
{
    return getenv('DB_USER') ?: 'root';
}

function dbPass(): string
{
    return getenv('DB_PASS') ?: '';
}

function pdo(): \PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new \PDO(dbDsn(), dbUser(), dbPass(), [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfValid(string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function flashSet(string $key, string $value): void
{
    $_SESSION['flash'][$key] = $value;
}

function flashGet(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }
    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $value;
}

function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}
