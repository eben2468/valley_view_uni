<?php
$page_title = "Freshmen Information - Valley View University";
$active_page = "resources";
require_once 'includes/db_connect.php';

// Fetch page content
$page_key = 'freshmen_info';
$stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = ?");
$stmt->execute([$page_key]);
$page_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch sections
$stmt = $pdo->prepare("SELECT * FROM academic_pages_sections WHERE page_key = ? ORDER BY display_order");
$stmt->execute([$page_key]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch items
$stmt = $pdo->prepare("SELECT * FROM academic_pages_items WHERE page_key = ? AND is_active = 1 ORDER BY section_key, display_order");
$stmt->execute([$page_key]);
$all_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$items_by_section = [];
foreach ($all_items as $item) {
    $items_by_section[$item['section_key']][] = $item;
}

include 'includes/header.php';

// Default values
$hero_badge = $page_data['hero_badge'] ?? 'Welcome Freshmen';
$hero_title = $page_data['hero_title'] ?? 'Freshmen Info';
$hero_subtitle = $page_data['hero_subtitle'] ?? 'Your Journey Starts Here';
$hero_description = $page_data['hero_description'] ?? '"Welcome to Valley View University - where your academic dreams come to life and your future begins."';
$hero_image = $page_data['hero_image'] ?? 'images/freshmen_hero_bg.png';
?>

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
    .text-gradient {
        background: linear-gradient(to right, #2563eb, #fbbf24);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .info-card {
        transition: all 0.3s ease;
    }
    .info-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    /* Freshmen Info sections (hero and call-to-action are styled elsewhere) */
    .fz { padding: 88px 0; background: #fff; }
    .fz--soft { background: #f6f8fc; }
    .fz-head { max-width: 760px; margin: 0 auto 48px; text-align: center; }
    .fz-head--left { margin: 0 0 30px; text-align: left; }
    .fz .fz-h2 { margin: 0 0 12px; font-size: 40px !important; line-height: 1.15; color: #1e3a8a !important; }
    .fz-sub { margin: 0; font-size: 17px; font-weight: 400; line-height: 1.6; color: #64748b; }

    /* Checklist: numbered steps joined by a line */
    .fz-steps { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(var(--n, 4), minmax(0, 1fr)); gap: 24px; max-width: 1180px; margin: 0 auto; }
    .fz-step { position: relative; text-align: center; }
    .fz-step::after {
        content: ""; position: absolute; top: 30px; left: calc(50% + 42px); width: calc(100% - 84px + 24px);
        border-top: 2px dashed #c9d3e6;
    }
    .fz-step:last-child::after { display: none; }
    .fz-dot {
        position: relative; z-index: 1; display: flex; align-items: center; justify-content: center;
        width: 60px; height: 60px; margin: 0 auto 18px; border-radius: 50%;
        background: #1e3a8a; box-shadow: 0 0 0 6px #f6f8fc, 0 0 0 7px #c7d4ee;
        font-family: var(--vvu-title-font) !important; font-size: 21px; font-weight: 500; color: #fbbf24 !important;
        transition: transform .3s ease;
    }
    .fz-step:hover .fz-dot { transform: scale(1.08); }
    .fz-step-card {
        height: calc(100% - 78px); padding: 22px 22px 24px; border-radius: 18px;
        background: #fff; border: 1px solid #e8ecf4; box-shadow: 0 14px 28px -26px rgba(15, 23, 42, .55);
    }
    .fz .fz-step-title { margin: 0 0 8px; font-size: 19px !important; line-height: 1.25; color: #1e3a8a !important; }
    .fz-step-text, .fz-step-text p { margin: 0; font-size: 14.5px; line-height: 1.7; color: #5b6476; }

    /* Important information: one navy panel */
    .fz-notice {
        position: relative; isolation: isolate; overflow: hidden;
        display: grid; grid-template-columns: repeat(var(--n, 2), minmax(0, 1fr));
        max-width: 1100px; margin: 0 auto; padding: 40px 12px; border-radius: 24px;
        background: linear-gradient(120deg, #1e3a8a 0%, #1e3a8a 45%, #2f56b8 100%);
        box-shadow: 0 26px 50px -34px rgba(15, 23, 42, .8);
    }
    .fz-notice::before, .fz-notice::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; border: 1.5px solid #fbbf24; opacity: .14; }
    .fz-notice::before { right: -90px; bottom: -120px; width: 300px; height: 300px; }
    .fz-notice::after  { right: -30px; bottom: -60px; width: 180px; height: 180px; }
    .fz-note { display: flex; gap: 20px; padding: 6px 34px; }
    .fz-note + .fz-note { border-left: 1px solid rgba(255, 255, 255, .14); }
    .fz-note-num {
        flex: none; display: flex; align-items: center; justify-content: center;
        width: 46px; height: 46px; border-radius: 50%; border: 1px solid rgba(251, 191, 36, .55);
        font-family: var(--vvu-title-font) !important; font-size: 17px; color: #fbbf24 !important;
    }
    .fz .fz-note-title { margin: 4px 0 8px; font-size: 20px !important; line-height: 1.25; color: #fff !important; }
    .fz-note-text, .fz-note-text p { margin: 0; font-size: 15px; line-height: 1.7; color: rgba(255, 255, 255, .8) !important; }
    .fz-note-text a { color: #fbbf24 !important; }

    /* Support services: list of cards beside a framed photo */
    .fz-support { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 64px; align-items: center; max-width: 1180px; margin: 0 auto; }
    .fz-svc-list { display: grid; gap: 14px; }
    .fz-svc {
        display: flex; gap: 18px; align-items: flex-start; padding: 18px 20px; border-radius: 16px;
        background: #fff; border: 1px solid #e8ecf4; transition: border-color .25s ease, box-shadow .25s ease, transform .25s ease;
    }
    .fz-svc:hover { border-color: #c9d3e6; box-shadow: 0 16px 30px -26px rgba(15, 23, 42, .6); transform: translateX(4px); }
    .fz-svc-num {
        flex: none; display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 12px;
        background: #eef2fa; font-family: var(--vvu-title-font) !important; font-size: 16px; color: #1e3a8a !important;
    }
    .fz .fz-svc-title { margin: 2px 0 4px; font-size: 18px !important; line-height: 1.3; color: #1e3a8a !important; }
    .fz-svc-text, .fz-svc-text p { margin: 0; font-size: 14.5px; line-height: 1.65; color: #5b6476; }
    .fz-photo { position: relative; padding: 0 18px 18px 0; }
    .fz-photo::before {
        content: ""; position: absolute; top: 18px; left: 18px; right: 0; bottom: 0;
        border-radius: 26px; border: 1.5px solid #fbbf24;
    }
    .fz-photo img { position: relative; display: block; width: 100%; height: 460px; object-fit: cover; border-radius: 26px; box-shadow: 0 30px 50px -34px rgba(15, 23, 42, .7); }

    /* Quick resources: coloured tiles */
    .fz-res { display: grid; grid-template-columns: repeat(var(--n, 4), minmax(0, 1fr)); gap: 20px; max-width: 1180px; margin: 0 auto; }
    .fz-tile {
        --t: linear-gradient(135deg, #1e3a8a 0%, #3f6fd8 100%);
        position: relative; isolation: isolate; overflow: hidden;
        display: flex; flex-direction: column; min-height: 178px; padding: 24px; border-radius: 20px;
        background: var(--t); color: #fff !important; text-decoration: none !important;
        box-shadow: 0 18px 30px -26px rgba(15, 23, 42, .8); transition: transform .3s ease, box-shadow .3s ease;
    }
    .fz-tile:nth-child(4n+2) { --t: linear-gradient(135deg, #07504e 0%, #1fae94 100%); }
    .fz-tile:nth-child(4n+3) { --t: linear-gradient(135deg, #3b1c7d 0%, #b0479f 100%); }
    .fz-tile:nth-child(4n+4) { --t: linear-gradient(135deg, #5c0f2a 0%, #d0514c 100%); }
    .fz-tile::before, .fz-tile::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; border: 1.5px solid #fff; opacity: .16; transition: transform .5s ease; }
    .fz-tile::before { top: -60px; right: -60px; width: 170px; height: 170px; }
    .fz-tile::after  { top: -28px; right: -28px; width: 100px; height: 100px; }
    a.fz-tile:hover { transform: translateY(-5px); box-shadow: 0 26px 40px -28px rgba(15, 23, 42, .85); }
    a.fz-tile:hover::before, a.fz-tile:hover::after { transform: scale(1.12); }
    .fz .fz-tile-title { margin: 0 0 6px; font-size: 20px !important; line-height: 1.25; color: #fff !important; }
    .fz-tile-sub { font-size: 14px; color: rgba(255, 255, 255, .78) !important; }
    .fz-tile-go {
        align-self: flex-start; margin-top: auto; padding: 6px 14px; border-radius: 999px;
        background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .28);
        font-size: 13px; font-weight: 600; color: #fff !important; transition: background .25s ease;
    }
    a.fz-tile:hover .fz-tile-go { background: rgba(255, 255, 255, .28); }

    .dark .fz { background: #111827; }
    .dark .fz--soft { background: #0b1220; }
    .dark .fz .fz-h2, .dark .fz .fz-step-title, .dark .fz .fz-svc-title { color: #f1f5f9 !important; }
    .dark .fz-step-card, .dark .fz-svc { background: #1f2937; border-color: #374151; }
    .dark .fz-step-text, .dark .fz-step-text p, .dark .fz-svc-text, .dark .fz-svc-text p, .dark .fz-sub { color: #cbd5e1; }

    @media (max-width: 1023px) {
        .fz-steps, .fz-res { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fz-step::after { display: none; }
        .fz-support { grid-template-columns: 1fr; gap: 40px; }
        .fz-photo img { height: 380px; }
    }
    @media (max-width: 767px) {
        .fz { padding: 60px 0; }
        .fz-head { margin-bottom: 32px; }
        .fz .fz-h2 { font-size: 28px !important; }
        .fz-sub { font-size: 15.5px; }
        .fz-steps { grid-template-columns: 1fr; gap: 0; }
        .fz-step { display: flex; gap: 16px; text-align: left; padding-bottom: 16px; }
        .fz-step::after { display: block; top: 52px; left: 25px; width: 0; height: calc(100% - 52px); border-top: 0; border-left: 2px dashed #c9d3e6; }
        .fz-step:last-child::after { display: none; }
        .fz-dot { flex: none; width: 50px; height: 50px; margin: 0; font-size: 18px; }
        .fz-step-card { height: auto; flex: 1; padding: 16px 18px; }
        .fz-notice { grid-template-columns: 1fr; padding: 22px 4px; }
        .fz-note { padding: 16px 20px; }
        .fz-note + .fz-note { border-left: 0; border-top: 1px solid rgba(255, 255, 255, .14); }
        .fz-res { grid-template-columns: 1fr; gap: 14px; }
        .fz-tile { min-height: 140px; }
        .fz-photo img { height: 280px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .fz-dot, .fz-svc, .fz-tile, .fz-tile::before, .fz-tile::after { transition: none !important; }
    }
</style>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="vm-hx relative min-h-[50vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($hero_image); ?>" 
                 alt="VVU Campus" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400"><?php echo strip_tags($hero_badge); ?></span>
                </div>
                
                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo $hero_title; ?> <br>
                    <span class="text-4xl sm:text-5xl md:text-6xl lg:text-6xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-4"><?php echo strip_tags($hero_subtitle); ?></span>
                </h1>
                
                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote($hero_description); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Dynamic Sections -->
    <?php foreach ($sections as $section): ?>
        <?php 
        $section_key = $section['section_key'];
        $section_items = $items_by_section[$section_key] ?? [];
        if (empty($section_items) && $section_key !== 'grading') continue;
        ?>

        <?php if ($section_key === 'requirements'): ?>
            <!-- Entry Requirements Section -->
            <section class="fz" id="requirements">
                <div class="container">
                    <div class="fz-head">
                        <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                        <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                    </div>
                    <div class="gx-grid gx-grid--2">
                        <?php foreach ($section_items as $gx_i => $item): ?>
                        <article class="gx-card">
                            <div class="gx-head">
                                <span class="gx-num" aria-hidden="true"><?php echo str_pad((string) ($gx_i + 1), 2, '0', STR_PAD_LEFT); ?></span>
                                <div class="gx-title" role="heading" aria-level="3"><?php echo strip_tags($item['item_title']); ?></div>
                            </div>
                            <div class="gx-body"><?php echo $item['item_description']; ?></div>
                            <?php if ($item['item_subtitle']): ?>
                            <div class="gx-foot"><span class="gx-pill"><?php echo strip_tags($item['item_subtitle']); ?></span></div>
                            <?php endif; ?>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

        <?php elseif ($section_key === 'checklist'): ?>
            <!-- Freshmen Checklist Section -->
            <section class="fz fz--soft" id="checklist">
                <div class="container">
                    <div class="fz-head">
                        <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                        <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                    </div>

                    <ol class="fz-steps" style="--n:<?php echo min(count($section_items), 4); ?>">
                        <?php foreach ($section_items as $fz_i => $item): ?>
                        <li class="fz-step">
                            <div class="fz-dot" aria-hidden="true"><?php echo $fz_i + 1; ?></div>
                            <div class="fz-step-card">
                                <h3 class="fz-step-title"><?php echo strip_tags($item['item_title']); ?></h3>
                                <div class="fz-step-text"><?php echo $item['item_description']; ?></div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </section>

        <?php elseif ($section_key === 'grading'): ?>
            <!-- Grading System Section -->
            <section class="fz" id="grading">
                <div class="container">
                    <div class="fz-head">
                        <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                        <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                    </div>

                    <style>
                    .fg-wrap {
                        max-width: 860px; margin: 0 auto;
                        background: #fff; border: 1px solid #e5e9f2; border-radius: 18px;
                        box-shadow: 0 18px 40px rgba(23, 37, 84, .08);
                        overflow: hidden;
                    }
                    .fg-scroll { overflow-x: auto; }
                    .fg-table { width: 100%; min-width: 520px; border-collapse: collapse; text-align: left; }
                    .fg-table thead th {
                        padding: 18px 26px;
                        background: #1e3a8a;
                        font-family: 'Open Sans', sans-serif; font-size: 12.5px; font-weight: 600;
                        letter-spacing: .14em; text-transform: uppercase;
                        color: #fff; border: 0;
                    }
                    .fg-table thead th:first-child { color: #fbbf24; }
                    .fg-table thead tr { border-bottom: 0; }
                    .fg-table tbody td {
                        padding: 14px 26px;
                        font-size: 15px; font-weight: 500; color: #334155;
                        border-bottom: 1px solid #eef1f6;
                        vertical-align: middle;
                    }
                    .fg-table tbody tr:last-child td { border-bottom: 0; }
                    .fg-table tbody tr { transition: background .2s ease; }
                    .fg-table tbody tr:hover { background: #f8fafc; }
                    .fg-grade {
                        display: inline-flex; align-items: center; justify-content: center;
                        min-width: 44px; height: 32px; padding: 0 10px; border-radius: 8px;
                        background: #eef2ff; color: #1e3a8a !important;
                        font-size: 14px; font-weight: 700; letter-spacing: .02em;
                    }
                    .fg-letter { color: #1e3a8a; font-weight: 600; }
                    .fg-tag {
                        display: inline-block; padding: 4px 12px; border-radius: 999px;
                        font-size: 13px; font-weight: 600;
                        background: #f1f5f9; color: #475569 !important;
                    }
                    .fg-tag p { margin: 0; color: inherit; }
                    .fg-tag--top  { background: #1e3a8a; color: #fbbf24 !important; }
                    .fg-tag--high { background: #eef2ff; color: #1e3a8a !important; }
                    .fg-tag--pass { background: #fef3c7; color: #92400e !important; }
                    .dark .fg-wrap { background: #111827; border-color: #1f2937; }
                    .dark .fg-table tbody td { color: #e5e7eb; border-color: #1f2937; }
                    .dark .fg-table tbody tr:hover { background: #1f2937; }
                    .dark .fg-letter { color: #f1f5f9; }
                    @media (max-width: 640px) {
                        .fg-table thead th, .fg-table tbody td { padding-left: 16px; padding-right: 16px; }
                    }
                    </style>

                    <div class="fg-wrap">
                        <div class="fg-scroll">
                        <table class="fg-table">
                            <thead>
                                <tr>
                                    <th scope="col">WASSCE</th>
                                    <th scope="col">SSSCE</th>
                                    <th scope="col">GBCE</th>
                                    <th scope="col">Interpretation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($section_items)): ?>
                                    <?php foreach ($section_items as $item):
                                        $fg_interp = trim(strip_tags($item['item_description']));
                                        $fg_key = strtolower($fg_interp);
                                        if (strpos($fg_key, 'excellent') !== false)      $fg_mod = 'top';
                                        elseif (strpos($fg_key, 'good') !== false)       $fg_mod = 'high';
                                        elseif (strpos($fg_key, 'credit') !== false
                                             || strpos($fg_key, 'pass') !== false)       $fg_mod = 'pass';
                                        else                                              $fg_mod = '';
                                    ?>
                                    <tr>
                                        <td><span class="fg-grade"><?php echo htmlspecialchars(strip_tags($item['item_title'])); ?></span></td>
                                        <td class="fg-letter"><?php echo htmlspecialchars(strip_tags($item['item_subtitle'])); ?></td>
                                        <td class="fg-letter"><?php echo htmlspecialchars(strip_tags($item['item_stat_value'])); ?></td>
                                        <td><span class="fg-tag<?php echo $fg_mod ? ' fg-tag--' . $fg_mod : ''; ?>"><?php echo htmlspecialchars($fg_interp); ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" style="text-align:center; padding:28px; color:#94a3b8; font-style:italic;">No grading data found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </section>

        <?php elseif ($section_key === 'important'): ?>
            <!-- Important Information Section -->
            <section class="fz fz--soft" id="important">
                <div class="container">
                    <div class="fz-head">
                        <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                        <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                    </div>

                    <div class="fz-notice" style="--n:<?php echo min(count($section_items), 3); ?>">
                        <?php foreach ($section_items as $fz_i => $item): ?>
                        <div class="fz-note">
                            <div class="fz-note-num" aria-hidden="true"><?php echo str_pad((string) ($fz_i + 1), 2, '0', STR_PAD_LEFT); ?></div>
                            <div>
                                <h3 class="fz-note-title"><?php echo strip_tags($item['item_title']); ?></h3>
                                <div class="fz-note-text"><?php echo $item['item_description']; ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

        <?php elseif ($section_key === 'support'): ?>
            <!-- Support Services Section -->
            <section class="fz" id="support">
                <div class="container">
                    <div class="fz-support">
                        <div>
                            <div class="fz-head fz-head--left">
                                <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                                <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                            </div>
                            <div class="fz-svc-list">
                                <?php foreach ($section_items as $fz_i => $item): ?>
                                <div class="fz-svc">
                                    <div class="fz-svc-num" aria-hidden="true"><?php echo str_pad((string) ($fz_i + 1), 2, '0', STR_PAD_LEFT); ?></div>
                                    <div>
                                        <h3 class="fz-svc-title"><?php echo strip_tags($item['item_title']); ?></h3>
                                        <div class="fz-svc-text"><?php echo $item['item_description']; ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="fz-photo">
                            <img src="<?php echo strip_tags($section['section_image'] ?: 'images/happy_students.png'); ?>" alt="Student support at Valley View University">
                        </div>
                    </div>
                </div>
            </section>

        <?php elseif ($section_key === 'resources'): ?>
            <!-- Quick Resources Section -->
            <section class="fz fz--soft" id="resources">
                <div class="container">
                    <div class="fz-head">
                        <h2 class="fz-h2"><?php echo strip_tags($section['section_title']); ?></h2>
                        <?php if (!empty($section['section_subtitle'])): ?><p class="fz-sub"><?php echo strip_tags($section['section_subtitle']); ?></p><?php endif; ?>
                    </div>

                    <div class="fz-res" style="--n:<?php echo min(count($section_items), 4); ?>">
                        <?php foreach ($section_items as $item):
                            $fz_link = trim(strip_tags((string) ($item['item_link'] ?? '')));
                            $fz_tag = $fz_link !== '' ? 'a' : 'div';
                        ?>
                        <<?php echo $fz_tag; ?> class="fz-tile"<?php if ($fz_link !== ''): ?> href="<?php echo htmlspecialchars($fz_link); ?>"<?php endif; ?>>
                            <h3 class="fz-tile-title"><?php echo strip_tags($item['item_title']); ?></h3>
                            <?php if (!empty($item['item_subtitle'])): ?><div class="fz-tile-sub"><?php echo strip_tags($item['item_subtitle']); ?></div><?php endif; ?>
                            <?php if ($fz_link !== ''): ?><div class="fz-tile-go">Open &rarr;</div><?php endif; ?>
                        </<?php echo $fz_tag; ?>>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- CTA Section -->
    <?php if (!empty($page_data['cta_title'])): ?>
    <section class="relative py-24 overflow-hidden">
        <div class="absolute inset-0 bg-blue-900"></div>
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
        <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-yellow-500/10 rounded-full blur-[150px] -mr-72 -mt-72"></div>
        <div class="absolute bottom-0 left-0 w-[600px] h-[600px] bg-blue-500/10 rounded-full blur-[150px] -ml-72 -mb-72"></div>
        
        <div class="container relative z-10">
            <div class="vm-cx">
                <span class="vm-cx-kicker">Welcome, Freshmen</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo $page_data['cta_title']; ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <p class="vm-cx-text"><?php echo strip_tags($page_data['cta_subtitle']); ?></p>
                <div class="vm-cx-actions">
                    <a href="<?php echo strip_tags($page_data['cta_button_link'] ?: 'apply.php'); ?>" class="vm-cx-btn vm-cx-btn--gold"><?php echo strip_tags($page_data['cta_button_text'] ?: 'Apply Now'); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                </div>
                
                <!-- Stats row if exists -->
                <?php
                $stmt = $pdo->prepare("SELECT * FROM academic_pages_stats WHERE page_key = ? ORDER BY display_order");
                $stmt->execute([$page_key]);
                $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <?php if (!empty($stats)): ?>
                <div class="mt-14 sm:mt-20 grid grid-cols-3 gap-3 sm:gap-12 border-t border-white/10 pt-10 sm:pt-16">
                    <?php foreach ($stats as $stat): ?>
                    <div>
                        <div class="text-[32px] sm:text-6xl font-black text-yellow-400 mb-1 sm:mb-2"><?php echo strip_tags($stat['stat_value']); ?></div>
                        <div class="text-blue-200 uppercase tracking-wide sm:tracking-widest text-[13px] leading-tight sm:text-2xl font-black"><?php echo strip_tags($stat['stat_label']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php
include 'includes/footer.php';
?>