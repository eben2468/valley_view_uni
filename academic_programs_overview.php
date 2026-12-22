<?php
$page_title = "Academic Programs Overview - Valley View University";
$active_page = "academics";
include 'includes/header.php';
echo '<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">';
require_once('includes/db_connect.php');

// Fetch Page Content from new centralized table
$content_stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = 'academic_programs'");
$content_stmt->execute();
$page_data = $content_stmt->fetch();

// Fetch Categories with program counts
$categories_stmt = $pdo->query("
    SELECT pc.*, (SELECT COUNT(*) FROM academic_programs ap WHERE ap.category_id = pc.id AND ap.is_active = 1) as program_count 
    FROM program_categories pc 
    ORDER BY pc.display_order ASC
");
$db_categories = $categories_stmt->fetchAll();

// Fetch All Programs
$programs_stmt = $pdo->query("
    SELECT ap.*, pc.name as category_name, pc.color_1, pc.color_2,
           pd.name as department_name, pd.icon as department_icon,
           pd.display_order as department_order
    FROM academic_programs ap
    JOIN program_categories pc ON ap.category_id = pc.id
    LEFT JOIN program_departments pd ON ap.department_id = pd.id AND pd.is_active = 1
    WHERE ap.is_active = 1
    ORDER BY ap.display_order ASC, ap.title ASC
");
$db_programs = $programs_stmt->fetchAll();

/*
 * Group the programmes as faculty/school -> department -> programmes so they are
 * listed under their department rather than in one flat grid. Units without
 * departments (e.g. the School of Graduate Studies) fall into a single
 * unnamed group that renders without a department heading.
 */
$programs_by_unit = [];
foreach ($db_programs as $program) {
    $unit = $program['category_name'];
    $department = $program['department_name'] ?: '';

    if (!isset($programs_by_unit[$unit])) {
        $programs_by_unit[$unit] = [
            'color_1'     => $program['color_1'],
            'color_2'     => $program['color_2'],
            'departments' => [],
        ];
    }
    if (!isset($programs_by_unit[$unit]['departments'][$department])) {
        $programs_by_unit[$unit]['departments'][$department] = [
            'icon'     => $program['department_icon'] ?: 'school',
            'order'    => $department === '' ? PHP_INT_MAX : (int)$program['department_order'],
            'programs' => [],
        ];
    }
    $programs_by_unit[$unit]['departments'][$department]['programs'][] = $program;
}

// Keep departments in their configured order, unnamed group last.
foreach ($programs_by_unit as &$unit_data) {
    uasort($unit_data['departments'], function ($a, $b) {
        return $a['order'] <=> $b['order'];
    });
}
unset($unit_data);

// Fetch Stats
$stats_stmt = $pdo->query("SELECT * FROM academic_programs_stats ORDER BY display_order ASC");
$db_stats = $stats_stmt->fetchAll();

// Map for quick access
$category_colors = [];
foreach ($db_categories as $cat) {
    $category_colors[$cat['name']] = [$cat['color_1'], $cat['color_2']];
}

// One colour per faculty/school (set in Admin → Program Categories), used by its
// category card, its heading and every programme card under it.
require_once __DIR__ . '/includes/homepage_cards.php';
$category_tones = [];
foreach ($db_categories as $i => $cat) {
    $category_tones[$cat['name']] = vvu_program_tone($cat['style'] ?? '', $i);
}
$tone_vars = fn(array $t) => '--p-bg:' . $t['gradient'] . ';--p-ink:' . $t['title'] . ';--p-pill:' . $t['pill'] . ';--p-accent:' . $t['accent'] . ';--p-dot:' . $t['dot'] . ';--p-arrow:' . $t['arrow'];
?>


<style>
    /* ========================================
       ANIMATIONS
       ======================================== */
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeInDown {
        from { opacity: 0; transform: translateY(-30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.15); }
    }
    @keyframes pulse-glow {
        0%, 100% { box-shadow: 0 0 20px rgba(59, 130, 246, 0.3); }
        50% { box-shadow: 0 0 40px rgba(59, 130, 246, 0.6); }
    }
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
    }
    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    
    .animate-slow-zoom { animation: slowZoom 25s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.7s ease-out forwards; }
    .animate-fadeInDown { animation: fadeInDown 0.7s ease-out forwards; }
    .animate-float { animation: float 4s ease-in-out infinite; }
    
    /* ========================================
       GLASSMORPHISM & EFFECTS
       ======================================== */
    .glass {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.4);
    }
    .dark .glass {
        background: rgba(17, 24, 39, 0.85);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    /* ========================================
       HERO SECTION
       ======================================== */
    .hero-gradient {
        background: linear-gradient(135deg, 
            rgba(0, 33, 71, 0.9) 0%, 
            rgba(30, 64, 175, 0.7) 50%,
            rgba(17, 24, 39, 0.9) 100%);
    }
    
    .hero-h1 span {
        font-size: 0.6em;
        font-weight: bold;
        display: block;
        margin-top: 1rem;
        text-transform: none;
        letter-spacing: -0.05em;
        color: #fbbf24; /* Yellow-400 */
        background: linear-gradient(to right, #fbbf24, #f59e0b);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1;
    }
    
    /* ========================================
       SEARCH SECTION
       ======================================== */
    .search-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 2rem;
        box-shadow: 
            0 25px 50px -12px rgba(0, 0, 0, 0.15),
            0 0 0 1px rgba(255, 255, 255, 0.8) inset;
    }
    .dark .search-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
        box-shadow: 
            0 25px 50px -12px rgba(0, 0, 0, 0.4),
            0 0 0 1px rgba(255, 255, 255, 0.1) inset;
    }
    
    .search-input {
        background: linear-gradient(145deg, #f8fafc 0%, #ffffff 100%);
        border: 2px solid #e2e8f0;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .search-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
    }
    .dark .search-input {
        background: linear-gradient(145deg, #1f2937 0%, #0f172a 100%);
        border-color: #374151;
        color: #fff;
    }
    .dark .search-input:focus {
        border-color: #3b82f6;
    }
    
    /* ========================================
       CATEGORY CARDS: colourful gradient tiles,
       each school in its own colour, a large faint
       number and an Explore pill.
       ======================================== */
    .cat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 18px;
    }
    .category-card {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 200px;
        padding: 22px 22px 20px;
        border-radius: 20px;
        overflow: hidden;
        isolation: isolate;
        background: var(--p-bg);
        color: var(--p-ink);
        cursor: pointer;
        box-shadow: 0 14px 28px -20px rgba(15, 23, 42, .7);
        transition: transform .3s ease, box-shadow .3s ease;
    }
    /* two soft rings in the corner */
    .category-card::before,
    .category-card::after {
        content: "";
        position: absolute;
        z-index: -1;
        border-radius: 50%;
        border: 1.5px solid currentColor;
        opacity: .16;
        pointer-events: none;
        transition: transform .5s ease;
    }
    .category-card::before { top: -70px; right: -70px; width: 190px; height: 190px; }
    .category-card::after  { top: -34px; right: -34px; width: 118px; height: 118px; }
    .category-card:hover { transform: translateY(-4px); box-shadow: 0 22px 36px -22px rgba(15, 23, 42, .75); }
    .category-card:hover::before, .category-card:hover::after { transform: scale(1.12); }
    .category-card:focus-visible { outline: 3px solid #fbbf24; outline-offset: 3px; }

    .cat-name {
        position: relative;
        max-width: 85%;
        margin: 0;
        font-family: var(--vvu-title-font) !important;
        font-size: 18px;
        font-weight: 600;
        line-height: 1.25;
        color: var(--p-ink) !important;
        text-wrap: balance;
    }
    /* the count, large and faint behind the words */
    .cat-big {
        position: absolute;
        z-index: -1;
        right: 14px;
        bottom: -14px;
        font-family: var(--vvu-title-font) !important;
        font-size: 96px;
        font-weight: 600;
        line-height: 1;
        color: var(--p-ink) !important;
        opacity: .13;
        pointer-events: none;
    }
    .cat-foot { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; margin-top: 22px; }
    .cat-count { font-size: 13px; font-weight: 500; color: var(--p-ink) !important; opacity: .88; }
    .cat-count b { font-weight: 600; color: var(--p-ink) !important; }
    .cat-go {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 999px;
        background: var(--p-pill);
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.3;
        color: var(--p-ink) !important;
        transition: background .3s ease, color .3s ease;
    }
    .cat-go i { font-style: normal; transition: transform .3s ease; }
    .category-card:hover .cat-go i { transform: translateX(3px); }

    /* the selected card: gold ring and a gold pill */
    .category-card.active { outline: 3px solid #fbbf24; outline-offset: 3px; }
    .category-card.active .cat-go { background: #fbbf24; color: #172554 !important; }

    @media (max-width: 575px) {
        .cat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .category-card { min-height: 168px; padding: 16px 14px 14px; border-radius: 16px; }
        .cat-name { max-width: none; font-size: 15px; }
        .cat-big { font-size: 72px; right: 8px; }
        .cat-go { padding: 6px 11px; font-size: 11.5px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .category-card, .category-card::before, .category-card::after, .cat-go, .cat-go i { transition: none !important; }
        .category-card:hover { transform: none; }
    }
    
    /* ========================================
       FACULTY / SCHOOL AND DEPARTMENT GROUPING
       ======================================== */
    .unit-block + .unit-block {
        margin-top: 5rem;
    }
    .unit-header {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        padding-bottom: 1.25rem;
        margin-bottom: 2.5rem;
        border-bottom: 1px solid #e5e9f2;
    }
    .unit-name {
        font-size: clamp(1.75rem, 3vw, 2.5rem);
        font-weight: 900;
        line-height: 1.15;
        color: #0f172a;
        margin: 0;
    }
    .dark .unit-name { color: #f1f5f9; }
    .unit-count {
        flex-shrink: 0;
        margin-left: auto;
        padding: 0.4rem 1rem;
        border-radius: 999px;
        font-size: 0.95rem;
        font-weight: 800;
        white-space: nowrap;
        color: var(--p-ink);
        background: var(--p-bg);
    }
    .department-block + .department-block {
        margin-top: 3rem;
    }
    .department-header {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        margin-bottom: 1.5rem;
    }
    .department-icon {
        width: 2.75rem;
        height: 2.75rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.9rem;
        font-size: 1.5rem;
        color: var(--p-ink);
        background: var(--p-bg);
    }
    .department-name {
        font-size: clamp(1.15rem, 2vw, 1.5rem);
        font-weight: 800;
        color: #1e293b;
        margin: 0;
    }
    .dark .department-name { color: #e2e8f0; }
    .department-count {
        flex-shrink: 0;
        min-width: 1.9rem;
        padding: 0.15rem 0.6rem;
        border-radius: 999px;
        text-align: center;
        font-size: 0.85rem;
        font-weight: 800;
        color: #475569;
        background: #f1f5f9;
    }
    .dark .department-count {
        color: #cbd5e1;
        background: rgba(255, 255, 255, 0.08);
    }
    @media (max-width: 640px) {
        .unit-header { flex-wrap: wrap; gap: 0.75rem; }
        .unit-count { margin-left: 0; }
    }

    /* ========================================
       PROGRAM CARDS: a coloured top in the faculty's
       colour with the level and title, then the
       description, details and link on white.
       ======================================== */
    .pcx {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background: #fff;
        border: 1px solid #e8ecf4;
        box-shadow: 0 12px 26px -22px rgba(15, 23, 42, .55);
        transition: transform .3s ease, box-shadow .3s ease;
    }
    .pcx:hover { transform: translateY(-4px); box-shadow: 0 24px 40px -26px rgba(15, 23, 42, .6); }
    .pcx-head {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        min-height: 128px;
        padding: 18px 20px 20px;
        background: var(--p-bg);
        color: var(--p-ink);
    }
    .pcx-head::before, .pcx-head::after {
        content: "";
        position: absolute;
        z-index: -1;
        border-radius: 50%;
        border: 1.5px solid currentColor;
        opacity: .16;
        transition: transform .5s ease;
    }
    .pcx-head::before { top: -64px; right: -64px; width: 170px; height: 170px; }
    .pcx-head::after  { top: -30px; right: -30px; width: 102px; height: 102px; }
    .pcx:hover .pcx-head::before, .pcx:hover .pcx-head::after { transform: scale(1.12); }
    .pcx-tag {
        display: inline-block;
        margin-bottom: 12px;
        padding: 4px 11px;
        border-radius: 999px;
        background: var(--p-pill);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .04em;
        color: var(--p-ink) !important;
    }
    .pcx-title {
        font-size: 16.5px;
        font-weight: 600;
        line-height: 1.35;
        color: var(--p-ink) !important;
    }
    .pcx-body { flex: 1 1 auto; padding: 16px 20px 4px; }
    .pcx-desc { margin: 0 0 14px; font-size: 14px; line-height: 1.6; color: #5b6475; }
    .pcx-meta { display: grid; gap: 6px; margin: 0; padding-top: 12px; border-top: 1px solid #eef1f6; }
    .pcx-meta > div { display: flex; align-items: baseline; gap: 10px; }
    .pcx-meta dt { flex: 0 0 64px; font-size: 10.5px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: var(--p-accent); }
    .pcx-meta dd { margin: 0; font-size: 13.5px; color: #374151; }
    .pcx-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 14px 20px 18px;
        padding: 10px 16px;
        border-radius: 999px;
        border: 1.5px solid var(--p-accent);
        font-size: 13px;
        font-weight: 600;
        color: var(--p-accent) !important;
        text-decoration: none !important;
        transition: background .3s ease, color .3s ease;
    }
    .pcx-link span { transition: transform .3s ease; }
    .pcx-link:hover { background: var(--p-accent); color: #fff !important; }
    .pcx:hover .pcx-link span { transform: translateX(4px); }
    .dark .pcx { background: #1f2937; border-color: #374151; }
    .dark .pcx-desc, .dark .pcx-meta dd { color: #cbd5e1; }
    .dark .pcx-meta { border-top-color: #374151; }
    @media (prefers-reduced-motion: reduce) {
        .pcx, .pcx-head::before, .pcx-head::after, .pcx-link, .pcx-link span { transition: none !important; }
        .pcx:hover { transform: none; }
    }
    
    /* ========================================
       SECTION HEADERS
       ======================================== */
    .section-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(37, 99, 235, 0.1));
        border: 1px solid rgba(59, 130, 246, 0.2);
        border-radius: 2rem;
        margin-bottom: 1.5rem;
    }
    .section-badge span {
        font-size: 1rem;
        font-weight: 700;
        color: #2563eb;
        text-transform: uppercase;
        letter-spacing: 0.1em;
    }
    .dark .section-badge {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(37, 99, 235, 0.15));
    }
    .dark .section-badge span {
        color: #60a5fa;
    }
    
    .section-title {
        font-size: 4rem;
        font-weight: 900;
        color: #0f172a;
        line-height: 1.1;
        margin-bottom: 1.5rem;
    }
    .dark .section-title {
        color: #f1f5f9;
    }
    
    .section-subtitle {
        font-size: 1.8rem;
        color: #64748b;
        font-weight: 500;
        max-width: 800px;
    }
    .dark .section-subtitle {
        color: #94a3b8;
    }
    
    /* ========================================
       RESPONSIVE ADJUSTMENTS
       ======================================== */
    @media (max-width: 768px) {
        .section-title {
            font-size: 1.75rem;
        }
        .program-title {
            font-size: 1.1rem;
        }
    }
    
    /* View All Button */
    .btn-view-all {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem 2rem;
        background: transparent;
        border: 2px solid #2563eb;
        color: #2563eb;
        font-weight: 700;
        font-size: 1.15rem;
        border-radius: 3rem;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .btn-view-all:hover {
        background: #2563eb;
        color: #fff;
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
    }
    .dark .btn-view-all {
        border-color: #60a5fa;
        color: #60a5fa;
    }
    .dark .btn-view-all:hover {
        background: #3b82f6;
        color: #fff;
    }
    
    /* Stats Section */
    .stat-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 1.5rem;
        padding: 2rem;
        text-align: center;
        transition: all 0.4s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }
    .dark .stat-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
        border-color: rgba(255, 255, 255, 0.08);
    }
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    }
    .stat-number {
        font-size: 5rem;
        font-weight: 900;
        background: linear-gradient(135deg, #2563eb, #7c3aed);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .stat-label {
        font-size: 1.5rem;
        color: #64748b;
        font-weight: 700;
        margin-top: 1rem;
    }
    .dark .stat-label {
        color: #94a3b8;
    }
</style>

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="vm-hx relative min-h-[75vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($page_data['hero_image'] ?: 'images/home-2.jpg'); ?>" 
                 alt="VVU Academic Programs" class="w-full h-full object-cover animate-slow-zoom opacity-70">
            <div class="absolute inset-0 hero-gradient"></div>
        </div>
        
        <!-- Floating Shapes -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="absolute top-1/4 left-10 w-32 h-32 bg-blue-500/10 rounded-full blur-3xl animate-float"></div>
            <div class="absolute bottom-1/3 right-20 w-48 h-48 bg-purple-500/10 rounded-full blur-3xl animate-float" style="animation-delay: 1s;"></div>
            <div class="absolute top-1/2 left-1/3 w-24 h-24 bg-yellow-500/10 rounded-full blur-2xl animate-float" style="animation-delay: 2s;"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400"><?php echo strip_tags($page_data['hero_badge'] ?: 'Academic Excellence'); ?></span>
                </div>
                
                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl hero-h1" style="animation-delay: 0.1s;">
                    <?php echo $page_data['hero_title']; ?>
                </h1>
                
                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote(strip_tags($page_data['hero_subtitle'])); ?>
                </p>
            </div>
        </div>
    </section>



    <!-- Popular Categories Section -->
    <section class="py-16 px-4">
        <div class="container max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <div class="section-badge mx-auto inline-flex">
                    <span class="material-symbols-outlined text-blue-500 text-lg">category</span>
                    <span>Popular Categories</span>
                </div>
                <h2 class="section-title">Browse By Category</h2>
                <p class="section-subtitle mx-auto">Click on any category to explore programs of your choice</p>
            </div>
            
            <div id="categoryGrid" class="cat-grid">
                <?php
                // Each card in its own colour, the same blends as the homepage cards.
                require_once __DIR__ . '/includes/homepage_cards.php';
                $cat_tiles = array_merge(
                    [['name' => 'All Programs', 'value' => '', 'count' => count($db_programs)]],
                    array_map(fn($c) => ['name' => strip_tags($c['name']), 'value' => strip_tags($c['name']), 'count' => (int) $c['program_count']], $db_categories)
                );
                foreach ($cat_tiles as $i => $tile):
                    $tone = $i === 0 ? vvu_program_tone('navy', 0) : ($category_tones[$tile['value']] ?? vvu_program_tone('', $i - 1));
                    $first = $i === 0;
                ?>
                <div class="category-card<?php echo $first ? ' active' : ''; ?>" style="<?php echo $tone_vars($tone); ?>" data-category="<?php echo htmlspecialchars($tile['value']); ?>" role="button" tabindex="0" aria-pressed="<?php echo $first ? 'true' : 'false'; ?>">
                    <div class="cat-name" role="heading" aria-level="3"><?php echo htmlspecialchars($tile['name']); ?></div>
                    <span class="cat-big" aria-hidden="true"><?php echo $tile['count']; ?></span>
                    <div class="cat-foot">
                        <span class="cat-count"><b><?php echo $tile['count']; ?></b> <?php echo $tile['count'] === 1 ? 'programme' : 'programmes'; ?></span>
                        <span class="cat-go">Explore <i aria-hidden="true">&rarr;</i></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-12 px-4 bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-800">
        <div class="container max-w-6xl mx-auto">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <?php foreach ($db_stats as $stat): ?>
                <div class="text-center">
                    <div class="text-4xl md:text-5xl font-black text-white mb-2"><?php echo strip_tags($stat['stat_value']); ?></div>
                    <div class="text-lg text-blue-200 font-semibold"><?php echo strip_tags($stat['stat_label']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Programs Grid Section -->
    <section class="py-16 px-4">
        <div class="container max-w-7xl mx-auto">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-12">
                <div>
                    <div class="section-badge inline-flex">
                        <span class="material-symbols-outlined text-blue-500 text-lg">school</span>
                        <span>Our Programs</span>
                    </div>
                    <h2 class="section-title" id="programsTitle">All Programs</h2>
                    <p class="section-subtitle" id="programsCount">Showing <?php echo count($db_programs); ?> programs</p>
                </div>
            </div>
            
            <div id="programsGrid">
                <?php foreach ($programs_by_unit as $unit_name => $unit_data): ?>
                <?php
                    $unit_total = 0;
                    foreach ($unit_data['departments'] as $d) {
                        $unit_total += count($d['programs']);
                    }
                ?>
                <section class="unit-block" data-category="<?php echo strip_tags($unit_name); ?>"
                         style="<?php echo $tone_vars($category_tones[$unit_name] ?? vvu_program_tone('', 0)); ?>">
                    <div class="unit-header">
                        <h3 class="unit-name"><?php echo strip_tags($unit_name); ?></h3>
                        <span class="unit-count"><?php echo $unit_total; ?> Programs</span>
                    </div>

                    <?php foreach ($unit_data['departments'] as $dept_name => $dept_data): ?>
                    <div class="department-block">
                        <?php if ($dept_name !== ''): ?>
                        <div class="department-header">
                            <span class="material-symbols-outlined department-icon"><?php echo strip_tags($dept_data['icon']); ?></span>
                            <h4 class="department-name"><?php echo strip_tags($dept_name); ?></h4>
                            <span class="department-count"><?php echo count($dept_data['programs']); ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                            <?php foreach ($dept_data['programs'] as $program): ?>
                            <?php $pt = $category_tones[$program['category_name']] ?? vvu_program_tone('', 0); ?>
                            <div class="program-card pcx flex flex-col h-full"
                                 data-title="<?php echo strtolower(strip_tags($program['title'])); ?>"
                                 data-category="<?php echo strip_tags($program['category_name']); ?>"
                                 style="<?php echo $tone_vars($pt); ?>">
                                <div class="pcx-head">
                                    <span class="pcx-tag"><?php echo strip_tags($program["level"] ?: "Programme"); ?></span>
                                    <div class="pcx-title" role="heading" aria-level="3"><?php echo strip_tags($program['title']); ?></div>
                                </div>
                                <div class="pcx-body">
                                    <p class="pcx-desc line-clamp-3"><?php echo strip_tags($program['description']); ?></p>
                                    <dl class="pcx-meta">
                                        <div><dt>Duration</dt><dd><?php echo strip_tags($program['duration']); ?></dd></div>
                                        <div><dt>Campus</dt><dd><?php echo strip_tags(explode(',', $program['campus'])[0]); ?></dd></div>
                                    </dl>
                                </div>
                                <a href="course_details.php?id=<?php echo $program['id']; ?>" class="pcx-link">Explore programme <span aria-hidden="true">&rarr;</span></a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </section>
                <?php endforeach; ?>
            </div>

            <!-- No Results Message -->
            <div id="noResults" class="hidden py-20 text-center">
                <div class="w-24 h-24 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-6">
                    <span class="material-symbols-outlined text-5xl text-gray-400">search_off</span>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3">No programs found</h3>
                <p class="text-xl text-gray-500 font-medium mb-6">Try adjusting your search or filter criteria.</p>
                <button onclick="resetAllFilters()" class="btn-view-all">
                    <span class="material-symbols-outlined">restart_alt</span>
                    Reset Filters
                </button>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 px-4 bg-gradient-to-br from-gray-900 via-blue-900 to-indigo-900 relative overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute inset-0" style="background-image: url('data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"1\"%3E%3Cpath d=\"M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
        </div>
        
        <div class="container relative z-10">
            <div class="vm-cx">
                <span class="vm-cx-kicker">Start Your Journey</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo strip_tags($page_data['cta_title'] ?? 'Ready to Shape Your Future?'); ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <p class="vm-cx-text"><?php echo strip_tags($page_data['cta_subtitle'] ?? 'Join thousands of successful graduates who started their journey at Valley View University.'); ?></p>
                <div class="vm-cx-actions">
                    <a href="<?php echo htmlspecialchars(strip_tags($page_data['cta_button_link'] ?? 'admissions.php')); ?>" class="vm-cx-btn vm-cx-btn--gold"><?php echo strip_tags($page_data['cta_button_text'] ?? 'Apply Now'); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                    <a href="contact_us.php" class="vm-cx-btn vm-cx-btn--ghost">Contact Us</a>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    const categoryCards = document.querySelectorAll('.category-card');
    const programsGrid = document.getElementById('programsGrid');
    const programCards = programsGrid.querySelectorAll('.program-card');
    const noResults = document.getElementById('noResults');
    const programsTitle = document.getElementById('programsTitle');
    const programsCount = document.getElementById('programsCount');

    let selectedCategory = '';

    const unitBlocks = programsGrid.querySelectorAll('.unit-block');

    function filterPrograms() {
        let visibleCount = 0;

        programCards.forEach(card => {
            const category = card.getAttribute('data-category');
            const matchesCategory = selectedCategory === '' || category === selectedCategory;

            if (matchesCategory) {
                card.style.display = 'flex';
                card.style.animation = 'fadeInUp 0.5s ease forwards';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Hide any department group or faculty/school heading left with no cards.
        unitBlocks.forEach(unit => {
            let unitVisible = 0;

            unit.querySelectorAll('.department-block').forEach(group => {
                const shown = group.querySelectorAll('.program-card:not([style*="display: none"])').length;
                group.style.display = shown === 0 ? 'none' : '';
                unitVisible += shown;
            });

            unit.style.display = unitVisible === 0 ? 'none' : '';
        });

        noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        programsGrid.style.display = visibleCount === 0 ? 'none' : '';

        // Update title and count
        if (selectedCategory) {
            programsTitle.textContent = selectedCategory;
        } else {
            programsTitle.textContent = 'All Programs';
        }
        programsCount.textContent = `Showing ${visibleCount} program${visibleCount !== 1 ? 's' : ''}`;
    }

    function resetAllFilters() {
        selectedCategory = '';
        categoryCards.forEach(card => {
            const isAll = card.getAttribute('data-category') === '';
            card.classList.toggle('active', isAll);
            card.setAttribute('aria-pressed', isAll ? 'true' : 'false');
        });
        filterPrograms();
    }

    // Category card click handler
    categoryCards.forEach(card => {
        card.addEventListener('click', () => {
            categoryCards.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-pressed', 'false'); });
            card.classList.add('active');
            card.setAttribute('aria-pressed', 'true');
            selectedCategory = card.getAttribute('data-category');
            filterPrograms();
            
            // Smooth scroll to programs section
            document.getElementById('programsGrid').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        });
        card.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });


</script>

<?php
include 'includes/footer.php';
?>