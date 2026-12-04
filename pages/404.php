<?php
defined('APP_ROOT') || exit;
http_response_code(404);
$pageTitle   = 'Page not found';
$breadcrumbs = [['Page not found', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container narrow text-center">
        <p class="lead">Sorry, we couldn’t find the page you were looking for. It may have moved when the website was updated.</p>
        <p class="btn-row center">
            <a class="btn btn-primary" href="<?= e(url('current')) ?>">Read the current issue</a>
            <a class="btn btn-outline" href="<?= e(url('issues')) ?>">Browse all issues</a>
        </p>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
