<?php
declare(strict_types=1);

/**
 * Database Configuration & Singleton PDO Connection
 * College Feedback Management System (College-Feedback-New)
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'college_feedback_new');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance configured with prepared statements and exceptions.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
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
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Database Connection Error</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f0f6ff;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}'
            . '.box{max-width:560px;background:#fff;border:1px solid #dbeafe;border-radius:16px;padding:32px;box-shadow:0 12px 32px rgba(30,64,175,.08)}'
            . 'h1{margin:0 0 12px;font-size:20px;color:#1e3a8a}p{line-height:1.6;color:#475569;margin:0 0 12px}code{background:#eff6ff;padding:2px 6px;border-radius:4px;color:#1d4ed8}</style></head>'
            . '<body><div class="box"><h1>Database Connection Unavailable</h1>'
            . '<p>Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
            . '<p>Please ensure <strong>MySQL</strong> is started in XAMPP Control Panel and import <code>database/college_feedback_new.sql</code>.</p>'
            . '</div></body></html>';
        exit;
    }

    return $pdo;
}
