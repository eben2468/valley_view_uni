<?php
$page_title = "Download Forms - Valley View University";
$active_page = "admissions";
require_once 'includes/db_connect.php';
include 'includes/header.php';

// Fetch page content
$stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = 'download_forms'");
$stmt->execute();
$page_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch sections
$stmt = $pdo->prepare("SELECT * FROM academic_pages_sections WHERE page_key = 'download_forms' AND is_active = 1 ORDER BY display_order");
$stmt->execute();
$sections_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$sections = [];
foreach ($sections_raw as $s) {
    $sections[$s['section_key']] = $s;
}

// Fetch items
$stmt = $pdo->prepare("SELECT * FROM academic_pages_items WHERE page_key = 'download_forms' AND is_active = 1 ORDER BY display_order");
$stmt->execute();
$items_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
$items = [];
foreach ($items_raw as $i) {
    $items[$i['section_key']][] = $i;
}

// Fetch stats
$stmt = $pdo->prepare("SELECT * FROM academic_pages_stats WHERE page_key = 'download_forms' AND is_active = 1 ORDER BY display_order");
$stmt->execute();
$stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * A human-readable name for the saved file.
 *
 * Uploaded forms are stored under a generated name (form_1755….pdf) so that a
 * hostile filename can never be written into the web root. That is the right
 * thing on disk and the wrong thing in the visitor's Downloads folder, so the
 * anchor's download attribute renames it to the form's title on the way out.
 */
function vvu_form_filename($title, $href)
{
    $extension = strtolower(pathinfo(parse_url($href, PHP_URL_PATH), PATHINFO_EXTENSION));
    $name = trim(preg_replace('/[^A-Za-z0-9]+/', ' ', strip_tags((string) $title)));

    if ($name === '') {
        return '';
    }

    return str_replace(' ', '-', $name) . ($extension !== '' ? '.' . $extension : '');
}

/**
 * Work out what a stored item_link actually points at.
 *
 * item_link is free text typed into the admin panel (manage_resources_pages.php
 * "Link URL / File Path"), so a card can be one of two quite different things:
 *
 *   - a document to download — the usual case, a PDF in uploads/Download Forms/
 *   - a link to somewhere else — another page on the site, or an external URL
 *
 * The two cannot be rendered the same way. A page link given the `download`
 * attribute makes the browser save the HTML instead of opening it, so the card
 * has to know which kind it is holding.
 *
 * Returns null when the target is a file that is not on disk, so the caller can
 * render the card without a dead button instead of sending anyone to a 404.
 *
 * @return array{href:string,kind:string}|null  kind is 'file', 'page' or 'external'
 */
function vvu_form_target($link)
{
    $link = trim((string) $link);
    if ($link === '') {
        return null;
    }

    // Absolute URLs and protocol-relative links leave the site.
    if (preg_match('~^([a-z][a-z0-9+.-]*:|//)~i', $link)) {
        return ['href' => $link, 'kind' => 'external'];
    }

    // An internal page, with or without a query string or fragment.
    if (preg_match('~\.php($|[?#])~i', $link)) {
        return ['href' => $link, 'kind' => 'page'];
    }

    $path = ltrim(str_replace('\\', '/', $link), '/');
    $name = basename($path);

    // The path as typed first, then the two places the file is actually likely
    // to be. Anything that resolves is good enough — the DB is repaired
    // separately by tools/fix_download_form_links.php.
    foreach ([$path, 'uploads/Download Forms/' . $name, 'uploads/' . $name] as $candidate) {
        if ($name !== '' && is_file(__DIR__ . '/' . $candidate)) {
            return [
                'href' => implode('/', array_map('rawurlencode', explode('/', $candidate))),
                'kind' => 'file',
            ];
        }
    }

    // Not a file on disk. A bare path with no extension is almost certainly a
    // link the admin typed (a pretty URL or a folder), so treat it as one
    // rather than showing "Coming Soon" for something that works.
    if (!preg_match('~\.[a-z0-9]{2,5}$~i', $name)) {
        return ['href' => $path, 'kind' => 'page'];
    }

    return null;
}

?>

