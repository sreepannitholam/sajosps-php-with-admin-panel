<?php
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin();

if (!is_post()) {
    redirect(admin_url('submissions.php'));
}
csrf_verify();

$return = safe_admin_return(input($_POST, 'return'));
$id     = (int) input($_POST, 'id');
$exists = $id > 0 && db_value('SELECT COUNT(*) FROM submissions WHERE id = ?', [$id]);
if (!$exists) {
    flash('error', 'That submission no longer exists.');
    redirect($return);
}

switch (input($_POST, 'action')) {
    case 'status':
        $status = input($_POST, 'status');
        if (in_array($status, ['new', 'read', 'archived'], true)) {
            db_query('UPDATE submissions SET status = ? WHERE id = ?', [$status, $id]);
            flash('success', 'Submission marked as ' . $status . '.');
        }
        break;
    case 'delete':
        if (input($_POST, 'confirmed') !== '1') {
            flash('warning', 'Deletion was not confirmed.');
            break;
        }
        db_query('DELETE FROM submissions WHERE id = ?', [$id]);
        flash('success', 'Submission deleted.');
        break;
    default:
        flash('error', 'Unknown action.');
}
redirect($return);
