<?php
/**
 * Inbox for contact messages, order requests and newsletter sign-ups.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

$types    = ['contact' => 'Contact', 'order' => 'Order request', 'newsletter' => 'Newsletter'];
$statuses = ['new' => 'New', 'read' => 'Read', 'archived' => 'Archived'];

$type   = input($_GET, 'type');
$status = input($_GET, 'status');
$where  = [];
$params = [];
if (isset($types[$type])) {
    $where[] = 'type = :type';
    $params['type'] = $type;
}
if (isset($statuses[$status])) {
    $where[] = 'status = :status';
    $params['status'] = $status;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int) db_value("SELECT COUNT(*) FROM submissions $sqlWhere", $params);
$pg    = paginate($total, 20, max(1, (int) input($_GET, 'page', '1')));
$rows  = db_all("SELECT * FROM submissions $sqlWhere ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off",
    $params + ['lim' => $pg['per_page'], 'off' => $pg['offset']]);
$returnUrl = $_SERVER['REQUEST_URI'] ?? admin_url('submissions.php');

$pageTitle = 'Submissions';
$adminNav  = 'submissions';
require APP_ROOT . '/includes/admin_header.php';
?>
<section class="panel">
    <form class="filter-bar compact" method="get" action="<?= e(admin_url('submissions.php')) ?>">
        <div class="field">
            <label for="s-type">Type</label>
            <select id="s-type" name="type">
                <option value="">All types</option>
                <?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="s-status">Status</label>
            <select id="s-status" name="status">
                <option value="">Any status</option>
                <?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field actions">
            <button class="btn btn-secondary" type="submit"><i class="fas fa-filter" aria-hidden="true"></i> Filter</button>
            <?php if ($type !== '' || $status !== ''): ?><a class="btn btn-link" href="<?= e(admin_url('submissions.php')) ?>">Clear</a><?php endif; ?>
        </div>
    </form>

    <p class="result-count" role="status"><?= $total ?> submission<?= $total === 1 ? '' : 's' ?></p>

    <?php if (!$rows): ?>
        <div class="empty-state"><p>No submissions here yet.</p></div>
    <?php else: ?>
        <ul class="inbox">
            <?php foreach ($rows as $s): ?>
                <li class="inbox-item <?= $s['status'] === 'new' ? 'is-new' : '' ?>">
                    <details>
                        <summary>
                            <span class="type-tag type-<?= e($s['type']) ?>"><?= e($types[$s['type']]) ?></span>
                            <span class="inbox-from"><strong><?= e($s['name'] ?: $s['email']) ?></strong>
                                <?php if ($s['subject']): ?> — <?= e(excerpt($s['subject'], 80)) ?><?php endif; ?></span>
                            <span class="inbox-date"><?= e(format_date($s['created_at'], 'j M Y, H:i')) ?></span>
                            <span class="status-badge is-<?= e($s['status']) ?>"><?= e($statuses[$s['status']]) ?></span>
                        </summary>
                        <div class="inbox-body">
                            <dl class="detail-list">
                                <div><dt>Email</dt><dd><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></dd></div>
                                <?php foreach (['name' => 'Name', 'phone' => 'Phone', 'institution' => 'Institution', 'subscription_type' => 'Subscription', 'copies' => 'Copies'] as $k => $l): ?>
                                    <?php if ($s[$k] !== null && $s[$k] !== ''): ?><div><dt><?= e($l) ?></dt><dd><?= e($s[$k]) ?></dd></div><?php endif; ?>
                                <?php endforeach; ?>
                                <?php if ($s['address']): ?><div><dt>Address</dt><dd><?= nl2br(e($s['address']), false) ?></dd></div><?php endif; ?>
                                <div><dt>IP</dt><dd><?= e($s['ip_address'] ?? '—') ?></dd></div>
                            </dl>
                            <?php if ($s['message']): ?><div class="inbox-message"><?= paragraphs($s['message']) ?></div><?php endif; ?>
                            <div class="action-group">
                                <?php foreach ($statuses as $k => $l): if ($k === $s['status']) { continue; } ?>
                                    <form method="post" action="<?= e(admin_url('submission-action.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="status" value="<?= e($k) ?>">
                                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                        <button class="btn btn-sm btn-outline" type="submit">Mark <?= e(strtolower($l)) ?></button>
                                    </form>
                                <?php endforeach; ?>
                                <a class="btn btn-sm btn-outline" href="mailto:<?= e($s['email']) ?>?subject=<?= e(rawurlencode('Re: ' . ($s['subject'] ?: 'Your message to SAJOSPS'))) ?>"><i class="fas fa-reply" aria-hidden="true"></i> Reply</a>
                                <form method="post" action="<?= e(admin_url('submission-action.php')) ?>" data-confirm="Delete this <?= e(strtolower($types[$s['type']])) ?> from <?= e($s['email']) ?>?" data-confirm-title="Delete submission?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="confirmed" value="0">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button class="btn btn-sm btn-danger-outline" type="submit"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete</button>
                                </form>
                            </div>
                        </div>
                    </details>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= render_pagination($pg, function ($n) use ($type, $status) {
            return admin_url('submissions.php', array_filter(['type' => $type, 'status' => $status, 'page' => $n > 1 ? $n : null], 'filled'));
        }) ?>
    <?php endif; ?>
</section>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
