<?php
/**
 * Public site header.
 * Expects (optional): $pageTitle, $metaDescription, $activeNav, $breadcrumbs (array of [label, url|null]).
 */
defined('APP_ROOT') || exit;

$pageTitle       = $pageTitle ?? null;
$metaDescription = $metaDescription ?? 'South Asian Journal of Socio-Political Studies (SAJOSPS) – a peer-reviewed, bi-annual international research journal published since 2000.';
$activeNav       = $activeNav ?? '';
$breadcrumbs     = $breadcrumbs ?? [];
$navIssues       = array_slice(nav_journals(), 0, 10);
$fullTitle       = $pageTitle ? $pageTitle . ' | ' . config('app_short') : config('app_short') . ' – ' . config('app_name');

$aboutLinks = [
    'about'                    => 'About the Journal',
    'editorial-board'          => 'Editorial Board',
    'editorial-advisory-board' => 'Editorial Advisory Board',
    'about-editor'             => 'About the Editor',
    'study-sajosps'            => 'A Study about SAJOSPS',
];
$isActive = function (string $key) use ($activeNav): string {
    return $activeNav === $key ? ' aria-current="page" class="is-active"' : '';
};
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="keywords" content="SAJOSPS, sajospsglobal, South Asian Journal of Socio-Political Studies, peer reviewed journal, social science journal">
    <link rel="icon" href="<?= e(asset('media/images/j1.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,400;0,600;0,700;1,400&family=Roboto+Condensed:wght@300;400;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/fontawesome/css/fontawesome-all.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
    <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>

<div class="topbar">
    <div class="container topbar-inner">
        <p class="topbar-tagline">A Peer Reviewed / Refereed International Journal · Since 2000</p>
        <ul class="topbar-contact">
            <li><i class="far fa-envelope" aria-hidden="true"></i> <a href="mailto:<?= e(config('contact.email')) ?>"><?= e(config('contact.email')) ?></a></li>
            <li><i class="fas fa-phone" aria-hidden="true"></i> <?= e(config('contact.phone_top')) ?></li>
        </ul>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('')) ?>">
            <img src="<?= e(asset('media/images/j1.png')) ?>" alt="" width="44" height="44">
            <span class="brand-text">
                <span class="brand-name">Sajosps<span class="brand-tld">global</span></span>
                <span class="brand-sub">South Asian Journal of Socio-Political Studies</span>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <i class="fas fa-bars" aria-hidden="true"></i><span class="sr-only">Menu</span>
        </button>

        <nav id="site-nav" class="site-nav" aria-label="Main navigation">
            <ul class="nav-list">
                <li><a href="<?= e(url('')) ?>"<?= $isActive('home') ?>>Home</a></li>
                <li class="has-sub">
                    <button type="button" class="sub-toggle<?= isset($aboutLinks[$activeNav]) ? ' is-active' : '' ?>" aria-expanded="false">About <i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    <ul class="submenu">
                        <?php foreach ($aboutLinks as $route => $label): ?>
                            <li><a href="<?= e(url($route)) ?>"<?= $isActive($route) ?>><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li><a href="<?= e(url('current')) ?>"<?= $isActive('current') ?>>Current Issue</a></li>
                <li class="has-sub">
                    <button type="button" class="sub-toggle<?= $activeNav === 'issues' ? ' is-active' : '' ?>" aria-expanded="false">Previous Issues <i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    <ul class="submenu submenu-issues">
                        <?php foreach ($navIssues as $ni): ?>
                            <li><a href="<?= e(url('issues/' . $ni['slug'])) ?>"><?= e($ni['issue_period']) ?></a></li>
                        <?php endforeach; ?>
                        <li class="submenu-all"><a href="<?= e(url('issues')) ?>">All issues &rarr;</a></li>
                    </ul>
                </li>
                <li><a href="<?= e(url('order-form')) ?>"<?= $isActive('order-form') ?>>Order Form</a></li>
                <li><a href="<?= e(url('subscription-rates')) ?>"<?= $isActive('subscription-rates') ?>>Subscription Rates</a></li>
                <li><a href="<?= e(url('book-review')) ?>"<?= $isActive('book-review') ?>>Book Review</a></li>
                <li><a href="<?= e(url('contact')) ?>"<?= $isActive('contact') ?>>Contact</a></li>
            </ul>
        </nav>
    </div>
</header>

<?php if ($breadcrumbs): ?>
<div class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li><a href="<?= e(url('')) ?>">Home</a></li>
                <?php foreach ($breadcrumbs as $i => $crumb): ?>
                    <?php if ($crumb[1] !== null && $i < count($breadcrumbs) - 1): ?>
                        <li><a href="<?= e($crumb[1]) ?>"><?= e($crumb[0]) ?></a></li>
                    <?php else: ?>
                        <li aria-current="page"><?= e($crumb[0]) ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>
        <?php if ($pageTitle): ?><h1 class="page-title"><?= e($pageTitle) ?></h1><?php endif; ?>
    </div>
</div>
<?php endif; ?>

<main id="main" tabindex="-1">
<?php $flashHtml = render_flashes(); if ($flashHtml): ?><div class="container"><?= $flashHtml ?></div><?php endif; ?>
