<?php
defined('APP_ROOT') || exit;

$filters = [
    'q'    => mb_substr(input($_GET, 'q'), 0, 100),
    'year' => input($_GET, 'year'),
    'half' => input($_GET, 'half'),
];
$pageNo = max(1, (int) input($_GET, 'page', '1'));
[$journals, $pg] = search_journals($filters, $pageNo, (int) config('archive_per_page'), true);
$years = journal_years(true);
$hasFilters = $filters['q'] !== '' || $filters['year'] !== '' || $filters['half'] !== '';

$pageTitle   = 'Issue archive';
$activeNav   = 'issues';
$breadcrumbs = [['Issues', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= e(url('issues')) ?>" role="search">
            <?php if (!config('pretty_urls')): ?><input type="hidden" name="r" value="issues"><?php endif; ?>
            <div class="field grow">
                <label for="f-q">Search issues &amp; articles</label>
                <input id="f-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, author, volume…">
            </div>
            <div class="field">
                <label for="f-year">Year</label>
                <select id="f-year" name="year">
                    <option value="">All years</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y ?>"<?= (string) $y === $filters['year'] ? ' selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="f-half">Period</label>
                <select id="f-half" name="half">
                    <option value="">Both periods</option>
                    <?php foreach (JOURNAL_HALVES as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= $k === $filters['half'] ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field actions">
                <button class="btn btn-primary" type="submit">Filter</button>
                <?php if ($hasFilters): ?><a class="btn btn-link" href="<?= e(url('issues')) ?>">Reset</a><?php endif; ?>
            </div>
        </form>

        <p class="result-count" role="status"><?= (int) $pg['total'] ?> issue<?= $pg['total'] === 1 ? '' : 's' ?> found</p>

        <?php if (!$journals): ?>
            <p class="empty-state">No issues match your search. <a href="<?= e(url('issues')) ?>">Show all issues</a>.</p>
        <?php else: ?>
            <div class="issue-grid issue-grid-4">
                <?php foreach ($journals as $j): ?>
                    <?php view('pages/partials/issue-card', ['j' => $j]); ?>
                <?php endforeach; ?>
            </div>
            <?= render_pagination($pg, function ($n) use ($filters) {
                return url('issues', array_filter($filters + ['page' => $n > 1 ? $n : null], 'filled'));
            }) ?>
        <?php endif; ?>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
