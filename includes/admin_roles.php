<?php
/**
 * Admin roles.
 *
 *   admin     Administrator: every page of the admin panel.
 *   research  Research Office: only the research portal. They review
 *             "Claim Your Profile" requests (admin/research_office.php), edit the
 *             research pages and every researcher (admin/manage_research.php)
 *             and their own admin profile. Every other admin page sends them
 *             back to the Research Office.
 *
 * The role lives in admin_users.role (sql/admin_roles_migration.sql). If the
 * column is missing it is added on first use. Until that succeeds everyone is
 * treated as an Administrator, which is how the panel behaved before roles.
 *
 * Set a user's role in Admin → Manage Admin Users.
 */

if (!function_exists('vvu_admin_roles')) {

/** Role key => label, in the order the user form lists them. */
function vvu_admin_roles(): array
{
    return [
        'admin'    => 'Administrator',
        'research' => 'Research Office',
    ];
}

/** What each restricted role may open, by file name under admin/. */
function vvu_admin_role_pages(): array
{
    return [
        'research' => ['research_office.php', 'manage_research.php', 'profile.php', 'logout.php'],
    ];
}

/** Whether admin_users.role exists, adding it the first time if it can. */
function vvu_admin_roles_ready(PDO $pdo): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        $pdo->query("SELECT role FROM admin_users LIMIT 1");
        return $ready = true;
    } catch (PDOException $e) {
        try {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER email");
            return $ready = true;
        } catch (PDOException $e2) {
            error_log('VVU: admin_users.role missing and could not be added. Run sql/admin_roles_migration.sql. ' . $e2->getMessage());
            return $ready = false;
        }
    }
}

/** The signed-in admin's role. An unknown value gets the narrowest access. */
function vvu_admin_role(PDO $pdo, $adminId = null): string
{
    static $cache = [];
    $adminId = (int) ($adminId ?? ($_SESSION['admin_id'] ?? 0));
    if (isset($cache[$adminId])) {
        return $cache[$adminId];
    }
    if (!$adminId || !vvu_admin_roles_ready($pdo)) {
        return $cache[$adminId] = 'admin';
    }
    $st = $pdo->prepare("SELECT role FROM admin_users WHERE id = ?");
    $st->execute([$adminId]);
    $role = (string) $st->fetchColumn();
    if (!isset(vvu_admin_roles()[$role])) {
        $role = 'research';
    }
    return $cache[$adminId] = $role;
}

function vvu_admin_is_full(PDO $pdo): bool
{
    return vvu_admin_role($pdo) === 'admin';
}

/** Whether the signed-in admin may open an admin/ file. */
function vvu_admin_may_open(PDO $pdo, string $file): bool
{
    $role = vvu_admin_role($pdo);
    if ($role === 'admin') {
        return true;
    }
    $pages = vvu_admin_role_pages()[$role] ?? [];
    return in_array(basename($file), $pages, true);
}

/** Where a role lands after signing in or being turned away. */
function vvu_admin_home(PDO $pdo): string
{
    return vvu_admin_role($pdo) === 'research' ? '../research/office.php' : 'index.php';
}

/** Turns away a restricted admin from any page outside their role. */
function vvu_admin_enforce_role(PDO $pdo): void
{
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    // Research Office staff work under /research/ (research/includes/office_frame.php);
    // an /admin/ address sends them to the same page there.
    $researchRoutes = [
        'research_office.php' => 'office.php',
        'manage_research.php' => 'office-content.php',
        'profile.php'         => 'office-profile.php',
        'logout.php'          => 'office-logout.php',
    ];
    if (vvu_admin_role($pdo) === 'research' && isset($researchRoutes[$script])
        && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ../research/' . $researchRoutes[$script] . ($qs !== '' ? '?' . $qs : ''));
        exit;
    }
    if ($script === '' || vvu_admin_may_open($pdo, $script)) {
        return;
    }
    $wantsJson =
        (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    if ($wantsJson) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Your account does not have access to this page.']);
        exit;
    }
    $_SESSION['vvu_role_notice'] = 'Your account has Research Office access, so that page is not available to you.';
    header('Location: ' . vvu_admin_home($pdo));
    exit;
}

/** Claims waiting for review; 0 when the accounts tables are not set up. */
function vvu_research_pending_claims(PDO $pdo): int
{
    static $n = null;
    if ($n !== null) {
        return $n;
    }
    try {
        return $n = (int) $pdo->query("SELECT COUNT(*) FROM research_claims WHERE status = 'pending'")->fetchColumn();
    } catch (PDOException $e) {
        return $n = 0;
    }
}

} // vvu_admin_roles
