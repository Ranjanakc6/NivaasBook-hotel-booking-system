<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isAdmin = (($_SESSION['role'] ?? null) === 'admin') || isset($_SESSION['admin_id']);

if (!$isAdmin) {
    header('Location: ../auth/login.php?error=' . urlencode('Please log in with an admin account.'));
    exit;
}

if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = 'admin';
}

if (!isset($_SESSION['user_id']) && isset($_SESSION['admin_id'])) {
    $_SESSION['user_id'] = (int) $_SESSION['admin_id'];
}