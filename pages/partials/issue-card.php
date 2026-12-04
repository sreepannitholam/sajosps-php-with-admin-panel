<?php
defined('APP_ROOT') || exit;
/** @var array $j a journal row (optionally with article_count) */
$href = url('issues/' . $j['slug']);
?>
<article class="issue-card">
    <a class="issue-card-cover" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(journal_cover_url($j)) ?>" alt="" loading="lazy" width="300" height="420">
    </a>
    <div class="issue-card-body">
        <p class="issue-card-meta">Vol. <?= e($j['volume']) ?> · No. <?= (int) $j['issue_number'] ?></p>
        <h3 class="issue-card-title"><a href="<?= e($href) ?>"><?= e($j['issue_period']) ?></a></h3>
        <?php if (isset($j['article_count'])): ?>
            <p class="issue-card-count"><?= (int) $j['article_count'] ?> article<?= (int) $j['article_count'] === 1 ? '' : 's' ?></p>
        <?php endif; ?>
    </div>
</article>
