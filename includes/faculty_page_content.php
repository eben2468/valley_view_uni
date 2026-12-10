<?php
/**
 * Faculty / school pages: editable text
 * -------------------------------------
 * faculty_of_science.php, school_of_business.php and
 * faculty_of_arts_and_social_sciences.php keep their words in the
 * academic_pages_* tables, edited in Admin › Academic Pages
 * (admin/manage_academic_pages.php).
 *
 * fp_content() returns the page's hero/CTA row and its sections (each with
 * its items). Rows that do not exist yet are created from the defaults the
 * page passes in, so a fresh database fills itself on the first visit;
 * existing rows are never overwritten, so admin edits are kept. A section's
 * default items are only added when that section is first created, so items
 * an editor deletes stay deleted.
 *
 * Programmes, staff and research figures are not stored here: they come
 * from Programs, Directory and VVU Scholar, which have their own admin pages.
 */

if (!function_exists('fp_content')) {

    function fp_content(PDO $pdo, string $page_key, array $defaults): array
    {
        $page = $defaults['page'] ?? [];
        $sections = [];
        foreach ($defaults['sections'] ?? [] as $key => $s) {
            $sections[$key] = fp_section_from_default($s);
        }

        try {
            /* 1. Create any missing rows from the defaults */
            $cols = ['hero_badge', 'hero_title', 'hero_subtitle', 'hero_description', 'hero_image',
                     'cta_title', 'cta_subtitle', 'cta_button_text', 'cta_button_link',
                     'cta_button_text_2', 'cta_button_link_2'];
            $stmt = $pdo->prepare("SELECT 1 FROM academic_pages_content WHERE page_key = ?");
            $stmt->execute([$page_key]);
            if (!$stmt->fetchColumn()) {
                $vals = [$page_key, $defaults['title'] ?? $page_key];
                foreach ($cols as $c) { $vals[] = $page[$c] ?? null; }
                $pdo->prepare("INSERT IGNORE INTO academic_pages_content (page_key, page_title, " . implode(', ', $cols) . ")
                               VALUES (" . implode(', ', array_fill(0, count($vals), '?')) . ")")->execute($vals);
            }

            $have = $pdo->prepare("SELECT section_key FROM academic_pages_sections WHERE page_key = ?");
            $have->execute([$page_key]);
            $existing = array_flip($have->fetchAll(PDO::FETCH_COLUMN));
            $order = 0;
            foreach ($defaults['sections'] ?? [] as $key => $s) {
                $order++;
                if (isset($existing[$key])) continue;
                $pdo->prepare("INSERT IGNORE INTO academic_pages_sections
                                 (page_key, section_key, section_title, section_subtitle, section_description, section_image, display_order, is_active)
                               VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
                    ->execute([$page_key, $key, $s['title'] ?? '', $s['subtitle'] ?? '', $s['description'] ?? '', $s['image'] ?? '', $order]);
                $i = 0;
                foreach ($s['items'] ?? [] as $it) {
                    $i++;
                    $pdo->prepare("INSERT IGNORE INTO academic_pages_items
                                     (page_key, section_key, item_title, item_subtitle, item_description, item_image, item_link, display_order, is_active)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute([$page_key, $key, $it['title'], $it['subtitle'] ?? '', $it['description'] ?? '', $it['image'] ?? '', $it['link'] ?? '', $i]);
                }
            }

            /* 2. Read what is stored */
            $stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = ?");
            $stmt->execute([$page_key]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                foreach ($cols as $c) {
                    if (isset($row[$c]) && trim((string) $row[$c]) !== '') { $page[$c] = $row[$c]; }
                }
            }

            $stmt = $pdo->prepare("SELECT * FROM academic_pages_sections WHERE page_key = ? ORDER BY display_order");
            $stmt->execute([$page_key]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $sections[$r['section_key']] = [
                    'title'       => (string) $r['section_title'],
                    'subtitle'    => (string) $r['section_subtitle'],
                    'description' => (string) $r['section_description'],
                    'image'       => (string) ($r['section_image'] ?: ($sections[$r['section_key']]['image'] ?? '')),
                    'active'      => (int) $r['is_active'] === 1,
                    'items'       => [],
                ];
            }

            $stmt = $pdo->prepare("SELECT * FROM academic_pages_items WHERE page_key = ? AND is_active = 1 ORDER BY section_key, display_order, id");
            $stmt->execute([$page_key]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if (!isset($sections[$r['section_key']])) continue;
                $sections[$r['section_key']]['items'][] = [
                    'title'       => (string) $r['item_title'],
                    'subtitle'    => (string) $r['item_subtitle'],
                    'description' => (string) $r['item_description'],
                    'image'       => (string) $r['item_image'],
                    'link'        => (string) $r['item_link'],
                ];
            }
        } catch (Exception $e) {
            /* Database unavailable: the defaults are used as they are */
        }

        return ['page' => $page, 'sections' => $sections];
    }

    function fp_section_from_default(array $s): array
    {
        $items = [];
        foreach ($s['items'] ?? [] as $it) {
            $items[] = [
                'title'       => (string) ($it['title'] ?? ''),
                'subtitle'    => (string) ($it['subtitle'] ?? ''),
                'description' => (string) ($it['description'] ?? ''),
                'image'       => (string) ($it['image'] ?? ''),
                'link'        => (string) ($it['link'] ?? ''),
            ];
        }
        return [
            'title'       => (string) ($s['title'] ?? ''),
            'subtitle'    => (string) ($s['subtitle'] ?? ''),
            'description' => (string) ($s['description'] ?? ''),
            'image'       => (string) ($s['image'] ?? ''),
            'active'      => true,
            'items'       => $items,
        ];
    }

    /** A section's stored data (an empty section if it is missing). */
    function fp_s(array $fp, string $key): array
    {
        return $fp['sections'][$key] ?? fp_section_from_default([]);
    }

    /** Is the section switched on? */
    function fp_on(array $fp, string $key): bool
    {
        return isset($fp['sections'][$key]) && $fp['sections'][$key]['active'];
    }

    /** Text split into paragraphs on blank lines. */
    function fp_paras(string $text): array
    {
        $parts = preg_split('/\R\s*\R/', trim($text));
        return array_values(array_filter(array_map('trim', $parts), 'strlen'));
    }

    /** Escape for HTML output. */
    function fp_e($v): string
    {
        return htmlspecialchars(strip_tags((string) $v), ENT_QUOTES, 'UTF-8');
    }

    /* ------------------------------------------------------------------
     * Shared markup
     * ------------------------------------------------------------------ */

    /** Hero (vm-hx design): badge, two-line title, description, buttons. */
    function fp_hero(array $fp): void
    {
        $p = $fp['page']; ?>
    <section class="vm-hx relative min-h-[75vh] flex items-center overflow-hidden bg-gray-900">
        <div class="absolute inset-0 z-0">
            <img src="<?php echo fp_e($p['hero_image'] ?? ''); ?>"
                 alt="<?php echo fp_e($p['hero_badge'] ?? ''); ?>" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>

        <div class="container relative z-10 py-32">
            <div class="max-w-7xl mx-auto text-center">
                <?php if (!empty($p['hero_badge'])): ?>
                <div class="inline-flex items-center gap-4 px-12 py-5 mb-12 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-4 h-4 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-2xl md:text-3xl font-black tracking-widest uppercase text-yellow-400"><?php echo fp_e($p['hero_badge']); ?></span>
                </div>
                <?php endif; ?>

                <h1 class="text-7xl sm:text-8xl md:text-9xl lg:text-[10rem] font-black leading-none tracking-tighter text-white mb-12 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo fp_e($p['hero_title'] ?? ''); ?>
                    <?php if (!empty($p['hero_subtitle'])): ?><br>
                    <span class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-6"><?php echo fp_e($p['hero_subtitle']); ?></span>
                    <?php endif; ?>
                </h1>

                <?php if (!empty($p['hero_description'])): ?>
                <p class="text-2xl sm:text-3xl md:text-4xl text-white/90 leading-relaxed max-w-5xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo fp_e($p['hero_description']); ?>
                </p>
                <?php endif; ?>

                <div class="mt-16 flex flex-wrap justify-center gap-6 animate-fadeInUp" style="animation-delay: 0.3s;">
                    <a href="#programs" class="px-12 py-6 bg-yellow-400 hover:bg-yellow-300 text-blue-900 text-2xl font-black rounded-2xl transition-all transform hover:scale-105 shadow-xl flex items-center gap-4">
                        <span class="material-symbols-outlined text-4xl">school</span>
                        Explore Programs
                    </a>
                    <a href="apply.php" class="px-12 py-6 bg-white/10 hover:bg-white/20 text-white text-2xl font-black rounded-2xl transition-all backdrop-blur-md border-2 border-white/30 transform hover:scale-105 shadow-xl flex items-center gap-4">
                        <span class="material-symbols-outlined text-4xl">how_to_reg</span>
                        Apply Now
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php
    }

    /** Section heading: kicker (subtitle), title, and lead paragraphs (description). */
    function fp_head(array $s, bool $left = false, bool $wrap = true): void
    {
        if ($wrap) { echo '<div class="fos-head' . ($left ? ' fos-head--left' : '') . '"' . ($left ? ' style="margin-bottom: 0;"' : '') . '>'; }
        if ($s['subtitle'] !== '') { echo '<span class="fos-kicker">' . fp_e($s['subtitle']) . '</span>'; }
        if ($s['title'] !== '')    { echo '<div class="fos-title" role="heading" aria-level="2">' . fp_e($s['title']) . '</div>'; }
        foreach (fp_paras($s['description']) as $para) { echo '<p class="fos-lead">' . fp_e($para) . '</p>'; }
        if ($wrap) { echo '</div>'; }
    }

    /** "Plan your studies" link cards. */
    function fp_links(array $s): void
    {
        if (!$s['items']) return; ?>
            <div class="fos-links">
                <?php foreach ($s['items'] as $it): ?>
                <a class="fos-link" href="<?php echo fp_e($it['link'] ?: '#'); ?>">
                    <span class="fos-link-title"><?php echo fp_e($it['title']); ?></span>
                    <?php if ($it['description'] !== ''): ?><span class="fos-link-text"><?php echo fp_e($it['description']); ?></span><?php endif; ?>
                    <span class="fos-link-go"><?php echo fp_e($it['subtitle'] ?: 'Learn more'); ?> &rarr;</span>
                </a>
                <?php endforeach; ?>
            </div>
<?php
    }

    /** CTA (vm-cx design). */
    function fp_cta(array $fp): void
    {
        $p = $fp['page']; ?>
    <section class="relative py-24 overflow-hidden">
        <div class="absolute inset-0 bg-blue-900"></div>
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>

        <div class="container relative z-10">
            <div class="vm-cx">
                <?php if (!empty($p['hero_badge'])): ?><span class="vm-cx-kicker"><?php echo fp_e($p['hero_badge']); ?></span><?php endif; ?>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo fp_e($p['cta_title'] ?? ''); ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <?php if (!empty($p['cta_subtitle'])): ?><p class="vm-cx-text"><?php echo fp_e($p['cta_subtitle']); ?></p><?php endif; ?>
                <div class="vm-cx-actions">
                    <?php if (!empty($p['cta_button_text'])): ?>
                    <a href="<?php echo fp_e($p['cta_button_link'] ?: 'apply.php'); ?>" class="vm-cx-btn vm-cx-btn--gold"><?php echo fp_e($p['cta_button_text']); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                    <?php endif; ?>
                    <?php if (!empty($p['cta_button_text_2'])): ?>
                    <a href="<?php echo fp_e($p['cta_button_link_2'] ?: 'contact_us.php'); ?>" class="vm-cx-btn vm-cx-btn--ghost"><?php echo fp_e($p['cta_button_text_2']); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php
    }
}
