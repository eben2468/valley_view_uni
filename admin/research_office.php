<?php
/**
 * Admin → Research Office
 *
 * The workspace for the people who run VVU Scholar: review "Claim Your Profile"
 * requests, look after every researcher and their login, and invite staff whose
 * profiles nobody has claimed yet. Users with the Research Office role
 * (includes/admin_roles.php) see only this page and the Research Portal editor.
 *
 *   ?view=claims       requests waiting for review, with checks to help decide
 *   ?view=researchers  every researcher: claim status, profile completeness, invites
 *   ?view=accounts     researcher logins: reset links, suspend, delete
 *   ?view=history      claims already decided, and who decided them
 *   ?view=activity     what researchers and the office changed
 *   ?view=settings     sign-up rules, notifications, who has access
 *
 * Approving, rejecting and the account actions are handled by
 * includes/research_accounts_admin.php, the same code the Research Portal
 * editor's accounts tab uses.
 */

include 'header.php';
include 'sidebar.php';
require_once('../includes/db_connect.php');
require_once('../includes/admin_roles.php');
require_once(__DIR__ . '/../research/includes/research_helper.php');
require_once(__DIR__ . '/includes/research_accounts_admin.php');

if (!function_exists('h')) {
    function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

$views = [
    'claims'      => 'Claims to review',
    'researchers' => 'Researchers',
    'accounts'    => 'Accounts',
    'history'     => 'Decided claims',
    'activity'    => 'Activity',
    'settings'    => 'Settings',
];
$view = $_GET['view'] ?? 'claims';
if (!isset($views[$view])) {
    $view = 'claims';
}

/**
 * Where the shared account handlers send the browser after an action.
 * They name the Research Portal tab; here we return to the view that posted.
 */
function vvur_redirect($tab, $type, $text, $extra = [])
{
    $_SESSION['vvur_flash'] = ['type' => $type, 'text' => $text];
    $back = preg_replace('/[^a-z]/', '', (string) ($_POST['back'] ?? 'claims')) ?: 'claims';
    $query = ['view' => $back];
    foreach (['status', 'q', 'unit', 'pg'] as $keep) {
        if (isset($_POST['keep_' . $keep]) && $_POST['keep_' . $keep] !== '') {
            $query[$keep] = $_POST['keep_' . $keep];
        }
    }
    header('Location: research_office.php?' . http_build_query($query));
    exit;
}

$ready = ra_ready($pdo);

/* ==========================================================================
   Helpers
   ========================================================================== */

/** Lower-case name words without titles or punctuation. */
function vvro_name_words($name)
{
    $name = mb_strtolower((string) $name);
    $name = preg_replace('/[^\p{L}\s-]+/u', ' ', $name);
    $words = preg_split('/[\s-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
    $titles = ['dr', 'prof', 'professor', 'mr', 'mrs', 'ms', 'miss', 'rev', 'pastor', 'phd', 'sr', 'jr', 'esq'];
    return array_values(array_unique(array_diff($words, $titles)));
}

/** 0–1: how many name words two names share. */
function vvro_name_match($a, $b)
{
    $wa = vvro_name_words($a);
    $wb = vvro_name_words($b);
    if (!$wa || !$wb) {
        return 0.0;
    }
    return count(array_intersect($wa, $wb)) / max(count($wa), count($wb));
}

/** What a profile is missing, from the fields the public page shows. */
function vvro_missing(array $s)
{
    $checks = [
        'photo'     => trim((string) $s['photo']) !== '',
        'bio'       => mb_strlen(trim(strip_tags((string) $s['bio']))) >= 40,
        'position'  => trim((string) $s['position']) !== '',
        'faculty'   => (int) $s['unit_id'] > 0,
        'ORCID'     => trim((string) $s['orcid']) !== '',
        'email'     => trim((string) $s['email']) !== '',
        'interests' => trim((string) $s['interests']) !== '',
    ];
    return array_keys(array_filter($checks, function ($ok) { return !$ok; }));
}

function vvro_complete(array $s)
{
    return (int) round((7 - count(vvro_missing($s))) / 7 * 100);
}

function vvro_claim_link($scholarId)
{
    return ra_base_url() . 'research/claim.php?scholar=' . (int) $scholarId;
}

function vvro_ago($when)
{
    $days = (int) floor((time() - strtotime($when)) / 86400);
    if ($days <= 0) { return 'today'; }
    if ($days === 1) { return 'yesterday'; }
    return $days . ' days ago';
}

/** Every researcher with their claim status, newest figures first. */
function vvro_researchers(PDO $pdo)
{
    $rows = $pdo->query(
        "SELECT s.id, s.full_name, s.slug, s.title, s.position, s.email, s.photo, s.bio, s.orcid,
                s.interests, s.unit_id, s.publications_count, s.citations, s.is_active,
                u.name AS unit_name,
                a.id AS acct_id, a.status AS acct_status, a.email AS acct_email, a.last_login_at,
                (SELECT COUNT(*) FROM research_claims c WHERE c.scholar_id = s.id AND c.status = 'pending') AS pending,
                (SELECT MAX(l.created_at) FROM research_activity l WHERE l.scholar_id = s.id AND l.action = 'invite_sent') AS invited_at
           FROM research_scholars s
           LEFT JOIN research_units u ON u.id = s.unit_id
           LEFT JOIN research_accounts a ON a.scholar_id = s.id AND a.status IN ('active','suspended')
          WHERE s.merged_into IS NULL
          ORDER BY s.full_name"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['state'] = $r['acct_id'] ? 'claimed' : ((int) $r['pending'] ? 'pending' : 'unclaimed');
        $r['missing'] = vvro_missing($r);
        $r['complete'] = vvro_complete($r);
    }
    unset($r);
    return $rows;
}

/* ==========================================================================
   Actions
   ========================================================================== */

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    vvu_require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'office_invite') {
        $st = $pdo->prepare("SELECT * FROM research_scholars WHERE id = ?");
        $st->execute([(int) ($_POST['scholar_id'] ?? 0)]);
        $s = $st->fetch(PDO::FETCH_ASSOC);
        if (!$s) {
            vvur_redirect('', 'warning', 'That researcher no longer exists.');
        }
        if (ra_owner_of($pdo, (int) $s['id'])) {
            vvur_redirect('', 'warning', $s['full_name'] . ' has already claimed this profile.');
        }
        if (!filter_var($s['email'], FILTER_VALIDATE_EMAIL)) {
            vvur_redirect('', 'warning', 'There is no email address on ' . $s['full_name'] . '’s profile. Copy the invite link and send it yourself.');
        }
        $sent = ra_mail($pdo, $s['email'], 'Claim your VVU Scholar research profile',
            "Hello " . $s['full_name'] . ",\n\n"
            . "Your research profile is listed on VVU Scholar, the Valley View University research portal:\n"
            . ra_base_url() . "research/scholar.php?p=" . rawurlencode($s['slug']) . "\n\n"
            . "Claim it to keep your details, photo and publications up to date:\n"
            . vvro_claim_link($s['id']) . "\n\n"
            . "Sign up with your VVU email address. The Research Office will confirm your request.\n\n"
            . "VVU Research Office");
        if (!$sent) {
            vvur_redirect('', 'warning', 'The email could not be sent from this server. Copy the invite link and send it to ' . $s['email'] . ' yourself.');
        }
        ra_log($pdo, null, (int) $s['id'], 'invite_sent', 'Invited ' . $s['email'] . ' by ' . ($_SESSION['admin_name'] ?? 'the Research Office'));
        vvur_redirect('', 'success', 'Invite sent to ' . $s['full_name'] . ' (' . $s['email'] . ').');
    }

    if (strpos($action, 'acct_') === 0) {
        vvura_handle_post($pdo);
    }
    vvur_redirect('', 'warning', 'Unknown action.');
}

