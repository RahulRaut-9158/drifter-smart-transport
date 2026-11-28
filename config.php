<?php
/**
 * Drifter — Central Config
 * Works seamlessly on local XAMPP, InfinityFree, and Cloud environments.
 */

// Load .env if present (no external dependencies required)
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (strpos($line, '=') !== false) {
            list($k, $v) = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($k, $_SERVER) && !array_key_exists($k, $_ENV)) {
                putenv("$k=$v");
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
}

$isLocal = (
    !isset($_SERVER['HTTP_HOST']) ||
    $_SERVER['HTTP_HOST'] === 'localhost' ||
    strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
    strpos($_SERVER['HTTP_HOST'], 'localhost') !== false
);

if ($isLocal) {
    define('DB_HOST',   getenv('DB_HOST') ?: 'localhost');
    define('DB_USER',   getenv('DB_USER') ?: 'root');
    define('DB_PASS',   getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    define('DB_NAME',   getenv('DB_NAME') ?: 'db');
    define('DB_PORT',   getenv('DB_PORT') ?: '3306');
    define('SINGLE_DB', getenv('SINGLE_DB') !== false ? filter_var(getenv('SINGLE_DB'), FILTER_VALIDATE_BOOLEAN) : false);
    define('BASE',      getenv('BASE') !== false ? getenv('BASE') : '/Drifter');
    define('APP_URL',   getenv('APP_URL') ?: 'http://localhost/Drifter');
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    // ── Production Environment (InfinityFree / Cloud) ─────────────────────────
    define('DB_HOST',   getenv('DB_HOST') ?: 'sql311.infinityfree.com');
    define('DB_USER',   getenv('DB_USER') ?: 'if0_41679582');
    define('DB_PASS',   getenv('DB_PASS') ?: 'YOUR_PASSWORD_HERE');
    define('DB_NAME',   getenv('DB_NAME') ?: 'if0_41679582_drifter');
    define('DB_PORT',   getenv('DB_PORT') ?: '3306');
    define('SINGLE_DB', getenv('SINGLE_DB') !== false ? filter_var(getenv('SINGLE_DB'), FILTER_VALIDATE_BOOLEAN) : true);
    define('BASE',      getenv('BASE') !== false ? getenv('BASE') : '');
    define('APP_URL',   getenv('APP_URL') ?: 'https://drifter-smarttranspo.infinityfreeapp.com');
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

define('APP_NAME',  'Drifter');
define('ROOT_PATH', __DIR__);
?>
