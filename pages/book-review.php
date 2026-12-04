<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'Book Review';
$activeNav   = 'book-review';
$breadcrumbs = [['Book Review', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <p class="lead">Book reviews are accepted only when accompanied by a copy of the book reviewed.</p>
        <?php view('pages/partials/pdf-viewer', ['pdf' => 'media/issues/book_review.pdf', 'label' => 'SAJOSPS book review']); ?>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
