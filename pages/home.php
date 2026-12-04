<?php
defined('APP_ROOT') || exit;

$current = current_journal();
$latest  = latest_journals(4);
$recent  = array_values(array_filter($latest, function ($j) use ($current) {
    return !$current || $j['id'] !== $current['id'];
}));
$recent  = array_slice($recent, 0, 3);
$currentCount = $current ? (int) db_value('SELECT COUNT(*) FROM articles WHERE journal_id = ?', [$current['id']]) : 0;

$activeNav = 'home';
require APP_ROOT . '/includes/header.php';
?>
<section class="hero-slider" aria-roledescription="carousel" aria-label="Highlights" data-slider>
    <div class="hero-slide is-active" role="group" aria-roledescription="slide" aria-label="1 of 2">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">Peer reviewed · Bi-annual · Since 2000</p>
                <h1 class="hero-title">South Asian Journal of <span>Socio-Political Studies</span></h1>
                <p class="hero-lead">An international research journal on the social sciences, management and tourism – advancing
                    scholarship on the polity and society of South Asia and beyond.</p>
                <ul class="badge-list">
                    <li class="badge badge-red"><i class="fas fa-star" aria-hidden="true"></i> Impact Factor 3.1028 (UIF)</li>
                    <li class="badge"><i class="fas fa-check-circle" aria-hidden="true"></i> UGC Approved Sl. No. 34425</li>
                </ul>
                <p class="btn-row">
                    <a class="btn btn-primary btn-lg" href="<?= e(url('current')) ?>">Read the current issue</a>
                    <a class="btn btn-ghost btn-lg" href="<?= e(url('issues')) ?>">Browse the archive</a>
                </p>
            </div>
            <?php if ($current): ?>
                <a class="hero-cover" href="<?= e(url('issues/' . $current['slug'])) ?>">
                    <img src="<?= e(journal_cover_url($current)) ?>" alt="Cover of <?= e($current['title']) ?>" width="360" height="500">
                    <span class="hero-cover-label">
                        <strong>Current issue</strong>
                        Vol. <?= e($current['volume']) ?> No. <?= (int) $current['issue_number'] ?> · <?= e($current['issue_period']) ?>
                        <?php if ($currentCount): ?><small><?= $currentCount ?> articles</small><?php endif; ?>
                    </span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-slide" role="group" aria-roledescription="slide" aria-label="2 of 2" hidden>
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">For authors &amp; readers</p>
                <h1 class="hero-title">Submit your <span>research manuscript</span></h1>
                <p class="hero-lead">We welcome original research papers, articles, reviews and case studies on social sciences,
                    management, biotechnology, information technology and tourism. Read our guidelines before you submit.</p>
                <p class="btn-row">
                    <a class="btn btn-primary btn-lg" href="<?= e(url('about')) ?>#guidelines">Contributor guidelines</a>
                    <a class="btn btn-ghost btn-lg" href="<?= e(url('order-form')) ?>">Order a copy</a>
                </p>
            </div>
            <div class="hero-slide-card" aria-hidden="true">
                <i class="fas fa-file-alt"></i>
                <p>Peer reviewed<br>Bi-annual · Since 2000</p>
            </div>
        </div>
    </div>

    <div class="hero-controls">
        <button type="button" class="hero-arrow" data-slider-prev aria-label="Previous slide"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
        <div class="hero-dots" role="group" aria-label="Choose slide">
            <button type="button" class="hero-dot is-active" data-slider-dot="0" aria-label="Slide 1" aria-current="true"></button>
            <button type="button" class="hero-dot" data-slider-dot="1" aria-label="Slide 2"></button>
        </div>
        <button type="button" class="hero-arrow" data-slider-next aria-label="Next slide"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
        <button type="button" class="hero-pause" data-slider-pause aria-pressed="false" aria-label="Pause slideshow"><i class="fas fa-pause" aria-hidden="true"></i></button>
    </div>
</section>

<section class="section">
    <div class="container">
        <header class="section-head">
            <h2 class="section-title">Our major <strong>subjects</strong></h2>
            <p class="section-sub">Research papers, articles and scholarly features across a broad interdisciplinary canvas.</p>
        </header>
        <div class="subject-grid">
            <article class="subject-card">
                <img src="<?= e(asset('media/images/socio.png')) ?>" alt="" width="120" height="120" loading="lazy">
                <h3>Social Sciences</h3>
                <p>Political science, sociology, economics, public policy and governance.</p>
            </article>
            <article class="subject-card">
                <img src="<?= e(asset('media/images/mang.png')) ?>" alt="" width="120" height="120" loading="lazy">
                <h3>Management</h3>
                <p>Business, finance, entrepreneurship and organisational studies.</p>
            </article>
            <article class="subject-card">
                <img src="<?= e(asset('media/images/tour.png')) ?>" alt="" width="120" height="120" loading="lazy">
                <h3>Tourism</h3>
                <p>Tourism development, hospitality and heritage studies.</p>
            </article>
        </div>
    </div>
</section>

<?php if ($recent): ?>
<section class="section section-alt">
    <div class="container">
        <header class="section-head">
            <h2 class="section-title">Our latest <strong>issues</strong></h2>
        </header>
        <div class="issue-grid">
            <?php foreach ($recent as $j): ?>
                <?php view('pages/partials/issue-card', ['j' => $j]); ?>
            <?php endforeach; ?>
        </div>
        <p class="text-right"><a class="link-arrow" href="<?= e(url('issues')) ?>">View all issues <i class="fas fa-long-arrow-alt-right" aria-hidden="true"></i></a></p>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container about-split">
        <div>
            <h2 class="section-title">About the <strong>journal</strong></h2>
            <p>South Asian Journal of Socio-Political Studies (SAJOSPS) is a refereed, peer-reviewed, bi-annual international
                research journal that started publication in 2000. The journal has been listed by the UGC in the category
                of Approved Journals vide Sl. No. 34425 dated 11.01.2017.</p>
            <p>It is catalogued by the US Library of Congress, Michigan University, Columbia University and others, and its
                articles are indexed and abstracted by GIPL and AIILSG.</p>
            <p class="btn-row">
                <a class="btn btn-outline" href="<?= e(url('about')) ?>">Aims, scope &amp; guidelines</a>
                <a class="btn btn-link" href="<?= e(url('editorial-board')) ?>">Editorial board</a>
            </p>
        </div>
        <figure class="about-figure">
            <img src="<?= e(asset('media/images/b2.jpg')) ?>" alt="A selection of SAJOSPS journal covers" loading="lazy" width="840" height="400">
        </figure>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
