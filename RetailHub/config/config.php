<?php
/**
 * RetailHub - Application Configuration & Session Bootstrap
 */

// Prevent direct script access if needed; start secure session once
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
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
