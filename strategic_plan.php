<?php
$page_title = "Strategic Plan - Valley View University";
$active_page = "about";
require_once 'includes/db_connect.php';
require_once 'includes/strategic_plan_content.php';

// Fetch data from database
$hero = $pdo->query("SELECT * FROM strategic_plan_hero WHERE is_active=1 ORDER BY id DESC LIMIT 1")->fetch();
$president = $pdo->query("SELECT * FROM strategic_plan_president_message WHERE is_active=1 ORDER BY id DESC LIMIT 1")->fetch();
$pillars = $pdo->query("SELECT * FROM strategic_plan_pillars WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$timeline = $pdo->query("SELECT * FROM strategic_plan_timeline WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$stats = $pdo->query("SELECT * FROM strategic_plan_stats WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$cta = $pdo->query("SELECT * FROM strategic_plan_cta WHERE is_active=1 ORDER BY id DESC LIMIT 1")->fetch();

$items = vvu_strategic_items($pdo);
$plan_pdf = trim(strip_tags($hero['download_pdf_url'] ?? ''));

// Editable section headings, keyed by section
$headings = [];
foreach ($pdo->query("SELECT * FROM strategic_plan_section_headings WHERE is_active=1")->fetchAll(PDO::FETCH_ASSOC) as $h) {
    $headings[$h['section_key']] = $h;
}
if (!function_exists('spHeading')) {
    function spHeading($headings, $key, $field, $default = '') {
        return htmlspecialchars($headings[$key][$field] ?? $default, ENT_QUOTES, 'UTF-8');
    }
}

/** A section title in the page's own style, with its short text when there is one. */
function spHead($headings, $key, $default)
{
    $sub = spHeading($headings, $key, 'subheading'); ?>
            <div class="max-w-4xl mx-auto text-center sp-head">
                <h2 class="text-4xl sm:text-5xl md:text-6xl font-black text-gray-900 dark:text-white mb-6"><?php echo spHeading($headings, $key, 'heading', $default); ?></h2>
                <?php if ($sub !== ''): ?><p class="text-2xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed"><?php echo $sub; ?></p><?php endif; ?>
            </div>
<?php
}
$sp_text = fn($v) => htmlspecialchars(strip_tags((string) $v), ENT_QUOTES, 'UTF-8');

include 'includes/header.php';
?>

<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">
<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }
    .animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.6s ease-out forwards; }
    .animate-float { animation: float 4s ease-in-out infinite; }
    .glass {
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    .dark .glass {
        background: rgba(31, 41, 55, 0.7);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    /* Vice-Chancellor's message flows as one continuous column at every width */
    .sp-message p + p { margin-top: 1.5rem; }

    /* Wide content rail - fills the empty gutters on large screens.
       .container is already 96% wide site-wide, so this only caps the
       very widest displays. */
    .sp-wrap {
        max-width: 1720px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Portrait: keep the head high in the circular crop so the face reads
       well, and cap how large it grows on very wide screens. */
    .sp-portrait { object-position: center 22%; }
    @media (min-width: 1024px) {
        .sp-portrait { max-width: 340px; max-height: 340px; }
        .sp-sticky { position: sticky; top: 110px; }
    }

    /* Pillars: two per row */
    .sp-pillars { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; max-width: 1200px; margin: 0 auto; }
    .sp-by { margin-top: auto; padding-top: 14px; }
    .sp-by p { margin: 0; padding-top: 12px; border-top: 1px solid #e8edf5; color: #1f2937; font-size: 14px; font-weight: 600; line-height: 1.55; }
    .sp-by b { margin-right: 6px; color: #b45309; font-weight: 600; }
    .dark .sp-by p { color: #e5e7eb; border-color: #374151; }

    .sp-head { max-width: 860px; margin-bottom: 44px; }
    .sp-head h2 { text-wrap: balance; }
    .sp-head p { max-width: 640px; margin-left: auto; margin-right: auto; text-wrap: balance; }
    .sp-in { max-width: 1200px; margin: 0 auto; }
    .sp-grid { display: grid; gap: 20px; grid-template-columns: repeat(var(--n, 3), minmax(0, 1fr)); }
    .sp-card { padding: 24px 26px; border: 1px solid #e3e9f3; border-radius: 16px; background: #fff; }
    .sp-card-title { color: #1e3a8a; font-size: 17px; font-weight: 600; line-height: 1.35; }
    .sp-card p { margin: 8px 0 0; color: #5b6475; font-size: 14.5px; font-weight: 400; line-height: 1.65; }
    .dark .sp-card { background: #1f2937; border-color: #374151; }
    .dark .sp-card-title { color: #bfdbfe; }
    .dark .sp-card p { color: #cbd5e1; }

    /* The goal: one navy panel */
    .sp-goal { margin-bottom: 20px; padding: 36px 40px; border-radius: 20px; background: linear-gradient(120deg, #172554, #1e3a8a 60%, #2547a8); }
    .sp-goal-title { color: #fbbf24; font-family: var(--vvu-title-font); font-size: 22px; font-weight: 600; line-height: 1.3; }
    .sp-goal p { margin: 10px 0 0; max-width: 980px; color: #fff; font-size: 18px; font-weight: 400; line-height: 1.7; }

    /* Heritage: the years on one line */
    .sp-years-title { margin: 52px 0 24px; color: #1e3a8a; font-family: var(--vvu-title-font); font-size: 26px; font-weight: 600; line-height: 1.3; text-align: center; }
    .sp-years { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); margin: 0; padding: 0; list-style: none; }
    .sp-years li { position: relative; margin: 0; padding: 0 10px; text-align: center; list-style: none; }
    .sp-years li::before { content: ""; position: absolute; left: 0; right: 0; top: 43px; height: 2px; background: #cbd8ee; }
    .sp-years li:first-child::before { left: 50%; }
    .sp-years li:last-child::before { right: 50%; }
    .sp-year { color: #1e3a8a; font-size: 22px; font-weight: 600; line-height: 30px; }
    .sp-years li i { position: relative; display: block; width: 14px; height: 14px; margin: 7px auto 14px; border-radius: 50%; background: #f59e0b; }
    .sp-years p { margin: 0; color: #5b6475; font-size: 13.5px; font-weight: 400; line-height: 1.5; }
    .dark .sp-year, .dark .sp-years-title { color: #bfdbfe; }
    .dark .sp-years p { color: #cbd5e1; }

    /* Phases: three steps that grow darker */
    .sp-phase { padding: 30px 28px 32px; border-radius: 18px; background: #3559a8; }
    .sp-phase:nth-child(2) { background: #24478f; }
    .sp-phase:nth-child(3) { background: #172554; }
    .sp-phase-when { color: #fcd34d; font-size: 14px; font-weight: 600; line-height: 1.4; }
    .sp-phase-title { margin-top: 10px; color: #fff; font-family: var(--vvu-title-font); font-size: 22px; font-weight: 600; line-height: 1.3; }
    .sp-phase p { margin: 12px 0 0; color: #e6edfb; font-size: 15px; font-weight: 400; line-height: 1.65; }

    /* Performance commitments */
    .sp-commit { margin-top: 20px; padding: 36px 40px 40px; border-radius: 20px; background: #eaf0fb; }
    .sp-commit-title { margin-bottom: 26px; color: #1e3a8a; font-family: var(--vvu-title-font); font-size: 24px; font-weight: 600; line-height: 1.3; }
    .sp-commit .sp-grid { gap: 28px 36px; }
    .sp-commit-value { color: #1e3a8a; font-size: 28px; font-weight: 600; line-height: 1.2; }
    .sp-commit p { margin: 6px 0 0; color: #475569; font-size: 14.5px; font-weight: 400; line-height: 1.6; }
    .dark .sp-commit { background: #1f2937; }
    .dark .sp-commit-title, .dark .sp-commit-value { color: #bfdbfe; }
    .dark .sp-commit p { color: #cbd5e1; }

    /* 2030 picture: plain two-column list */
    .sp-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 56px; }
    .sp-list > div { padding: 18px 0; border-top: 1px solid #dbe3f0; }
    .sp-list p { margin: 5px 0 0; color: #5b6475; font-size: 14.5px; font-weight: 400; line-height: 1.6; }
    .dark .sp-list > div { border-color: #374151; }
    .dark .sp-list p { color: #cbd5e1; }

    /* The document */
    .sp-doc { overflow: hidden; border: 1px solid #d6deeb; border-radius: 18px; background: #fff; }
    .sp-doc-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; padding: 18px 24px; }
    .sp-doc-name { color: #1e3a8a; font-size: 16px; font-weight: 600; line-height: 1.4; }
    .sp-doc-name small { display: block; color: #64748b; font-size: 13px; font-weight: 400; }
    .sp-doc-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .sp-doc-btn { display: inline-block; padding: 10px 20px; border: 1px solid #1e3a8a; border-radius: 10px; color: #1e3a8a; font-size: 14px; font-weight: 600; line-height: 1.4; }
    .sp-doc-btn--full { background: #1e3a8a; color: #fff; }
    .sp-doc-btn:hover { background: #172554; border-color: #172554; color: #fff; }
    .sp-doc iframe { display: block; width: 100%; height: 820px; border: 0; border-top: 1px solid #d6deeb; background: #e2e8f0; }

    @media (max-width: 1023px) {
        .sp-pillars { grid-template-columns: 1fr; max-width: 720px; }
        .sp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sp-grid--phases { grid-template-columns: 1fr; }
        /* the years run down the page */
        .sp-years { display: block; max-width: 460px; margin: 0 auto; }
        .sp-years li { display: grid; grid-template-columns: 62px 14px 1fr; gap: 16px; align-items: start; padding: 0 0 22px; text-align: left; }
        .sp-years li i { margin: 8px 0 0; }
        .sp-years li::before, .sp-years li:first-child::before { left: 84px; right: auto; top: 15px; width: 2px; height: 100%; }
        .sp-years li:last-child::before { display: none; }
        .sp-years p { padding-top: 5px; font-size: 14.5px; }
    }
    @media (max-width: 640px) {
        .sp-head { margin-bottom: 30px; }
        .sp-grid, .sp-list { grid-template-columns: minmax(0, 1fr); }
        .sp-grid { gap: 14px; }
        .sp-goal, .sp-commit { padding: 26px 22px; }
        .sp-goal p { font-size: 16px; }
        .sp-commit .sp-grid { gap: 20px; }
        .sp-list > div { padding: 14px 0; }
        .sp-doc-actions, .sp-doc-btn { flex: 1; text-align: center; }
        /* phones show a PDF badly inside a page: the buttons open it instead */
        .sp-doc iframe { display: none; }
    }
    /* Closing band (CTA): a more compact scale than
       the shared vvu-modern.css defaults */
    .sp-cta { padding: 52px 0 46px; }
    .sp-cta .vm-cta-heading { font-size: clamp(22px, 2.6vw, 32px); }
    .sp-cta .vm-cta-heading::after { width: 44px; height: 3px; margin-top: 16px; }
    .sp-cta .vm-cta-lead { font-size: 16px; margin-top: 16px; }
    .sp-cta .vm-actions { margin-top: 24px; gap: 12px; }
    .sp-cta .vm-btn { padding: 11px 22px; font-size: 14.5px; }
    .sp-cta .vm-btn .material-symbols-outlined { font-size: 19px; }
    .sp-cta .vm-kicker { font-size: 12px; margin-bottom: 10px; }
    @media (max-width: 767px) {
        .sp-cta { padding: 40px 0 36px; }
        .sp-cta .vm-cta-lead { font-size: 15px; }
    }
</style>

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="vm-hx relative min-h-[65vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($hero['hero_image_url'] ?? ''); ?>" 
                 alt="VVU Strategic Vision" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-lg md:text-xl font-black tracking-widest uppercase text-yellow-400"><?php echo strip_tags($hero['page_subtitle'] ?? 'Vision 2026 & Beyond'); ?></span>
                </div>
                
                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo strip_tags($hero['hero_title_1'] ?? 'Strategic Plan'); ?> <br>
                    <span class="text-4xl sm:text-5xl md:text-6xl lg:text-6xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-4"><?php echo strip_tags($hero['hero_title_2'] ?? 'Shaping Our Future'); ?></span>
                </h1>
                
                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote(strip_tags($hero['hero_description'] ?? '')); ?>
                </p>

                <div class="mt-12 animate-fadeInUp" style="animation-delay: 0.3s;">
                    <a href="<?php echo strip_tags($hero['download_pdf_url'] ?? 'uploads/VISION 2025.pdf'); ?>" download class="inline-flex items-center gap-3 px-8 py-4 bg-yellow-400 hover:bg-yellow-300 text-blue-900 text-lg font-bold rounded-2xl transition-all transform hover:scale-105 shadow-xl">
                        <span class="material-symbols-outlined text-3xl">download</span>
                        <?php echo strip_tags($hero['download_button_text'] ?? 'Download Vision 2025 (PDF)'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- President's Message Section -->
    <?php if ($president): ?>
    <section class="py-24 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="sp-wrap">
                <div class="flex flex-col lg:flex-row items-center lg:items-stretch gap-12 lg:gap-16">
                    <div class="lg:w-1/4 w-full flex items-start justify-center lg:justify-start shrink-0">
                        <div class="sp-sticky relative">
                            <div class="absolute -inset-4 bg-blue-600/20 rounded-full blur-2xl"></div>
                            <img src="<?php echo strip_tags($president['president_image_url']); ?>"
                                 alt="<?php echo htmlspecialchars(strip_tags((string) $president['message_author']), ENT_QUOTES, 'UTF-8'); ?>"
                                 class="sp-portrait relative z-10 w-64 h-64 md:w-80 md:h-80 lg:w-full lg:h-auto lg:aspect-square rounded-full object-cover border-8 border-white dark:border-gray-800 shadow-2xl">
                        </div>
                    </div>
                    <div class="lg:w-3/4 text-center lg:text-left">
                        <h2 class="text-4xl md:text-5xl font-black text-gray-900 dark:text-white mb-8"><?php echo strip_tags($president['section_title']); ?></h2>
                        <div class="h-2 w-24 bg-blue-600 mb-8 mx-auto lg:mx-0 rounded-full"></div>

                        <?php if (!empty(trim(strip_tags((string) $president['message_quote'])))): ?>
                        <p class="text-2xl sm:text-3xl text-gray-800 dark:text-gray-200 font-bold leading-relaxed italic mb-8 border-l-4 border-yellow-400 pl-6 text-left">
                            "<?php echo strip_tags($president['message_quote']); ?>"
                        </p>
                        <?php endif; ?>

                        <div class="sp-message text-lg sm:text-xl text-gray-600 dark:text-gray-400 leading-relaxed text-left">
                            <?php for ($i = 1; $i <= 5; $i++):
                                $para = trim(strip_tags((string) ($president["message_paragraph_{$i}"] ?? '')));
                                if ($para === '') continue; ?>
                            <p><?php echo htmlspecialchars($para, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endfor; ?>
                        </div>

                        <div class="mt-10 pt-8 border-t border-gray-100 dark:border-gray-800 flex items-center gap-4 justify-center lg:justify-start">
                            <div class="w-14 h-14 rounded-2xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-lg">
                                <span class="material-symbols-outlined text-3xl">draw</span>
                            </div>
                            <div class="text-left">
                                <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white leading-tight"><?php echo strip_tags($president['message_author']); ?></p>
                                <?php if (!empty($president['author_title'])): ?>
                                <p class="text-sm font-black text-blue-600 dark:text-blue-400 uppercase tracking-widest"><?php echo strip_tags($president['author_title']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Our foundation: goal, identity and heritage -->
    <section class="py-24 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <?php if (!empty($items['foundation'])) { spHead($headings, 'foundation', 'Our Foundation'); } ?>
            <div class="sp-in">
                <?php if (!empty($headings['goal']['subheading'])): ?>
                <div class="sp-goal">
                    <div class="sp-goal-title" role="heading" aria-level="3"><?php echo spHeading($headings, 'goal', 'heading'); ?></div>
                    <p><?php echo spHeading($headings, 'goal', 'subheading'); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty($items['foundation'])): ?>
                <div class="sp-grid">
                    <?php foreach ($items['foundation'] as $it): ?>
                    <div class="sp-card">
                        <div class="sp-card-title" role="heading" aria-level="3"><?php echo $sp_text($it['title']); ?></div>
                        <p><?php echo $sp_text($it['body']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($stats): ?>
                <div class="sp-years-title" role="heading" aria-level="3"><?php echo spHeading($headings, 'stats', 'heading', 'Our Heritage'); ?></div>
                <ol class="sp-years" style="--n: <?php echo count($stats); ?>">
                    <?php foreach ($stats as $stat): ?>
                    <li><div class="sp-year"><?php echo $sp_text($stat['stat_value']); ?></div><i aria-hidden="true"></i><p><?php echo $sp_text($stat['stat_label']); ?></p></li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Strategic Pillars Section -->
    <section class="py-24 bg-white dark:bg-gray-900">
        <div class="container">
            <?php spHead($headings, 'pillars', 'Our Strategic Pillars'); ?>

            <div class="sp-pillars">
                <?php foreach ($pillars as $pillar): ?>
                <div class="vm-feat vm-feat--plain">
                    <div class="vm-feat-top">
                        <span class="vm-feat-num" aria-hidden="true"></span>
                        <span class="vm-feat-tag" aria-hidden="true">Strategic Pillar</span>
                    </div>
                    <div class="vm-feat-title" role="heading" aria-level="3"><?php echo htmlspecialchars(strip_tags($pillar['title'])); ?></div>
                    <p class="vm-feat-text"><?php echo htmlspecialchars(strip_tags($pillar['description'])); ?></p>
                    <?php $by = trim(strip_tags($pillar['feature_1'] . ' ' . $pillar['feature_2'])); if ($by !== ''): ?>
                    <div class="sp-by"><p><b>By 2030</b> <?php echo htmlspecialchars($by); ?></p></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Phases -->
    <section class="py-24 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <?php spHead($headings, 'timeline', 'Implementation Timeline'); ?>
            <div class="sp-in sp-grid sp-grid--phases">
                <?php foreach ($timeline as $phase): ?>
                <div class="sp-phase">
                    <div class="sp-phase-when"><?php echo $sp_text($phase['phase_badge']); ?></div>
                    <div class="sp-phase-title" role="heading" aria-level="3"><?php echo $sp_text($phase['phase_title']); ?></div>
                    <p><?php echo $sp_text($phase['phase_description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Accountability and commitments -->
    <?php if (!empty($items['accountability']) || !empty($items['commitments'])): ?>
    <section class="py-24 bg-white dark:bg-gray-900">
        <div class="container">
            <?php spHead($headings, 'accountability', 'Implementation and Accountability'); ?>
            <div class="sp-in">
                <div class="sp-grid">
                    <?php foreach ($items['accountability'] ?? [] as $it): ?>
                    <div class="sp-card">
                        <div class="sp-card-title" role="heading" aria-level="3"><?php echo $sp_text($it['title']); ?></div>
                        <p><?php echo $sp_text($it['body']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($items['commitments'])): ?>
                <div class="sp-commit">
                    <div class="sp-commit-title" role="heading" aria-level="3"><?php echo spHeading($headings, 'commitments', 'heading', 'Selected Performance Commitments'); ?></div>
                    <div class="sp-grid">
                        <?php foreach ($items['commitments'] as $it): ?>
                        <div><div class="sp-commit-value"><?php echo $sp_text($it['title']); ?></div><p><?php echo $sp_text($it['body']); ?></p></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- The University in 2030 -->
    <?php if (!empty($items['picture2030'])): ?>
    <section class="py-24 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <?php spHead($headings, 'picture2030', 'Valley View University in 2030'); ?>
            <div class="sp-in">
                <div class="sp-list">
                    <?php foreach ($items['picture2030'] as $it): ?>
                    <div>
                        <div class="sp-card-title" role="heading" aria-level="3"><?php echo $sp_text($it['title']); ?></div>
                        <p><?php echo $sp_text($it['body']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($items['shared'])): ?>
                <div class="sp-years-title" role="heading" aria-level="3"><?php echo spHeading($headings, 'shared', 'heading', 'A Shared Commitment'); ?></div>
                <div class="sp-grid" style="--n: 4">
                    <?php foreach ($items['shared'] as $it): ?>
                    <div class="sp-card">
                        <div class="sp-card-title" role="heading" aria-level="4"><?php echo $sp_text($it['title']); ?></div>
                        <p><?php echo $sp_text($it['body']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- The document itself -->
    <?php if ($plan_pdf !== ''): $plan_href = htmlspecialchars($plan_pdf, ENT_QUOTES, 'UTF-8'); ?>
    <section class="py-24 bg-white dark:bg-gray-900" id="document">
        <div class="container">
            <?php spHead($headings, 'document', 'Read the Full Document'); ?>
            <div class="sp-in sp-doc">
                <div class="sp-doc-bar">
                    <div class="sp-doc-name">Valley View University Strategic Plan
                        <?php if (is_file(__DIR__ . '/' . $plan_pdf)): ?><small>PDF, <?php echo max(1, round(filesize(__DIR__ . '/' . $plan_pdf) / 1048576)); ?> MB</small><?php endif; ?></div>
                    <div class="sp-doc-actions">
                        <a class="sp-doc-btn" href="<?php echo $plan_href; ?>" target="_blank" rel="noopener">Open</a>
                        <a class="sp-doc-btn sp-doc-btn--full" href="<?php echo $plan_href; ?>" download>Download</a>
                    </div>
                </div>
                <iframe src="<?php echo $plan_href; ?>#view=FitH" title="Valley View University Strategic Plan" loading="lazy"></iframe>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Call to action -->
    <section class="vm-cta sp-cta">
        <div class="container">
            <?php if ($cta): ?>
            <div class="vm-cx">
                <span class="vm-cx-kicker">Our Strategy</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo htmlspecialchars(trim(strip_tags($cta['cta_title_1']) . ' ' . strip_tags($cta['cta_title_2']))); ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <?php if (trim(strip_tags($cta['cta_description'])) !== ''): ?>
                <p class="vm-cx-text"><?php echo htmlspecialchars(strip_tags($cta['cta_description'])); ?></p>
                <?php endif; ?>
                <div class="vm-cx-actions">
                    <?php if (!empty($cta['button_1_text'])): ?>
                    <a href="<?php echo htmlspecialchars(strip_tags($cta['button_1_url'])); ?>" download class="vm-cx-btn vm-cx-btn--gold"><?php echo htmlspecialchars(strip_tags($cta['button_1_text'])); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                    <?php endif; ?>
                    <?php if (!empty($cta['button_2_text'])): ?>
                    <a href="<?php echo htmlspecialchars(strip_tags($cta['button_2_url'])); ?>" class="vm-cx-btn vm-cx-btn--ghost"><?php echo htmlspecialchars(strip_tags($cta['button_2_text'])); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php
include 'includes/footer.php';
?>