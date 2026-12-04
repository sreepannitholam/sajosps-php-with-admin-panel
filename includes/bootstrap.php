<?php
/**
 * Common bootstrap for every entry point (public front controller and /admin pages).
 */
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

$GLOBALS['config'] = require APP_ROOT . '/includes/config.php';
require_once APP_ROOT . '/includes/helpers.php';

error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Kolkata');

require_once APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/csrf.php';
require_once APP_ROOT . '/includes/auth.php';
require_once APP_ROOT . '/includes/journals.php';

// ---------------------------------------------------------------------------
// Session (hardened cookie settings)
// ---------------------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(config('session.name'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// ---------------------------------------------------------------------------
// Security headers
// ---------------------------------------------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
        . "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; "
        . "script-src 'self'; frame-src 'self' https://www.google.com; object-src 'self'; "
        . "form-action 'self'; base-uri 'self'; frame-ancestors 'self'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// ---------------------------------------------------------------------------
// Uncaught errors → friendly page, details only in the log (or on screen in debug mode)
// ---------------------------------------------------------------------------
set_exception_handler(function (Throwable $e) {
    error_log('[SAJOSPS] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('debug')) {
        echo '<pre>' . e((string) $e) . '</pre>';
        return;
    }
    $isDb = $e instanceof PDOException;
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Temporarily unavailable</title>'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body><main><h1>Something went wrong</h1><p>'
        . ($isDb ? 'The website cannot reach its database right now.' : 'An unexpected error occurred.')
        . ' Please try again in a few minutes.</p></main></body></html>';
});
