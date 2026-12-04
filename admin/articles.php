<?php
/**
 * Table of contents (articles) of one journal.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

$journalId = (int) input($_GET, 'journal');
$journal   = $journalId > 0 ? db_one('SELECT * FROM journals WHERE id = ?', [$journalId]) : null;
if (!$journal) {
    flash('error', 'Journal not found.');
    redirect(admin_url());
}
$articles  = journal_articles($journalId);
$returnUrl = $_SERVER['REQUEST_URI'] ?? admin_url('articles.php', ['journal' => $journalId]);

$pageTitle = 'Articles';
$adminNav  = 'dashboard';
require APP_ROOT . '/includes/admin_header.php';
?>
<p class="back-link"><a href="<?= e(admin_url()) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to dashboard</a></p>

<section class="panel">
    <header class="panel-head">
        <div>
            <h2 class="panel-title"><?= e($journal['title']) ?></h2>
            <p class="panel-sub">
                <span class="status-badge <?= $journal['status'] === 'published' ? 'is-published' : 'is-unpublished' ?>"><?= $journal['status'] === 'published' ? 'Published' : 'Unpublished' ?></span>
                <?= count($articles) ?> article<?= count($articles) === 1 ? '' : 's' ?> ·
                <a href="<?= e(admin_url('journal-form.php', ['id' => $journalId])) ?>">Edit journal details</a>
                <?php if ($journal['status'] === 'published'): ?> · <a href="<?= e(url('issues/' . $journal['slug'])) ?>" target="_blank" rel="noopener">View on website</a><?php endif; ?>
            </p>
        </div>
        <a class="btn btn-primary" href="<?= e(admin_url('article-form.php', ['journal' => $journalId])) ?>"><i class="fas fa-plus" aria-hidden="true"></i> Add article</a>
    </header>

    <?php if (!$articles): ?>
        <div class="empty-state">
            <p>This journal has no articles yet.</p>
            <a class="btn btn-primary" href="<?= e(admin_url('article-form.php', ['journal' => $journalId])) ?>">Add the first article</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th scope="col" class="col-num">#</th>
                    <th scope="col">Title &amp; authors</th>
                    <th scope="col">Pages</th>
                    <th scope="col">Abstract</th>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($articles as $a): ?>
                    <tr>
                        <td class="col-num"><?= (int) $a['sort_order'] ?></td>
                        <td>
                            <a class="row-title" href="<?= e(admin_url('article-form.php', ['journal' => $journalId, 'id' => $a['id']])) ?>"><?= e($a['title']) ?></a>
                            <span class="row-sub"><?= e(excerpt(str_replace("\n", '; ', (string) $a['authors']), 140)) ?></span>
                        </td>
                        <td><?= $a['pages'] ? e($a['pages']) : '<span class="muted">—</span>' ?></td>
                        <td><?= $a['abstract'] ? '<span class="muted">' . number_format(str_word_count($a['abstract'])) . ' words</span>' : '<span class="muted">—</span>' ?></td>
                        <td class="col-actions">
                            <div class="action-group">
                                <a class="icon-btn" href="<?= e(admin_url('article-form.php', ['journal' => $journalId, 'id' => $a['id']])) ?>" title="Edit"><i class="fas fa-edit" aria-hidden="true"></i><span class="sr-only">Edit</span></a>
                                <form method="post" action="<?= e(admin_url('article-action.php')) ?>"
                                      data-confirm="Delete the article “<?= e(excerpt($a['title'], 90)) ?>”? This cannot be undone." data-confirm-title="Delete article?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                    <input type="hidden" name="confirmed" value="0">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button type="submit" class="icon-btn danger" title="Delete"><i class="fas fa-trash-alt" aria-hidden="true"></i><span class="sr-only">Delete</span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
