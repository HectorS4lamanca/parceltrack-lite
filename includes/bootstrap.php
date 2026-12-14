<?php
/**
 * Shared bootstrap – loaded by every page.  (Shared responsibility, all members)
 * Covers: config outside web root (SR11), safe errors (SR11), hardened session (SR03),
 * security headers, PDO with real prepared statements (SR01/SR05).
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration missing. Copy config/config.example.php to config/config.php.');
}
$CONFIG = require $configFile;

// ---- Safe error handling: generic message to user, details to a private log (SR11) ----
ini_set('display_errors', $CONFIG['app_debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php_errors.log');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $e) use ($CONFIG) {
    error_log('[' . date('c') . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if ($CONFIG['app_debug']) {
        echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
    } else {
        echo 'Something went wrong. Please try again later.';
    }
    exit;
});

// ---- Security headers ----
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'");

// ---- Hardened session (SR03) ----
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('PTSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => (bool)$CONFIG['cookie_secure'],
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

// Idle timeout: 30 minutes
if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();

// ---- Database (PDO, native prepared statements) ----
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $dsn = "mysql:host={$CONFIG['db_host']};dbname={$CONFIG['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
