<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'About the Editor';
$activeNav   = 'about-editor';
$breadcrumbs = [['About', url('about')], ['About the Editor', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container content-layout">
        <aside class="content-aside">
            <img class="portrait" src="<?= e(asset('media/images/biju-crop.jpg')) ?>" alt="Portrait of Prof. (Dr.) M. R. Biju" width="220" height="260">
        </aside>
        <article>
            <h2 class="h-name">Prof. (Dr.) M. R. Biju</h2>
            <p class="muted">Editor, South Asian Journal of Socio-Political Studies</p>
            <?php view('pages/partials/pdf-viewer', ['pdf' => 'media/issues/Dr MR Biju CV.pdf', 'label' => 'Curriculum vitae of Prof. (Dr.) M. R. Biju']); ?>
        </article>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
