<?php
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';

// Logout is POST + CSRF only, so a link or image on another site cannot log an admin out.
if (!is_post()) {
    redirect(admin_url());
}
csrf_verify();
logout_admin();
flash('success', 'You have been logged out.');
redirect(admin_url('login.php'));