/* CSV of every researcher, for reports and follow-up. */
if ($ready && ($_GET['export'] ?? '') === 'researchers') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vvu-researchers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Name', 'Position', 'Faculty', 'Email', 'ORCID', 'Publications', 'Citations', 'Profile status', 'Account email', 'Complete %', 'Missing', 'Profile URL']);
    foreach (vvro_researchers($pdo) as $r) {
        fputcsv($out, [
            $r['full_name'], $r['position'], $r['unit_name'], $r['email'], $r['orcid'],
            $r['publications_count'], $r['citations'], ucfirst($r['state']), $r['acct_email'],
            $r['complete'], implode(', ', $r['missing']),
            ra_base_url() . 'research/scholar.php?p=' . rawurlencode($r['slug']),
        ]);
    }
    fclose($out);
    exit;
}

/* ==========================================================================
   Data
   ========================================================================== */

$flash = $_SESSION['vvur_flash'] ?? null;
unset($_SESSION['vvur_flash']);
$roleNotice = $_SESSION['vvu_role_notice'] ?? null;
unset($_SESSION['vvu_role_notice']);
$resetInfo = $_SESSION['vvura_reset_link'] ?? null;
unset($_SESSION['vvura_reset_link']);

$isFull = vvu_admin_is_full($pdo);

if ($ready) {
    $researchers = vvro_researchers($pdo);
    $pendingCount = vvu_research_pending_claims($pdo);
    $claimedCount = count(array_filter($researchers, function ($r) { return $r['state'] === 'claimed'; }));
    $totalCount = count($researchers);
    $activeAccounts = (int) $pdo->query("SELECT COUNT(*) FROM research_accounts WHERE status = 'active'")->fetchColumn();
    $avgComplete = $totalCount ? (int) round(array_sum(array_column($researchers, 'complete')) / $totalCount) : 0;
}

$viewCounts = ['claims' => (int) ($pendingCount ?? 0)];
$viewGroups = [
    'Claims' => ['claims', 'history'],
    'People' => ['researchers', 'accounts'],
    'Office' => ['activity', 'settings'],
];
$viewNotes = [
    'claims'      => 'Researchers asking to manage a profile. Check each request, then approve or decline it.',
    'history'     => 'Claims that have already been approved or declined.',
    'researchers' => 'Every researcher in VVU Scholar, with claim status and how complete each profile is.',
    'accounts'    => 'Researcher sign-in accounts: suspend, restore or send a password reset link.',
    'activity'    => 'Recent sign-ins and profile changes made by researchers.',
    'settings'    => 'How claims and researcher accounts work.',
];
?>

