<?php
/**
 * The admin panel's navigation, declared once.
 *
 * admin/sidebar.php draws it, and admin/header.php uses it to title the page
 * ("Website · Homepage Content"). Each item may list `also`: other files that
 * belong to it (edit screens, sub-managers), so the right item is highlighted
 * and titled while one of those is open.
 *
 * Items a user's role may not open (includes/admin_roles.php) are left out.
 */

if (!function_exists('vvu_admin_nav')) {

function vvu_admin_nav(): array
{
    return [
        'Overview' => [
            ['file' => 'index.php', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high'],
        ],
        'Website' => [
            ['file' => 'manage_homepage_content.php', 'label' => 'Homepage Content', 'icon' => 'fa-house',
             'also' => ['manage_homepage.php', 'edit_slider.php', 'edit_banner_card.php', 'edit_discover.php', 'edit_stats_banner.php', 'edit_stats_item.php', 'edit_study_option.php']],
            ['file' => 'manage_about_pages.php', 'label' => 'About Pages', 'icon' => 'fa-circle-info'],
            ['file' => 'manage_contact_page.php', 'label' => 'Contact Page', 'icon' => 'fa-address-book'],
            ['file' => 'manage_strategy_history.php', 'label' => 'Strategy & History', 'icon' => 'fa-clock-rotate-left'],
            ['file' => 'manage_navigation.php', 'label' => 'Navigation', 'icon' => 'fa-bars-staggered'],
            ['file' => 'manage_footer.php', 'label' => 'Footer', 'icon' => 'fa-table-columns'],
        ],
        'Academics' => [
            ['file' => 'manage_academic_pages.php', 'label' => 'Academic Overview Pages', 'icon' => 'fa-building-columns'],
            ['file' => 'manage_programs.php', 'label' => 'Academic Programs', 'icon' => 'fa-graduation-cap',
             'also' => ['edit_program.php', 'edit_program_detail.php', 'manage_program_categories.php', 'manage_program_page_content.php', 'manage_program_stats.php']],
            ['file' => 'manage_admissions_pages.php', 'label' => 'Admissions Pages', 'icon' => 'fa-user-check'],
            ['file' => 'manage_graduate_page.php', 'label' => 'Graduate School', 'icon' => 'fa-user-graduate'],
            ['file' => 'manage_info_pages.php', 'label' => 'Student Info Pages', 'icon' => 'fa-circle-question'],
        ],
        'Research' => [
            ['file' => 'research_office.php', 'label' => 'Research Office', 'icon' => 'fa-id-badge', 'badge' => 'claims'],
            ['file' => 'manage_research.php', 'label' => 'Research Portal', 'icon' => 'fa-microscope'],
        ],
        'People' => [
            ['file' => 'manage_directory.php', 'label' => 'Staff & Faculty', 'icon' => 'fa-users', 'also' => ['edit_directory.php', 'import_directory_forms.php']],
            ['file' => 'manage_university_directory.php', 'label' => 'Directory Hierarchy', 'icon' => 'fa-sitemap'],
            ['file' => 'manage_alumni_page.php', 'label' => 'Alumni Network', 'icon' => 'fa-people-group'],
        ],
        'Campus & Resources' => [
            ['file' => 'manage_campus_life_pages.php', 'label' => 'Campus Life Pages', 'icon' => 'fa-tree-city'],
            ['file' => 'manage_campus_life_lists.php', 'label' => 'Campus Life Lists', 'icon' => 'fa-list-ul'],
            ['file' => 'manage_administration_pages.php', 'label' => 'Administration Pages', 'icon' => 'fa-landmark', 'also' => ['edit_administration_page.php']],
            ['file' => 'manage_resources_pages.php', 'label' => 'Application & Resources', 'icon' => 'fa-file-lines'],
            ['file' => 'manage_departmental_resources.php', 'label' => 'Departmental Resources', 'icon' => 'fa-layer-group'],
            ['file' => 'manage_ventures_pages.php', 'label' => 'Ventures & Services', 'icon' => 'fa-store'],
            ['file' => 'manage_encyclopedia_content.php', 'label' => 'Encyclopedia', 'icon' => 'fa-book'],
            ['file' => 'manage_faqs.php', 'label' => 'FAQs', 'icon' => 'fa-comments'],
        ],
        'News & Media' => [
            ['file' => 'manage_news.php', 'label' => 'News & Events', 'icon' => 'fa-newspaper', 'also' => ['edit_news.php', 'edit_news_article.php']],
            ['file' => 'manage_gallery.php', 'label' => 'Photo Gallery', 'icon' => 'fa-images', 'also' => ['edit_gallery.php', 'edit_gallery_album.php']],
        ],
        'System' => [
            ['file' => 'manage_users.php', 'label' => 'Admin Users', 'icon' => 'fa-user-shield'],
            ['file' => 'settings.php', 'label' => 'Settings', 'icon' => 'fa-gear'],
        ],
    ];
}

/** The nav with items the signed-in admin may not open removed, and empty groups dropped. */
function vvu_admin_nav_for(PDO $pdo): array
{
    $out = [];
    foreach (vvu_admin_nav() as $group => $items) {
        $items = array_values(array_filter($items, function ($i) use ($pdo) {
            return vvu_admin_may_open($pdo, $i['file']) && is_file(__DIR__ . '/../' . $i['file']);
        }));
        if ($items) {
            $out[$group] = $items;
        }
    }
    return $out;
}

/** [group, item] for the file being viewed, or [null, null]. */
function vvu_admin_nav_current(string $self): array
{
    foreach (vvu_admin_nav() as $group => $items) {
        foreach ($items as $i) {
            if ($i['file'] === $self || in_array($self, $i['also'] ?? [], true)) {
                return [$group, $i];
            }
        }
    }
    return [null, null];
}

/** Page title for the header: the nav label, else one made from the file name. */
function vvu_admin_page_title(string $self): array
{
    [$group, $item] = vvu_admin_nav_current($self);
    if ($item && $item['file'] === $self) {
        return [$group, $item['label']];
    }
    $map = ['profile.php' => 'My Profile'];
    if (isset($map[$self])) {
        return ['Account', $map[$self]];
    }
    $name = ucwords(str_replace('_', ' ', preg_replace('/^(manage|edit)_|\.php$/', '', $self)));
    if (strpos($self, 'edit_') === 0) {
        $name = 'Edit ' . $name;
    }
    return [$group ?: 'Admin', $name];
}

} // vvu_admin_nav
