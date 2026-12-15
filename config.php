<?php
// config.php - Unified dynamic configuration (reads from env.php)
require_once __DIR__ . '/env.php';

if (!defined('DB_HOST'))     define('DB_HOST', APP_DB_HOST);
if (!defined('DB_USER'))     define('DB_USER', APP_DB_USER);
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', APP_DB_PASS);
if (!defined('DB_NAME'))     define('DB_NAME', APP_DB_NAME);

if (!defined('APP_NAME'))     define('APP_NAME', 'POS System');
if (!defined('APP_VERSION'))  define('APP_VERSION', '3.0');
if (!defined('ENABLE_HTTPS')) define('ENABLE_HTTPS', (
    (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
));
if (!defined('SESSION_TIMEOUT')) define('SESSION_TIMEOUT', 1800);

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

if (!function_exists('sendSecurityHeaders')) {
    function sendSecurityHeaders() {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
    }
}
