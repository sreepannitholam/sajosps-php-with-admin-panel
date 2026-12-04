<?php
/** POST /subscribe – newsletter sign-up from the footer. */
defined('APP_ROOT') || exit;
require_once APP_ROOT . '/includes/submissions.php';

if (!is_post()) {
    redirect(url(''));
}
csrf_verify();

// Return to the page the visitor came from (same host only), otherwise home.
$back = url('');
$ref  = $_SERVER['HTTP_REFERER'] ?? '';
if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
    $back = $ref;
}
$email = input($_POST, 'email');

if (is_spam_submission()) {
    flash('success', 'Thank you for subscribing!');
    redirect($back);
}
if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Please enter a valid email address to subscribe.');
    redirect($back);
}
if (submission_throttled()) {
    flash('error', 'Please wait a few seconds and try again.');
    redirect($back);
}
$exists = db_value("SELECT COUNT(*) FROM submissions WHERE type = 'newsletter' AND email = ?", [$email]);
if (!$exists) {
    store_submission('newsletter', ['email' => $email]);
}
flash('success', 'Thank you for subscribing! You will be notified when a new issue is published.');
redirect($back);
