<?php
$page_title = "Faculty and Staff Forms - Valley View University";
$active_page = "resources";
require_once 'includes/db_connect.php';

// Fetch data from database
$page_key = 'faculty_staff_forms';
$stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = ? AND is_active = 1");
$stmt->execute([$page_key]);
$hero = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM academic_pages_sections WHERE page_key = ? ORDER BY display_order");
$stmt->execute([$page_key]);
$sections = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM academic_pages_items WHERE page_key = ? AND is_active = 1 ORDER BY section_key, display_order");
$stmt->execute([$page_key]);
$all_items = $stmt->fetchAll();

$grouped_items = [];
foreach ($all_items as $item) {
    if ($item['extra_data']) {
        $item['documents'] = json_decode($item['extra_data'], true) ?: [];
    }
    $grouped_items[$item['section_key']][] = $item;
}

if (!function_exists('fsf_e')) {
    function fsf_e($v) { return htmlspecialchars(strip_tags((string)$v), ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('fsf_file_meta')) {
    // File type label and, for local files, a readable size
    function fsf_file_meta($link) {
        $path = parse_url((string)$link, PHP_URL_PATH) ?: '';
        $ext  = strtoupper(pathinfo($path, PATHINFO_EXTENSION)) ?: 'FILE';
        $size = '';
        $local = __DIR__ . '/' . ltrim(rawurldecode($path), '/');
        if ($path !== '' && !preg_match('#^[a-z]+://#i', (string)$link) && is_file($local)) {
            $b = filesize($local);
            $size = $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
        }
        return [$ext, $size];
    }
}

$cta_email = trim(strip_tags($hero['cta_button_text'] ?? '')) ?: 'hr@vvu.edu.gh';

include 'includes/header.php';
?>

<style>
    /* ---------- Faculty & Staff Forms (fsf-) ---------- */
    .fsf-hero { position: relative; overflow: hidden; background: #0f1d4a; min-height: 440px; display: flex; align-items: center; }
    .fsf-hero-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .45; }
    .fsf-hero-shade { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(23,37,84,.85) 0%, rgba(23,37,84,.55) 50%, rgba(15,29,74,.95) 100%); }
    .fsf-hero-inner { position: relative; z-index: 1; width: 100%; max-width: 860px; margin: 0 auto; padding: 96px 24px 128px; text-align: center; }
    .fsf-badge { display: inline-flex; align-items: center; gap: 10px; padding: 7px 16px; border: 1px solid rgba(250,204,21,.5); border-radius: 999px; margin-bottom: 22px; }
    .fsf-badge-dot { width: 6px; height: 6px; border-radius: 50%; background: #facc15 !important; }
    .fsf-badge-text { color: #facc15 !important; font-size: 11.5px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; }
    .fsf-hero-title { font-family: var(--vvu-title-font); font-weight: 500; color: #fff; font-size: 46px; line-height: 1.12; margin: 0; }
    .fsf-hero-sub { font-family: var(--vvu-title-font); font-weight: 500; color: #facc15; font-size: 26px; line-height: 1.3; margin-top: 8px; }
    .fsf-hero-rule { width: 56px; height: 2px; background: #facc15; margin: 22px auto; }
    .fsf-hero-text { color: rgba(255,255,255,.82); font-size: 17px; font-weight: 400; line-height: 1.7; max-width: 620px; margin: 0 auto; }

    .fsf-head { max-width: 680px; margin: 0 auto 44px; text-align: center; }
    .fsf-kicker { display: block; color: #b45309 !important; font-size: 12px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; margin-bottom: 10px; }
    .fsf-title { font-family: var(--vvu-title-font); font-weight: 500; color: #172554; font-size: 34px; line-height: 1.2; }
    .fsf-rule { width: 48px; height: 2px; background: #f59e0b; margin: 16px auto; }
    .fsf-lead { color: #64748b; font-size: 16.5px; font-weight: 400; line-height: 1.7; margin: 0; }

    /* Forms panel */
    .fsf-panel { position: relative; z-index: 2; max-width: 1240px; margin: -72px auto 0; background: #fff; border: 1px solid #e5e7eb; border-radius: 20px; box-shadow: 0 24px 48px -24px rgba(23,37,84,.25); padding: 64px 40px; }
    .fsf-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .fsf-card { position: relative; display: grid; grid-template-columns: 116px 1fr; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; text-align: left; transition: transform .3s ease, box-shadow .3s ease; }
    .fsf-card:hover { transform: translateY(-3px); box-shadow: 0 18px 36px -20px rgba(23,37,84,.4); }
    .fsf-side { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 22px 10px; background: linear-gradient(160deg, #172554 0%, #1e3a8a 100%); }
    .fsf-side::after { content: ""; position: absolute; top: 0; right: 0; width: 22px; height: 22px; background: linear-gradient(225deg, #fff 50%, rgba(255,255,255,.18) 50%); }
    .fsf-num { position: absolute; top: 12px; left: 14px; font-family: var(--vvu-title-font); color: rgba(255,255,255,.45) !important; font-size: 13px; font-weight: 600; line-height: 1; }
    .fsf-type { font-family: var(--vvu-title-font); color: #fbbf24 !important; font-size: 22px; font-weight: 600; letter-spacing: .06em; line-height: 1; }
    .fsf-size { color: rgba(255,255,255,.7) !important; font-size: 12px; font-weight: 500; }
    .fsf-body { display: flex; flex-direction: column; padding: 22px 24px; }
    .fsf-card-title { color: #172554; font-size: 17px; font-weight: 600; line-height: 1.35; margin-bottom: 6px; }
    .fsf-card-text { color: #64748b; font-size: 14.5px; font-weight: 400; line-height: 1.6; margin: 0 0 18px; flex-grow: 1; }
    .fsf-btn { align-self: flex-start; display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 8px; background: #1e3a8a; color: #fff !important; font-size: 13.5px; font-weight: 600; text-decoration: none; transition: background-color .2s ease; }
    .fsf-btn:hover { background: #fbbf24; color: #172554 !important; }
    .fsf-btn:focus-visible { outline: 2px solid #f59e0b; outline-offset: 2px; }
    .fsf-arrow { color: inherit !important; transition: transform .2s ease; }
    .fsf-btn:hover .fsf-arrow, .fsf-card:hover .fsf-arrow { transform: translateX(3px); }

    /* Submission steps */
    .fsf-steps-wrap { padding: 88px 24px; }
    .fsf-steps { max-width: 1240px; margin: 0 auto; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 22px; counter-reset: fsfstep; }
    .fsf-step { position: relative; counter-increment: fsfstep; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 26px 22px; text-align: left; }
    .fsf-step-label { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
    .fsf-step-num { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: #172554; color: #fbbf24 !important; font-family: var(--vvu-title-font); font-size: 14px; font-weight: 600; }
    .fsf-step-num::before { content: counter(fsfstep, decimal-leading-zero); }
    .fsf-step-tag { color: #94a3b8 !important; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
    .fsf-step-title { color: #172554; font-size: 17px; font-weight: 600; margin-bottom: 6px; }
    .fsf-step-text { color: #64748b; font-size: 14.5px; font-weight: 400; line-height: 1.65; margin: 0; }

    /* Support contacts */
    .fsf-contacts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; max-width: 820px; margin: 0 auto; text-align: left; }
    .fsf-contact { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.16); border-radius: 14px; padding: 24px; }
    .fsf-contact-kicker { display: block; color: #fbbf24 !important; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; margin-bottom: 8px; }
    .fsf-contact-title { color: #fff; font-size: 18px; font-weight: 600; margin-bottom: 12px; }
    .fsf-contact-link { display: inline-block; color: #fff !important; font-size: 15.5px; font-weight: 500; text-decoration: none; border-bottom: 1px solid rgba(251,191,36,.6); padding-bottom: 2px; transition: color .2s ease, border-color .2s ease; }
    .fsf-contact-link:hover { color: #fbbf24 !important; border-color: #fbbf24; }
    .fsf-contact-note { color: rgba(191,219,254,.85); font-size: 13.5px; font-weight: 400; margin: 10px 0 0; }

    /* Dark mode */
    .dark .fsf-panel, .dark .fsf-card, .dark .fsf-step { background: #111827; border-color: #1f2937; }
    .dark .fsf-title, .dark .fsf-card-title, .dark .fsf-step-title { color: #f1f5f9; }
    .dark .fsf-lead, .dark .fsf-card-text, .dark .fsf-step-text { color: #94a3b8; }
    .dark .fsf-kicker { color: #fbbf24 !important; }
    .dark .fsf-side::after { background: linear-gradient(225deg, #111827 50%, rgba(255,255,255,.18) 50%); }
    .dark .fsf-btn { background: #fbbf24; color: #172554 !important; }
    .dark .fsf-btn:hover { background: #fcd34d; }

    @media (max-width: 1024px) {
        .fsf-grid { grid-template-columns: 1fr; max-width: 720px; margin: 0 auto; }
        .fsf-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .fsf-hero { min-height: 360px; }
        .fsf-hero-inner { padding: 72px 20px 104px; }
        .fsf-hero-title { font-size: 32px; }
        .fsf-hero-sub { font-size: 20px; }
        .fsf-hero-text { font-size: 15.5px; }
        .fsf-title { font-size: 26px; }
        .fsf-panel { margin: -56px 14px 0; padding: 44px 18px; border-radius: 16px; }
        .fsf-grid, .fsf-steps, .fsf-contacts { grid-template-columns: 1fr; }
        .fsf-steps-wrap { padding: 64px 18px; }
        .fsf-card { grid-template-columns: 88px 1fr; }
        .fsf-type { font-size: 18px; }
        .fsf-body { padding: 18px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .fsf-card, .fsf-btn, .fsf-arrow { transition: none; }
        .fsf-card:hover { transform: none; }
    }
</style>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.5">

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="fsf-hero">
        <img class="fsf-hero-img" src="<?php echo fsf_e($hero['hero_image'] ?? 'images/faculty_of_science_hero.png'); ?>" alt="">
        <div class="fsf-hero-shade" aria-hidden="true"></div>
        <div class="fsf-hero-inner">
            <div class="fsf-badge">
                <span class="fsf-badge-dot" aria-hidden="true"></span>
                <span class="fsf-badge-text"><?php echo fsf_e($hero['hero_badge'] ?? 'Resources for Faculty & Staff'); ?></span>
            </div>
            <div class="fsf-hero-title" role="heading" aria-level="1"><?php echo fsf_e($hero['hero_title'] ?? 'Official Forms'); ?></div>
            <div class="fsf-hero-sub"><?php echo fsf_e($hero['hero_subtitle'] ?? '& Documentation'); ?></div>
            <div class="fsf-hero-rule" aria-hidden="true"></div>
            <p class="fsf-hero-text"><?php echo fsf_e(trim($hero['hero_description'] ?? 'Streamlining administrative processes for our dedicated faculty and staff members.', " \"\u{201C}\u{201D}")); ?></p>
        </div>
    </section>

    <!-- Forms Section -->
    <?php
    $forms_section = array_values(array_filter($sections, fn($s) => $s['section_key'] === 'downloadable_forms'))[0] ?? null;
    if ($forms_section):
    ?>
    <section class="px-4 md:px-6">
        <div class="fsf-panel">
            <div class="fsf-head">
                <span class="fsf-kicker">Downloads</span>
                <div class="fsf-title" role="heading" aria-level="2"><?php echo fsf_e($forms_section['section_title']); ?></div>
                <div class="fsf-rule" aria-hidden="true"></div>
                <p class="fsf-lead"><?php echo fsf_e($forms_section['section_subtitle']); ?></p>
            </div>

            <div class="fsf-grid">
                <?php foreach ($grouped_items['downloadable_forms'] ?? [] as $i => $form):
                    [$ext, $size] = fsf_file_meta($form['item_link']);
                ?>
                <article class="fsf-card">
                    <div class="fsf-side">
                        <span class="fsf-num"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span>
                        <span class="fsf-type"><?php echo fsf_e($ext); ?></span>
                        <?php if ($size !== ''): ?><span class="fsf-size"><?php echo fsf_e($size); ?></span><?php endif; ?>
                    </div>
                    <div class="fsf-body">
                        <h3 class="fsf-card-title" style="font-family: inherit !important; font-weight: 600 !important;"><?php echo fsf_e($form['item_title']); ?></h3>
                        <p class="fsf-card-text"><?php echo fsf_e($form['item_description']); ?></p>
                        <a href="<?php echo fsf_e($form['item_link']); ?>" target="_blank" rel="noopener" class="fsf-btn" aria-label="Download <?php echo fsf_e($form['item_title']); ?> (<?php echo fsf_e($ext); ?>)">
                            Download <span class="fsf-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Instructions Section -->
    <?php
    $guides_section = array_values(array_filter($sections, fn($s) => $s['section_key'] === 'guidelines'))[0] ?? null;
    if ($guides_section):
    ?>
    <section class="fsf-steps-wrap">
        <div class="fsf-head">
            <span class="fsf-kicker">How to Submit</span>
            <div class="fsf-title" role="heading" aria-level="2"><?php echo fsf_e($guides_section['section_title']); ?></div>
            <div class="fsf-rule" aria-hidden="true"></div>
            <p class="fsf-lead"><?php echo fsf_e($guides_section['section_subtitle']); ?></p>
        </div>

        <ol class="fsf-steps" style="list-style: none; padding: 0;">
            <?php foreach ($grouped_items['guidelines'] ?? [] as $guide): ?>
            <li class="fsf-step">
                <div class="fsf-step-label">
                    <span class="fsf-step-num" aria-hidden="true"></span>
                    <span class="fsf-step-tag">Step</span>
                </div>
                <h4 class="fsf-step-title" style="font-family: inherit !important; font-weight: 600 !important;"><?php echo fsf_e($guide['item_title']); ?></h4>
                <p class="fsf-step-text"><?php echo fsf_e($guide['item_description']); ?></p>
            </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php endif; ?>

    <!-- Support Section -->
    <section class="py-24 bg-blue-900 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
        <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-yellow-500/10 rounded-full blur-[150px] -mr-72 -mt-72"></div>

        <div class="relative z-10 w-full max-w-[95%] mx-auto px-6 md:px-16 text-center">
            <div class="vm-cx" style="margin-bottom: 40px;">
                <span class="vm-cx-kicker">Forms Support</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo fsf_e($hero['cta_title'] ?? 'Need Assistance?'); ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <p class="vm-cx-text" style="margin-bottom: 0;"><?php echo fsf_e($hero['cta_subtitle'] ?? 'If you have questions regarding any of these forms, please contact the Registry or Human Resources office.'); ?></p>
            </div>

            <div class="fsf-contacts">
                <div class="fsf-contact">
                    <span class="fsf-contact-kicker">Registry</span>
                    <div class="fsf-contact-title">Registry Office</div>
                    <a class="fsf-contact-link" href="tel:+233307011832">+233 307011832</a>
                    <p class="fsf-contact-note">Administration Block, Room 102</p>
                </div>
                <div class="fsf-contact">
                    <span class="fsf-contact-kicker">Human Resources</span>
                    <div class="fsf-contact-title">HR Department</div>
                    <a class="fsf-contact-link" href="mailto:<?php echo fsf_e($cta_email); ?>"><?php echo fsf_e($cta_email); ?></a>
                    <p class="fsf-contact-note">Available Mon&ndash;Fri, 8am &ndash; 5pm</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
