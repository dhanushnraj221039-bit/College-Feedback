<?php
declare(strict_types=1);

/**
 * Application Bootstrap & Global Constants
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('CFMS_NEW_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

// Dynamically resolve project base URL (works at /College-Feedback-New or root)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$detectedBase = preg_replace('#/(admin|student)(/.*)?$|/[^/]+\.php$#', '', $scriptName);
$detectedBase = rtrim((string) $detectedBase, '/');

define('BASE_URL', $detectedBase);
define('APP_NAME', 'College Feedback Management System');
define('DEFAULT_COLLEGE_NAME', 'Apex Institute of Technology');
define('DEFAULT_COLLEGE_TAGLINE', 'Academic Quality & Faculty Feedback Portal');
define('DEFAULT_FEEDBACK_PERIOD', '2026-27 ODD Semester');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
