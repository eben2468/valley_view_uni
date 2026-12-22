<?php
require_once 'includes/db_connect.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$id) {
    header("Location: faculty_encyclopedia.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM directory WHERE id = ?");
$stmt->execute([$id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    header("Location: index.php");
    exit();
}

$page_title = $profile['name'] . " - Valley View University";
include 'includes/header.php';

require_once __DIR__ . '/includes/directory_helper.php';

// Fill empty details from the leadership pages and the Research Portal.
$profile = vvu_dir_enrich($profile, $pdo);

$e        = fn($v) => htmlspecialchars(strip_tags((string) $v), ENT_QUOTES, 'UTF-8');
$rich     = fn($v, $extra = '') => strip_tags((string) $v, '<p><br><strong><b><em><i><u><ul><ol><li><a>' . $extra);
$isFaculty = $profile['type'] === 'faculty';
$listPage  = $isFaculty ? 'faculty_encyclopedia.php' : 'staff_encyclopedia.php';
$listName  = $isFaculty ? 'Faculty Encyclopedia' : 'Staff Encyclopedia';
$name      = strip_tags((string) $profile['name']);
$jobTitle  = strip_tags((string) $profile['job_title']);
$photo     = vvu_dir_image($profile['image_url'] ?? '');
$role      = vvu_dir_primary_role($jobTitle);
$lead      = vvu_dir_leadership($jobTitle);
[$rankLabel] = vvu_dir_rank($jobTitle, $isFaculty ? 'faculty' : 'staff');
$unit      = trim(strip_tags((string) ($profile['faculty_group'] ?? '')));
$dept      = trim(strip_tags((string) $profile['department']));
$email     = trim(strip_tags((string) $profile['email']));
$phone     = trim(strip_tags((string) $profile['phone']));
$office    = trim(strip_tags((string) $profile['office_location']));
$status    = trim(strip_tags((string) ($profile['employment_status'] ?: 'Full-time')));
$bio       = trim(strip_tags((string) $profile['bio'])) !== '' ? $profile['bio'] : '';

// The same person on the Research Portal: only an exact, unique name match.
$scholar = null;
try {
    $plain = trim(preg_replace('/^((prof|dr|rev|mr|mrs|ms|pastor)\.?\s+)+/i', '', $name));
    $st = $pdo->prepare("SELECT s.slug, (SELECT COUNT(*) FROM research_publication_authors a JOIN research_publications p ON p.id = a.publication_id AND p.is_active = 1 WHERE a.scholar_id = s.id) AS pubs
                         FROM research_scholars s WHERE s.is_active = 1 AND LOWER(TRIM(s.full_name)) = LOWER(?) LIMIT 2");
    $st->execute([$plain]);
    $found = $st->fetchAll(PDO::FETCH_ASSOC);
    if (count($found) === 1) {
        $scholar = $found[0];
    }
} catch (PDOException $ex) {
    $scholar = null;
}
// Switched off for this person in the admin (Staff & Faculty → edit → "Show research card").
if (isset($profile['show_research']) && (int) $profile['show_research'] === 0) {
    $scholar = null;
}

// The same person's other record (someone listed as both faculty and staff).
$twins = [];
try {
    [$myKey] = vvu_dir_name_keys($name);
    $words = preg_split('/\s+/', $myKey);
    $st = $pdo->prepare("SELECT id, type, name, job_title FROM directory WHERE id <> ? AND type <> ? AND name LIKE ? AND (is_active = 1 OR is_active IS NULL)");
    $st->execute([$profile['id'], $profile['type'], '%' . end($words) . '%']);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
        if ($myKey !== '' && vvu_dir_name_keys((string) $t['name'])[0] === $myKey) {
            $twins[] = $t;
        }
    }
} catch (PDOException $ex) {
    $twins = [];
}

// Colleagues: same department, otherwise the same faculty or category.
$colleagues = [];
try {
    $field = $dept !== '' ? 'department' : ($unit !== '' ? 'faculty_group' : '');
    if ($field !== '') {
        $st = $pdo->prepare("SELECT id, name, job_title, image_url FROM directory
                             WHERE $field = ? AND id <> ? AND (is_active = 1 OR is_active IS NULL)
                             ORDER BY sort_order ASC, name ASC LIMIT 6");
        $st->execute([$field === 'department' ? $profile['department'] : $profile['faculty_group'], $profile['id']]);
        $colleagues = $st->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $ex) {
    $colleagues = [];
}

$sections = array_filter([
    'Education'          => trim(strip_tags((string) $profile['education'])) !== '' ? $rich($profile['education']) : '',
    'Research Interests' => trim(strip_tags((string) $profile['research_interests'])) !== '' ? $rich($profile['research_interests']) : '',
    'Key Publications'   => trim(strip_tags((string) $profile['publications'])) !== '' ? $rich($profile['publications']) : '',
]);
?>

<style>
    /* Profile page: a navy banner with the photo and name, then the story on
       white cards with contact details beside it. Sizes in px (the theme sets
       html to 10px). */
    .pf {
        --pf-navy: #172554;
        --pf-blue: #1e3a8a;
        --pf-gold: #fbbf24;
        --pf-ink: #0f172a;
        --pf-text: #475569;
        --pf-muted: #64748b;
        --pf-line: #e5e9f2;
        background: #f6f7fb;
        padding-bottom: 72px;
        font-family: 'Open Sans', system-ui, sans-serif;
    }
    .pf-wrap { width: 100%; max-width: 1180px; margin: 0 auto; padding: 0 20px; }

    /* Banner */
    .pf-hero {
        position: relative;
        overflow: hidden;
        isolation: isolate;
        padding: 30px 0 180px;
        background: linear-gradient(110deg, #0f1b46 0%, #14235a 30%, #2c4fb0 100%);
        color: #fff;
    }
    .pf-hero::before, .pf-hero::after {
        content: "";
        position: absolute;
        z-index: -1;
        border-radius: 50%;
        border: 1.5px solid #fff;
        opacity: .09;
    }
    .pf-hero::before { width: 620px; height: 620px; right: -180px; top: -260px; }
    .pf-hero::after  { width: 380px; height: 380px; right: -60px; top: -140px; }
    .pf-crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px; }
    .pf-crumbs a, .pf-crumbs b { color: rgba(255, 255, 255, .72) !important; font-weight: 400; text-decoration: none; }
    .pf-crumbs a:hover { color: #fff !important; }
    .pf-crumbs i { font-style: normal; color: rgba(255, 255, 255, .4); }
    .pf-crumbs b { color: #fff !important; font-weight: 500; }

    /* The card that overlaps the banner */
    .pf-head {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: 220px 1fr;
        gap: 36px;
        align-items: end;
        margin-top: -92px;
        padding: 0 36px 32px;
        border-radius: 26px;
        background: #fff;
        box-shadow: 0 30px 60px -40px rgba(15, 23, 42, .45);
    }
    .pf-photo {
        position: relative;
        width: 220px;
        aspect-ratio: 4 / 5;
        margin-top: -54px;
        border-radius: 22px;
        overflow: hidden;
        border: 6px solid #fff;
        background: linear-gradient(140deg, #14235a, #3f6fd8);
        box-shadow: 0 24px 40px -24px rgba(15, 23, 42, .6);
    }
    .pf-photo img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .pf-mono {
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
        font-family: var(--vvu-title-font);
        font-size: 64px;
        font-weight: 500;
        letter-spacing: .04em;
        color: #fff;
    }
    .pf-mono::before, .pf-mono::after {
        content: "";
        position: absolute;
        border-radius: 50%;
        border: 1.5px solid #fff;
        opacity: .14;
    }
    .pf-mono::before { width: 220px; height: 220px; right: -90px; bottom: -90px; }
    .pf-mono::after  { width: 130px; height: 130px; right: -40px; bottom: -40px; }

    .pf-id { padding-top: 30px; min-width: 0; }
    .pf-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .pf-tag {
        display: inline-block;
        padding: 5px 13px;
        border-radius: 999px;
        background: #eef2fa;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.4;
        color: var(--pf-blue);
    }
    .pf-tag--gold { background: #fff4d6; color: #8a5a00; }
    .pf-scope .pf-name {
        margin: 0;
        font-family: var(--vvu-title-font) !important;
        font-size: clamp(28px, 3.4vw, 40px);
        font-weight: 500 !important;
        line-height: 1.15;
        color: var(--pf-navy);
        text-transform: none;
    }
    .pf-role { margin: 10px 0 0; font-size: 16px; font-weight: 500; color: #b45309; }
    .pf-where { margin: 6px 0 0; font-size: 14.5px; font-weight: 400; color: var(--pf-muted); }
    .pf-also { display: inline-block; margin: 12px 0 0; padding: 7px 14px; border-radius: 12px; background: #fff7e6; font-size: 13.5px; font-weight: 500; color: #8a5a00; }
    .pf-also a { margin-left: 4px; color: var(--pf-blue) !important; font-weight: 600; text-decoration: none; }
    .pf-also a:hover { text-decoration: underline; }
    .pf-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
    .pf-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 999px;
        border: 1.5px solid var(--pf-navy);
        font-size: 13.5px;
        font-weight: 500;
        line-height: 1.3;
        color: var(--pf-navy) !important;
        text-decoration: none !important;
        transition: background .25s ease, color .25s ease, border-color .25s ease;
    }
    .pf-btn:hover { background: var(--pf-navy); color: #fff !important; }
    .pf-btn--solid { background: var(--pf-navy); color: #fff !important; }
    .pf-btn--solid:hover { background: var(--pf-blue); border-color: var(--pf-blue); }
    .pf-btn--gold { background: var(--pf-gold); border-color: var(--pf-gold); color: var(--pf-navy) !important; }
    .pf-btn--gold:hover { background: #f59e0b; border-color: #f59e0b; color: var(--pf-navy) !important; }

    /* Body */
    .pf-body { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 26px; margin-top: 28px; align-items: start; }
    .pf-card {
        padding: 30px 32px;
        border-radius: 22px;
        background: #fff;
        border: 1px solid var(--pf-line);
        box-shadow: 0 14px 30px -28px rgba(15, 23, 42, .45);
    }
    .pf-card + .pf-card { margin-top: 20px; }
    .pf-scope .pf-h {
        display: flex;
        align-items: center;
        gap: 14px;
        margin: 0 0 16px;
        font-family: var(--vvu-title-font) !important;
        font-size: 21px;
        font-weight: 500 !important;
        line-height: 1.2;
        color: var(--pf-navy);
    }
    .pf-h::after { content: ""; flex: 1; height: 1px; background: var(--pf-line); }
    .pf-text { font-size: 15px; font-weight: 400; line-height: 1.8; color: var(--pf-text); }
    .pf-text p { margin: 0 0 14px; }
    .pf-text p:last-child { margin-bottom: 0; }
    .pf-text ul, .pf-text ol { margin: 0 0 14px; padding-left: 20px; }
    .pf-text ul li { list-style: disc; margin-bottom: 6px; }
    .pf-text ol li { list-style: decimal; margin-bottom: 6px; }
    .pf-text strong, .pf-text b { font-weight: 600; color: var(--pf-ink); }
    .pf-text a { color: var(--pf-blue); text-decoration: underline; }
    .pf-quiet { font-size: 15px; line-height: 1.75; color: var(--pf-muted); }
    .pf-quiet a { color: var(--pf-blue); font-weight: 500; }

    /* Side: details and contact */
    .pf-side { position: sticky; top: 110px; }
    .pf-facts { margin: 0; }
    .pf-facts div { padding: 13px 0; border-bottom: 1px solid #eef1f6; }
    .pf-facts div:first-child { padding-top: 0; }
    .pf-facts div:last-child { border-bottom: 0; padding-bottom: 0; }
    .pf-facts dt { margin-bottom: 3px; font-size: 11px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: #b45309; }
    .pf-facts dd { margin: 0; font-size: 14.5px; font-weight: 400; line-height: 1.5; color: var(--pf-ink); word-break: break-word; }
    .pf-facts dd a { color: var(--pf-blue); text-decoration: none; }
    .pf-facts dd a:hover { text-decoration: underline; }
    .pf-live { display: inline-flex; align-items: center; gap: 8px; }
    .pf-live::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #16a34a; box-shadow: 0 0 0 4px rgba(22, 163, 74, .14); }

    /* Research portal tile */
    .pf-research {
        position: relative;
        overflow: hidden;
        isolation: isolate;
        border: 0;
        background: linear-gradient(110deg, #07504e 0%, #07504e 25%, #1fae94 100%);
        color: #fff;
    }
    .pf-research::after {
        content: "";
        position: absolute;
        z-index: -1;
        right: -60px;
        top: -60px;
        width: 170px;
        height: 170px;
        border-radius: 50%;
        border: 1.5px solid #fff;
        opacity: .16;
    }
    .pf-research .pf-h { color: #fff; }
    .pf-research .pf-h::after { background: rgba(255, 255, 255, .22); }
    .pf-research-num { font-family: var(--vvu-title-font); font-size: 38px; font-weight: 500; line-height: 1; }
    .pf-research-txt { margin: 6px 0 18px; font-size: 13.5px; color: rgba(255, 255, 255, .88); }
    .pf-research .pf-btn { border-color: #fff; background: #fff; color: #07504e !important; }
    .pf-research .pf-btn:hover { background: var(--pf-gold); border-color: var(--pf-gold); color: var(--pf-navy) !important; }

    /* Colleagues */
    .pf-more { margin-top: 46px; }
    .pf-scope .pf-more-h {
        margin: 0 0 18px;
        font-family: var(--vvu-title-font) !important;
        font-size: 24px;
        font-weight: 500 !important;
        color: var(--pf-navy);
    }
    .pf-peers { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 16px; }
    .pf-peer {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        padding: 20px 14px 18px;
        border-radius: 18px;
        background: #fff;
        border: 1px solid var(--pf-line);
        text-align: center;
        text-decoration: none !important;
        transition: transform .3s ease, box-shadow .3s ease;
    }
    .pf-peer:hover { transform: translateY(-4px); box-shadow: 0 20px 34px -26px rgba(15, 23, 42, .55); }
    .pf-peer-pic {
        position: relative;
        width: 76px;
        height: 76px;
        margin-bottom: 10px;
        border-radius: 50%;
        overflow: hidden;
        display: grid;
        place-items: center;
        background: linear-gradient(140deg, #14235a, #3f6fd8);
        font-family: var(--vvu-title-font);
        font-size: 24px;
        font-weight: 500;
        color: #fff;
    }
    .pf-peer-pic img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .pf-peer-name { font-size: 14px; font-weight: 600; line-height: 1.3; color: var(--pf-ink); }
    .pf-peer-role { font-size: 12px; font-weight: 400; line-height: 1.35; color: var(--pf-muted); }

    @media (max-width: 991px) {
        .pf-body { grid-template-columns: 1fr; }
        .pf-side { position: static; }
    }
    @media (max-width: 767px) {
        .pf-hero { padding: 22px 0 190px; }
        .pf-head { grid-template-columns: 1fr; gap: 0; justify-items: center; padding: 0 22px 26px; text-align: center; }
        .pf-photo { width: 180px; margin-top: -70px; }
        .pf-mono { font-size: 52px; }
        .pf-id { padding-top: 20px; }
        .pf-tags, .pf-actions { justify-content: center; }
        .pf-card { padding: 24px 22px; }
        .pf-peers { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pf-btn, .pf-peer { transition: none !important; }
        .pf-peer:hover { transform: none; }
    }
</style>

<main class="pf pf-scope">
    <section class="pf-hero">
        <div class="pf-wrap">
            <div class="pf-crumbs" role="navigation" aria-label="Breadcrumb">
                <a href="index.php">Home</a><i>/</i>
                <a href="<?php echo $listPage; ?>"><?php echo $listName; ?></a><i>/</i>
                <b><?php echo $e($name); ?></b>
            </div>
        </div>
    </section>

    <div class="pf-wrap">
        <header class="pf-head">
            <div class="pf-photo">
                <?php if ($photo !== ''): ?>
                <img src="<?php echo $e($photo); ?>" alt="<?php echo $e($name); ?>">
                <?php else: ?>
                <div class="pf-mono" aria-hidden="true"><?php echo $e(vvu_dir_initials($name)); ?></div>
                <?php endif; ?>
            </div>
            <div class="pf-id">
                <div class="pf-tags">
                    <em class="pf-tag" style="font-style:normal"><?php echo $isFaculty ? 'Faculty' : 'Staff'; ?> &middot; <?php echo $e($rankLabel); ?></em>
                    <?php if ($lead !== '' && $lead !== $role): ?>
                    <em class="pf-tag pf-tag--gold" style="font-style:normal"><?php echo $e($lead); ?></em>
                    <?php endif; ?>
                </div>
                <h1 class="pf-name"><?php echo $e($name); ?></h1>
                <?php if ($role !== ''): ?><p class="pf-role"><?php echo $e($role); ?></p><?php endif; ?>
                <?php foreach ($twins as $t): ?>
                <p class="pf-also">Also <?php echo $e(vvu_dir_primary_role((string) $t['job_title']) ?: ($t['type'] === 'faculty' ? 'a faculty member' : 'a member of staff')); ?> &middot; <a href="profile.php?id=<?php echo (int) $t['id']; ?>">See <?php echo $t['type'] === 'faculty' ? 'faculty' : 'staff'; ?> profile &rarr;</a></p>
                <?php endforeach; ?>
                <?php if ($dept !== '' || $unit !== ''): ?>
                <p class="pf-where"><?php echo $e(implode(' · ', array_unique(array_filter([$dept, $unit])))); ?></p>
                <?php endif; ?>
                <div class="pf-actions">
                    <?php if ($email !== ''): ?><a class="pf-btn pf-btn--solid" href="mailto:<?php echo $e($email); ?>">Send an email</a><?php endif; ?>
                    <?php if ($phone !== ''): ?><a class="pf-btn" href="tel:<?php echo $e(preg_replace('/[^0-9+]/', '', $phone)); ?>">Call</a><?php endif; ?>
                    <?php if ($scholar): ?><a class="pf-btn pf-btn--gold" href="research/scholar.php?p=<?php echo rawurlencode($scholar['slug']); ?>">Research profile</a><?php endif; ?>
                    <a class="pf-btn" href="<?php echo $listPage; ?>">Back to the <?php echo $isFaculty ? 'faculty' : 'staff'; ?> list</a>
                </div>
            </div>
        </header>

        <div class="pf-body">
            <div>
                <section class="pf-card">
                    <h2 class="pf-h">About</h2>
                    <?php if ($bio !== ''): ?>
                    <div class="pf-text"><?php echo $rich($bio, '<blockquote>'); ?></div>
                    <?php else: ?>
                    <p class="pf-quiet"><?php echo $e($name); ?> is <?php echo $role !== '' ? 'a ' . $e($role) : 'a member of staff'; ?><?php echo $dept !== '' ? ' in ' . $e($dept) : ''; ?><?php echo $unit !== '' && $unit !== $dept ? ', ' . $e($unit) : ''; ?> at Valley View University. A full biography will appear here soon.</p>
                    <?php endif; ?>
                </section>

                <?php foreach ($sections as $title => $html): ?>
                <section class="pf-card">
                    <h2 class="pf-h"><?php echo $title; ?></h2>
                    <div class="pf-text"><?php echo $html; ?></div>
                </section>
                <?php endforeach; ?>
            </div>

            <aside class="pf-side">
                <section class="pf-card">
                    <h2 class="pf-h">Details</h2>
                    <dl class="pf-facts">
                        <?php if ($jobTitle !== ''): ?><div><dt>Position</dt><dd><?php echo $e($jobTitle); ?></dd></div><?php endif; ?>
                        <?php if ($dept !== ''): ?><div><dt>Department</dt><dd><?php echo $e($dept); ?></dd></div><?php endif; ?>
                        <?php if ($unit !== '' && $unit !== $dept): ?><div><dt><?php echo $isFaculty ? 'Faculty / School' : 'Unit'; ?></dt><dd><?php echo $e($unit); ?></dd></div><?php endif; ?>
                        <?php if ($email !== ''): ?><div><dt>Email</dt><dd><a href="mailto:<?php echo $e($email); ?>"><?php echo $e($email); ?></a></dd></div><?php endif; ?>
                        <?php if ($phone !== ''): ?><div><dt>Phone</dt><dd><a href="tel:<?php echo $e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo $e($phone); ?></a></dd></div><?php endif; ?>
                        <?php if ($office !== ''): ?><div><dt>Office</dt><dd><?php echo $e($office); ?></dd></div><?php endif; ?>
                        <div><dt>Status</dt><dd><em class="pf-live" style="font-style:normal"><?php echo $e($status); ?></em></dd></div>
                    </dl>
                </section>

                <?php if ($scholar): ?>
                <section class="pf-card pf-research">
                    <h2 class="pf-h">Research</h2>
                    <div class="pf-research-num"><?php echo (int) $scholar['pubs']; ?></div>
                    <p class="pf-research-txt"><?php echo (int) $scholar['pubs'] === 1 ? 'publication' : 'publications'; ?> on the VVU Research Portal</p>
                    <a class="pf-btn" href="research/scholar.php?p=<?php echo rawurlencode($scholar['slug']); ?>">View research profile &rarr;</a>
                </section>
                <?php endif; ?>
            </aside>
        </div>

        <?php if ($colleagues): ?>
        <section class="pf-more">
            <h2 class="pf-more-h">Also in <?php echo $e($dept !== '' ? $dept : $unit); ?></h2>
            <div class="pf-peers">
                <?php foreach ($colleagues as $c): $c = vvu_dir_enrich($c, $pdo); $cPhoto = vvu_dir_image($c['image_url'] ?? ''); ?>
                <a class="pf-peer" href="profile.php?id=<?php echo (int) $c['id']; ?>">
                    <div class="pf-peer-pic">
                        <?php if ($cPhoto !== ''): ?><img src="<?php echo $e($cPhoto); ?>" alt="" loading="lazy"><?php else: echo $e(vvu_dir_initials((string) $c['name'])); endif; ?>
                    </div>
                    <div class="pf-peer-name"><?php echo $e($c['name']); ?></div>
                    <div class="pf-peer-role"><?php echo $e(vvu_dir_primary_role((string) $c['job_title'])); ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
