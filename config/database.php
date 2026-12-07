<?php
/**
 * RetailHub - PDO Database Connection
 * Connects to MySQL database `retailhub_db` using XAMPP default credentials.
 */

require_once __DIR__ . '/config.php';

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'retailhub_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance.
 *
 * @return PDO
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        if (defined('JSON_API_REQUEST') && JSON_API_REQUEST) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Database connection unavailable. Please try again shortly.']);
            exit;
        }
        exit(
            '<div style="font-family:system-ui,sans-serif;max-width:620px;margin:60px auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#fff;">' .
            '<h2 style="margin-top:0;color:#0f2942;">Database Connection Error</h2>' .
            '<p style="color:#475569;line-height:1.6;">Unable to connect to the <strong>retailhub_db</strong> MySQL database. ' .
            'Please make sure MySQL is running in XAMPP Control Panel and you have imported <code>database/retailhub_db.sql</code> in phpMyAdmin.</p>' .
            '<p style="color:#94a3b8;font-size:13px;margin-bottom:0;">Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' .
            '</div>'
        );
    }

    return $pdo;
}

// Create default connection variable `$pdo` for direct convenience
$pdo = getDBConnection();
