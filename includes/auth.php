<?php
/**
 * Session-based admin authentication with brute-force throttling.
 */
defined('APP_ROOT') || exit;

function current_admin(): ?array
{
    static $admin = false;
    if ($admin !== false) {
        return $admin;
    }
    $admin = null;
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $timeout = (int) config('session.idle_timeout');
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $timeout) {
        logout_admin();
        flash('info', 'You were logged out after a period of inactivity.');
        return null;
    }
    $_SESSION['last_activity'] = time();
    $admin = db_one('SELECT id, username, email, must_change_password, last_login_at FROM admins WHERE id = ?', [(int) $_SESSION['admin_id']]);
    if ($admin === null) {
        logout_admin();
    }
    return $admin;
}

/** Guard for every admin page. */
function require_admin(bool $allowPasswordChangePending = false): array
{
    $admin = current_admin();
    if ($admin === null) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect(admin_url('login.php'));
    }
    if (!$allowPasswordChangePending && (int) $admin['must_change_password'] === 1) {
        flash('warning', 'Please choose a new password before continuing.');
        redirect(admin_url('account.php'));
    }
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store');
    return $admin;
}

function login_throttled(string $identifier): bool
{
    $window = (int) config('login.window_minutes');
    $since  = date('Y-m-d H:i:s', time() - $window * 60);
    $count  = (int) db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND (ip_address = ? OR identifier = ?)',
        [$since, client_ip(), mb_strtolower($identifier)]
    );
    return $count >= (int) config('login.max_attempts');
}

/** Returns the admin row on success, null on failure. */
function attempt_login(string $identifier, string $password): ?array
{
    $identifier = trim($identifier);
    $admin = db_one('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1', [$identifier, $identifier]);

    // Verify against a dummy hash when the user doesn't exist to keep timing similar.
    $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $ok   = password_verify($password, $hash) && $admin !== null;

    if (!$ok) {
        db_query('INSERT INTO login_attempts (ip_address, identifier, attempted_at) VALUES (?, ?, ?)',
            [client_ip(), mb_strtolower($identifier), date('Y-m-d H:i:s')]);
        return null;
    }

    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }
    db_query('DELETE FROM login_attempts WHERE ip_address = ? OR identifier = ?', [client_ip(), mb_strtolower($identifier)]);
    db_query('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
    // Housekeeping: drop attempts older than a day.
    db_query('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);

    session_regenerate_id(true);
    $_SESSION['admin_id']      = (int) $admin['id'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['_csrf']); // fresh token for the authenticated session
    return $admin;
}

/** Accept a "return to" URL only if it points inside /admin on this site. */
function safe_admin_return(string $to): string
{
    $prefix = base_path() . '/admin/';
    if ($to !== '' && strpos($to, $prefix) === 0 && strpos($to, '//') === false
        && strpos($to, "\n") === false && strpos($to, "\r") === false) {
        return $to;
    }
    return admin_url();
}

function logout_admin(): void
{
    $flash = $_SESSION['_flash'] ?? [];
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['_flash'] = $flash;
}
