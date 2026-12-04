<?php
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

if (current_admin()) {
    redirect(admin_url());
}

$identifier = '';
$error      = '';

if (is_post()) {
    csrf_verify();
    $identifier = mb_substr(input($_POST, 'identifier'), 0, 190);
    $password   = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your username (or email) and password.';
    } elseif (login_throttled($identifier)) {
        $error = 'Too many failed attempts. Please wait ' . (int) config('login.window_minutes') . ' minutes and try again.';
    } elseif (!attempt_login($identifier, $password)) {
        $error = 'Invalid username/email or password.';
    } else {
        $to = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        // Only follow redirects that stay inside the admin area.
        if (!is_string($to) || strpos($to, base_path() . '/admin/') !== 0 || strpos($to, '//') !== false
            || strpos($to, 'login.php') !== false || strpos($to, 'logout.php') !== false) {
            $to = admin_url();
        }
        flash('success', 'Welcome back!');
        redirect($to);
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login · SAJOSPS</title>
    <link rel="icon" href="<?= e(asset('media/images/j1.png')) ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Roboto+Condensed:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/fontawesome/css/fontawesome-all.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin admin-login-page">
<main class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <img src="<?= e(asset('media/images/j1.png')) ?>" alt="" width="52" height="52">
            <div>
                <p class="login-name">SAJOSPS</p>
                <p class="login-sub">Journal administration</p>
            </div>
        </div>
        <h1 class="login-title">Sign in</h1>
        <?= render_flashes() ?>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(admin_url('login.php')) ?>" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="identifier">Username or email</label>
                <input id="identifier" name="identifier" type="text" required autocomplete="username" autofocus value="<?= e($identifier) ?>">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><i class="far fa-eye" aria-hidden="true"></i></button>
                </div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        </form>
        <p class="login-back"><a href="<?= e(url('')) ?>">&larr; Back to website</a></p>
    </div>
</main>
</body>
</html>
