<?php
/**
 * Change the signed-in admin's email and password.
 */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/includes/bootstrap.php';
$admin = require_admin(true); // reachable even while a password change is pending

$errors = [];
$email  = $admin['email'];

if (is_post()) {
    csrf_verify();
    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $email   = input($_POST, 'email');

    $row = db_one('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);
    if (!password_verify($current, $row['password_hash'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (db_value('SELECT id FROM admins WHERE email = ? AND id <> ?', [$email, $admin['id']])) {
        $errors['email'] = 'Another admin already uses this email.';
    }
    $changingPassword = $new !== '' || (int) $admin['must_change_password'] === 1;
    if ($changingPassword) {
        if (mb_strlen($new) < 10) {
            $errors['new_password'] = 'Use at least 10 characters.';
        } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors['new_password'] = 'Use a mix of letters and numbers.';
        } elseif (password_verify($new, $row['password_hash'])) {
            $errors['new_password'] = 'The new password must be different from the current one.';
        } elseif (strcasecmp($new, $admin['username']) === 0) {
            $errors['new_password'] = 'The password cannot be your username.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'The two passwords do not match.';
        }
    }

    if (!$errors) {
        if ($changingPassword) {
            db_query('UPDATE admins SET email = ?, password_hash = ?, must_change_password = 0 WHERE id = ?',
                [$email, password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            flash('success', 'Your account was updated and your new password is active.');
        } else {
            db_query('UPDATE admins SET email = ? WHERE id = ?', [$email, $admin['id']]);
            flash('success', 'Your account was updated.');
        }
        redirect(admin_url((int) $admin['must_change_password'] === 1 ? '' : 'account.php'));
    }
    flash('error', 'Please correct the highlighted fields.');
}

$pageTitle = 'My account';
$adminNav  = 'account';
$fe = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? '<p class="field-error" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
};
$fa = function (string $f) use ($errors): string {
    return isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
};
require APP_ROOT . '/includes/admin_header.php';
?>
<?php if ((int) $admin['must_change_password'] === 1): ?>
    <div class="alert alert-warning" role="alert"><span>You are using the default password. Choose a new password to unlock the admin panel.</span></div>
<?php endif; ?>

<form class="panel form narrow-form" method="post" action="<?= e(admin_url('account.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label>Username</label>
        <p class="static-value"><?= e($admin['username']) ?></p>
    </div>
    <div class="field">
        <label for="email">Email <span class="req">*</span></label>
        <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"<?= $fa('email') ?>>
        <?= $fe('email') ?>
    </div>
    <div class="field">
        <label for="current_password">Current password <span class="req">*</span></label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password"<?= $fa('current_password') ?>>
        <?= $fe('current_password') ?>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="new_password">New password<?= (int) $admin['must_change_password'] === 1 ? ' <span class="req">*</span>' : '' ?></label>
            <input id="new_password" name="new_password" type="password" minlength="10" autocomplete="new-password"<?= $fa('new_password') ?>>
            <p class="hint">At least 10 characters with letters and numbers.<?= (int) $admin['must_change_password'] === 1 ? '' : ' Leave empty to keep your current password.' ?></p>
            <?= $fe('new_password') ?>
        </div>
        <div class="field">
            <label for="confirm_password">Confirm new password</label>
            <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password"<?= $fa('confirm_password') ?>>
            <?= $fe('confirm_password') ?>
        </div>
    </div>
    <button class="btn btn-primary" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Save</button>
    <p class="form-meta">Last login: <?= e(format_date($admin['last_login_at'], 'j M Y, H:i')) ?></p>
</form>
<?php require APP_ROOT . '/includes/admin_footer.php'; ?>
