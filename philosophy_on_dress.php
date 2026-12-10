<?php
$page_title = "Philosophy on Dress - Valley View University";
$active_page = "life_at_vvu";
include 'includes/header.php';
require_once 'includes/campus_life_content_helper.php';

// Fetch content from database
$content = getPhilosophyOnDressContent($pdo);

// Use default values if no content found
if (!$content) {
    $content = [
        'hero_title' => 'Philosophy On Dress',
        'hero_subtitle' => 'Modesty, Chastity, Simplicity, and Comeliness – The Biblical Standards We Embrace',
        'hero_image' => 'Education-Website-and-AdminPanel/images/pro-bg.jpg',
        'intro_heading' => 'Our Dress Philosophy',
        'intro_text' => 'Valley View University\'s philosophy of dress is firmly established on biblical ideals and professional standards expected of a Christian institution.',
        'intro_image' => 'uploads/Philosophy_on_dress.jpeg',
        'philosophy_statement' => 'Valley View University dress ideal seeks for appropriate covering of the body parts and avoids contemporary styles that are revealing or suggestive.',
        'encouraged_items' => "Neat, clean, and well-pressed clothing\nAppropriate covering of shoulders and knees\nProfessional attire for academic settings",
        'discouraged_items' => "Revealing or suggestive clothing\nExtremely tight or body-hugging outfits\nClothing with inappropriate graphics or text",
        'cta_heading' => 'Questions About Our Dress Code?',
        'cta_text' => 'Our Student Affairs Office is ready to help you understand our dress philosophy and guidelines.'
    ];
}

