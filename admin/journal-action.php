<?php
/**
 * POST-only actions on a journal: toggle publish status, delete.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/upload.php';
$admin = require_admin();

if (!is_post()) {
    redirect(admin_url());
}
csrf_verify();

$return  = safe_admin_return(input($_POST, 'return'));
$id      = (int) input($_POST, 'id');
$action  = input($_POST, 'action');
$journal = $id > 0 ? db_one('SELECT * FROM journals WHERE id = ?', [$id]) : null;

if (!$journal) {
    flash('error', 'That journal no longer exists.');
    redirect($return);
}

switch ($action) {
    case 'toggle':
        $new = $journal['status'] === 'published' ? 'unpublished' : 'published';
        db_query('UPDATE journals SET status = ? WHERE id = ?', [$new, $id]);
        flash('success', '“' . $journal['title'] . '” is now ' . ($new === 'published' ? 'published and visible on the website.' : 'unpublished and hidden from visitors.'));
        break;

    case 'delete':
        if (input($_POST, 'confirmed') !== '1') {
            flash('warning', 'Deletion was not confirmed. Please use the confirmation dialog.');
            break;
        }
        db_query('DELETE FROM journals WHERE id = ?', [$id]); // articles are removed by ON DELETE CASCADE
        delete_upload($journal['cover_image']);
        delete_upload($journal['file_path']);
        flash('success', '“' . $journal['title'] . '” was deleted.');
        // If we were on the edit/articles screen of this journal, go back to the dashboard.
        if (strpos($return, 'journal-form.php') !== false || strpos($return, 'articles.php') !== false) {
            $return = admin_url();
        }
        break;

    default:
        flash('error', 'Unknown action.');
}

redirect($return);
