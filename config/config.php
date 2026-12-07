<?php
/**
 * RetailHub - Application Configuration & Session Bootstrap
 */

/**
 * Determine whether the current request arrived over HTTPS.
 * Keeps Secure cookies enabled on HTTPS while allowing local HTTP development.
 */
function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

// Prevent direct script access if needed; start secure session once
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Application settings
define('APP_NAME', 'RetailHub');
define('APP_TAGLINE', 'Smart Retail Store & Shopping Platform');
define('CURRENCY_SYMBOL', '৳');
define('CURRENCY_CODE', 'BDT');
define('LOW_STOCK_THRESHOLD', 10);

// Session & authentication security limits
define('SESSION_IDLE_TIMEOUT', 1800);   // 30 minutes
define('LOGIN_MAX_ATTEMPTS', 5);      // Max failed attempts per window
define('LOGIN_WINDOW_SECONDS', 900);  // 15-minute window
define('LOGIN_COOLDOWN_SECONDS', 900); // 15-minute temporary cooldown

// Absolute filesystem paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

// Dynamic BASE_URL supporting both http://localhost/RetailHub/ and root virtual hosts
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $baseUrl = '/RetailHub';

    if (preg_match('#^(.*?/RetailHub)(?:/|$)#i', $scriptName, $matches)) {
        $baseUrl = $matches[1];
    } elseif (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '') {
        // Fallback when served directly with RetailHub as document root
        $baseUrl = '';
    }

    define('BASE_URL', rtrim($baseUrl, '/'));
}
