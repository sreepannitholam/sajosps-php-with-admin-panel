<?php
/**
 * Add / edit one article of a journal.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

$journalId = (int) input($_GET, 'journal');
$journal   = $journalId > 0 ? db_one('SELECT id, title FROM journals WHERE id = ?', [$journalId]) : null;
if (!$journal) {
    flash('error', 'Journal not found.');
    redirect(admin_url());
}
$id      = (int) input($_GET, 'id');
$article = null;
if ($id > 0) {
    $article = db_one('SELECT * FROM articles WHERE id = ? AND journal_id = ?', [$id, $journalId]);
    if (!$article) {
        flash('error', 'Article not found.');
        redirect(admin_url('articles.php', ['journal' => $journalId]));
    }
}
$isEdit  = $article !== null;
$nextPos = (int) db_value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM articles WHERE journal_id = ?', [$journalId]);

$values = [
    'title'      => $article['title'] ?? '',
    'authors'    => $article['authors'] ?? '',
    'abstract'   => $article['abstract'] ?? '',
    'pages'      => $article['pages'] ?? '',
    'sort_order' => (string) ($article['sort_order'] ?? $nextPos),
];
$errors = [];

if (is_post()) {
    csrf_verify();
    foreach (array_keys($values) as $k) {
        $values[$k] = input($_POST, $k);
    }
    $values['authors']  = preg_replace("/\r\n?/", "\n", $values['authors']);
    $values['abstract'] = preg_replace("/\r\n?/", "\n", $values['abstract']);

    if ($values['title'] === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($values['title']) > 500) {
        $errors['title'] = 'Title must be at most 500 characters.';
    }
    if (mb_strlen($values['authors']) > 5000) {
        $errors['authors'] = 'Authors must be at most 5000 characters.';
    }
    if (mb_strlen($values['abstract']) > 60000) {
        $errors['abstract'] = 'Abstract is too long.';
    }
    if (mb_strlen($values['pages']) > 30) {
        $errors['pages'] = 'Pages must be at most 30 characters (e.g. 12–28).';
    }
    $order = filter_var($values['sort_order'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
    if ($order === false) {
        $errors['sort_order'] = 'Position must be a number between 0 and 9999.';
    }

    if (!$errors) {
        $data = [
            'title'      => $values['title'],
            'authors'    => $values['authors'] !== '' ? $values['authors'] : null,
            'abstract'   => $values['abstract'] !== '' ? $values['abstract'] : null,
            'pages'      => $values['pages'] !== '' ? $values['pages'] : null,
            'sort_order' => (int) $order,
        ];
        if ($isEdit) {
            db_query('UPDATE articles SET title = :title, authors = :authors, abstract = :abstract, pages = :pages, sort_order = :sort_order
                      WHERE id = :id AND journal_id = :jid', $data + ['id' => $id, 'jid' => $journalId]);
            flash('success', 'Article updated.');
        } else {
            db_query('INSERT INTO articles (journal_id, title, authors, abstract, pages, sort_order)
                      VALUES (:jid, :title, :authors, :abstract, :pages, :sort_order)', $data + ['jid' => $journalId]);
            flash('success', 'Article added.');
        }
        db_query('UPDATE journals SET updated_at = NOW() WHERE id = ?', [$journalId]);
        if (input($_POST, 'and_new') === '1') {
            redirect(admin_url('article-form.php', ['journal' => $journalId]));
        }
        redirect(admin_url('articles.php', ['journal' => $journalId]));
    }
    flash('error', 'Please correct the highlighted fields.');
}

$pageTitle = $isEdit ? 'Edit article' : 'Add article';
$adminNav  = 'dashboard';
$fe = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? '<p class="field-error" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
};
$fa = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
};
require APP_ROOT . '/includes/admin_header.php';
?>
<p class="back-link"><a href="<?= e(admin_url('articles.php', ['journal' => $journalId])) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to articles of <?= e($journal['title']) ?></a></p>

<form class="panel form" method="post" action="<?= e($_SERVER['REQUEST_URI']) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="title">Title <span class="req">*</span></label>
        <input id="title" name="title" type="text" maxlength="500" required value="<?= e($values['title']) ?>"<?= $fa('title') ?>>
        <?= $fe('title') ?>
    </div>
    <div class="field">
        <label for="authors">Authors &amp; affiliations</label>
        <textarea id="authors" name="authors" rows="3" maxlength="5000"<?= $fa('authors') ?>><?= e($values['authors']) ?></textarea>
        <p class="hint">One author per line, e.g. “Dr. A. Kumar, Professor, Dept. of Economics, University of Kerala”.</p>
        <?= $fe('authors') ?>
    </div>
    <div class="field">
        <label for="abstract">Abstract</label>
        <textarea id="abstract" name="abstract" rows="10"<?= $fa('abstract') ?>><?= e($values['abstract']) ?></textarea>
        <p class="hint">Separate paragraphs with a blank line.</p>
        <?= $fe('abstract') ?>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="pages">Pages</label>
            <input id="pages" name="pages" type="text" maxlength="30" placeholder="e.g. 1–14" value="<?= e($values['pages']) ?>"<?= $fa('pages') ?>>
            <?= $fe('pages') ?>
        </div>
        <div class="field">
            <label for="sort_order">Position in table of contents</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="<?= e($values['sort_order']) ?>"<?= $fa('sort_order') ?>>
            <?= $fe('sort_order') ?>
        </div>
    </div>
    <div class="btn-row">
        <button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Add article' ?></button>
        <?php if (!$isEdit): ?><button class="btn btn-secondary" type="submit" name="and_new" value="1">Save &amp; add another</button><?php endif; ?>
        <a class="btn btn-outline" href="<?= e(admin_url('articles.php', ['journal' => $journalId])) ?>">Cancel</a>
    </div>
</form>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
