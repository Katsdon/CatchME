<?php
// Root index.php — redirect to dashboard or login
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
} else {
    header('Location: ' . BASE_URL . '/auth/login.php');
}
exit;