<style>
    .vvro { --navy: #1e3a8a; --navy-soft: #2547a8; --gold: #b45309; --line: #e3e8f3; }
    .vvro h1 { font-size: 1.6rem; font-weight: 700; color: var(--navy); margin: 0; }
    .vvro .vvro-lead { color: #64748b; margin: 4px 0 0; }
    .vvro .card { border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .vvro .card-header { background: #fafbfe; border-bottom: 1px solid var(--line); border-radius: 14px 14px 0 0 !important; }
    .vvro .nav-pills .nav-link { color: #475569; font-weight: 600; border-radius: 999px; padding: 7px 16px; }
    .vvro .nav-pills .nav-link.active { background: var(--navy); color: #fff; }
    .vvro-claim { border: 1px solid var(--line); border-radius: 14px; padding: 20px; margin-bottom: 16px; background: #fff; }
    .vvro-claim__name { font-weight: 700; color: var(--navy); font-size: 1.05rem; }
    .vvro-label { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; }
    .vvro-checks { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; font-size: .875rem; }
    .vvro-checks li { display: flex; gap: 8px; align-items: flex-start; }
    .vvro-checks i { margin-top: 3px; width: 14px; text-align: center; }
    .vvro-checks .ok i { color: #15803d; }
    .vvro-checks .warn i { color: #b45309; }
    .vvro-checks .bad i { color: #b91c1c; }
    .vvro-checks .info i { color: var(--navy-soft); }
    .vvro-quote { background: #f8fafc; border-radius: 10px; padding: 10px 12px; font-size: .875rem; color: #475569; margin-top: 10px; }
    .vvro-meter { height: 6px; border-radius: 999px; background: #eef2fa; overflow: hidden; width: 90px; }
    .vvro-meter i { display: block; height: 100%; background: var(--navy); border-radius: 999px; }
    .vvro-meter.low i { background: var(--gold); }
    .vvro-state { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: .03em; }
    .vvro-state--claimed { background: #eef2ff; color: var(--navy); }
    .vvro-state--pending { background: #fef3c7; color: #92400e; }
    .vvro-state--unclaimed { background: #f1f5f9; color: #64748b; }
    .vvro table td, .vvro table th { vertical-align: middle; }
    .vvro .table thead th { font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: #64748b; font-weight: 700; }
</style>

<main class="main-content">
<div class="vvro">

    <header class="vx-pagehead">
        <div class="vx-pagehead__text">
            <span class="vx-pagehead__kicker">VVU Scholar</span>
            <h1>Research Office</h1>
            <p>Approve profile claims, look after researchers and keep VVU Scholar up to date.</p>
        </div>
        <div class="vx-pagehead__actions">
            <a class="btn btn-outline-secondary" href="../research/" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square me-1"></i> View portal</a>
            <a class="btn btn-primary" href="manage_research.php"><i class="fas fa-pen-to-square me-1"></i> <?php echo vvu_admin_role($pdo) === 'research' ? 'Researchers &amp; publications' : 'Edit portal content'; ?></a>
        </div>
    </header>

    <?php if ($roleNotice): ?>
        <div class="alert alert-info"><?php echo h($roleNotice); ?></div>
    <?php endif; ?>
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo h($flash['type']); ?> alert-dismissible fade show">
            <?php echo h($flash['text']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

<?php if (!$ready): ?>
    <div class="alert alert-warning"><strong>Researcher accounts are not set up yet.</strong>
        Import <code>sql/research_accounts_migration.sql</code> in phpMyAdmin, then reload this page.</div>
</div></main>
<?php include 'footer.php'; return; endif; ?>

    <?php if ($resetInfo): ?>
        <div class="alert alert-info">
            <strong>Password reset link for <?php echo h($resetInfo['name']); ?></strong> (valid for 3 days, works once).
            <?php echo $resetInfo['sent'] ? 'It was also emailed to ' . h($resetInfo['email']) . '.' : 'Email could not be sent from this server, so copy it and send it to ' . h($resetInfo['email']) . ' yourself.'; ?>
            <div class="input-group mt-2">
                <input type="text" class="form-control" readonly value="<?php echo h($resetInfo['link']); ?>" id="vvroResetLink">
                <button class="btn btn-outline-primary" type="button" data-copy-from="#vvroResetLink">Copy</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Summary -->
    <?php $claimedPct = $totalCount ? (int) round($claimedCount / $totalCount * 100) : 0; ?>
    <div class="vx-statrow vx-statrow--4">
        <div class="stat-card<?php echo $pendingCount ? ' stat-card--alert' : ''; ?>">
            <div class="stat-content">
                <div class="stat-value"><?php echo number_format($pendingCount); ?></div>
                <div class="stat-label">Waiting for review</div>
                <div class="stat-sub"><?php echo $pendingCount ? 'Claims need a decision' : 'Nothing waiting'; ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-value"><?php echo number_format($claimedCount); ?><span class="stat-of">of <?php echo number_format($totalCount); ?></span></div>
                <div class="stat-label">Profiles claimed</div>
                <div class="stat-meter" title="<?php echo $claimedPct; ?>%"><i style="width:<?php echo $claimedPct; ?>%"></i></div>
                <div class="stat-sub"><?php echo $claimedPct; ?>% manage their own profile</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-value"><?php echo number_format($activeAccounts); ?></div>
                <div class="stat-label">Active accounts</div>
                <div class="stat-sub">Researchers who can sign in</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-value"><?php echo $avgComplete; ?>%</div>
                <div class="stat-label">Average completeness</div>
                <div class="stat-meter" title="<?php echo (int) $avgComplete; ?>%"><i style="width:<?php echo (int) $avgComplete; ?>%"></i></div>
                <div class="stat-sub">Photo, bio, ORCID, email and more</div>
            </div>
        </div>
    </div>

    <div class="vx-workspace">
        <?php
        // Two-level menu: the group tabs, then the sections inside the current group.
        $navGroup = array_key_first($viewGroups);
        foreach ($viewGroups as $g => $keys) { if (in_array($view, $keys, true)) { $navGroup = $g; } }
        ?>
        <nav class="vx-topnav" aria-label="Research Office sections">
            <div class="vx-topnav__groups">
                <?php foreach ($viewGroups as $groupLabel => $groupKeys):
                    $groupKeys = array_values(array_filter($groupKeys, function ($k) use ($views) { return isset($views[$k]); }));
                    if (!$groupKeys) { continue; }
                    $groupCount = 0;
                    foreach ($groupKeys as $k) { $groupCount += (int) ($viewCounts[$k] ?? 0); } ?>
                    <a href="research_office.php?view=<?php echo h($groupKeys[0]); ?>"<?php echo $groupLabel === $navGroup ? ' class="is-active" aria-current="true"' : ''; ?>>
                        <?php echo h($groupLabel); ?>
                        <?php if ($groupCount): ?><span class="vx-topnav__count"><?php echo $groupCount; ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="vx-topnav__items">
                <?php foreach ($viewGroups[$navGroup] as $key): if (!isset($views[$key])) { continue; } ?>
                    <a href="research_office.php?view=<?php echo h($key); ?>"<?php echo $view === $key ? ' class="is-active" aria-current="page"' : ''; ?>>
                        <?php echo h($views[$key]); ?>
                        <?php if (!empty($viewCounts[$key])): ?><span class="vx-topnav__count"><?php echo (int) $viewCounts[$key]; ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>

        <section class="vx-workspace__main">
            <div class="vx-sectionhead">
                <div>
                    <h2><?php echo h($views[$view]); ?></h2>
                    <?php if (!empty($viewNotes[$view])): ?><p><?php echo h($viewNotes[$view]); ?></p><?php endif; ?>
                </div>
            </div>

<?php
/* ==========================================================================
   VIEW: claims to review
   ========================================================================== */
if ($view === 'claims'):
    $claims = $pdo->query(
        "SELECT c.*, a.full_name AS acct_name, a.email AS acct_email,
                s.full_name AS scholar_name, s.slug AS scholar_slug, s.publications_count,
                s.email AS scholar_email, s.orcid AS scholar_orcid, s.position AS scholar_position,
                u.name AS unit_name
           FROM research_claims c
           JOIN research_accounts a ON a.id = c.account_id
           LEFT JOIN research_scholars s ON s.id = c.scholar_id
           LEFT JOIN research_units u ON u.id = c.unit_id
          WHERE c.status = 'pending'
          ORDER BY c.created_at ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Profiles nobody owns yet, for the "link to" list.
    $linkable = array_filter($researchers, function ($r) { return $r['state'] !== 'claimed' && $r['is_active']; });
?>
    <datalist id="vvroReasons">
        <option value="We could not confirm that this profile is yours. Please contact the Research Office.">
        <option value="This profile belongs to another researcher.">
        <option value="Please sign up again with your official VVU email address.">
        <option value="You already have a profile. Please claim that one instead.">
        <option value="Duplicate request.">
    </datalist>

    <?php if (!$claims): ?>
        <div class="vx-empty">
            <h3>No claims are waiting</h3>
            <p>New requests from <a href="../research/claim.php" target="_blank">Claim Your Profile</a> appear here.
                To get more researchers on board, invite them from the <a href="research_office.php?view=researchers&amp;status=unclaimed">Researchers</a> list.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($claims as $c):
        // Checks to help the reviewer decide
        $checks = [];
        if ($c['scholar_id']) {
            if ($c['scholar_email'] && strcasecmp(trim($c['scholar_email']), trim($c['acct_email'])) === 0) {
                $checks[] = ['ok', 'fa-envelope-circle-check', 'Signed up with the email address on the profile'];
            } elseif ($c['scholar_email']) {
                $checks[] = ['warn', 'fa-envelope', 'The profile lists a different email (' . $c['scholar_email'] . ')'];
            }
            $m = vvro_name_match($c['acct_name'], $c['scholar_name']);
            if ($m >= .99) {
                $checks[] = ['ok', 'fa-check', 'Name matches the profile'];
            } elseif ($m >= .5) {
                $checks[] = ['warn', 'fa-circle-half-stroke', 'Name partly matches the profile'];
            } else {
                $checks[] = ['bad', 'fa-triangle-exclamation', 'Name does not match the profile, so check carefully'];
            }
            if ($c['orcid'] && $c['scholar_orcid']) {
                $checks[] = $c['orcid'] === $c['scholar_orcid']
                    ? ['ok', 'fa-check', 'ORCID matches the profile']
                    : ['bad', 'fa-triangle-exclamation', 'ORCID differs from the profile (' . $c['scholar_orcid'] . ')'];
            } elseif ($c['orcid']) {
                $checks[] = ['info', 'fa-circle-info', 'Their ORCID will be added to the profile'];
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM research_claims WHERE scholar_id = ? AND status = 'pending' AND id <> ?");
            $st->execute([$c['scholar_id'], $c['id']]);
            if ($other = (int) $st->fetchColumn()) {
                $checks[] = ['bad', 'fa-users', $other . ' other pending claim' . ($other > 1 ? 's' : '') . ' for this profile'];
            }
            if (ra_owner_of($pdo, (int) $c['scholar_id'])) {
                $checks[] = ['bad', 'fa-lock', 'This profile is already managed by another account'];
            }
        }
        // Possible existing profiles, so a new-profile request is not a duplicate
        $similar = [];
        foreach ($linkable as $r) {
            if ((int) $r['id'] === (int) $c['scholar_id']) { continue; }
            $score = vvro_name_match($c['acct_name'], $r['full_name']);
            if ($score >= .5) { $similar[$r['id']] = [$score, $r]; }
        }
        uasort($similar, function ($x, $y) { return $y[0] <=> $x[0]; });
        $similar = array_slice($similar, 0, 5, true);
        if (!$c['scholar_id'] && $similar) {
            $checks[] = ['warn', 'fa-clone', 'Similar profiles already exist. Consider linking one instead of creating a new one'];
        } elseif (!$c['scholar_id']) {
            $checks[] = ['info', 'fa-circle-info', 'No similar profile found. A new one will be created'];
        }
        $days = (int) floor((time() - strtotime($c['created_at'])) / 86400);
        if ($days >= 3) {
            $checks[] = ['warn', 'fa-clock', 'Waiting ' . $days . ' days'];
        }
    ?>
        <div class="vvro-claim">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="vvro-label">Requested by</div>
                    <div class="vvro-claim__name"><?php echo h($c['acct_name']); ?></div>
                    <div><a href="mailto:<?php echo h($c['acct_email']); ?>"><?php echo h($c['acct_email']); ?></a></div>
                    <div class="small text-muted mt-1"><?php echo h(implode(' · ', array_filter([$c['position'], $c['unit_name'], $c['orcid'] ? 'ORCID ' . $c['orcid'] : '']))); ?></div>
                    <div class="small text-muted">Submitted <?php echo h(date('j M Y, H:i', strtotime($c['created_at']))); ?> (<?php echo h(vvro_ago($c['created_at'])); ?>)</div>
                    <?php if (trim((string) $c['message']) !== ''): ?>
                        <div class="vvro-quote"><?php echo nl2br(h($c['message'])); ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="vvro-label">Wants to manage</div>
                    <?php if ($c['scholar_id']): ?>
                        <a class="fw-semibold" href="../research/scholar.php?p=<?php echo h(urlencode($c['scholar_slug'])); ?>" target="_blank"><?php echo h($c['scholar_name']); ?> <i class="fas fa-arrow-up-right-from-square small"></i></a>
                        <div class="small text-muted mb-3"><?php echo h(implode(' · ', array_filter([$c['scholar_position'], (int) $c['publications_count'] . ' publications']))); ?></div>
                    <?php else: ?>
                        <div class="fw-semibold">A new profile</div>
                        <div class="small text-muted mb-3">They are not listed yet.</div>
                    <?php endif; ?>
                    <ul class="vvro-checks">
                        <?php foreach ($checks as $ck): ?>
                            <li class="<?php echo h($ck[0]); ?>"><i class="fas <?php echo h($ck[1]); ?>"></i><span><?php echo h($ck[2]); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="col-lg-4">
                    <div class="vvro-label">Decision</div>
                    <form method="post" class="mb-2">
                        <?php echo vvu_csrf_field(); ?>
                        <input type="hidden" name="action" value="acct_approve">
                        <input type="hidden" name="back" value="claims">
                        <input type="hidden" name="claim_id" value="<?php echo (int) $c['id']; ?>">
                        <select name="scholar_id" class="form-select form-select-sm mb-2" title="Profile to link">
                            <option value="<?php echo (int) $c['scholar_id']; ?>">
                                <?php echo $c['scholar_id'] ? 'Link to ' . h($c['scholar_name']) . ' (as requested)' : 'Create a new profile (as requested)'; ?>
                            </option>
                            <?php if ($similar): ?>
                                <optgroup label="Similar names">
                                    <?php foreach ($similar as $sid => $pair): ?>
                                        <option value="<?php echo (int) $sid; ?>"><?php echo h($pair[1]['full_name'] . ($pair[1]['unit_name'] ? ' · ' . $pair[1]['unit_name'] : '')); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <optgroup label="Any other unclaimed profile">
                                <?php foreach ($linkable as $r): if ((int) $r['id'] === (int) $c['scholar_id'] || isset($similar[$r['id']])) { continue; } ?>
                                    <option value="<?php echo (int) $r['id']; ?>"><?php echo h($r['full_name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                        <input type="text" name="note" class="form-control form-control-sm mb-2" maxlength="500" placeholder="Note to the researcher (optional)">
                        <button class="btn btn-success vx-approve btn-sm w-100"><i class="fas fa-check me-1"></i> Approve</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Reject this claim? The researcher is told by email.');">
                        <?php echo vvu_csrf_field(); ?>
                        <input type="hidden" name="action" value="acct_reject">
                        <input type="hidden" name="back" value="claims">
                        <input type="hidden" name="claim_id" value="<?php echo (int) $c['id']; ?>">
                        <div class="input-group input-group-sm">
                            <input type="text" name="note" class="form-control" maxlength="500" list="vvroReasons" placeholder="Reason (shown to them)">
                            <button class="btn btn-outline-danger">Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php
/* ==========================================================================
   VIEW: researchers
   ========================================================================== */
elseif ($view === 'researchers'):
    $status = $_GET['status'] ?? '';
    $q      = trim((string) ($_GET['q'] ?? ''));
    $unit   = (int) ($_GET['unit'] ?? 0);
    $sort   = $_GET['sort'] ?? 'name';

    $units = [];
    foreach ($researchers as $r) {
        if ($r['unit_id']) { $units[$r['unit_id']] = $r['unit_name']; }
    }
    asort($units);

    $counts = ['' => count($researchers), 'claimed' => 0, 'pending' => 0, 'unclaimed' => 0, 'incomplete' => 0];
    foreach ($researchers as $r) {
        $counts[$r['state']]++;
        if ($r['complete'] < 60) { $counts['incomplete']++; }
    }

    $list = array_filter($researchers, function ($r) use ($status, $q, $unit) {
        if ($status === 'incomplete' ? $r['complete'] >= 60 : ($status !== '' && $r['state'] !== $status)) { return false; }
        if ($unit && (int) $r['unit_id'] !== $unit) { return false; }
        if ($q !== '' && mb_stripos($r['full_name'] . ' ' . $r['email'] . ' ' . $r['position'], $q) === false) { return false; }
        return true;
    });
    if ($sort === 'complete') {
        usort($list, function ($a, $b) { return $a['complete'] <=> $b['complete']; });
    } elseif ($sort === 'pubs') {
        usort($list, function ($a, $b) { return $b['publications_count'] <=> $a['publications_count']; });
    }

    $per   = 40;
    $pages = max(1, (int) ceil(count($list) / $per));
    $pg    = min($pages, max(1, (int) ($_GET['pg'] ?? 1)));
    $shown = array_slice(array_values($list), ($pg - 1) * $per, $per);
    $qs    = function (array $over = []) use ($status, $q, $unit, $sort) {
        return 'research_office.php?' . http_build_query(array_filter(array_merge(
            ['view' => 'researchers', 'status' => $status, 'q' => $q, 'unit' => $unit ?: '', 'sort' => $sort === 'name' ? '' : $sort], $over
        ), function ($v) { return $v !== '' && $v !== null; }));
    };
    $statusLabels = ['' => 'All', 'unclaimed' => 'Unclaimed', 'pending' => 'Claim pending', 'claimed' => 'Claimed', 'incomplete' => 'Under 60% complete'];
?>
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($statusLabels as $k => $label): ?>
                    <a class="btn btn-sm <?php echo $status === $k ? 'btn-primary' : 'btn-outline-secondary'; ?>" style="<?php echo $status === $k ? 'background:#1e3a8a;border-color:#1e3a8a' : ''; ?>"
                       href="<?php echo h($qs(['status' => $k, 'pg' => ''])); ?>"><?php echo h($label); ?> <span class="opacity-75">(<?php echo (int) $counts[$k]; ?>)</span></a>
                <?php endforeach; ?>
            </div>
            <form class="row g-2" method="get">
                <input type="hidden" name="view" value="researchers">
                <input type="hidden" name="status" value="<?php echo h($status); ?>">
                <div class="col-md-5"><input type="search" name="q" value="<?php echo h($q); ?>" class="form-control" placeholder="Search by name, email or position"></div>
                <div class="col-md-3">
                    <select name="unit" class="form-select">
                        <option value="">All faculties and departments</option>
                        <?php foreach ($units as $id => $name): ?>
                            <option value="<?php echo (int) $id; ?>" <?php echo $unit === (int) $id ? 'selected' : ''; ?>><?php echo h($name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sort" class="form-select">
                        <option value="name">Sort: name</option>
                        <option value="complete" <?php echo $sort === 'complete' ? 'selected' : ''; ?>>Least complete first</option>
                        <option value="pubs" <?php echo $sort === 'pubs' ? 'selected' : ''; ?>>Most publications</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill" style="background:#1e3a8a;border-color:#1e3a8a">Filter</button>
                    <a class="btn btn-outline-secondary" href="research_office.php?export=researchers" title="Download every researcher as a spreadsheet (CSV)"><i class="fas fa-download"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>Researcher</th><th>Faculty</th><th class="text-end">Pubs</th><th>Profile</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!$shown): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No researchers match.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($shown as $r): $link = vvro_claim_link($r['id']); ?>
                        <tr class="<?php echo $r['is_active'] ? '' : 'opacity-50'; ?>">
                            <td>
                                <div class="fw-semibold" style="color:#1e3a8a"><?php echo h($r['full_name']); ?><?php echo $r['is_active'] ? '' : ' <span class="badge bg-secondary">Hidden</span>'; ?></div>
                                <small class="text-muted"><?php echo h($r['position'] ?: ($r['email'] ?: '')); ?></small>
                            </td>
                            <td class="small"><?php echo h($r['unit_name'] ?: '—'); ?></td>
                            <td class="text-end"><?php echo number_format($r['publications_count']); ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2" title="<?php echo $r['missing'] ? 'Missing: ' . h(implode(', ', $r['missing'])) : 'Complete'; ?>">
                                    <div class="vvro-meter <?php echo $r['complete'] < 60 ? 'low' : ''; ?>"><i style="width:<?php echo (int) $r['complete']; ?>%"></i></div>
                                    <small class="text-muted"><?php echo (int) $r['complete']; ?>%</small>
                                </div>
                                <?php if ($r['missing']): ?><small class="text-muted">No <?php echo h(implode(', ', array_slice($r['missing'], 0, 3))); ?><?php echo count($r['missing']) > 3 ? '…' : ''; ?></small><?php endif; ?>
                            </td>
                            <td>
                                <span class="vvro-state vvro-state--<?php echo h($r['state']); ?>"><?php echo h(['claimed' => 'Claimed', 'pending' => 'Claim pending', 'unclaimed' => 'Unclaimed'][$r['state']]); ?></span>
                                <?php if ($r['state'] === 'claimed'): ?>
                                    <div class="small text-muted"><?php echo $r['acct_status'] === 'suspended' ? 'Suspended' : ($r['last_login_at'] ? 'Signed in ' . h(vvro_ago($r['last_login_at'])) : 'Not signed in yet'); ?></div>
                                <?php elseif ($r['invited_at']): ?>
                                    <div class="small text-muted">Invited <?php echo h(vvro_ago($r['invited_at'])); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="../research/scholar.php?p=<?php echo h(urlencode($r['slug'])); ?>" target="_blank" title="View public profile"><i class="fas fa-eye"></i></a>
                                <a class="btn btn-sm btn-outline-primary" href="manage_research.php?tab=scholars&amp;edit=<?php echo (int) $r['id']; ?>" title="Edit profile"><i class="fas fa-pen"></i></a>
                                <?php if ($r['state'] === 'unclaimed'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="<?php echo h($link); ?>" title="Copy the claim link to send yourself"><i class="fas fa-link"></i></button>
                                    <form method="post" class="d-inline">
                                        <?php echo vvu_csrf_field(); ?>
                                        <input type="hidden" name="action" value="office_invite">
                                        <input type="hidden" name="back" value="researchers">
                                        <input type="hidden" name="keep_status" value="<?php echo h($status); ?>">
                                        <input type="hidden" name="keep_q" value="<?php echo h($q); ?>">
                                        <input type="hidden" name="keep_unit" value="<?php echo $unit ?: ''; ?>">
                                        <input type="hidden" name="keep_pg" value="<?php echo (int) $pg; ?>">
                                        <input type="hidden" name="scholar_id" value="<?php echo (int) $r['id']; ?>">
                                        <button class="btn btn-sm btn-outline-success" <?php echo filter_var($r['email'], FILTER_VALIDATE_EMAIL) ? '' : 'disabled'; ?>
                                                title="<?php echo $r['email'] ? 'Email an invite to ' . h($r['email']) : 'No email on this profile'; ?>"
                                                onclick="return confirm('Email an invite to claim this profile?');"><i class="fas fa-paper-plane"></i></button>
                                    </form>
                                <?php elseif ($r['state'] === 'pending'): ?>
                                    <a class="btn btn-sm btn-warning" href="research_office.php?view=claims">Review</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted"><?php echo count($list); ?> researchers · page <?php echo $pg; ?> of <?php echo $pages; ?></small>
                <div class="btn-group">
                    <a class="btn btn-sm btn-outline-secondary <?php echo $pg <= 1 ? 'disabled' : ''; ?>" href="<?php echo h($qs(['pg' => $pg - 1])); ?>">Previous</a>
                    <a class="btn btn-sm btn-outline-secondary <?php echo $pg >= $pages ? 'disabled' : ''; ?>" href="<?php echo h($qs(['pg' => $pg + 1])); ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

<?php
/* ==========================================================================
   VIEW: accounts
   ========================================================================== */
elseif ($view === 'accounts'):
    $accounts = $pdo->query(
        "SELECT a.*, s.full_name AS scholar_name, s.slug AS scholar_slug
           FROM research_accounts a
           LEFT JOIN research_scholars s ON s.id = a.scholar_id
          ORDER BY FIELD(a.status, 'pending', 'active', 'suspended', 'rejected'), a.full_name"
    )->fetchAll(PDO::FETCH_ASSOC);
    $badge = ['pending' => 'vvro-state--pending', 'active' => 'vvro-state--claimed', 'suspended' => 'vvro-state--unclaimed', 'rejected' => 'vvro-state--unclaimed'];
?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Researcher</th><th>Profile</th><th>Status</th><th>Last sign-in</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php if (!$accounts): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No researcher accounts yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($accounts as $a): ?>
                        <tr>
                            <td><div class="fw-semibold"><?php echo h($a['full_name']); ?></div><small class="text-muted"><?php echo h($a['email']); ?></small></td>
                            <td><?php if ($a['scholar_id']): ?><a href="../research/scholar.php?p=<?php echo h(urlencode((string) $a['scholar_slug'])); ?>" target="_blank"><?php echo h($a['scholar_name']); ?></a><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                            <td><span class="vvro-state <?php echo $badge[$a['status']] ?? ''; ?>"><?php echo h(ucfirst($a['status'])); ?></span></td>
                            <td class="small text-muted"><?php echo $a['last_login_at'] ? h(date('j M Y, H:i', strtotime($a['last_login_at']))) : 'Never'; ?></td>
                            <td class="text-end text-nowrap">
                                <form method="post" class="d-inline">
                                    <?php echo vvu_csrf_field(); ?>
                                    <input type="hidden" name="back" value="accounts">
                                    <input type="hidden" name="account_id" value="<?php echo (int) $a['id']; ?>">
                                    <button class="btn btn-sm btn-outline-primary" name="action" value="acct_reset_link" title="Create a password reset link"><i class="fas fa-key"></i></button>
                                    <?php if ($a['status'] === 'active'): ?>
                                        <button class="btn btn-sm btn-outline-secondary" name="action" value="acct_suspend" title="Suspend" onclick="return confirm('Suspend this account? They will not be able to sign in.');"><i class="fas fa-ban"></i></button>
                                    <?php elseif ($a['status'] === 'suspended'): ?>
                                        <button class="btn btn-sm btn-outline-success" name="action" value="acct_activate" title="Re-activate"><i class="fas fa-rotate-left"></i></button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-danger" name="action" value="acct_delete" title="Delete the login (keeps the profile)" onclick="return confirm('Delete this login? The researcher profile and its publications are kept.');"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php
/* ==========================================================================
   VIEW: decided claims
   ========================================================================== */
elseif ($view === 'history'):
    $decided = $pdo->query(
        "SELECT c.*, a.full_name AS acct_name, a.email AS acct_email,
                s.full_name AS scholar_name, s.slug AS scholar_slug, au.full_name AS reviewer
           FROM research_claims c
           LEFT JOIN research_accounts a ON a.id = c.account_id
           LEFT JOIN research_scholars s ON s.id = c.scholar_id
           LEFT JOIN admin_users au ON au.id = c.reviewed_by
          WHERE c.status <> 'pending'
          ORDER BY c.reviewed_at DESC, c.id DESC LIMIT 200"
    )->fetchAll(PDO::FETCH_ASSOC);
?>
    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Decided</th><th>Requested by</th><th>Profile</th><th>Decision</th><th>By</th><th>Note</th></tr></thead>
                <tbody>
                    <?php if (!$decided): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No claims have been decided yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($decided as $d): ?>
                        <tr>
                            <td class="small text-nowrap"><?php echo $d['reviewed_at'] ? h(date('j M Y, H:i', strtotime($d['reviewed_at']))) : '—'; ?></td>
                            <td><div class="fw-semibold"><?php echo h($d['acct_name'] ?: '(account deleted)'); ?></div><small class="text-muted"><?php echo h($d['acct_email']); ?></small></td>
                            <td><?php if ($d['scholar_slug']): ?><a href="../research/scholar.php?p=<?php echo h(urlencode($d['scholar_slug'])); ?>" target="_blank"><?php echo h($d['scholar_name']); ?></a><?php else: ?><span class="text-muted">New profile</span><?php endif; ?></td>
                            <td><span class="vvro-state <?php echo $d['status'] === 'approved' ? 'vvro-state--claimed' : 'vvro-state--unclaimed'; ?>"><?php echo h(ucfirst($d['status'])); ?></span></td>
                            <td class="small"><?php echo h($d['reviewer'] ?: '—'); ?></td>
                            <td class="small text-muted"><?php echo h($d['admin_note'] ?: ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php
/* ==========================================================================
   VIEW: activity
   ========================================================================== */
elseif ($view === 'activity'):
    $activity = $pdo->query(
        "SELECT l.*, a.full_name AS acct_name, s.full_name AS scholar_name, s.slug AS scholar_slug
           FROM research_activity l
           LEFT JOIN research_accounts a ON a.id = l.account_id
           LEFT JOIN research_scholars s ON s.id = l.scholar_id
          WHERE l.action <> 'signed_in'
          ORDER BY l.id DESC LIMIT 150"
    )->fetchAll(PDO::FETCH_ASSOC);
?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th class="ps-3">When</th><th>Who</th><th>What</th></tr></thead>
                <tbody>
                    <?php if (!$activity): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No activity yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($activity as $l): ?>
                        <tr>
                            <td class="small text-muted text-nowrap ps-3"><?php echo h(date('j M Y, H:i', strtotime($l['created_at']))); ?></td>
                            <td class="small fw-semibold"><?php echo h($l['acct_name'] ?: ($l['scholar_name'] ?: 'Research Office')); ?></td>
                            <td class="small"><?php echo h(ucfirst(str_replace('_', ' ', $l['action']))); ?><?php if ($l['detail']): ?> <span class="text-muted">· <?php echo h(mb_substr($l['detail'], 0, 160)); ?></span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php
/* ==========================================================================
   VIEW: settings
   ========================================================================== */
else:
    $team = [];
    if (vvu_admin_roles_ready($pdo)) {
        $team = $pdo->query("SELECT full_name, username, email, last_login_at FROM admin_users WHERE role = 'research' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
    }
?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Sign-up rules</h5></div>
                <div class="card-body">
                    <form method="post">
                        <?php echo vvu_csrf_field(); ?>
                        <input type="hidden" name="action" value="acct_settings">
                        <input type="hidden" name="back" value="settings">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Who can sign up</label>
                            <input type="text" name="claim_email_domains" class="form-control" value="<?php echo h(implode(', ', ra_domains($pdo))); ?>">
                            <small class="text-muted">Email domains, comma-separated. Only these addresses can ask to claim a profile.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email new claims to</label>
                            <input type="email" name="claim_notify_email" class="form-control" value="<?php echo h(r_set($pdo, 'claim_notify_email', '')); ?>"
                                   placeholder="<?php echo h(r_set($pdo, 'contact_email', 'research@vvu.edu.gh')); ?>">
                            <small class="text-muted">Leave empty to use the portal’s contact email. Needs working email on the server.</small>
                        </div>
                        <button class="btn btn-primary" style="background:#1e3a8a;border-color:#1e3a8a">Save</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Who has Research Office access</h5></div>
                <div class="card-body">
                    <p class="text-muted small">These admin users can review claims, manage every researcher and edit the Research Portal. They cannot open any other part of the admin panel. Administrators can do all of this too.</p>
                    <?php if (!$team): ?>
                        <p class="mb-3">No one has the Research Office role yet.</p>
                    <?php else: ?>
                        <ul class="list-group mb-3">
                            <?php foreach ($team as $t): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><span class="fw-semibold"><?php echo h($t['full_name'] ?: $t['username']); ?></span><br><small class="text-muted"><?php echo h($t['email']); ?></small></span>
                                    <small class="text-muted"><?php echo $t['last_login_at'] ? 'Signed in ' . h(vvro_ago($t['last_login_at'])) : 'Not signed in yet'; ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($isFull): ?>
                        <a class="btn btn-outline-primary" href="manage_users.php">Give someone access</a>
                        <p class="small text-muted mt-2 mb-0">In Manage Admin Users, create or edit a user and set <strong>Access</strong> to <em>Research Office</em>.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

        </section>
    </div>

</div>
</main>

<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy], [data-copy-from]');
    if (!b) { return; }
    var text = b.dataset.copy || (document.querySelector(b.dataset.copyFrom) || {}).value || '';
    var done = function () { var t = b.innerHTML; b.innerHTML = '<i class="fas fa-check"></i>'; setTimeout(function () { b.innerHTML = t; }, 1400); };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
    } else {
        window.prompt('Copy this link:', text);
    }
});
</script>

<?php include 'footer.php'; ?>
