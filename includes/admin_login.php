<?php
/**
 * Admin sign-in, shared by admin/login.php and the Research Office tab of
 * research/login.php, so both apply the same lockout and session rules.
 *
 * Brute-force policy: after VVU_ADMIN_MAX_ATTEMPTS consecutive failures an
 * account is locked for VVU_ADMIN_LOCKOUT_MINUTES. Tracked per account in
 * admin_users, so it holds across sessions and source IPs
 * (see tools/security_migration.sql).
 */

if (!function_exists('vvu_admin_attempt_login')) {

define('VVU_ADMIN_MAX_ATTEMPTS', 5);
define('VVU_ADMIN_LOCKOUT_MINUTES', 15);

/**
 * Checks a username (or, with $allowEmail, an email address) and password.
 * Returns [admin row, ''] on success or [null, error message] on failure.
 */
function vvu_admin_attempt_login(PDO $pdo, string $identifier, string $password, bool $allowEmail = false): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return [null, 'Enter your username and password.'];
    }

    $where  = $allowEmail ? 'username = ? OR (email <> \'\' AND email = ?)' : 'username = ?';
    $params = $allowEmail ? [$identifier, $identifier] : [$identifier];

    // The lock comparison is done by MySQL, not PHP: PHP and MySQL often run
    // in different timezones here, which made every lockout look expired.
    try {
        $stmt = $pdo->prepare(
            "SELECT *,
                    (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), locked_until)) AS lock_seconds_left
               FROM admin_users
              WHERE $where
              LIMIT 1"
        );
        $stmt->execute($params);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('VVU: lockout columns missing, run tools/security_migration.sql — ' . $e->getMessage());
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE $where LIMIT 1");
        $stmt->execute($params);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!empty($admin['is_locked'])) {
        $minutesLeft = max(1, (int) ceil((int) $admin['lock_seconds_left'] / 60));
        error_log("VVU admin login blocked (locked account '{$identifier}') from " . ($_SERVER['REMOTE_ADDR'] ?? '?'));
        return [null, "Too many failed attempts. Try again in {$minutesLeft} minute(s)."];
    }

    if ($admin && password_verify($password, $admin['password'])) {
        if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
            $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?")
                ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
        }
        try {
            $pdo->prepare("UPDATE admin_users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?")
                ->execute([$admin['id']]);
        } catch (PDOException $e) {
            error_log('VVU: login bookkeeping failed, run tools/security_migration.sql — ' . $e->getMessage());
        }
        return [$admin, ''];
    }

    if ($admin) {
        try {
            $attempts = (int) ($admin['failed_attempts'] ?? 0) + 1;
            if ($attempts >= VVU_ADMIN_MAX_ATTEMPTS) {
                $pdo->prepare("UPDATE admin_users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?")
                    ->execute([$attempts, VVU_ADMIN_LOCKOUT_MINUTES, $admin['id']]);
            } else {
                $pdo->prepare("UPDATE admin_users SET failed_attempts = ? WHERE id = ?")
                    ->execute([$attempts, $admin['id']]);
            }
        } catch (PDOException $e) {
            error_log('VVU: lockout tracking failed, run tools/security_migration.sql — ' . $e->getMessage());
        }
    } else {
        // Spend comparable time on unknown names so timing does not reveal which accounts exist.
        password_verify($password, '$2y$10$usesomesillystringforsalt0000000000000000000000000000000000');
    }

    error_log("VVU admin login failed for '{$identifier}' from " . ($_SERVER['REMOTE_ADDR'] ?? '?'));
    // Deliberately generic — never reveal whether the account exists.
    return [null, $allowEmail ? 'Invalid username, email or password.' : 'Invalid username or password'];
}

/** Starts the admin session for a verified account. */
function vvu_admin_begin_session(array $admin): void
{
    // Rotate the session id on privilege change — defeats session fixation.
    session_regenerate_id(true);
    $_SESSION['admin_id']       = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['full_name'];
    $_SESSION['last_activity']  = time();
}

/** Ends the admin session only; a researcher signed in on the same browser stays signed in. */
function vvu_admin_end_session(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_name'],
          $_SESSION['login_redirect'], $_SESSION['vvu_role_notice']);
    session_regenerate_id(true);
}

} // vvu_admin_attempt_login