<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    .animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.8s ease-out forwards; }
    .animate-float { animation: float 4s ease-in-out infinite; }
    
    .glass {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    .dark .glass {
        background: rgba(31, 41, 55, 0.85);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .download-card {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .download-card:hover { 
        transform: translateY(-10px);
        box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.15);
    }

    .section-spacing {
        padding-top: 8rem;
        padding-bottom: 8rem;
    }

    /* Force white color for icons in colored containers */
    [class*="bg-gradient"] .material-symbols-outlined,
    [class*="bg-blue-600"] .material-symbols-outlined,
    [class*="bg-purple-600"] .material-symbols-outlined,
    [class*="bg-green-600"] .material-symbols-outlined,
    [class*="bg-yellow-500"] .material-symbols-outlined,
    [class*="bg-gray-700"] .material-symbols-outlined,
    .download-card [class*="from-"] .material-symbols-outlined {
        color: white !important;
    }
    /* Download Forms: documents area and help section (hero and call-to-action untouched) */
    .dfx-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 22px; margin-bottom: 40px; }
    .dfx-wrap .dfx-h2 { margin: 0 0 8px; font-size: 40px !important; line-height: 1.15; color: #1e3a8a !important; }
    .dfx-lead { margin: 0; font-size: 17px; line-height: 1.6; color: #64748b; }
    .dfx-jump { display: flex; flex-wrap: wrap; gap: 8px; }
    .dfx-jump a {
        display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px;
        background: #f3f6fc; border: 1px solid #e3e9f5; font-size: 13.5px; font-weight: 500; color: #1e3a8a !important;
        text-decoration: none !important; transition: background .2s ease, border-color .2s ease;
    }
    .dfx-jump a:hover { background: #e8eefb; border-color: #c9d6f0; }
    .dfx-jump b { display: inline-flex; align-items: center; justify-content: center; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: #1e3a8a; font-size: 12px; font-weight: 600; color: #fff; }

    .dfx-groups { display: grid; gap: 22px; }
    .dfx-group {
        --c: #1e3a8a; --c2: #3f6fd8; --soft: #eef2fa;
        scroll-margin-top: 110px; padding: 30px; border-radius: 24px; background: #f7f9fd; border: 1px solid #edf1f8;
    }
    .dfx-group--purple   { --c: #4c2a8f; --c2: #b0479f; --soft: #f1ecfa; }
    .dfx-group--teal     { --c: #0f6e6a; --c2: #1fae94; --soft: #e6f5f2; }
    .dfx-group--gold     { --c: #a15c07; --c2: #e0a526; --soft: #fdf3e1; }
    .dfx-group--burgundy { --c: #7a1a33; --c2: #d0514c; --soft: #fbeef0; }
    .dfx-group-head { display: flex; align-items: center; gap: 16px; margin-bottom: 22px; }
    .dfx-group-mark { flex: none; width: 10px; height: 40px; border-radius: 999px; background: linear-gradient(180deg, var(--c2), var(--c)); }
    .dfx-wrap .dfx-group-title { margin: 0; font-size: 24px !important; line-height: 1.2; color: #1e3a8a !important; }
    .dfx-group-count { margin-top: 3px; font-size: 13.5px; color: var(--c) !important; }

    .dfx-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
    .dfx-card {
        position: relative; display: flex; flex-direction: column; overflow: hidden;
        padding: 22px 22px 18px; border-radius: 18px; background: #fff; border: 1px solid #e8ecf4;
        box-shadow: 0 14px 28px -26px rgba(15, 23, 42, .55);
        transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;
    }
    .dfx-card:hover { transform: translateY(-4px); border-color: #d6deee; box-shadow: 0 24px 40px -28px rgba(15, 23, 42, .6); }
    .dfx-top { position: relative; z-index: 1; display: flex; gap: 16px; align-items: flex-start; }
    .dfx-doc {
        position: relative; flex: none; display: flex; align-items: flex-end; justify-content: center;
        width: 50px; height: 62px; padding-bottom: 9px; border-radius: 8px 16px 8px 8px;
        background: linear-gradient(160deg, var(--c2), var(--c));
        box-shadow: 0 10px 18px -12px var(--c);
        font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #fff !important;
    }
    .dfx-doc::before {
        content: ""; position: absolute; top: 0; right: 0; width: 16px; height: 16px;
        border-radius: 0 0 0 6px; background: rgba(255, 255, 255, .45);
    }
    .dfx-doc::after { content: ""; position: absolute; top: 20px; left: 11px; right: 11px; height: 14px; border-top: 2px solid rgba(255,255,255,.55); border-bottom: 2px solid rgba(255,255,255,.55); }
    .dfx-title { margin: 2px 0 6px; font-size: 16px; font-weight: 600; line-height: 1.35; color: #1e293b; }
    .dfx-text { margin: 0; font-size: 14px; line-height: 1.6; color: #64748b; }
    .dfx-btn {
        position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 10px;
        margin-top: auto; padding: 10px 16px; border-radius: 12px;
        background: var(--soft); font-size: 14px; font-weight: 600; color: var(--c) !important; text-decoration: none !important;
        transition: background .25s ease, color .25s ease;
    }
    .dfx-card-body { flex: 1 1 auto; padding-bottom: 18px; }
    a.dfx-btn:hover, .dfx-card:hover a.dfx-btn { background: var(--c); color: #fff !important; }
    .dfx-btn em { font-style: normal; font-size: 16px; transition: transform .25s ease; }
    a.dfx-btn:hover em { transform: translateY(2px); }
    .dfx-btn--off { background: #f1f5f9; color: #94a3b8 !important; font-weight: 500; }

    .dfx-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-top: 30px; }
    .dfx-stat { padding: 22px; border-radius: 18px; background: linear-gradient(120deg, #1e3a8a, #2f56b8); text-align: center; }
    .dfx-stat-v { font-family: var(--vvu-title-font) !important; font-size: 32px; line-height: 1.1; color: #fff !important; }
    .dfx-stat-l { margin-top: 6px; font-size: 13.5px; color: rgba(255, 255, 255, .8) !important; }

    /* Need assistance */
    .dfx-help { padding: 88px 0; background: #f6f8fc; }
    .dfx-help-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 64px; align-items: center; max-width: 1180px; margin: 0 auto; }
    .dfx-help .dfx-h2 { margin: 0 0 10px; font-size: 40px !important; line-height: 1.15; color: #1e3a8a !important; }
    .dfx-help .dfx-lead { margin-bottom: 26px; }
    .dfx-steps { display: grid; gap: 14px; }
    .dfx-step {
        display: flex; gap: 18px; align-items: flex-start; padding: 18px 20px; border-radius: 16px;
        background: #fff; border: 1px solid #e8ecf4; color: inherit; text-decoration: none !important;
        transition: border-color .25s ease, box-shadow .25s ease, transform .25s ease;
    }
    a.dfx-step:hover, div.dfx-step:hover { border-color: #c9d3e6; box-shadow: 0 16px 30px -26px rgba(15, 23, 42, .6); transform: translateX(4px); }
    .dfx-step-num {
        flex: none; display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%;
        background: #1e3a8a; font-family: var(--vvu-title-font) !important; font-size: 16px; color: #fbbf24 !important;
    }
    .dfx-help .dfx-step-title { margin: 2px 0 4px; font-size: 18px !important; line-height: 1.3; color: #1e3a8a !important; }
    .dfx-step-text { margin: 0; font-size: 14.5px; line-height: 1.65; color: #5b6476; }
    .dfx-step-go { display: inline-block; margin-top: 6px; font-size: 13.5px; font-weight: 600; color: #1e3a8a !important; }
    .dfx-photo { position: relative; padding: 0 18px 18px 0; }
    .dfx-photo::before { content: ""; position: absolute; top: 18px; left: 18px; right: 0; bottom: 0; border-radius: 26px; border: 1.5px solid #fbbf24; }
    .dfx-photo img { position: relative; display: block; width: 100%; height: 440px; object-fit: cover; border-radius: 26px; box-shadow: 0 30px 50px -34px rgba(15, 23, 42, .7); }

    .dark .dfx-group { background: #111827; border-color: #1f2937; }
    .dark .dfx-card, .dark .dfx-step { background: #1f2937; border-color: #374151; }
    .dark .dfx-title { color: #f1f5f9; }
    .dark .dfx-text, .dark .dfx-step-text, .dark .dfx-lead { color: #cbd5e1; }
    .dark .dfx-help { background: #0b1220; }

    @media (max-width: 1023px) {
        .dfx-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dfx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dfx-help-grid { grid-template-columns: 1fr; gap: 40px; }
        .dfx-photo img { height: 360px; }
    }
    @media (max-width: 640px) {
        .dfx-wrap .dfx-h2, .dfx-help .dfx-h2 { font-size: 28px !important; }
        .dfx-lead { font-size: 15.5px; }
        .dfx-group { padding: 20px 16px; border-radius: 20px; }
        .dfx-jump { flex-wrap: nowrap; overflow-x: auto; width: 100%; padding-bottom: 4px; scrollbar-width: none; }
        .dfx-jump a { flex: none; }
        .dfx-wrap .dfx-group-title { font-size: 20px !important; }
        .dfx-grid { grid-template-columns: 1fr; gap: 14px; }
        .dfx-help { padding: 60px 0; }
        .dfx-photo img { height: 260px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .dfx-card, .dfx-btn, .dfx-step { transition: none !important; }
    }
</style>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="vm-hx relative min-h-[60vh] flex items-center overflow-hidden bg-gray-900">
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($page_data['hero_image'] ?? 'Education-Website-and-AdminPanel/images/pro-bg.jpg'); ?>" 
                 alt="VVU Downloads" class="w-full h-full object-cover animate-slow-zoom opacity-50">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <?php if ($page_data['hero_badge']): ?>
                <div class="inline-flex items-center gap-4 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400"><?php echo strip_tags($page_data['hero_badge']); ?></span>
                </div>
                <?php endif; ?>
                
                <h1 class="text-7xl sm:text-8xl md:text-9xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo $page_data['hero_title']; ?> <br>
                    <span class="text-5xl sm:text-6xl md:text-7xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-4"><?php echo $page_data['hero_subtitle']; ?></span>
                </h1>
                
                <p class="text-2xl sm:text-3xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote(strip_tags($page_data['hero_description'])); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <?php
    $sections_list = [
        'undergrad' => '',
        'postgrad'  => 'purple',
        'nursing'   => 'teal',
        'french'    => 'gold',
        'others'    => 'burgundy',
    ];
    $dfx_groups = [];
    foreach ($sections_list as $key => $tone) {
        if (!isset($sections[$key])) continue;
        $dfx_groups[$key] = ['section' => $sections[$key], 'items' => $items[$key] ?? [], 'tone' => $tone];
    }
    ?>
    <section class="py-28 bg-white dark:bg-gray-800 relative z-20 -mt-20 mx-auto max-w-[1800px] rounded-[3rem] shadow-2xl overflow-hidden">
        <div class="container px-8 md:px-16 dfx-wrap">
            <div class="dfx-head">
                <div>
                    <h2 class="dfx-h2">Available Documents</h2>
                    <p class="dfx-lead">Browse and download official university forms</p>
                </div>
                <?php if (count($dfx_groups) > 1): ?>
                <div class="dfx-jump" role="navigation" aria-label="Form categories">
                    <?php foreach ($dfx_groups as $key => $g): ?>
                    <a href="#forms-<?php echo $key; ?>"><?php echo strip_tags($g['section']['section_title']); ?> <b><?php echo count($g['items']); ?></b></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="dfx-groups">
                <?php foreach ($dfx_groups as $key => $g):
                    $section_items = $g['items'];
                    $n = count($section_items);
                ?>
                <div class="dfx-group<?php echo $g['tone'] ? ' dfx-group--' . $g['tone'] : ''; ?>" id="forms-<?php echo $key; ?>">
                    <div class="dfx-group-head">
                        <div class="dfx-group-mark" aria-hidden="true"></div>
                        <div>
                            <h3 class="dfx-group-title"><?php echo strip_tags($g['section']['section_title']); ?></h3>
                            <div class="dfx-group-count"><?php echo $n; ?> <?php echo $n === 1 ? 'form' : 'forms'; ?> available</div>
                        </div>
                    </div>
                    <div class="dfx-grid">
                        <?php
                        foreach ($section_items as $item):
                            $target = vvu_form_target($item['item_link']);
                            // A file is saved, a link is followed. Only the
                            // first gets the download attribute; giving it to a
                            // page link would save the HTML instead of opening it.
                            $is_file = $target !== null && $target['kind'] === 'file';
                            $is_away = $target !== null && $target['kind'] === 'external';
                            // The badge defaults to the file type; a link is not a PDF.
                            $badge = $item['item_subtitle'] ?: ($is_file ? 'PDF' : 'Link');
                        ?>
                        <div class="dfx-card">
                            <div class="dfx-card-body">
                                <div class="dfx-top">
                                    <div class="dfx-doc" aria-hidden="true"><?php echo htmlspecialchars(mb_substr(strip_tags($badge), 0, 5)); ?></div>
                                    <div>
                                        <h4 class="dfx-title"><?php echo strip_tags($item['item_title']); ?></h4>
                                        <p class="dfx-text"><?php echo strip_tags($item['item_description']); ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php if ($target !== null): ?>
                            <a href="<?php echo htmlspecialchars($target['href'], ENT_QUOTES); ?>"
                               <?php if ($is_file): ?>download="<?php echo htmlspecialchars(vvu_form_filename($item['item_title'], $target['href']), ENT_QUOTES); ?>"<?php endif; ?>
                               <?php if ($is_away): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
                               class="dfx-btn"><?php echo $is_file ? 'Download form <em aria-hidden="true">&darr;</em>' : 'Open page <em aria-hidden="true">&rarr;</em>'; ?></a>
                            <?php else: ?>
                            <div class="dfx-btn dfx-btn--off" title="This form has not been uploaded yet.">Coming soon</div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($stats)): ?>
            <div class="dfx-stats">
                <?php foreach ($stats as $stat): ?>
                <div class="dfx-stat">
                    <div class="dfx-stat-v"><?php echo strip_tags($stat['stat_value']); ?><?php echo strip_tags($stat['stat_suffix']); ?></div>
                    <div class="dfx-stat-l"><?php echo strip_tags($stat['stat_label']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- How to Apply Section -->
    <?php if (isset($sections['help'])): ?>
    <section class="dfx-help">
        <div class="container">
            <div class="dfx-help-grid">
                <div>
                    <h2 class="dfx-h2"><?php echo strip_tags($sections['help']['section_title']); ?></h2>
                    <?php if (!empty($sections['help']['section_subtitle'])): ?>
                    <p class="dfx-lead"><?php echo strip_tags($sections['help']['section_subtitle']); ?></p>
                    <?php endif; ?>
                    <div class="dfx-steps">
                        <?php foreach ($items['help'] ?? [] as $index => $item):
                            $help_text = trim(strip_tags((string) $item['item_description']));
                            if (strcasecmp($help_text, 'none') === 0) $help_text = '';
                            $help_link = vvu_form_target($item['item_link'] ?? '');
                            $help_tag = $help_link ? 'a' : 'div';
                        ?>
                        <<?php echo $help_tag; ?> class="dfx-step"<?php if ($help_link): ?> href="<?php echo htmlspecialchars($help_link['href'], ENT_QUOTES); ?>"<?php if ($help_link['kind'] === 'external'): ?> target="_blank" rel="noopener noreferrer"<?php endif; ?><?php endif; ?>>
                            <div class="dfx-step-num" aria-hidden="true"><?php echo str_pad($index + 1, 2, "0", STR_PAD_LEFT); ?></div>
                            <div>
                                <h3 class="dfx-step-title"><?php echo strip_tags($item['item_title']); ?></h3>
                                <?php if ($help_text !== ''): ?><p class="dfx-step-text"><?php echo $help_text; ?></p><?php endif; ?>
                                <?php if ($help_link): ?><div class="dfx-step-go">Open &rarr;</div><?php endif; ?>
                            </div>
                        </<?php echo $help_tag; ?>>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="dfx-photo">
                    <img src="<?php echo strip_tags($sections['help']['section_image'] ?? 'Education-Website-and-AdminPanel/images/h-adm.jpg'); ?>" alt="Application support at Valley View University">
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA Section -->
    <?php if ($page_data['cta_title']): ?>
    <section class="relative py-32 overflow-hidden">
        <div class="absolute inset-0 bg-blue-900"></div>
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
        
        <div class="container relative z-10 mx-auto max-w-7xl px-8">
            <div class="vm-cx">
                <span class="vm-cx-kicker">Apply Today</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo $page_data['cta_title']; ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <p class="vm-cx-text"><?php echo $page_data['cta_subtitle']; ?></p>
                <div class="vm-cx-actions">
                    <a href="<?php echo strip_tags($page_data['cta_button_link'] ?? 'https://admissions.vvu.edu.gh/'); ?>" class="vm-cx-btn vm-cx-btn--gold"><?php echo strip_tags($page_data['cta_button_text'] ?? 'Apply Online Now'); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                    <a href="contact_us.php" class="vm-cx-btn vm-cx-btn--ghost">Contact Admissions</a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php
include 'includes/footer.php';
?>
