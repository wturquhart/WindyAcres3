<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

/** Absolute URL base, works at domain root or in a subfolder. */
$docroot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
$rootDir = str_replace('\\', '/', APP_ROOT);
$base    = ($docroot !== '' && str_starts_with($rootDir, $docroot)) ? substr($rootDir, strlen($docroot)) : '';
define('BASE_URL', rtrim($base, '/'));

$config = require APP_ROOT . '/config.php';

/* Optional untracked override — SMTP credentials live here, never in git. */
if (is_file(APP_ROOT . '/config.local.php')) {
    $local = require APP_ROOT . '/config.local.php';
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

date_default_timezone_set($config['timezone']);

if ($config['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('wa_session');
    session_start();
}

require APP_ROOT . '/includes/mailer.php';
require APP_ROOT . '/includes/functions.php';