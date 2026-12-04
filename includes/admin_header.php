<?php
/**
 * Admin layout (top). Expects $admin (array) and optional $pageTitle, $adminNav.
 */
defined('APP_ROOT') || exit;
$pageTitle = $pageTitle ?? 'Dashboard';
$adminNav  = $adminNav ?? '';
$newCount  = 0;
try {
    $newCount = (int) db_value("SELECT COUNT(*) FROM submissions WHERE status = 'new'");
} catch (PDOException $e) {
    error_log('[SAJOSPS] admin header: ' . $e->getMessage());
}
$navItem = function (string $key, string $href, string $icon, string $label, string $extra = '') use ($adminNav): string {
    $active = $adminNav === $key ? ' class="is-active" aria-current="page"' : '';
    return '<li><a href="' . e($href) . '"' . $active . '><i class="' . e($icon) . '" aria-hidden="true"></i> <span>' . e($label) . '</span>' . $extra . '</a></li>';
};
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> · SAJOSPS Admin</title>
    <link rel="icon" href="<?= e(asset('media/images/j1.png')) ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Roboto+Condensed:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/fontawesome/css/fontawesome-all.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin">
<a class="skip-link" href="#main">Skip to main content</a>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="<?= e(admin_url()) ?>">
            <img src="<?= e(asset('media/images/j1.png')) ?>" alt="" width="34" height="34">
            <span>SAJOSPS <small>Admin</small></span>
        </a>
        <nav aria-label="Admin navigation">
            <ul class="admin-nav">
                <?= $navItem('dashboard', admin_url(), 'fas fa-tachometer-alt', 'Dashboard') ?>
                <?= $navItem('add', admin_url('journal-form.php'), 'fas fa-plus-circle', 'Add journal') ?>
                <?= $navItem('submissions', admin_url('submissions.php'), 'fas fa-inbox', 'Submissions', $newCount ? ' <span class="count-badge" title="New submissions">' . $newCount . '</span>' : '') ?>
                <li><a href="<?= e(url('')) ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt" aria-hidden="true"></i> <span>View website</span></a></li>
                <?= $navItem('account', admin_url('account.php'), 'fas fa-cog', 'My account') ?>
            </ul>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false">
                <i class="fas fa-bars" aria-hidden="true"></i><span class="sr-only">Toggle menu</span>
            </button>
            <h1 class="admin-title"><?= e($pageTitle) ?></h1>
            <div class="admin-user">
                <span class="admin-user-name"><i class="fas fa-user-circle" aria-hidden="true"></i> <?= e($admin['username']) ?></span>
                <form method="post" action="<?= e(admin_url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-danger-outline"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout</button>
                </form>
            </div>
        </header>
        <main id="main" class="admin-content" tabindex="-1">
            <?= render_flashes() ?>
