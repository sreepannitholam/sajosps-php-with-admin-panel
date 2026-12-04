<?php
/**
 * CSRF protection: one random token per session, checked on every POST.
 */
defined('APP_ROOT') || exit;

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent) && $sent !== '' && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $sent);
}

/** Abort the request when the token is missing or wrong. */
function csrf_verify(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        flash('error', 'Your session expired or the form was tampered with. Please try again.');
        $back = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($back !== '' && parse_url($back, PHP_URL_HOST) === parse_url('//' . $host, PHP_URL_HOST)) {
            redirect($back);
        }
        redirect(url(''));
    }
}
