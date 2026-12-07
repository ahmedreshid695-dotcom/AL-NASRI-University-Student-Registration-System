<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('BACKUP_PATH', STORAGE_PATH . '/backups');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('UPLOAD_PATH', ROOT_PATH . '/assets/uploads');

// Environment mode ('local' or 'production')
define('APP_ENV', getenv('APP_ENV') ?: 'local');

// Ensure log directory exists
if (!is_dir(LOG_PATH)) {
    @mkdir(LOG_PATH, 0750, true);
}

ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/php_errors.log');
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Africa/Addis_Ababa');

// Load secrets safely
$secretsFile = CONFIG_PATH . '/secrets.php';
if (!file_exists($secretsFile)) {
    $secretsFile = CONFIG_PATH . '/secrets.example.php';
}
$ALNASRI_SECRETS = require $secretsFile;

// Detect Base URL dynamically for localhost/AL-NASRI or production domain
function base_url(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    // Normalize if called from /api/
    if (preg_match('#^(.*)/api$#', $scriptDir, $m)) {
        $scriptDir = $m[1];
    }
    $scriptDir = rtrim($scriptDir, '/');
    $base = $scheme . '://' . $host . $scriptDir;
    if ($path !== '') {
        return $base . '/' . ltrim($path, '/');
    }
    return $base;
}

// Simple PSR-4-like autoloader for App\ namespace
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// HTML escape helper
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
