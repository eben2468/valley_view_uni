<?php
/**
 * VVU Scholar — sign-in, with two tabs:
 *   Researcher       research_accounts (email + password) → account.php
 *   Research Office  admin_users (username or email + password) → office.php,
 *                    the Research Office served under /research/
 *                    (includes/office_frame.php). Same lockout rules as the
 *                    admin login (includes/admin_login.php).
 */

require_once __DIR__ . '/includes/research_account.php';
require_once __DIR__ . '/../includes/admin_login.php';

$mode = (($_POST['as'] ?? $_GET['as'] ?? '') === 'office') ? 'office' : 'researcher';

/** Where Research Office staff go after signing in: the page they asked for, if it is an office page. */
function vvro_after_login_target(PDO $pdo): string
{
    $want = (string) ($_SESSION['vvro_after_login'] ?? '');
    unset($_SESSION['vvro_after_login']);
    if (preg_match('#^/[A-Za-z0-9_./-]*/?research/(office(?:-content|-profile)?)(?:\.php)?(\?[A-Za-z0-9_=&%.+-]*)?$#', $want, $m)) {
        return $m[1] . '.php' . ($m[2] ?? '');
    }
    return 'office.php';
}

$ready = ra_ready($pdo);
if ($mode === 'office' && isset($_SESSION['admin_id'])) {
    header('Location: ' . vvro_after_login_target($pdo));
    exit;
}
if ($mode === 'researcher' && $ready && ra_current($pdo)) {
    header('Location: account.php');
    exit;
}

$error = '';
$email = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ra_check_csrf();
    if ($mode === 'office') {
        $username = trim((string) ($_POST['username'] ?? ''));
        list($admin, $error) = vvu_admin_attempt_login($pdo, $username, (string) ($_POST['password'] ?? ''), true);
        if ($admin) {
            vvu_admin_begin_session($admin);
            header('Location: ' . vvro_after_login_target($pdo));
            exit;
        }
    } elseif ($ready) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        list($acct, $error) = ra_attempt_login($pdo, $email, (string) ($_POST['password'] ?? ''));
        if ($acct) {
            ra_login_session($acct);
            ra_log($pdo, (int) $acct['id'], (int) $acct['scholar_id'], 'signed_in');
            $next = ra_safe_next($_SESSION['ra_after_login'] ?? '');
            unset($_SESSION['ra_after_login']);
            header('Location: ' . $next);
            exit;
        }
    }
}

ra_page_open($pdo, 'Sign In',
    $mode === 'office' ? 'Research Office staff: review profile claims and look after VVU Scholar.'
                       : 'Manage your research profile and publications.',
    ['Research Portal' => 'index.php', 'Sign in' => null]);
?>
<section class="vvus__band">
    <div class="vvus__wrap ra-wrap ra-wrap--narrow">
        <nav class="ra-tabs ra-tabs--switch" aria-label="Who is signing in">
            <a href="login.php"<?php echo $mode === 'researcher' ? ' class="is-active" aria-current="page"' : ''; ?>>Researcher</a>
            <a href="login.php?as=office"<?php echo $mode === 'office' ? ' class="is-active" aria-current="page"' : ''; ?>>Research Office</a>
        </nav>

        <?php if ($mode === 'researcher' && !$ready) { ra_not_ready_notice(); } ?>
        <?php ra_alerts($error); ?>

        <div class="vvus-card ra-card">
            <div class="ra-card__body">
            <?php if ($mode === 'office'): ?>
                <h2 class="ra-h2">Research Office sign in</h2>
                <p class="ra-muted">For staff who approve profile claims and manage the Research Portal.</p>
                <form method="post" action="login.php?as=office" class="ra-form">
                    <?php echo vvu_csrf_field(); ?>
                    <input type="hidden" name="as" value="office">
                    <div class="vvus-field">
                        <label for="ro-user">Username or email</label>
                        <input id="ro-user" class="vvus-input browser-default" type="text" name="username" required autocomplete="username" autofocus
                               value="<?php echo r_e($username); ?>">
                    </div>
                    <div class="vvus-field">
                        <label for="ro-pass">Password</label>
                        <input id="ro-pass" class="vvus-input browser-default" type="password" name="password" required autocomplete="current-password">
                    </div>
                    <div class="ra-actions ra-actions--split">
                        <button class="vvus-btn vvus-btn--gold" type="submit"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Sign in</button>
                    </div>
                </form>
            <?php else: ?>
                <h2 class="ra-h2">Sign in</h2>
                <form method="post" action="login.php" class="ra-form">
                    <?php echo vvu_csrf_field(); ?>
                    <div class="vvus-field">
                        <label for="ra-email">VVU email</label>
                        <input id="ra-email" class="vvus-input browser-default" type="email" name="email" required autocomplete="email" autofocus
                               value="<?php echo r_e($email); ?>">
                    </div>
                    <div class="vvus-field">
                        <label for="ra-pass">Password</label>
                        <input id="ra-pass" class="vvus-input browser-default" type="password" name="password" required autocomplete="current-password">
                    </div>
                    <div class="ra-actions ra-actions--split">
                        <button class="vvus-btn vvus-btn--gold" type="submit"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Sign in</button>
                        <a class="ra-link" href="forgot.php">Forgot your password?</a>
                    </div>
                </form>
            <?php endif; ?>
            </div>
        </div>
        <?php if ($mode === 'office'): ?>
            <p class="ra-foot">Forgotten your password? Ask a website administrator to reset it.</p>
        <?php else: ?>
            <p class="ra-foot">New here? <a href="claim.php">Claim your profile</a></p>
        <?php endif; ?>
    </div>
</section>
<?php ra_page_close(); ?>
