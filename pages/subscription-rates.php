<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'Subscription Rates';
$activeNav   = 'subscription-rates';
$breadcrumbs = [['Subscription Rates', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="rate-grid">
            <figure class="rate-card">
                <figcaption>Foreign subscription</figcaption>
                <img src="<?= e(asset('media/issues/foreign-subscription.png')) ?>" alt="Foreign subscription rates table">
            </figure>
            <figure class="rate-card">
                <figcaption>Inland subscription</figcaption>
                <img src="<?= e(asset('media/issues/inland-subrcription.png')) ?>" alt="Inland subscription rates table">
            </figure>
        </div>
        <p class="btn-row center">
            <a class="btn btn-primary" href="<?= e(url('order-form')) ?>">Order / subscribe now</a>
        </p>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
