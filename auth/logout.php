<?php
// auth/logout.php — destroy session and return to login
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

function logout(): void
{
    $_SESSION = [];
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    session_destroy();
}

// Handle direct request (self-posting page)
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'logout.php') {
    logout();
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}
