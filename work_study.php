<?php
$page_title = "Work Study Program - Valley View University";
$active_page = "student-life";
include 'includes/header.php';
require_once 'includes/campus_life_content_helper.php';

// Fetch content from database
$content = getWorkStudyContent($pdo);

// Use default values if no content found
if (!$content) {
    $content = [
        'info_heading' => 'Important Information',
        'info_subtitle' => 'What every work study student should know',
        'steps_heading' => 'How to Apply',
        'stats_opportunities' => '50+',
        'hero_title' => 'Work Study Program',
        'hero_subtitle' => 'Learn, Work, and Grow - Experience holistic development through meaningful campus employment opportunities',
        'hero_image' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&q=80&w=1920',
        'overview_heading' => 'Campus Employment Philosophy',
        'overview_text' => 'In keeping with the Seventh-day Adventist philosophy of education, Valley View University provides varied opportunities for students to work in campus-related industries.',
        'overview_image' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&q=80&w=1200',
        'minimum_hours' => 12,
        'spouse_policy_text' => 'If a student\'s spouse is employed in the Work Study Programme, the spouse\'s employment may be terminated once the student has graduated.',
        'application_process' => 'Visit the Student Employment Office to apply.',
        'cta_heading' => 'Ready to Work & Learn?',
        'cta_text' => 'Join our work study program and experience the value of combining academic excellence with practical work experience.'
    ];
}

// Guarantee every key the markup below reads exists. Columns are added by
// dev-tools/migrate_campus_life_v3.php, so on a server where that has not run
// yet the row is present but short of several fields — without this, each one
// would raise an "Undefined array key" warning on the live page.
$content += [
    'hero_title' => '', 'hero_subtitle' => '', 'hero_image' => '',
    'overview_heading' => '', 'overview_text' => '', 'overview_image' => '',
    'program_intro_heading' => '', 'benefits_heading' => '', 'benefits_text' => '',
    'opportunities_heading' => '', 'opportunities_text' => '',
    'info_heading' => 'Important Information', 'info_subtitle' => '',
    'info_text' => '', 'info_list' => '',
    'steps_heading' => 'How to Apply', 'steps_subtitle' => '', 'steps_text' => '',
    'minimum_hours' => 12, 'spouse_policy_text' => '', 'application_process' => '',
    'cta_heading' => '', 'cta_text' => '', 'stats_opportunities' => '50+',
];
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
    .work-card {
        transition: all 0.3s ease;
    }
    .work-card:hover {
        transform: translateY(-10px);
    }
    .ws-step { display: block; } @media (min-width: 768px) { .ws-step { font-size: 40px; margin-bottom: 16px; } }
