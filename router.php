<?php
/**
 * Drifter — Security Router for PHP Built-in Server (php -S)
 * Enforces .htaccess-equivalent security rules when Apache is not used.
 */
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$decoded = urldecode($uriPath ?: '/');
$lower   = strtolower($decoded);

// 1. Block hidden files/dirs (.env, .git, .htaccess, .github, .vscode, .installed)
if (preg_match('#(^|/)\.(env|git|htaccess|gitkeep|installed|vscode|github)#i', $decoded)) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 2. Block non-public project files (.sql, .md, .bat, .log, Dockerfile, render.yaml, config.php, router.php)
if (preg_match('#\.(sql|md|bat|log|yaml|yml|bak|tmp)$#i', $lower) ||
    preg_match('#^/(dockerfile|config\.php|router\.php)$#i', $lower) ||
    preg_match('#^/includes/#i', $lower)) {
    http_response_code(403);
    exit('403 Forbidden');
}

// 3. Block script execution inside uploads/ directories
if (preg_match('#/uploads/.*\.(php|phtml|php\d|phps|pl|py|cgi|sh|exe)$#i', $lower)) {
    http_response_code(403);
    exit('403 Forbidden');
}

// Let PHP built-in server handle normal static files and PHP scripts
return false;
?>
