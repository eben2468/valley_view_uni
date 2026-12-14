<?php
/**
 * Admin dashboard. Every figure here is read from the database; nothing is
 * illustrative. Styled by admin-theme.css (section 5).
 */
include 'header.php';
include 'sidebar.php';
require_once('../includes/db_connect.php');

/** A single number, or null when the table is missing on this server. */
function vx_count(PDO $pdo, string $sql)
{
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (PDOException $e) {
        return null;
    }
}

/** Rows, or [] when the table is missing. */
function vx_rows(PDO $pdo, string $sql): array
{
    try {
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$n = function ($v) { return $v === null ? '—' : number_format($v); };

// ── Figures ──
$programs        = vx_count($pdo, "SELECT COUNT(*) FROM academic_programs");
$programsActive  = vx_count($pdo, "SELECT COUNT(*) FROM academic_programs WHERE is_active = 1");
$news            = vx_count($pdo, "SELECT COUNT(*) FROM news_articles");
$newsPublished   = vx_count($pdo, "SELECT COUNT(*) FROM news_articles WHERE status = 'published'");
$people          = vx_count($pdo, "SELECT COUNT(*) FROM directory WHERE is_active = 1");
$enquiries       = vx_count($pdo, "SELECT COUNT(*) FROM contact_messages");
$enquiriesWeek   = vx_count($pdo, "SELECT COUNT(*) FROM contact_messages WHERE created_at >= NOW() - INTERVAL 7 DAY");
$researchers     = vx_count($pdo, "SELECT COUNT(*) FROM research_scholars WHERE is_active = 1 AND merged_into IS NULL");
$publications    = vx_count($pdo, "SELECT COUNT(*) FROM research_publications WHERE is_active = 1");
$claims          = vvu_research_pending_claims($pdo);
$albums          = vx_count($pdo, "SELECT COUNT(*) FROM gallery_albums");
$adminPages      = vx_count($pdo, "SELECT COUNT(*) FROM administration_pages");
$sliders         = vx_count($pdo, "SELECT COUNT(*) FROM homepage_sliders");
$faqs            = vx_count($pdo, "SELECT COUNT(*) FROM faqs WHERE is_active = 1");
$categoriesCount = vx_count($pdo, "SELECT COUNT(*) FROM program_categories");
$adminUsers      = vx_count($pdo, "SELECT COUNT(*) FROM admin_users");


// ── Lists ──
$recentEnquiries = vx_rows($pdo, "SELECT name, email, inquiry_type, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5");
$recentNews      = vx_rows($pdo, "SELECT id, title, category, status, COALESCE(publish_date, created_at) AS shown_at FROM news_articles ORDER BY COALESCE(publish_date, created_at) DESC LIMIT 5");
$recentPrograms  = vx_rows($pdo, "SELECT ap.title, ap.duration, ap.is_active, pc.name AS category_name FROM academic_programs ap LEFT JOIN program_categories pc ON pc.id = ap.category_id ORDER BY ap.id DESC LIMIT 5");
$byCategory      = vx_rows($pdo, "SELECT pc.name, COUNT(ap.id) AS cnt FROM program_categories pc LEFT JOIN academic_programs ap ON ap.category_id = pc.id GROUP BY pc.id, pc.name ORDER BY cnt DESC");
$catPeak         = $byCategory ? max(1, max(array_column($byCategory, 'cnt'))) : 1;

// ── Greeting ──
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$firstName = explode(' ', trim($adminName))[0] ?: 'there';
$hour = (int) date('H');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// ── Quick actions the signed-in admin may open ──
$actions = array_filter([
    ['edit_news_article.php?action=add', 'Write a news article', 'Publish to News & Events'],
    ['manage_homepage_content.php', 'Edit the homepage', 'Sliders, sections and highlights'],
    ['manage_programs.php', 'Update programmes', 'Courses, durations and details'],
    ['manage_directory.php', 'Staff & faculty', 'Profiles in the directory'],
    ['manage_gallery.php', 'Add photos', 'Albums in the photo gallery'],
    ['research_office.php', 'Research Office', $claims ? $claims . ' claim' . ($claims > 1 ? 's' : '') . ' waiting' : 'Profile claims and researchers'],
    ['manage_navigation.php', 'Website menu', 'Links in the main navigation'],
    ['manage_faqs.php', 'FAQs', 'Questions and answers'],
], function ($a) use ($pdo) { return vvu_admin_may_open($pdo, strtok($a[0], '?')); });
?>

<main class="main-content">
<div class="vx-dash">

    <!-- Welcome -->
    <section class="vx-hero">
        <div>
            <span class="vx-hero__date"><?php echo $e(date('l, j F Y')); ?></span>
            <h1><?php echo $e($greeting . ', ' . $firstName); ?></h1>
            <p>Here is what is on the Valley View University website today. Pick up where you left off, or start something new.</p>
        </div>
        <div class="vx-hero__actions">
            <a class="btn btn-light" href="edit_news_article.php?action=add"><i class="fas fa-plus me-1"></i> New article</a>
            <a class="btn btn-ghost" href="../" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square me-1"></i> View website</a>
        </div>
    </section>

    <!-- Key figures -->
    <section class="vx-stats" aria-label="Key figures">
        <a class="vx-stat" href="manage_programs.php">
            <span class="vx-stat__label">Programmes</span>
            <span class="vx-stat__value"><?php echo $n($programs); ?></span>
            <span class="vx-stat__sub"><?php echo $n($programsActive); ?> shown on the website</span>
        </a>
        <a class="vx-stat" href="manage_news.php">
            <span class="vx-stat__label">News &amp; events</span>
            <span class="vx-stat__value"><?php echo $n($news); ?></span>
            <span class="vx-stat__sub"><?php echo $n($newsPublished); ?> published</span>
        </a>
        <a class="vx-stat" href="manage_directory.php">
            <span class="vx-stat__label">Staff &amp; faculty</span>
            <span class="vx-stat__value"><?php echo $n($people); ?></span>
            <span class="vx-stat__sub">Profiles in the directory</span>
        </a>
        <a class="vx-stat <?php echo $claims ? 'vx-stat--alert' : ''; ?>" href="research_office.php">
            <span class="vx-stat__label">Researchers</span>
            <span class="vx-stat__value"><?php echo $n($researchers); ?></span>
            <span class="vx-stat__sub"><?php echo $n($publications); ?> publications<?php echo $claims ? ' · ' . (int) $claims . ' claim' . ($claims > 1 ? 's' : '') . ' waiting' : ''; ?></span>
        </a>
    </section>

    <div class="vx-grid">
        <!-- Quick actions -->
        <section class="vx-panel vx-col-7">
            <header class="vx-panel__head">
                <h2>Quick actions</h2>
                <small>Common tasks</small>
            </header>
            <div class="vx-panel__body">
                <div class="vx-actions">
                    <?php foreach ($actions as $a): ?>
                        <a class="vx-action" href="<?php echo $e($a[0]); ?>">
                            <span><strong><?php echo $e($a[1]); ?></strong><small><?php echo $e($a[2]); ?></small></span>
                            <em aria-hidden="true">&rarr;</em>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Enquiries -->
        <section class="vx-panel vx-col-5">
            <header class="vx-panel__head">
                <h2>Recent enquiries</h2>
                <small><?php echo $n($enquiries); ?> in total<?php echo $enquiriesWeek ? ' · ' . (int) $enquiriesWeek . ' this week' : ''; ?></small>
            </header>
            <div class="vx-panel__body">
                <?php if (!$recentEnquiries): ?>
                    <p class="vx-empty">No enquiries yet. Messages sent from the contact form appear here.</p>
                <?php else: ?>
                    <ul class="vx-list">
                        <?php foreach ($recentEnquiries as $m):
                            $parts = preg_split('/\s+/', trim((string) $m['name'])) ?: ['?'];
                            $ini = strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
                        ?>
                            <li>
                                <span class="vx-initials"><?php echo $e($ini); ?></span>
                                <span class="vx-list__main">
                                    <span class="vx-list__title"><?php echo $e($m['name']); ?></span>
                                    <span class="vx-list__meta"><?php echo $e(trim(($m['inquiry_type'] ?: 'General') . ' · ' . $m['email'], ' ·')); ?></span>
                                </span>
                                <span class="vx-list__side"><?php echo $e(date('j M', strtotime($m['created_at']))); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="vx-grid">
        <!-- Latest news -->
        <section class="vx-panel vx-col-7">
            <header class="vx-panel__head">
                <h2>Latest news &amp; events</h2>
                <a class="vx-link" href="manage_news.php">Manage news &rarr;</a>
            </header>
            <div class="vx-panel__body">
                <?php if (!$recentNews): ?>
                    <p class="vx-empty">No articles yet.</p>
                <?php else: ?>
                    <ul class="vx-list">
                        <?php foreach ($recentNews as $a): $ts = strtotime($a['shown_at']); ?>
                            <li>
                                <span class="vx-datebox"><b><?php echo date('j', $ts); ?></b><span><?php echo date('M', $ts); ?></span></span>
                                <span class="vx-list__main">
                                    <a class="vx-list__title" href="edit_news_article.php?id=<?php echo (int) $a['id']; ?>" style="color:inherit;text-decoration:none"><?php echo $e($a['title']); ?></a>
                                    <span class="vx-list__meta"><?php echo $e(ucfirst((string) $a['category']) . ' · ' . date('Y', $ts)); ?></span>
                                </span>
                                <span class="vx-pill <?php echo $a['status'] === 'published' ? 'vx-pill--on' : 'vx-pill--gold'; ?>"><?php echo $e(ucfirst((string) $a['status'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <!-- Programmes by category -->
        <section class="vx-panel vx-col-5">
            <header class="vx-panel__head">
                <h2>Programmes by category</h2>
                <a class="vx-link" href="manage_programs.php">All programmes &rarr;</a>
            </header>
            <div class="vx-panel__body">
                <?php if (!$byCategory): ?>
                    <p class="vx-empty">No categories yet.</p>
                <?php else: ?>
                    <div class="vx-bars">
                        <?php foreach ($byCategory as $c): ?>
                            <div>
                                <div class="vx-bar__row"><span><?php echo $e($c['name']); ?></span><b><?php echo (int) $c['cnt']; ?></b></div>
                                <div class="vx-bar__track"><i style="width:<?php echo round($c['cnt'] / $catPeak * 100); ?>%"></i></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="vx-grid">
        <!-- Recently added programmes -->
        <section class="vx-panel vx-col-6">
            <header class="vx-panel__head">
                <h2>Recently added programmes</h2>
                <a class="vx-link" href="manage_programs.php">View all &rarr;</a>
            </header>
            <div class="vx-panel__body">
                <?php if (!$recentPrograms): ?>
                    <p class="vx-empty">No programmes yet.</p>
                <?php else: ?>
                    <ul class="vx-list">
                        <?php foreach ($recentPrograms as $p): ?>
                            <li>
                                <span class="vx-list__main">
                                    <span class="vx-list__title"><?php echo $e($p['title']); ?></span>
                                    <span class="vx-list__meta"><?php echo $e(trim(($p['category_name'] ?? 'Uncategorised') . ' · ' . $p['duration'], ' ·')); ?></span>
                                </span>
                                <span class="vx-pill <?php echo $p['is_active'] ? 'vx-pill--on' : 'vx-pill--off'; ?>"><?php echo $p['is_active'] ? 'Live' : 'Hidden'; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <!-- Content at a glance -->
        <section class="vx-panel vx-col-3">
            <header class="vx-panel__head"><h2>Content</h2></header>
            <div class="vx-panel__body">
                <ul class="vx-kv">
                    <li><span>Administration pages</span><b><?php echo $n($adminPages); ?></b></li>
                    <li><span>Programme categories</span><b><?php echo $n($categoriesCount); ?></b></li>
                    <li><span>Homepage slides</span><b><?php echo $n($sliders); ?></b></li>
                    <li><span>Gallery albums</span><b><?php echo $n($albums); ?></b></li>
                    <li><span>FAQs</span><b><?php echo $n($faqs); ?></b></li>
                </ul>
            </div>
        </section>

        <!-- System -->
        <section class="vx-panel vx-col-3">
            <header class="vx-panel__head"><h2>System</h2></header>
            <div class="vx-panel__body">
                <ul class="vx-kv">
                    <li><span>Signed in as</span><b><?php echo $e($adminName); ?></b></li>
                    <li><span>Admin users</span><b><?php echo $n($adminUsers); ?></b></li>
                    <li><span>PHP</span><b><?php echo $e(PHP_VERSION); ?></b></li>
                    <li><span>Database</span><b><?php echo $e(preg_replace('/-.*$/', '', (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION))); ?></b></li>
                    <li><span>Server time</span><b><?php echo $e(date('H:i')); ?></b></li>
                </ul>
            </div>
        </section>
    </div>

</div>
</main>

<?php include 'footer.php'; ?>
