<?php
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

$filters = [
    'q'      => mb_substr(input($_GET, 'q'), 0, 100),
    'status' => input($_GET, 'status'),
    'half'   => input($_GET, 'half'),
    'year'   => input($_GET, 'year'),
];
$pageNo = max(1, (int) input($_GET, 'page', '1'));
[$journals, $pg] = search_journals($filters, $pageNo, (int) config('admin_per_page'), false);
$stats = journal_stats();
$years = journal_years(false);
$hasFilters = (bool) array_filter($filters, 'filled');
$returnUrl  = $_SERVER['REQUEST_URI'] ?? admin_url();

$pageTitle = 'Dashboard';
$adminNav  = 'dashboard';
require APP_ROOT . '/includes/admin_header.php';
?>
<section class="stat-grid" aria-label="Summary">
    <a class="stat-card" href="<?= e(admin_url()) ?>">
        <span class="stat-icon blue"><i class="fas fa-book" aria-hidden="true"></i></span>
        <span class="stat-label">Total journals</span>
        <span class="stat-value"><?= $stats['total'] ?></span>
    </a>
    <a class="stat-card" href="<?= e(admin_url('', ['status' => 'published'])) ?>">
        <span class="stat-icon green"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
        <span class="stat-label">Published</span>
        <span class="stat-value"><?= $stats['published'] ?></span>
    </a>
    <a class="stat-card" href="<?= e(admin_url('', ['status' => 'unpublished'])) ?>">
        <span class="stat-icon amber"><i class="fas fa-eye-slash" aria-hidden="true"></i></span>
        <span class="stat-label">Unpublished / draft</span>
        <span class="stat-value"><?= $stats['unpublished'] ?></span>
    </a>
    <div class="stat-card">
        <span class="stat-icon purple"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
        <span class="stat-label">Articles</span>
        <span class="stat-value"><?= $stats['articles'] ?></span>
    </div>
    <a class="stat-card" href="<?= e(admin_url('submissions.php', ['status' => 'new'])) ?>">
        <span class="stat-icon red"><i class="fas fa-inbox" aria-hidden="true"></i></span>
        <span class="stat-label">New submissions</span>
        <span class="stat-value"><?= $stats['new_submissions'] ?></span>
    </a>
</section>

