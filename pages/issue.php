<?php
defined('APP_ROOT') || exit;

$isCurrentRoute = !isset($params['slug']);
$journal = $isCurrentRoute ? current_journal() : published_journal_by_slug($params['slug']);

if (!$journal) {
    // Unknown or unpublished issues are indistinguishable to visitors.
    view('pages/404');
    return;
}

$articles  = journal_articles((int) $journal['id']);
$latestId  = current_journal()['id'] ?? null;
$isLatest  = (int) $journal['id'] === (int) $latestId;
$others    = array_slice(array_values(array_filter(nav_journals(), function ($n) use ($journal) {
    return $n['slug'] !== $journal['slug'];
})), 0, 12);

$pageTitle       = 'Vol. ' . $journal['volume'] . ' No. ' . $journal['issue_number'] . ' – ' . $journal['issue_period'];
$metaDescription = excerpt($journal['summary'] ?: $journal['title'], 160);
$activeNav       = $isCurrentRoute || $isLatest ? 'current' : 'issues';
$breadcrumbs     = $isCurrentRoute
    ? [['Current Issue', null]]
    : [['Issues', url('issues')], [$journal['issue_period'], null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container issue-layout">
        <div class="issue-main">
            <div class="issue-intro">
                <?php if ($isLatest): ?><span class="pill pill-blue">Current issue</span><?php endif; ?>
                <?php if ($journal['summary']): ?><div class="issue-summary"><?= paragraphs($journal['summary']) ?></div><?php endif; ?>
                <?php if ($journal['file_path'] || $journal['external_url']): ?>
                    <p class="btn-row">
                        <?php if ($journal['file_path']): ?>
                            <a class="btn btn-primary" href="<?= e(asset($journal['file_path'])) ?>" target="_blank" rel="noopener"><i class="far fa-file-pdf" aria-hidden="true"></i> Download full issue (PDF)</a>
                        <?php endif; ?>
                        <?php if ($journal['external_url']): ?>
                            <a class="btn btn-outline" href="<?= e($journal['external_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt" aria-hidden="true"></i> View full issue online</a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>

            <h2 class="toc-title">Table of contents <span class="muted">(<?= count($articles) ?>)</span></h2>
            <?php if (!$articles): ?>
                <p class="empty-state">The table of contents for this issue is not available online. Please <a href="<?= e(url('contact')) ?>">contact the editorial office</a> for copies.</p>
            <?php else: ?>
                <ol class="article-list">
                    <?php foreach ($articles as $i => $a): ?>
                        <li class="article" id="article-<?= (int) $a['id'] ?>">
                            <span class="article-no" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <div class="article-body">
                                <h3 class="article-title"><?= e($a['title']) ?></h3>
                                <?php if ($a['authors']): ?>
                                    <p class="article-authors"><?= nl2br(e($a['authors']), false) ?></p>
                                <?php endif; ?>
                                <?php if ($a['pages']): ?><p class="article-pages">Pages <?= e($a['pages']) ?></p><?php endif; ?>
                                <?php if ($a['abstract']): ?>
                                    <details class="article-abstract">
                                        <summary>Abstract</summary>
                                        <div class="abstract-text"><?= paragraphs($a['abstract']) ?></div>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <aside class="issue-aside" aria-label="Issue details">
            <figure class="issue-cover">
                <img src="<?= e(journal_cover_url($journal)) ?>" alt="Cover of <?= e($journal['title']) ?>" width="360" height="500">
            </figure>
            <dl class="issue-facts">
                <div><dt>Volume</dt><dd><?= e($journal['volume']) ?></dd></div>
                <div><dt>Number</dt><dd><?= (int) $journal['issue_number'] ?></dd></div>
                <div><dt>Period</dt><dd><?= e($journal['issue_period']) ?></dd></div>
                <?php if ($journal['publication_date']): ?><div><dt>Published</dt><dd><?= e(format_date($journal['publication_date'], 'F Y')) ?></dd></div><?php endif; ?>
            </dl>
            <?php if ($others): ?>
                <nav class="side-card" aria-label="Other issues">
                    <h2 class="side-title">Other issues</h2>
                    <ul class="side-links">
                        <?php foreach ($others as $o): ?>
                            <li><a href="<?= e(url('issues/' . $o['slug'])) ?>"><i class="fas fa-angle-right" aria-hidden="true"></i> <?= e($o['issue_period']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="link-arrow" href="<?= e(url('issues')) ?>">All issues <i class="fas fa-long-arrow-alt-right" aria-hidden="true"></i></a>
                </nav>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
