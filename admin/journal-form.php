<?php
/**
 * Add / edit a journal issue.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/upload.php';
$admin = require_admin();

$id      = (int) input($_GET, 'id');
$journal = null;
if ($id > 0) {
    $journal = db_one('SELECT * FROM journals WHERE id = ?', [$id]);
    if (!$journal) {
        flash('error', 'Journal not found.');
        redirect(admin_url());
    }
}
$isEdit = $journal !== null;

$defaults = [
    'title' => '', 'slug' => '', 'volume' => '', 'issue_number' => '1',
    'period_half' => 'jan-jun', 'period_year' => date('Y'), 'publication_date' => '',
    'summary' => '', 'external_url' => '', 'status' => 'unpublished',
];
$values = $isEdit ? array_intersect_key(array_map(function ($v) { return (string) $v; }, $journal), $defaults) + $defaults : $defaults;
$errors = [];

if (is_post()) {
    // A POST larger than post_max_size arrives completely empty.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'The upload was larger than the server allows (' . ini_get('post_max_size') . '). Please choose smaller files.');
        redirect($_SERVER['REQUEST_URI']);
    }
    csrf_verify();

    foreach (array_keys($defaults) as $k) {
        $values[$k] = input($_POST, $k);
    }
    $values['volume'] = strtoupper($values['volume']);
    $values['slug']   = strtolower($values['slug']);

    // ---- validation -------------------------------------------------------
    $year = filter_var($values['period_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1990, 'max_range' => 2100]]);
    if ($year === false) {
        $errors['period_year'] = 'Enter a year between 1990 and 2100.';
    }
    if (!isset(JOURNAL_HALVES[$values['period_half']])) {
        $errors['period_half'] = 'Choose the issue period.';
    }
    if ($values['volume'] === '' || !preg_match('/^([IVXLCDM]{1,12}|\d{1,4})$/', $values['volume'])) {
        $errors['volume'] = 'Enter the volume as a Roman numeral (e.g. XXVI) or a number.';
    }
    $issueNo = filter_var($values['issue_number'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
    if ($issueNo === false) {
        $errors['issue_number'] = 'Issue number must be between 1 and 12.';
    }
    if ($values['slug'] === '' && $year !== false && !isset($errors['period_half'])) {
        $values['slug'] = journal_default_slug($values['period_half'], $year);
    }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $values['slug']) || strlen($values['slug']) > 64) {
        $errors['slug'] = 'Use lowercase letters, numbers and hyphens only (e.g. jan-2026).';
    }
    if ($values['title'] === '' && !isset($errors['volume']) && $issueNo !== false && $year !== false && !isset($errors['period_half'])) {
        $values['title'] = 'Vol. ' . $values['volume'] . ' No. ' . $issueNo . ' – ' . journal_period_label($values['period_half'], $year);
    }
    if ($values['title'] === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($values['title']) > 255) {
        $errors['title'] = 'Title must be at most 255 characters.';
    }
    if ($values['publication_date'] !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $values['publication_date']);
        if (!$d || $d->format('Y-m-d') !== $values['publication_date']) {
            $errors['publication_date'] = 'Enter a valid date.';
        }
    }
    if (mb_strlen($values['summary']) > 5000) {
        $errors['summary'] = 'Summary must be at most 5000 characters.';
    }
    if ($values['external_url'] !== '') {
        $scheme = strtolower((string) parse_url($values['external_url'], PHP_URL_SCHEME));
        if (!filter_var($values['external_url'], FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true) || strlen($values['external_url']) > 500) {
            $errors['external_url'] = 'Enter a full http:// or https:// link.';
        }
    }
    if (!in_array($values['status'], ['published', 'unpublished'], true)) {
        $errors['status'] = 'Choose a status.';
    }

    // Uniqueness (slug and period).
    if (!isset($errors['slug'])) {
        $dup = db_value('SELECT id FROM journals WHERE slug = ? AND id <> ?', [$values['slug'], $id]);
        if ($dup) {
            $errors['slug'] = 'Another journal already uses this issue code.';
        }
    }
    if ($year !== false && !isset($errors['period_half'])) {
        $dup = db_value('SELECT id FROM journals WHERE period_year = ? AND period_half = ? AND id <> ?', [$year, $values['period_half'], $id]);
        if ($dup) {
            $errors['period_half'] = 'A journal for ' . journal_period_label($values['period_half'], $year) . ' already exists.';
        }
    }

    // ---- uploads (only once all fields are valid, so no orphan files) ------
    $newCover = $newFile = null;
    if (!$errors) {
        [$newCover, $err] = handle_upload('cover_image', 'image');
        if ($err) {
            $errors['cover_image'] = $err;
        }
        [$newFile, $err] = handle_upload('issue_file', 'pdf');
        if ($err) {
            $errors['issue_file'] = $err;
        }
        if ($errors) {
            delete_upload($newCover);
            delete_upload($newFile);
            $newCover = $newFile = null;
        }
    }

    if (!$errors) {
        $cover = $journal['cover_image'] ?? null;
        $file  = $journal['file_path'] ?? null;
        $oldToDelete = [];
        if ($newCover) {
            $oldToDelete[] = $cover;
            $cover = $newCover;
        } elseif (input($_POST, 'remove_cover') === '1') {
            $oldToDelete[] = $cover;
            $cover = null;
        }
        if ($newFile) {
            $oldToDelete[] = $file;
            $file = $newFile;
        } elseif (input($_POST, 'remove_file') === '1') {
            $oldToDelete[] = $file;
            $file = null;
        }

        $data = [
            'title'            => $values['title'],
            'slug'             => $values['slug'],
            'volume'           => $values['volume'],
            'issue_number'     => (int) $issueNo,
            'issue_period'     => journal_period_label($values['period_half'], (int) $year),
            'period_half'      => $values['period_half'],
            'period_year'      => (int) $year,
            'publication_date' => $values['publication_date'] !== '' ? $values['publication_date'] : null,
            'summary'          => $values['summary'] !== '' ? $values['summary'] : null,
            'file_path'        => $file,
            'external_url'     => $values['external_url'] !== '' ? $values['external_url'] : null,
            'cover_image'      => $cover,
            'status'           => $values['status'],
        ];

        try {
            if ($isEdit) {
                $set = implode(', ', array_map(function ($k) { return "$k = :$k"; }, array_keys($data)));
                db_query("UPDATE journals SET $set WHERE id = :id", $data + ['id' => $id]);
            } else {
                $cols = array_keys($data);
                db_query('INSERT INTO journals (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')', $data);
                $id = (int) db()->lastInsertId();
            }
        } catch (PDOException $e) {
            delete_upload($newCover);
            delete_upload($newFile);
            throw $e;
        }
        foreach ($oldToDelete as $old) {
            delete_upload($old);
        }

        flash('success', $isEdit ? 'Journal updated.' : 'Journal created. You can now add its articles.');
        redirect($isEdit ? admin_url('journal-form.php', ['id' => $id]) : admin_url('articles.php', ['journal' => $id]));
    }

    flash('error', 'Please correct the highlighted fields' . (!empty($_FILES['cover_image']['name']) || !empty($_FILES['issue_file']['name']) ? ' and re-select any files to upload.' : '.'));
}

$pageTitle = $isEdit ? 'Edit journal' : 'Add new journal';
$adminNav  = $isEdit ? 'dashboard' : 'add';
$fe = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? '<p class="field-error" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
};
$fa = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
};
require APP_ROOT . '/includes/admin_header.php';
?>
<p class="back-link"><a href="<?= e(admin_url()) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to dashboard</a></p>

<form class="panel form journal-form" method="post" enctype="multipart/form-data" action="<?= e($_SERVER['REQUEST_URI']) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="form-main">
            <fieldset>
                <legend>Issue details</legend>
                <div class="form-row three">
                    <div class="field">
                        <label for="period_half">Issue period <span class="req">*</span></label>
                        <select id="period_half" name="period_half"<?= $fa('period_half') ?>>
                            <?php foreach (JOURNAL_HALVES as $k => $label): ?>
                                <option value="<?= e($k) ?>"<?= $values['period_half'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fe('period_half') ?>
                    </div>
                    <div class="field">
                        <label for="period_year">Year <span class="req">*</span></label>
                        <input id="period_year" name="period_year" type="number" min="1990" max="2100" required value="<?= e($values['period_year']) ?>"<?= $fa('period_year') ?>>
                        <?= $fe('period_year') ?>
                    </div>
                    <div class="field">
                        <label for="publication_date">Publication date</label>
                        <input id="publication_date" name="publication_date" type="date" value="<?= e($values['publication_date']) ?>"<?= $fa('publication_date') ?>>
                        <?= $fe('publication_date') ?>
                    </div>
                </div>
                <div class="form-row three">
                    <div class="field">
                        <label for="volume">Volume <span class="req">*</span></label>
                        <input id="volume" name="volume" type="text" maxlength="12" required placeholder="e.g. XXVII" value="<?= e($values['volume']) ?>"<?= $fa('volume') ?>>
                        <?= $fe('volume') ?>
                    </div>
                    <div class="field">
                        <label for="issue_number">Issue no. <span class="req">*</span></label>
                        <input id="issue_number" name="issue_number" type="number" min="1" max="12" required value="<?= e($values['issue_number']) ?>"<?= $fa('issue_number') ?>>
                        <?= $fe('issue_number') ?>
                    </div>
                    <div class="field">
                        <label for="slug">Issue code (URL)</label>
                        <input id="slug" name="slug" type="text" maxlength="64" placeholder="auto, e.g. jan-2027" value="<?= e($values['slug']) ?>"<?= $fa('slug') ?>>
                        <?= $fe('slug') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="title">Title</label>
                    <input id="title" name="title" type="text" maxlength="255" placeholder="Leave empty to generate: Vol. XXVII No. 2 – Jan - June 2027" value="<?= e($values['title']) ?>"<?= $fa('title') ?>>
                    <?= $fe('title') ?>
                </div>
                <div class="field">
                    <label for="summary">Summary / abstract</label>
                    <textarea id="summary" name="summary" rows="5" maxlength="5000"<?= $fa('summary') ?>><?= e($values['summary']) ?></textarea>
                    <p class="hint">Shown at the top of the issue page. Separate paragraphs with a blank line.</p>
                    <?= $fe('summary') ?>
                </div>
            </fieldset>

            <fieldset>
                <legend>Full issue</legend>
                <div class="field">
                    <label for="issue_file">PDF file</label>
                    <?php if (!empty($journal['file_path'])): ?>
                        <p class="current-file"><i class="far fa-file-pdf" aria-hidden="true"></i>
                            <a href="<?= e(asset($journal['file_path'])) ?>" target="_blank" rel="noopener"><?= e(basename($journal['file_path'])) ?></a>
                            <label class="inline-check"><input type="checkbox" name="remove_file" value="1"> Remove</label>
                        </p>
                    <?php endif; ?>
                    <input id="issue_file" name="issue_file" type="file" accept="application/pdf,.pdf"<?= $fa('issue_file') ?>>
                    <p class="hint">PDF only, max <?= e(format_bytes(min((int) config('uploads.max_pdf_bytes'), ini_bytes('upload_max_filesize')))) ?>. Uploading a new file replaces the current one.</p>
                    <?= $fe('issue_file') ?>
                </div>
                <div class="field">
                    <label for="external_url">…or external link</label>
                    <input id="external_url" name="external_url" type="url" maxlength="500" placeholder="https://" value="<?= e($values['external_url']) ?>"<?= $fa('external_url') ?>>
                    <?= $fe('external_url') ?>
                </div>
            </fieldset>
        </div>

        <aside class="form-side">
            <fieldset>
                <legend>Status</legend>
                <div class="radio-cards">
                    <label class="radio-card">
                        <input type="radio" name="status" value="published"<?= $values['status'] === 'published' ? ' checked' : '' ?>>
                        <span><strong>Published</strong><small>Visible on the website</small></span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="status" value="unpublished"<?= $values['status'] !== 'published' ? ' checked' : '' ?>>
                        <span><strong>Unpublished</strong><small>Draft – hidden from visitors</small></span>
                    </label>
                </div>
                <?= $fe('status') ?>
            </fieldset>

            <fieldset>
                <legend>Cover image</legend>
                <div class="cover-preview">
                    <img id="cover-preview" src="<?= e($isEdit ? journal_cover_url($journal) : asset('assets/img/cover-placeholder.svg')) ?>" alt="Cover preview" width="200" height="280">
                </div>
                <?php if (!empty($journal['cover_image'])): ?>
                    <label class="inline-check"><input type="checkbox" name="remove_cover" value="1"> Remove current cover</label>
                <?php endif; ?>
                <div class="field">
                    <label for="cover_image" class="sr-only">Upload cover image</label>
                    <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="cover-preview"<?= $fa('cover_image') ?>>
                    <p class="hint">JPG, PNG or WebP, max <?= e(format_bytes(min((int) config('uploads.max_image_bytes'), ini_bytes('upload_max_filesize')))) ?>.</p>
                    <?= $fe('cover_image') ?>
                </div>
            </fieldset>

            <div class="form-actions">
                <button class="btn btn-primary btn-block" type="submit"><i class="fas fa-save" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create journal' ?></button>
                <a class="btn btn-outline btn-block" href="<?= e(admin_url()) ?>">Cancel</a>
            </div>
            <?php if ($isEdit): ?>
                <p class="form-meta">Created <?= e(format_date($journal['created_at'], 'j M Y, H:i')) ?><br>Updated <?= e(format_date($journal['updated_at'], 'j M Y, H:i')) ?></p>
                <p><a class="btn btn-secondary btn-block" href="<?= e(admin_url('articles.php', ['journal' => $id])) ?>"><i class="fas fa-list-ul" aria-hidden="true"></i> Manage articles</a></p>
            <?php endif; ?>
        </aside>
    </div>
</form>

<?php if ($isEdit): ?>
    <form class="danger-zone" method="post" action="<?= e(admin_url('journal-action.php')) ?>"
          data-confirm="Delete “<?= e($journal['title']) ?>” and all of its articles? This cannot be undone." data-confirm-title="Delete journal?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <input type="hidden" name="confirmed" value="0">
        <input type="hidden" name="return" value="<?= e(admin_url()) ?>">
        <div>
            <h2>Delete this journal</h2>
            <p>Removes the issue, its articles and any uploaded cover/PDF.</p>
        </div>
        <button type="submit" class="btn btn-danger"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete journal</button>
    </form>
<?php endif; ?>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