<section class="panel">
    <header class="panel-head">
        <h2 class="panel-title">Journals</h2>
        <a class="btn btn-primary" href="<?= e(admin_url('journal-form.php')) ?>"><i class="fas fa-plus" aria-hidden="true"></i> Add new journal</a>
    </header>

    <form class="filter-bar compact" method="get" action="<?= e(admin_url()) ?>" role="search">
        <div class="field grow">
            <label for="f-q">Search</label>
            <input id="f-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, volume, slug, article or author…">
        </div>
        <div class="field">
            <label for="f-status">Status</label>
            <select id="f-status" name="status">
                <option value="">All</option>
                <option value="published"<?= $filters['status'] === 'published' ? ' selected' : '' ?>>Published</option>
                <option value="unpublished"<?= $filters['status'] === 'unpublished' ? ' selected' : '' ?>>Unpublished</option>
            </select>
        </div>
        <div class="field">
            <label for="f-half">Period</label>
            <select id="f-half" name="half">
                <option value="">Both</option>
                <?php foreach (JOURNAL_HALVES as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= $filters['half'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-year">Year</label>
            <select id="f-year" name="year">
                <option value="">All</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= $y ?>"<?= $filters['year'] === (string) $y ? ' selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field actions">
            <button class="btn btn-secondary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filter</button>
            <?php if ($hasFilters): ?><a class="btn btn-link" href="<?= e(admin_url()) ?>">Clear</a><?php endif; ?>
        </div>
    </form>

    <p class="result-count" role="status">Showing <?= count($journals) ?> of <?= (int) $pg['total'] ?> journal<?= $pg['total'] === 1 ? '' : 's' ?></p>

    <?php if (!$journals): ?>
        <div class="empty-state">
            <p>No journals found<?= $hasFilters ? ' for these filters' : '' ?>.</p>
            <a class="btn btn-primary" href="<?= e(admin_url('journal-form.php')) ?>">Add the first journal</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th scope="col" class="col-cover"><span class="sr-only">Cover</span></th>
                    <th scope="col">Title</th>
                    <th scope="col">Issue period</th>
                    <th scope="col">Volume</th>
                    <th scope="col">Publication date</th>
                    <th scope="col">Status</th>
                    <th scope="col">File / link</th>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($journals as $j): $published = $j['status'] === 'published'; ?>
                    <tr>
                        <td class="col-cover"><img src="<?= e(journal_cover_url($j)) ?>" alt="" width="40" height="56" loading="lazy"></td>
                        <td>
                            <a class="row-title" href="<?= e(admin_url('journal-form.php', ['id' => $j['id']])) ?>"><?= e($j['title']) ?></a>
                            <span class="row-sub"><code><?= e($j['slug']) ?></code> · <a href="<?= e(admin_url('articles.php', ['journal' => $j['id']])) ?>"><?= (int) $j['article_count'] ?> article<?= (int) $j['article_count'] === 1 ? '' : 's' ?></a></span>
                        </td>
                        <td><?= e($j['issue_period']) ?></td>
                        <td>Vol. <?= e($j['volume']) ?> No. <?= (int) $j['issue_number'] ?></td>
                        <td><?= e(format_date($j['publication_date'])) ?></td>
                        <td><span class="status-badge <?= $published ? 'is-published' : 'is-unpublished' ?>"><?= $published ? 'Published' : 'Unpublished' ?></span></td>
                        <td class="col-files">
                            <?php if ($j['file_path']): ?><a href="<?= e(asset($j['file_path'])) ?>" target="_blank" rel="noopener" title="Open PDF"><i class="far fa-file-pdf" aria-hidden="true"></i> PDF</a><?php endif; ?>
                            <?php if ($j['external_url']): ?><a href="<?= e($j['external_url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($j['external_url']) ?>"><i class="fas fa-link" aria-hidden="true"></i> Link</a><?php endif; ?>
                            <?php if (!$j['file_path'] && !$j['external_url']): ?><span class="muted">—</span><?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <div class="action-group">
                                <a class="icon-btn" href="<?= e(admin_url('journal-form.php', ['id' => $j['id']])) ?>" title="Edit"><i class="fas fa-edit" aria-hidden="true"></i><span class="sr-only">Edit <?= e($j['title']) ?></span></a>
                                <a class="icon-btn" href="<?= e(admin_url('articles.php', ['journal' => $j['id']])) ?>" title="Manage articles"><i class="fas fa-list-ul" aria-hidden="true"></i><span class="sr-only">Articles of <?= e($j['title']) ?></span></a>
                                <?php if ($published): ?>
                                    <a class="icon-btn" href="<?= e(url('issues/' . $j['slug'])) ?>" target="_blank" rel="noopener" title="View on website"><i class="fas fa-external-link-alt" aria-hidden="true"></i><span class="sr-only">View <?= e($j['title']) ?> on website</span></a>
                                <?php endif; ?>
                                <form method="post" action="<?= e(admin_url('journal-action.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button type="submit" class="btn btn-sm <?= $published ? 'btn-warning-outline' : 'btn-success-outline' ?>">
                                        <i class="fas <?= $published ? 'fa-eye-slash' : 'fa-eye' ?>" aria-hidden="true"></i> <?= $published ? 'Unpublish' : 'Publish' ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= e(admin_url('journal-action.php')) ?>"
                                      data-confirm="Delete “<?= e($j['title']) ?>” and its <?= (int) $j['article_count'] ?> article(s)? This cannot be undone."
                                      data-confirm-title="Delete journal?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                                    <input type="hidden" name="confirmed" value="0">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button type="submit" class="icon-btn danger" title="Delete"><i class="fas fa-trash-alt" aria-hidden="true"></i><span class="sr-only">Delete <?= e($j['title']) ?></span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, function ($n) use ($filters) {
            return admin_url('', array_filter($filters + ['page' => $n > 1 ? $n : null], 'filled'));
        }) ?>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
