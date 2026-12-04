<?php
/**
 * POST-only actions on an article (delete).
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

if (!is_post()) {
    redirect(admin_url());
}
csrf_verify();

$return  = safe_admin_return(input($_POST, 'return'));
$id      = (int) input($_POST, 'id');
$article = $id > 0 ? db_one('SELECT id, journal_id, title FROM articles WHERE id = ?', [$id]) : null;

if (!$article) {
    flash('error', 'That article no longer exists.');
    redirect($return);
}

if (input($_POST, 'action') === 'delete') {
    if (input($_POST, 'confirmed') !== '1') {
        flash('warning', 'Deletion was not confirmed. Please use the confirmation dialog.');
    } else {
        db_query('DELETE FROM articles WHERE id = ?', [$id]);
        db_query('UPDATE journals SET updated_at = NOW() WHERE id = ?', [$article['journal_id']]);
        flash('success', 'Article “' . excerpt($article['title'], 80) . '” was deleted.');
    }
} else {
    flash('error', 'Unknown action.');
}
redirect($return);
