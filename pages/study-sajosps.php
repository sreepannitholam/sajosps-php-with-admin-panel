<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'A Study about SAJOSPS';
$activeNav   = 'study-sajosps';
$breadcrumbs = [['About', url('about')], ['A Study about SAJOSPS', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <?php view('pages/partials/pdf-viewer', ['pdf' => 'media/issues/883.pdf', 'label' => 'A study about SAJOSPS']); ?>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