</style>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.4">

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="relative min-h-[65vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($content['hero_image']); ?>" 
                 alt="VVU Campus Work Study" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400">Campus Employment</span>
                </div>
                
                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo strip_tags($content['hero_title']); ?>
                </h1>
                
                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    "<?php echo strip_tags($content['hero_subtitle']); ?>"
                </p>
            </div>
        </div>
    </section>

    <!-- Program Overview Section -->
    <section class="py-24 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-20">
                    <h2 class="text-5xl sm:text-6xl md:text-7xl font-black text-gray-900 dark:text-white mb-6"><?php echo strip_tags($content['overview_heading']); ?></h2>
                    <div class="h-2 w-40 bg-blue-600 mx-auto rounded-full mb-8"></div>
                </div>

                <style>
                .ws-ov { display: grid; grid-template-columns: 1fr 1.05fr; gap: 56px; align-items: center; max-width: 1040px; margin: 0 auto; }
                .ws-ov-media { position: relative; padding: 0 22px 22px 0; }
                .ws-ov-media::before {
                    content: ""; position: absolute; right: 0; bottom: 0; left: 22px; top: 22px;
                    border: 2px solid #fbbf24; border-radius: 20px; z-index: 0;
                }
                .ws-ov-photo {
                    position: relative; z-index: 1; height: 460px; border-radius: 20px; overflow: hidden;
                    box-shadow: 0 20px 44px rgba(23, 37, 84, .16);
                }
                .ws-ov-photo--empty { background: linear-gradient(150deg, #22407c 0%, #172554 100%); }
                .ws-ov-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
                .ws-ov-badge {
                    position: absolute; z-index: 2; left: -18px; bottom: 44px;
                    display: flex; align-items: center; gap: 12px;
                    padding: 14px 20px 14px 16px; border-radius: 14px;
                    background: #172554; box-shadow: 0 14px 30px rgba(23, 37, 84, .3);
                }
                .ws-ov-badge-num {
                    font-family: var(--vvu-title-font) !important; font-weight: 500;
                    font-size: 38px; line-height: 1; color: #fbbf24 !important;
                }
                .ws-ov-badge-txt { font-size: 12px; font-weight: 600; line-height: 1.35; letter-spacing: .06em; text-transform: uppercase; color: #fff !important; }
                .ws-ov-badge-txt small { display: block; font-size: 11px; font-weight: 400; letter-spacing: .04em; text-transform: none; color: rgba(255,255,255,.7) !important; }

                .ws-ov-kicker { display: inline-block; margin-bottom: 12px; font-size: 12px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; color: #b45309 !important; }
                .ws-ov-lead { margin: 0 0 26px; font-size: 18px; font-weight: 400; line-height: 1.75; color: #334155; }
                .ws-ov-title {
                    margin: 0 0 10px; font-family: var(--vvu-title-font); font-weight: var(--vvu-title-weight, 500);
                    font-size: 24px; line-height: 1.25; color: #172554;
                }
                .ws-ov-rule { width: 44px; height: 2px; margin: 0 0 16px; border-radius: 2px; background: #fbbf24; }
                .ws-ov-text { margin: 0 0 24px; font-size: 16px; font-weight: 400; line-height: 1.75; color: #475569; }
                .ws-ov-text strong { font-weight: 600; color: #1e3a8a; }
                .ws-ov-points { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
                .ws-ov-point {
                    padding: 16px 18px; border-radius: 14px; background: #f8fafc; border: 1px solid #e8edf5;
                    transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;
                }
                .ws-ov-point:hover { transform: translateY(-3px); border-color: #d6def0; box-shadow: 0 12px 24px rgba(23, 37, 84, .08); }
                .ws-ov-point-num { display: block; margin-bottom: 6px; font-family: var(--vvu-title-font) !important; font-size: 15px; color: #b45309 !important; }
                .ws-ov-point-title { margin: 0 0 4px; font-size: 15px; font-weight: 600; color: #172554; }
                .ws-ov-point-text { margin: 0; font-size: 13.5px; font-weight: 400; line-height: 1.55; color: #64748b; }

                .dark .ws-ov-lead, .dark .ws-ov-text { color: #cbd5e1; }
                .dark .ws-ov-title, .dark .ws-ov-point-title { color: #f1f5f9; }
                .dark .ws-ov-point { background: #1f2937; border-color: #374151; }

                @media (max-width: 1023px) {
                    .ws-ov { grid-template-columns: 1fr; gap: 40px; }
                    .ws-ov-photo { height: 360px; }
                    .ws-ov-badge { left: 14px; bottom: 36px; }
                }
                @media (max-width: 540px) {
                    .ws-ov-points { grid-template-columns: 1fr; }
                    .ws-ov-photo { height: 280px; }
                    .ws-ov-lead { font-size: 16.5px; }
                }
                @media (prefers-reduced-motion: reduce) {
                    .ws-ov-point { transition: none; }
                    .ws-ov-point:hover { transform: none; }
                }
                </style>

                <?php $ws_hours = (int) $content['minimum_hours'] ?: 12; ?>
                <div class="ws-ov">
                    <div class="ws-ov-media">
                        <?php $ws_img = trim(strip_tags((string) $content['overview_image'])); ?>
                        <div class="ws-ov-photo<?php echo $ws_img === '' ? ' ws-ov-photo--empty' : ''; ?>">
                            <?php if ($ws_img !== ''): ?>
                            <img src="<?php echo htmlspecialchars($ws_img); ?>" alt="Students at work on campus">
                            <?php endif; ?>
                        </div>
                        <div class="ws-ov-badge">
                            <span class="ws-ov-badge-num"><?php echo $ws_hours; ?></span>
                            <span class="ws-ov-badge-txt">Hours a week<small>minimum work time</small></span>
                        </div>
                    </div>

                    <div>
                        <span class="ws-ov-kicker">Our Philosophy</span>
                        <p class="ws-ov-lead"><?php echo nl2br(htmlspecialchars(strip_tags($content['overview_text']))); ?></p>

                        <?php if (!empty($content['program_intro_heading'])): ?>
                        <div class="ws-ov-title" role="heading" aria-level="3"><?php echo htmlspecialchars(strip_tags($content['program_intro_heading'])); ?></div>
                        <div class="ws-ov-rule" aria-hidden="true"></div>
                        <?php endif; ?>

                        <p class="ws-ov-text">Students are expected to work <strong>at least <?php echo $ws_hours; ?> hours per week</strong>, encouraging them to appreciate the value and dignity of labour while becoming self-reliant in financial matters.</p>

                        <div class="ws-ov-points">
                            <div class="ws-ov-point">
                                <span class="ws-ov-point-num">01</span>
                                <p class="ws-ov-point-title">Dignity of labour</p>
                                <p class="ws-ov-point-text">Learn to value honest, hands-on work.</p>
                            </div>
                            <div class="ws-ov-point">
                                <span class="ws-ov-point-num">02</span>
                                <p class="ws-ov-point-title">Self-reliance</p>
                                <p class="ws-ov-point-text">Grow independent in financial matters.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Benefits Section -->
    <section class="py-24 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <div class="max-w-4xl mx-auto text-center mb-20">
                <h2 class="text-5xl sm:text-6xl md:text-7xl font-black text-gray-900 dark:text-white mb-6"><?php echo strip_tags($content['benefits_heading'] ?: 'Program Benefits'); ?></h2>
                <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed"><?php echo strip_tags($content['benefits_text'] ?: 'Experience comprehensive personal and professional development through our work study program.'); ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-8">
                <?php
                $benefits = getWorkStudyBenefits($pdo);
                foreach ($benefits as $benefit):
                ?>
                <!-- Benefit: icon and title share a row, description below -->
                <div class="vm-feat vm-feat--plain">
                    <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Benefit</span></div>
                    <div class="vm-feat-title" role="heading" aria-level="3"><?php echo strip_tags($benefit['title']); ?></div>
                    <p class="vm-feat-text"><?php echo strip_tags($benefit['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Work Opportunities Section -->
    <section class="py-24 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="max-w-4xl mx-auto text-center mb-20">
                <h2 class="text-5xl sm:text-6xl md:text-7xl font-black text-gray-900 dark:text-white mb-6"><?php echo strip_tags($content['opportunities_heading'] ?: 'Work Opportunities'); ?></h2>
                <div class="h-2 w-40 bg-blue-600 mx-auto rounded-full mb-8"></div>
                <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed"><?php echo strip_tags($content['opportunities_text'] ?: 'Explore diverse employment opportunities across campus departments and industries.'); ?></p>
            </div>

            <style>
            .ws-opp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px; max-width: 1000px; margin: 0 auto; }
            .ws-opp {
                background: #fff; border: 1px solid #e5e9f2; border-radius: 18px; overflow: hidden;
                box-shadow: 0 10px 30px rgba(23, 37, 84, .06);
                transition: transform .3s ease, box-shadow .3s ease;
            }
            .ws-opp:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(23, 37, 84, .12); }
            .ws-opp-head {
                position: relative; overflow: hidden;
                display: flex; align-items: flex-end; justify-content: space-between; gap: 16px;
                padding: 26px 28px 22px;
                background: linear-gradient(150deg, #22407c 0%, #172554 100%);
                border-bottom: 3px solid #fbbf24;
            }
            .ws-opp-head::before {
                content: ""; position: absolute; right: -60px; top: -80px; width: 200px; height: 200px;
                border-radius: 50%; border: 30px solid rgba(255, 255, 255, .05);
            }
            .ws-opp-kicker { display: block; margin-bottom: 6px; font-size: 11.5px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; color: #fcd34d !important; }
            .ws-opp-title {
                margin: 0; font-family: var(--vvu-title-font); font-weight: var(--vvu-title-weight, 500);
                font-size: 24px; line-height: 1.2; color: #fff;
            }
            .ws-opp-count { position: relative; text-align: right; flex-shrink: 0; }
            .ws-opp-count-num { display: block; font-family: var(--vvu-title-font) !important; font-size: 30px; line-height: 1; color: #fbbf24 !important; }
            .ws-opp-count-lbl { display: block; margin-top: 4px; font-size: 11px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: rgba(255, 255, 255, .65) !important; }
            .ws-opp-list { list-style: none; margin: 0; padding: 8px 28px 14px; }
            .ws-opp-item {
                display: flex; align-items: center; gap: 16px;
                padding: 14px 0; border-bottom: 1px solid #eef1f6;

            }
            .ws-opp-item:last-child { border-bottom: 0; }
            .ws-opp-num { flex-shrink: 0; width: 26px; font-family: var(--vvu-title-font) !important; font-size: 14px; color: #b45309 !important; }
            .ws-opp-name { flex: 1; font-size: 15.5px; font-weight: 500; line-height: 1.4; color: #1e293b !important; }
            .ws-opp-empty { padding: 18px 0; font-size: 14px; font-style: italic; color: #94a3b8; }
            .dark .ws-opp { background: #111827; border-color: #1f2937; }
            .dark .ws-opp-item { border-color: #1f2937; }
            .dark .ws-opp-name { color: #e5e7eb !important; }
            @media (max-width: 767px) {
                .ws-opp-grid { grid-template-columns: 1fr; gap: 20px; }
                .ws-opp-head, .ws-opp-list { padding-left: 20px; padding-right: 20px; }
            }
            @media (prefers-reduced-motion: reduce) {
                .ws-opp:hover { transform: none; }
            }
            </style>

            <?php
            $ws_opp_groups = [
                ['title' => 'Campus Industries', 'items' => getWorkStudyOpportunities($pdo, 'Campus Industries')],
                ['title' => 'Academic & Admin',  'items' => getWorkStudyOpportunities($pdo, 'Academic & Admin')],
            ];
            ?>
            <div class="ws-opp-grid">
                <?php foreach ($ws_opp_groups as $grp): $n = count($grp['items']); ?>
                <div class="ws-opp">
                    <div class="ws-opp-head">
                        <div>
                            <span class="ws-opp-kicker">Opportunities</span>
                            <div class="ws-opp-title" role="heading" aria-level="3"><?php echo htmlspecialchars($grp['title']); ?></div>
                        </div>
                        <div class="ws-opp-count">
                            <span class="ws-opp-count-num"><?php echo $n; ?></span>
                            <span class="ws-opp-count-lbl"><?php echo $n === 1 ? 'Area' : 'Areas'; ?></span>
                        </div>
                    </div>
                    <ul class="ws-opp-list">
                        <?php if ($n === 0): ?>
                        <li class="ws-opp-empty">Openings will be listed here soon.</li>
                        <?php endif; ?>
                        <?php foreach ($grp['items'] as $i => $opp): ?>
                        <li class="ws-opp-item">
                            <span class="ws-opp-num"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="ws-opp-name"><?php echo htmlspecialchars(strip_tags($opp['opportunity_name'])); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Important Information Section -->
    <section class="py-24 bg-blue-900 overflow-hidden relative">
        <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-yellow-500/10 rounded-full blur-[150px] -mr-72 -mt-72"></div>
        <div class="absolute bottom-0 left-0 w-[600px] h-[600px] bg-blue-500/10 rounded-full blur-[150px] -ml-72 -mb-72"></div>
        
        <div class="container relative z-10">
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-16">
                    <h2 class="text-5xl sm:text-6xl font-black text-white mb-6"><?php echo strip_tags($content['info_heading']); ?></h2>
                    <p class="text-2xl text-blue-100 font-medium leading-relaxed"><?php echo strip_tags($content['info_subtitle']); ?></p>
                </div>

                <div class="bg-white/10 backdrop-blur-md rounded-3xl p-12 border border-white/20">
                    <div class="flex items-start gap-8">
                        <div>
                            <h3 class="text-4xl font-black text-white mb-6">Spouse Employment Policy</h3>
                            <p class="text-2xl text-blue-100 leading-relaxed font-medium mb-6">
                                <?php echo nl2br(strip_tags($content['spouse_policy_text'])); ?>
                            </p>

                            <?php if (!empty($content['info_text'])): ?>
                                <p class="text-2xl text-blue-100 leading-relaxed font-medium mb-6">
                                    <?php echo nl2br(strip_tags($content['info_text'])); ?>
                                </p>
                            <?php endif; ?>

                            <?php
                            // "Info List" is entered in the admin panel as one item per
                            // line; blank lines are dropped so a stray newline does not
                            // render an empty bullet.
                            $info_items = array_filter(array_map('trim', preg_split('/\R/', (string) ($content['info_list'] ?? ''))), 'strlen');
                            ?>
                            <?php if ($info_items): ?>
                                <ul class="space-y-4">
                                    <?php foreach ($info_items as $item): ?>
                                        <li class="flex items-start gap-4">
                                            <span class="vm-dash vm-dash--light" aria-hidden="true"></span>
                                            <span class="text-2xl text-blue-100 font-medium leading-relaxed"><?php echo strip_tags($item); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How to Apply Section -->
    <section class="py-24 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <div class="max-w-4xl mx-auto text-center mb-20">
                <h2 class="text-5xl sm:text-6xl md:text-7xl font-black text-gray-900 dark:text-white mb-6"><?php echo strip_tags($content['steps_heading']); ?></h2>
                <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed"><?php
                    // steps_text is the field exposed in the admin panel; steps_subtitle
                    // is the older column kept for installs that still populate it.
                    echo strip_tags(!empty($content['steps_text']) ? $content['steps_text'] : ($content['steps_subtitle'] ?? ''));
                ?></p>
            </div>

            <!-- Steps: a row each on phones (number left, text right), four columns from md up -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5 md:gap-8 max-w-6xl mx-auto">
                <?php
                $steps = getWorkStudySteps($pdo);
                foreach ($steps as $step):
                ?>
                <div class="relative flex md:block items-start gap-4 text-left md:text-center group">
                    <span class="vm-step-num ws-step" aria-hidden="true"><?php echo str_pad((string) $step["step_number"], 2, "0", STR_PAD_LEFT); ?></span>
                    <div class="min-w-0">
                        <h4 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-1 md:mb-4"><?php echo strip_tags($step['title']); ?></h4>
                        <p class="text-lg md:text-xl text-gray-600 dark:text-gray-400 leading-relaxed font-medium"><?php echo strip_tags($step['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($content['application_process'])): ?>
                <!-- Free-text application notes from the admin panel. Previously
                     this field was editable but never shown anywhere. -->
                <div class="max-w-4xl mx-auto mt-16 bg-white dark:bg-gray-900 rounded-3xl p-10 shadow-xl border-l-8 border-blue-600">
                    <p class="text-2xl text-gray-700 dark:text-gray-300 leading-relaxed font-medium">
                        <?php echo nl2br(strip_tags($content['application_process'])); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="relative py-24 overflow-hidden bg-white dark:bg-gray-900">
        <div class="container relative z-10">
            <div class="max-w-5xl mx-auto text-center">
                <h2 class="text-5xl sm:text-6xl md:text-7xl lg:text-6xl font-black text-gray-900 dark:text-white mb-8 leading-tight tracking-tight">
                    <?php echo strip_tags($content['cta_heading']); ?>
                </h2>
                <p class="text-2xl sm:text-3xl md:text-3xl text-gray-600 dark:text-gray-400 mb-12 max-w-4xl mx-auto leading-relaxed font-medium">
                    <?php echo strip_tags($content['cta_text']); ?>
                </p>
                <div class="flex flex-col sm:flex-row gap-6 justify-center">
                    <a href="contact_us.php" class="px-10 py-5 bg-blue-600 hover:bg-blue-700 text-white text-xl font-bold rounded-2xl transition-all transform hover:scale-105 shadow-lg flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined text-3xl">contact_support</span>
                        Contact Student Affairs
                    </a>
                    <a href="student_life.php" class="px-10 py-5 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-900 dark:text-white text-xl font-bold rounded-2xl transition-all border-2 border-gray-200 dark:border-gray-700 transform hover:scale-105 shadow-lg flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined text-3xl">explore</span>
                        Explore Student Life
                    </a>
                </div>
                
                <div class="mt-14 sm:mt-20 grid grid-cols-3 gap-3 sm:gap-12 border-t border-gray-200 dark:border-gray-800 pt-10 sm:pt-16">
                    <div>
                        <div class="text-[32px] sm:text-6xl font-black text-blue-600 mb-1 sm:mb-2"><?php echo strip_tags($content['minimum_hours']); ?>hrs</div>
                        <div class="text-gray-600 dark:text-gray-400 uppercase tracking-normal sm:tracking-widest text-[12px] leading-tight sm:text-2xl font-black">Minimum Per Week</div>
                    </div>
                    <div>
                        <div class="text-[32px] sm:text-6xl font-black text-blue-600 mb-1 sm:mb-2"><?php echo strip_tags($content['stats_opportunities']); ?></div>
                        <div class="text-gray-600 dark:text-gray-400 uppercase tracking-normal sm:tracking-widest text-[12px] leading-tight sm:text-2xl font-black">Job Opportunities</div>
                    </div>
                    <div>
                        <div class="text-[32px] sm:text-6xl font-black text-blue-600 mb-1 sm:mb-2">∞</div>
                        <div class="text-gray-600 dark:text-gray-400 uppercase tracking-normal sm:tracking-widest text-[12px] leading-tight sm:text-2xl font-black">Skills Developed</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
include 'includes/footer.php';
?>
