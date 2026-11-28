<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config.php';

function requireLogin() {
    if (empty($_SESSION['loggedin'])) {
        header('Location: ' . BASE . '/front/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . BASE . '/front/index.php');
        exit;
    }
}

function requireAdmin() {
    if (empty($_SESSION['loggedin']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ' . BASE . '/front/login.php');
        exit;
    }
}
?>