// Parse line-separated items
$encouraged = parseLineItems($content['encouraged_items'] ?? '');
$discouraged = parseLineItems($content['discouraged_items'] ?? '');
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
    @keyframes pulse-glow {
        0%, 100% { box-shadow: 0 0 30px rgba(37, 99, 235, 0.3); }
        50% { box-shadow: 0 0 60px rgba(37, 99, 235, 0.5); }
    }
    .animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.8s ease-out forwards; }
    .animate-float { animation: float 4s ease-in-out infinite; }
    .animate-pulse-glow { animation: pulse-glow 3s ease-in-out infinite; }
    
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
    
    .text-gradient {
        background: linear-gradient(to right, #2563eb, #fbbf24);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .principle-card {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .principle-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.2);
    }
    
    .image-frame {
        position: relative;
        border-radius: 2rem;
        overflow: hidden;
    }
    .image-frame::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 2rem;
        padding: 4px;
        background: linear-gradient(135deg, #2563eb, #fbbf24, #10b981);
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        pointer-events: none;
    }

    .section-spacing {
        padding-top: 8rem;
        padding-bottom: 8rem;
    }

    /* Force white color for icons in gradient containers */
    [class*="bg-gradient"] .material-symbols-outlined,
    .bg-purple-600 .material-symbols-outlined,
    .bg-blue-600 .material-symbols-outlined,
    .bg-green-600 .material-symbols-outlined,
    .bg-green-500 .material-symbols-outlined,
    .bg-red-500 .material-symbols-outlined,
    .bg-yellow-400 .material-symbols-outlined {
        color: white !important;
    }
</style>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section -->
    <section class="vm-hx relative min-h-[65vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($content['hero_image']); ?>" 
                 alt="VVU Philosophy on Dress" class="w-full h-full object-cover animate-slow-zoom opacity-50">
            <div class="absolute inset-0 bg-gradient-to-b from-purple-900/80 via-purple-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-4 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400">Life @ VVU</span>
                </div>
                
                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-10 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo strip_tags($content['hero_title']); ?>
                </h1>
                
                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote(strip_tags($content['hero_subtitle'])); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Introduction Section with Featured Image -->
    <section class="py-28 bg-white dark:bg-gray-800 relative z-20 -mt-20 mx-auto max-w-[1800px] rounded-[3rem] shadow-2xl overflow-hidden">
        <div class="container px-8 md:px-20">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
                <!-- Featured Image -->
                <div class="relative animate-fadeInUp">
                    <div class="absolute -inset-8 bg-gradient-to-r from-purple-600 to-blue-600 rounded-[3rem] blur-2xl opacity-20 animate-pulse-glow"></div>
                    <div class="relative" style="width: fit-content; max-width: 100%; margin: 0 auto;">
                        <div class="image-frame relative">
                            <video class="rounded-[2rem] shadow-2xl bg-gray-900" style="display: block; width: 360px; max-width: 100%; aspect-ratio: 9 / 16; object-fit: cover;" controls playsinline preload="metadata" aria-label="Valley View University philosophy on dress">
                                <source src="images/dress_code.mp4" type='video/mp4; codecs="hvc1"'>
                                <source src="images/dress_code_h264.mp4" type="video/mp4">
                                Your browser does not support embedded video.
                            </video>
                        </div>
                        <div class="pd-badge">
                            <span class="pd-badge-title">Value-Based</span>
                            <span class="pd-badge-sub">Dress Standards</span>
                        </div>
                    </div>
                    <style>
                        .pd-badge { position: absolute; top: 22px; left: -22px; z-index: 3; display: flex; flex-direction: column; gap: 2px; padding: 10px 16px 10px 14px; background: #fff; border-left: 3px solid #fbbf24; border-radius: 10px; box-shadow: 0 12px 28px -12px rgba(23,37,84,.45); }
                        .pd-badge-title { font-family: var(--vvu-title-font); color: #172554 !important; font-size: 15px; font-weight: 600; line-height: 1.2; }
                        .pd-badge-sub { color: #64748b !important; font-size: 12px; font-weight: 500; letter-spacing: .04em; }
                        .dark .pd-badge { background: #111827; }
                        .dark .pd-badge-title { color: #f1f5f9 !important; }
                        .dark .pd-badge-sub { color: #94a3b8 !important; }
                        @media (max-width: 640px) { .pd-badge { left: 10px; top: 12px; } }
                    </style>
                </div>

                <!-- Introduction Text -->
                <div class="animate-fadeInUp" style="animation-delay: 0.2s;">
                    <div class="inline-flex items-center gap-3 px-8 py-4 mb-10 rounded-full bg-purple-100 dark:bg-purple-900/30">
                        <span class="w-3 h-3 rounded-full bg-purple-600"></span>
                        <span class="text-xl md:text-2xl font-black text-purple-600 dark:text-purple-400 uppercase tracking-wider">Ghana's First Chartered Private University</span>
                    </div>
                    
                    <h2 class="text-5xl md:text-6xl lg:text-7xl font-black text-gray-900 dark:text-white mb-10 leading-tight">
                        <?php echo strip_tags($content['intro_heading']); ?>
                    </h2>
                    
                    <p class="text-2xl md:text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed mb-10">
                        <?php echo nl2br(strip_tags($content['intro_text'])); ?>
                    </p>
                    
                    <?php if (!empty($content['philosophy_statement'])): ?>
                    <p class="text-2xl md:text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed mb-12">
                        <?php echo nl2br(strip_tags($content['philosophy_statement'])); ?>
                    </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap gap-6">
                        <a href="student_handbook.php" class="inline-flex items-center gap-4 px-10 py-6 bg-purple-600 hover:bg-purple-700 text-white text-2xl font-bold rounded-2xl transition-all shadow-lg hover:shadow-xl">
                            <span class="material-symbols-outlined text-3xl">menu_book</span>
                            Student Handbook
                        </a>
                        <a href="life_at_vvu.php" class="inline-flex items-center gap-4 px-10 py-6 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-2xl font-bold rounded-2xl hover:bg-gray-200 dark:hover:bg-gray-700 transition-all">
                            <span class="material-symbols-outlined text-3xl">explore</span>
                            Life @ VVU
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Principles Section -->
    <section class="section-spacing bg-gradient-to-br from-purple-50 to-blue-50 dark:from-gray-900 dark:to-gray-800">
        <div class="container mx-auto max-w-7xl px-8">
            <div class="text-center mb-20 animate-fadeInUp">
                <span class="inline-block px-6 py-2 bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 text-2xl font-bold rounded-full mb-6 uppercase tracking-wider">
                    Our Guiding Standards
                </span>
                <h2 class="text-5xl md:text-6xl lg:text-7xl font-black text-gray-900 dark:text-white mb-8">
                    <?php echo strip_tags($content['principles_heading']); ?>
                </h2>
                <p class="text-2xl md:text-3xl text-gray-600 dark:text-gray-400 max-w-4xl mx-auto font-medium leading-relaxed">
                    <?php echo strip_tags($content['principles_subtitle']); ?>
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
                <?php 
                $principles = getPhilosophyPrinciples($pdo);
                foreach ($principles as $principle): 
                ?>
                <div class="vm-feat vm-feat--plain">
                    <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Principle</span></div>
                    <div class="vm-feat-title" role="heading" aria-level="3"><?php echo strip_tags($principle['title']); ?></div>
                    <p class="vm-feat-text"><?php echo strip_tags($principle['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Our Philosophy Statement -->
    <section class="section-spacing bg-white dark:bg-gray-900">
        <div class="container mx-auto max-w-7xl px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
                <div class="animate-fadeInUp">
                    <div class="inline-flex items-center gap-3 px-6 py-3 mb-8 rounded-full bg-blue-100 dark:bg-blue-900/30">
                        <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">auto_stories</span>
                        <span class="text-xl font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Our Commitment</span>
                    </div>
                    
                    <h2 class="text-5xl md:text-5xl font-black text-gray-900 dark:text-white mb-10 leading-tight">
                        <?php echo strip_tags($content['holistic_heading']); ?>
                    </h2>

                    <div class="space-y-8">
                        <div class="flex items-start gap-6">
                            <span class="vm-step-num" aria-hidden="true">01</span>
                            <div>
                                <h4 class="text-3xl font-black text-gray-900 dark:text-white mb-3"><?php echo strip_tags($content['adventist_values_title']); ?></h4>
                                <p class="text-2xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed">
                                    <?php echo strip_tags($content['adventist_values_text']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-6">
                            <span class="vm-step-num" aria-hidden="true">02</span>
                            <div>
                                <h4 class="text-3xl font-black text-gray-900 dark:text-white mb-3"><?php echo strip_tags($content['universal_respect_title']); ?></h4>
                                <p class="text-2xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed">
                                    <?php echo strip_tags($content['universal_respect_text']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-6">
                            <span class="vm-step-num" aria-hidden="true">03</span>
                            <div>
                                <h4 class="text-3xl font-black text-gray-900 dark:text-white mb-3"><?php echo strip_tags($content['total_person_title']); ?></h4>
                                <p class="text-2xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed">
                                    <?php echo strip_tags($content['total_person_text']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quote Card -->
                <div class="relative animate-fadeInUp" style="animation-delay: 0.2s;">
                    <div class="absolute -inset-4 bg-gradient-to-r from-purple-600 to-blue-600 rounded-[3rem] blur-xl opacity-20"></div>
                    <div class="relative bg-gradient-to-br from-purple-600 to-blue-700 p-12 md:p-16 rounded-[3rem] text-white shadow-2xl">
                        <blockquote class="text-3xl md:text-4xl font-bold leading-relaxed mb-10 italic">
                            "<?php echo strip_tags($content['quote_text']); ?>"
                        </blockquote>
                        <div class="flex items-center gap-4">
                            <div>
                                <p class="text-4xl font-black" style="color: #ffd500ff;"><?php echo strip_tags($content['quote_author']); ?></p>
                                <p class="text-2xl text-white/80"><?php echo strip_tags($content['quote_author_title']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dress Code Guidelines -->
    <section class="section-spacing bg-gray-100 dark:bg-gray-950">
        <div class="container mx-auto max-w-7xl px-8">
            <div class="text-center mb-20 animate-fadeInUp">
                <span class="inline-block px-6 py-2 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 text-2xl font-bold rounded-full mb-6 uppercase tracking-wider">
                    Guidelines
                </span>
                <h2 class="text-5xl md:text-6xl lg:text-7xl font-black text-gray-900 dark:text-white mb-8">
                    What We Encourage
                </h2>
                <p class="text-2xl md:text-3xl text-gray-600 dark:text-gray-400 max-w-4xl mx-auto font-medium leading-relaxed">
                    Practical guidelines to help you dress appropriately on campus
                </p>
            </div>

            <style>
                .pd-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; max-width: 1080px; margin: 0 auto; }
                .pd-card { position: relative; background: #fff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 30px 30px 14px; box-shadow: 0 16px 36px -24px rgba(23,37,84,.35); overflow: hidden; transition: transform .3s ease, box-shadow .3s ease; }
                .pd-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--pd-accent); }
                .pd-card:hover { transform: translateY(-3px); box-shadow: 0 22px 44px -24px rgba(23,37,84,.45); }
                .pd-card--do { --pd-accent: #16a34a; --pd-tint: #f0fdf4; --pd-text: #15803d; }
                .pd-card--avoid { --pd-accent: #dc2626; --pd-tint: #fef2f2; --pd-text: #b91c1c; }
                .pd-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid #f1f5f9; }
                .pd-tag { display: inline-block; margin-bottom: 10px; padding: 4px 10px; border-radius: 999px; background: var(--pd-tint); color: var(--pd-text) !important; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
                .pd-title { font-family: var(--vvu-title-font); font-weight: 500; color: #172554; font-size: 26px; line-height: 1.2; }
                .pd-count { color: #94a3b8 !important; font-size: 12.5px; font-weight: 500; white-space: nowrap; }
                .pd-list { list-style: none; margin: 0; padding: 0; counter-reset: pd; }
                .pd-item { counter-increment: pd; display: flex; align-items: baseline; gap: 16px; padding: 15px 0; border-bottom: 1px solid #f1f5f9; }
                .pd-item:last-child { border-bottom: 0; }
                .pd-item::before { content: counter(pd, decimal-leading-zero); flex-shrink: 0; width: 22px; font-family: var(--vvu-title-font); color: var(--pd-text); font-size: 14px; font-weight: 600; }
                .pd-text { color: #475569 !important; font-size: 15.5px; font-weight: 400; line-height: 1.6; }
                .dark .pd-card { background: #111827; border-color: #1f2937; }
                .dark .pd-head, .dark .pd-item { border-color: #1f2937; }
                .dark .pd-title { color: #f1f5f9; }
                .dark .pd-text { color: #cbd5e1 !important; }
                .dark .pd-card--do { --pd-tint: rgba(22,163,74,.15); --pd-text: #4ade80; }
                .dark .pd-card--avoid { --pd-tint: rgba(220,38,38,.15); --pd-text: #f87171; }
                @media (max-width: 768px) { .pd-grid { grid-template-columns: 1fr; } .pd-card { padding: 24px 22px 8px; } .pd-title { font-size: 22px; } }
                @media (prefers-reduced-motion: reduce) { .pd-card { transition: none; } .pd-card:hover { transform: none; } }
            </style>
            <?php
            // Fall back to the standard guidelines when the admin lists are empty
            $encouraged  = parseLineItems($content['encouraged_items'] ?? '') ?: ['Neat, clean, and well-pressed clothing', 'Appropriate covering of shoulders and knees', 'Professional attire for academic settings'];
            $discouraged = parseLineItems($content['discouraged_items'] ?? '') ?: ['Revealing or suggestive clothing', 'Extremely tight or body-hugging outfits', 'Clothing with inappropriate graphics or text'];
            $pd_cards = [
                ['do',    'Do Wear', 'Encouraged',  $encouraged],
                ['avoid', 'Avoid',   'Discouraged', $discouraged],
            ];
            ?>
            <div class="pd-grid">
                <?php foreach ($pd_cards as [$mod, $tag, $title, $items]): ?>
                <article class="pd-card pd-card--<?php echo $mod; ?>">
                    <div class="pd-head">
                        <div>
                            <span class="pd-tag"><?php echo $tag; ?></span>
                            <div class="pd-title" role="heading" aria-level="3"><?php echo $title; ?></div>
                        </div>
                        <span class="pd-count"><?php echo count($items); ?> <?php echo count($items) === 1 ? 'guideline' : 'guidelines'; ?></span>
                    </div>
                    <ul class="pd-list">
                        <?php foreach ($items as $item): ?>
                        <li class="pd-item"><span class="pd-text"><?php echo htmlspecialchars(strip_tags($item), ENT_QUOTES, 'UTF-8'); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Why It Matters -->
    <section class="section-spacing bg-white dark:bg-gray-900">
        <div class="container mx-auto max-w-7xl px-8">
            <div class="text-center mb-20 animate-fadeInUp">
                <span class="inline-block px-6 py-2 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 text-2xl font-bold rounded-full mb-6 uppercase tracking-wider">
                    Why It Matters
                </span>
                <h2 class="text-5xl md:text-6xl lg:text-7xl font-black text-gray-900 dark:text-white mb-8">
                    Benefits of Our Dress Philosophy
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php 
                $benefits = getPhilosophyBenefits($pdo);
                foreach ($benefits as $benefit): 
                ?>
                <div class="vm-feat vm-feat--plain">
                    <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Benefit</span></div>
                    <div class="vm-feat-title" role="heading" aria-level="3"><?php echo strip_tags($benefit['title']); ?></div>
                    <p class="vm-feat-text"><?php echo strip_tags($benefit['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="relative py-24 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-purple-900 to-blue-900"></div>
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
        
        <div class="container relative z-10 mx-auto max-w-7xl px-8">
            <div class="bg-white/10 backdrop-blur-xl rounded-3xl px-6 py-12 md:px-12 md:py-14 border border-white/20 text-center">
                <div class="vm-cx">
                    <span class="vm-cx-kicker">Dress with Dignity</span>
                    <div class="vm-cx-title" role="heading" aria-level="2"><?php echo strip_tags($content['cta_heading']); ?></div>
                    <div class="vm-cx-rule" aria-hidden="true"></div>
                    <p class="vm-cx-text"><?php echo strip_tags($content['cta_text']); ?></p>
                    <div class="vm-cx-actions">
                        <a href="contact_us.php" class="vm-cx-btn vm-cx-btn--gold">Contact Student Affairs <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                        <a href="student_handbook.php" class="vm-cx-btn vm-cx-btn--ghost">Student Handbook</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
include 'includes/footer.php';
?>