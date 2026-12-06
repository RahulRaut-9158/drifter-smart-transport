<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfInput(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(?string $token): bool {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function getDashboardUrl(?string $role = null): string {
    $role = $role ?? ($_SESSION['role'] ?? '');
    $map = [
        'customer' => BASE . '/front/dashboard_customer.php',
        'owner'    => BASE . '/front/your_vehicle_info.php',
        'company'  => BASE . '/courier/company_info.php',
        'admin'    => BASE . '/admin/index.php',
    ];
    return $map[$role] ?? (BASE . '/front/index.php');
}

function requireLogin(): void {
    if (empty($_SESSION['loggedin'])) {
        $reqUri = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . BASE . '/front/login.php?redirect=' . urlencode($reqUri));
        exit;
    }
}

function requireRole($roles): void {
    requireLogin();
    $allowed = is_array($roles) ? $roles : [$roles];
    $current = $_SESSION['role'] ?? '';
    if (!in_array($current, $allowed, true)) {
        header('Location: ' . getDashboardUrl($current));
        exit;
    }
}

function requireAdmin(): void {
    if (empty($_SESSION['loggedin']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ' . BASE . '/front/login.php');
        exit;
    }
}
?>
