<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'Editorial Board';
$activeNav   = 'editorial-board';
$breadcrumbs = [['About', url('about')], ['Editorial Board', null]];
require APP_ROOT . '/includes/header.php';

$founders = ['Padmanabhan Sivadasan', 'Jaya Biju Sivadasan'];
$bureaus  = [
    ['USA', 'Sherin Abdul Majeed', 'Radiance of the Seas, Royal Caribbean International, Caribbean Way, Miami, Florida 33132-2096. Email: sherin_am@rediffmail.com'],
    ['UAE', 'J. B. Bhaskar', 'P.B. No. 30, Sharjah. Email: jbbhaskar@yahoo.com'],
    ['Kenya', 'Dr. Edward Kitsinghei', 'Box 122, Litenin, Kenya'],
    ['U.K.', 'Anwar Salim', '118 Parsons Mead, West Croydon, Surrey, CR0 3SL, London, U.K. Ph: 0044 208 6861383'],
    ['Kochi', 'Y. Krishna Kumar', 'Precise Copy Centre, Opp. Vidya Nikethan College, Providence Road, Kutchery Pady, Kochi-682018. Ph: 0484-390639, Mobile: 98471-19031. Email: nipmcochin@hclinfinet.com'],
    ['Bangalore', 'P. Raveendran, Advocate', 'Flat No. 108, Saraswathy Nivas, No. 5, Main Channel Road, Ulsoor, Bangalore-8. Ph: 91-80-5540717, 5340113 (R). Telefax: 91-80-5540717'],
];
?>
<section class="section">
    <div class="container">
        <div class="board-grid">
            <section class="board-card">
                <h2 class="board-title"><i class="fas fa-university" aria-hidden="true"></i> Founders of SAJOSPS</h2>
                <ul class="people">
                    <?php foreach ($founders as $f): ?><li class="person"><span class="person-name"><?= e($f) ?></span></li><?php endforeach; ?>
                </ul>
            </section>
            <section class="board-card">
                <h2 class="board-title"><i class="fas fa-user" aria-hidden="true"></i> Editor (Hon.)</h2>
                <ul class="people">
                    <li class="person">
                        <span class="person-name">Prof. (Dr.) M. R. Biju</span>
                        <span class="person-role"><a href="<?= e(url('about-editor')) ?>">View editor’s profile</a></span>
                    </li>
                </ul>
            </section>
        </div>

        <h2 class="section-title mt-xl">Bureaus</h2>
        <div class="people-grid">
            <?php foreach ($bureaus as $b): ?>
                <article class="person-card">
                    <p class="person-tag"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <?= e($b[0]) ?></p>
                    <h3 class="person-name"><?= e($b[1]) ?></h3>
                    <p class="person-role"><?= e($b[2]) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
