<?php
/* --------------------------------------------------------------------------
   SUB-DIRECTORY SUPPORT
   A page that does not sit at the document root (research/index.php, say)
   sets $vvu_root to the hop back up ("../") before including this file.
   Every link and asset below is resolved through it, so the masthead, the
   stylesheets and the whole navigation keep working one level down.
   Root-level pages set nothing and are unaffected.
   -------------------------------------------------------------------------- */
$vvu_root = trim((string) ($vvu_root ?? ''));
if ($vvu_root !== '') {
    $vvu_root = rtrim($vvu_root, '/') . '/';
}

require_once __DIR__ . '/security_headers.php';
require_once 'db_connect.php';
require_once 'navigation_helper.php';
require_once __DIR__ . '/image_helper.php';
require_once __DIR__ . '/vvu_images.php';
require_once __DIR__ . '/vvu_icons.php';

/* --------------------------------------------------------------------------
   FASTER IMAGES
   The finished page is passed through vvu_optimize_html(): local photos are
   swapped for resized WebP copies and everything below the first screen
   loads lazily. See includes/vvu_images.php.
   -------------------------------------------------------------------------- */
if (!defined('VVU_HTML_OPTIMIZER') && empty($vvu_no_optimize)) {
    define('VVU_HTML_OPTIMIZER', 1);
    ob_start('vvu_optimize_html');
}

/* --------------------------------------------------------------------------
   MASTHEAD DATA
   Everything below the <body> tag is driven by the navigation_* tables, so the
   admin panel remains the single source of truth for links and mega menus.
   -------------------------------------------------------------------------- */

$topbar_settings = getTopbarSettings($pdo);
$main_nav        = getNavItems($pdo, 'main');
$topbar_nav      = getNavItems($pdo, 'topbar');

// Identity comes from two tables. global_settings is the one the admin panel
// actually writes (Admin > Settings > Visual Theme > Site Logo), so it wins.
// header_settings is older and nothing in admin/ updates it, which is why a
// logo uploaded through Settings never reached the masthead. It is kept as the
// fallback, and still supplies the values that live only there.
$header_settings = [];
try {
    $header_settings = $pdo->query("SELECT setting_key, setting_value FROM header_settings")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $header_settings = [];
}

$global_settings = [];
try {
    $global_settings = $pdo->query("SELECT setting_key, setting_value FROM global_settings")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $global_settings = [];
}

// Social accounts are already maintained for the footer — reuse them.
$vvu_social = [];
try {
    $stmt = $pdo->query(
        "SELECT fl.label, fl.url, fl.icon_class
           FROM footer_links fl
           JOIN footer_sections fs ON fs.id = fl.section_id
          WHERE fl.is_active = 1 AND fs.is_active = 1 AND fs.title LIKE '%Social%'
          ORDER BY fl.display_order ASC"
    );
    $vvu_social = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $vvu_social = [];
}

if (!function_exists('vvu_url')) {
    /**
     * Normalises a stored link. Editors sometimes save bare hosts such as
     * "www.youtube.com/@vvu", which browsers would otherwise resolve as a
     * relative path inside the site.
     */
    function vvu_url($url)
    {
        global $vvu_root;
        $url = trim((string) $url);
        if ($url === '') {
            return '#';
        }
        if (preg_match('#^(https?:)?//#i', $url)) {
            return $url;
        }
        if (preg_match('#^(mailto:|tel:|/|\#|javascript:)#i', $url)) {
            return $url;
        }
        if (preg_match('#^www\.#i', $url)) {
            return 'https://' . $url;
        }
        return ($vvu_root ?? '') . $url;
    }
}

if (!function_exists('vvu_e')) {
    function vvu_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

/* Hero descriptions are often typed in admin wrapped in quote marks; drop them. */
if (!function_exists('vvu_unquote')) {
    function vvu_unquote($value)
    {
        $s = trim((string) $value);
        $s = preg_replace('/^(?:"|&quot;|\x{201C}|\x{201D})+|(?:"|&quot;|\x{201C}|\x{201D})+$/u', '', $s);
        return trim($s ?? (string) $value);
    }
}

/**
 * First value that is actually set to something — ?? alone is not enough here,
 * because a setting cleared in the admin panel is stored as '' rather than
 * NULL and would otherwise win over a perfectly good fallback.
 */
if (!function_exists('vvu_setting')) {
    function vvu_setting(...$candidates)
    {
        foreach ($candidates as $candidate) {
            if ($candidate !== null && trim((string) $candidate) !== '') {
                return $candidate;
            }
        }
        return '';
    }
}

$vvu_logo  = vvu_setting(
    $global_settings['logo_url'] ?? null,
    $header_settings['logo_path'] ?? null,
    'vvu_logo.jpg'
);
// Admin > Settings > General Config > "Website Name". Unlike the logo this is
// read verbatim rather than through vvu_setting(): the current logo artwork
// already spells the university out, so clearing the field has to be able to
// hide the wordmark beside it instead of snapping back to a default. Only a
// missing row (or a missing table) falls back.
$vvu_name = array_key_exists('site_name', $global_settings)
    ? trim((string) $global_settings['site_name'])
    : ($header_settings['logo_text'] ?? 'Valley View University');

// Used where a name is required even when the wordmark is hidden — image alt
// text, the search landmark, the document title.
$vvu_name_alt = $vvu_name !== '' ? $vvu_name : 'Valley View University';
$vvu_motto = 'Excellence • Integrity • Service';
$vvu_since = '1979';

$vvu_phone = $header_settings['contact_phone']
    ?? ($topbar_settings['contact_phone'] ?? '+233 307 051 149');
$vvu_tel = $header_settings['contact_phone_link']
    ?? ('tel:' . preg_replace('/[^0-9+]/', '', $vvu_phone));

// The stored address carries a "Contact:" label that belongs to the old bar.
$vvu_address = $topbar_settings['contact_address'] ?? 'Valley View University, Oyibi, Accra';
$vvu_address = trim(preg_replace('/^\s*contact\s*:\s*/i', '', $vvu_address));

$vvu_apply_url  = $header_settings['apply_url'] ?? 'apply.php';
$vvu_search_url = 'search.php';

// Shortcuts offered inside the search panel.
$vvu_search_hints = [
    'Admissions'         => 'admissions.php',
    'Fees Structure'     => 'fees-structure.php',
    'Programmes'         => 'academic_programs_overview.php',
    'Academic Calendar'  => 'academic_calendar.php',
    'Scholarships'       => 'scholarships.php',
    'Contact Us'         => 'contact_us.php',
];

/**
 * Splits a mega-menu item's sections into the three shapes the panel renders:
 * a featured image, a short blurb with an optional button, and link groups.
 */
if (!function_exists('vvu_split_sections')) {
    function vvu_split_sections(array $sections)
    {
        $out = ['feature' => null, 'blurb' => null, 'groups' => []];
        foreach ($sections as $section) {
            switch ($section['section_type']) {
                case 'featured':
                    if (!empty($section['featured_image'])) {
                        $out['feature'] = $section;
                    }
                    break;
                case 'description':
                    $out['blurb'] = $section;
                    break;
                case 'links':
                    if (!empty($section['links'])) {
                        $out['groups'][] = $section;
                    }
                    break;
            }
        }
        return $out;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo isset($page_title) ? vvu_e($page_title) : 'Valley View University'; ?></title>

    <!-- FAVICON (VVU mark, cropped tight so it fills the tab tile) -->
    <link rel="icon" href="<?php echo $vvu_root; ?>favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $vvu_root; ?>favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo $vvu_root; ?>favicon-16.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo $vvu_root; ?>favicon-192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo $vvu_root; ?>apple-touch-icon.png">
    <meta name="theme-color" content="#002147">

    <!-- GOOGLE FONT — Cinzel for titles, Open Sans for body -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700;800;900&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,600;1,700&display=swap" rel="stylesheet">
    <!-- FONTAWESOME ICONS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- MATERIAL SYMBOLS -->
    <?php /* Only the icons the site uses (~120 KB instead of a 4 MB font) — includes/vvu_icons.php */ ?>
    <link href="<?php echo htmlspecialchars(vvu_material_icons_href(), ENT_QUOTES); ?>" rel="stylesheet">
    <!-- TAILWIND CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- ALL CSS FILES -->
    <link href="<?php echo $vvu_root; ?>Education-Website-and-AdminPanel/css/materialize.css" rel="stylesheet">
    <link href="<?php echo $vvu_root; ?>Education-Website-and-AdminPanel/css/bootstrap.css" rel="stylesheet" />
    <link href="<?php echo $vvu_root; ?>Education-Website-and-AdminPanel/css/style.css" rel="stylesheet" />
    <!-- RESPONSIVE.CSS ONLY FOR MOBILE AND TABLET VIEWS -->
    <link href="<?php echo $vvu_root; ?>Education-Website-and-AdminPanel/css/style-mob.css" rel="stylesheet" />
    <!-- CUSTOM FIXES -->
    <link href="<?php echo $vvu_root; ?>css/custom-fixes.css?v=1.8" rel="stylesheet" />
    <!-- HERO SLIDER BUTTONS (placement + styling, see includes/slider_buttons.php) -->
    <link href="<?php echo $vvu_root; ?>css/slider-buttons.css?v=1.2" rel="stylesheet" />
    <!-- MASTHEAD & NAVIGATION (loads last so it wins over the legacy theme) -->
    <link href="<?php echo $vvu_root; ?>css/vvu-header.css?v=2.0" rel="stylesheet" />
    <!-- BRAND COLOURS for icon tiles, badges, chips and buttons (see file header) -->
    <link href="<?php echo $vvu_root; ?>css/vvu-brand-icons.css?v=1.1" rel="stylesheet" />
    <script src="<?php echo $vvu_root; ?>js/vvu-header.js" defer></script>
</head>

<body>

    <a class="vvu-skip" href="#main-content">Skip to main content</a>

    <header class="vvu-header" role="banner">

        <!-- ============================ TIER 1 — UTILITY STRIP ============================ -->
        <div class="vvu-utility">
            <div class="vvu-utility__inner">
                <div class="vvu-utility__main">

                    <nav class="vvu-utility__links" aria-label="Student and staff services">
                        <ul>
                            <?php foreach ($topbar_nav as $item): ?>
                                <li>
                                    <a href="<?php echo vvu_e(vvu_url($item['url'])); ?>"
                                        target="<?php echo vvu_e($item['target'] ?? '_self'); ?>"
                                        rel="noopener"><?php echo vvu_e($item['title']); ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>

                    <div class="vvu-utility__meta">
                        <?php if ($vvu_social): ?>
                            <ul class="vvu-social">
                                <?php foreach (array_slice($vvu_social, 0, 5) as $social): ?>
                                    <li>
                                        <a href="<?php echo vvu_e(vvu_url($social['url'])); ?>"
                                            target="_blank" rel="noopener noreferrer"
                                            aria-label="<?php echo vvu_e($social['label']); ?>"
                                            title="<?php echo vvu_e($social['label']); ?>">
                                            <i class="fa-brands <?php echo vvu_e($social['icon_class']); ?>" aria-hidden="true"></i>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <div class="vvu-utility__contact">
                            <a href="<?php echo vvu_e($vvu_tel); ?>">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i><?php echo vvu_e($vvu_phone); ?>
                            </a>
                            <span>
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i><?php echo vvu_e($vvu_address); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="vvu-utility__rail">
                    <button type="button" class="vvu-rail-btn" data-vvu-toggle="search"
                        aria-expanded="false" aria-controls="vvu-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span>Search</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ===================== MAIN BAR — LOGO LEFT, MENU RIGHT ====================== -->
        <div class="vvu-nav">
            <div class="vvu-nav__inner">

                <a class="vvu-nav__mini" href="<?php echo $vvu_root; ?>index.php">
                    <img src="<?php echo vvu_e(vvu_url($vvu_logo)); ?>" alt="<?php echo vvu_e($vvu_name_alt); ?> crest">
                    <?php if ($vvu_name !== ''): ?><span><?php echo vvu_e($vvu_name); ?></span><?php endif; ?>
                </a>

                <nav class="vvu-nav__menu" aria-label="Main navigation">
                    <ul>
                        <?php foreach ($main_nav as $item): ?>
                            <?php
                            $has_mega = !empty($item['has_megamenu']) && !empty($item['sections']);
                            $is_active = isset($active_page) && !empty($item['active_key'])
                                && $active_page === $item['active_key'];
                            ?>
                            <li class="vvu-nav__item<?php echo $has_mega ? ' vvu-nav__item--mega' : ''; ?> <?php echo vvu_e($item['menu_class'] ?? ''); ?>">
                                <a class="vvu-nav__link<?php echo $is_active ? ' is-active' : ''; ?><?php echo $has_mega ? ' mm-arr' : ''; ?>"
                                    href="<?php echo vvu_e(vvu_url($item['url'])); ?>"
                                    <?php if ($has_mega): ?>aria-haspopup="true" aria-expanded="false" <?php endif; ?>
                                    <?php if ($is_active): ?>aria-current="page" <?php endif; ?>>
                                    <?php echo vvu_e($item['title']); ?>
                                    <?php if ($has_mega): ?>
                                        <i class="fa-solid fa-chevron-down vvu-caret" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </a>

                                <?php if ($has_mega): ?>
                                    <?php
                                    // Mega panel: a feature card (picture, title, short text,
                                    // button) beside the link groups. Groups keep the column
                                    // the admin placed them in.
                                    $mx_feature = null;
                                    $mx_blurb   = null;
                                    $mx_cols    = [];
                                    foreach ($item['sections'] as $section) {
                                        $type = $section['section_type'] ?? '';
                                        if ($type === 'featured' && !$mx_feature && !empty($section['featured_image'])) {
                                            $mx_feature = $section;
                                        } elseif ($type === 'description' && !$mx_blurb) {
                                            $mx_blurb = $section;
                                        } elseif ($type === 'links' && !empty($section['links'])) {
                                            $mx_cols[(int) $section['column_position']][] = $section;
                                        }
                                    }
                                    ksort($mx_cols);
                                    $mx_title = trim((string) ($mx_feature['featured_text'] ?? '')) ?: $item['title'];
                                    $mx_text  = trim((string) ($mx_blurb['description_text'] ?? ''));
                                    $mx_btn   = trim((string) ($mx_blurb['button_link'] ?? ''));
                                    $mx_btn_t = trim((string) ($mx_blurb['button_text'] ?? '')) ?: 'Learn More';
                                    $mx_flink = trim((string) ($mx_feature['featured_link'] ?? ''));
                                    $mx_group = 0;
                                    ?>
                                    <div class="mm-pos">
                                        <div class="vmx" role="group" aria-label="<?php echo vvu_e($item['title']); ?> menu">
                                            <?php if ($mx_feature || $mx_text !== '' || $mx_btn !== ''): ?>
                                            <div class="vmx-side">
                                                <?php if ($mx_feature): ?>
                                                    <?php if ($mx_flink !== ''): ?>
                                                    <a class="vmx-pic" href="<?php echo vvu_e(vvu_url($mx_flink)); ?>" tabindex="-1" aria-hidden="true">
                                                    <?php else: ?>
                                                    <div class="vmx-pic">
                                                    <?php endif; ?>
                                                        <?php // Originals run 2-16 MB; the card is ~270x170. ?>
                                                        <img src="<?php echo vvu_e(vvu_url(vvu_thumb($mx_feature['featured_image'], 560, 360))); ?>"
                                                            alt="" loading="lazy" decoding="async">
                                                    <?php echo $mx_flink !== '' ? '</a>' : '</div>'; ?>
                                                <?php endif; ?>
                                                <div class="vmx-side-title"><?php echo vvu_e($mx_title); ?></div>
                                                <?php if ($mx_text !== ''): ?>
                                                <p class="vmx-side-text"><?php echo vvu_e($mx_text); ?></p>
                                                <?php endif; ?>
                                                <?php if ($mx_btn !== ''): ?>
                                                <a class="vmx-side-btn" href="<?php echo vvu_e(vvu_url($mx_btn)); ?>"><?php echo vvu_e($mx_btn_t); ?> <i aria-hidden="true">&rsaquo;</i></a>
                                                <?php elseif ($mx_flink !== ''): ?>
                                                <a class="vmx-side-btn" href="<?php echo vvu_e(vvu_url($mx_flink)); ?>">Explore <i aria-hidden="true">&rsaquo;</i></a>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <?php $mx_n = 0; foreach ($mx_cols as $cs) { $mx_n += count($cs); } ?>
                                            <div class="vmx-main" style="--vmx-cols:<?php echo max(1, min(4, $mx_n)); ?>">
                                                <?php foreach ($mx_cols as $col_sections): ?>
                                                <?php foreach ($col_sections as $sec): $mx_group++; ?>
                                                <div class="vmx-group" style="--vmx-i:<?php echo $mx_group; ?>">
                                                    <div class="vmx-group-title" role="heading" aria-level="3"><em class="vmx-mark" aria-hidden="true"></em><?php echo vvu_e($sec['section_title'] ?: $item['title']); ?></div>
                                                    <ul class="vmx-links">
                                                        <?php foreach (($sec['links'] ?? []) as $link): ?>
                                                        <li><a class="vmx-link" href="<?php echo vvu_e(vvu_url($link['url'])); ?>"><b><?php echo vvu_e($link['title']); ?></b><i aria-hidden="true">&rarr;</i></a></li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                                <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <?php // Appears only once the utility strip has scrolled away, so Search
                      // stays reachable without adding anything to the bar at rest. ?>
                <div class="vvu-nav__tools">
                    <button type="button" class="vvu-icon-btn" data-vvu-toggle="search"
                        aria-expanded="false" aria-controls="vvu-search" aria-label="Search this site">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Search overlay, anchored under the nav band -->
            <div class="vvu-search" id="vvu-search">
                <button type="button" class="vvu-search__close" data-vvu-toggle="search-close" aria-label="Close search">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <div class="vvu-search__inner">
                    <form class="vvu-search-form" action="<?php echo vvu_e(vvu_url($vvu_search_url)); ?>" method="get" role="search">
                        <div class="vvu-search__field">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input class="vvu-search__input browser-default" type="search" name="q"
                                placeholder="Search programmes, news, admissions&hellip;"
                                aria-label="Search Valley View University" autocomplete="off">
                            <button type="submit" class="vvu-search__submit">Search</button>
                        </div>
                    </form>
                    <div class="vvu-search__hints">
                        <span>Popular</span>
                        <?php foreach ($vvu_search_hints as $label => $href): ?>
                            <a href="<?php echo vvu_e(vvu_url($href)); ?>"><?php echo vvu_e($label); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================ MOBILE BAR (< 1024px) ============================ -->
        <div class="vvu-mobilebar">
            <div class="vvu-mobilebar__inner">
                <button type="button" class="vvu-burger" data-vvu-toggle="drawer"
                    aria-expanded="false" aria-controls="vvu-drawer" aria-label="Open menu">
                    <span></span><span></span><span></span>
                </button>

                <a class="vvu-mobilebar__brand" href="<?php echo $vvu_root; ?>index.php">
                    <img src="<?php echo vvu_e(vvu_url($vvu_logo)); ?>" alt="">
                    <?php if ($vvu_name !== ''): ?><span><?php echo vvu_e($vvu_name); ?></span><?php endif; ?>
                </a>

                <div class="vvu-mobilebar__actions">
                    <button type="button" class="vvu-icon-btn" data-vvu-toggle="drawer-search" aria-label="Search this site">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- ================================ MOBILE DRAWER ================================ -->
    <div class="vvu-scrim"></div>

    <aside class="vvu-drawer" id="vvu-drawer" aria-hidden="true" aria-label="Site menu">
        <div class="vvu-drawer__head">
            <a class="vvu-drawer__lockup" href="<?php echo $vvu_root; ?>index.php">
                <img src="<?php echo vvu_e(vvu_url($vvu_logo)); ?>" alt="">
                <span>
                    <?php if ($vvu_name !== ''): ?><strong><?php echo vvu_e($vvu_name); ?></strong><?php endif; ?>
                    <em><?php echo vvu_e($vvu_motto); ?></em>
                </span>
            </a>
            <button type="button" class="vvu-drawer__close" data-vvu-toggle="drawer-close" aria-label="Close menu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="vvu-drawer__body">

            <div class="vvu-drawer__search">
                <form class="vvu-search-form" action="<?php echo vvu_e(vvu_url($vvu_search_url)); ?>" method="get" role="search">
                    <div class="vvu-search__field">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input class="vvu-search__input browser-default" type="search" name="q"
                            placeholder="Search the site&hellip;" aria-label="Search Valley View University"
                            autocomplete="off">
                        <button type="submit" class="vvu-search__submit">Go</button>
                    </div>
                </form>
            </div>

            <ul class="vvu-acc">
                <?php foreach ($main_nav as $index => $item): ?>
                    <?php
                    $has_mega = !empty($item['has_megamenu']) && !empty($item['sections']);
                    $parts    = $has_mega ? vvu_split_sections($item['sections']) : null;
                    $has_body = $has_mega && (!empty($parts['groups']) || !empty($parts['blurb']['button_link']));
                    ?>
                    <li>
                        <div class="vvu-acc__row">
                            <?php if ($has_body): ?>
                                <button type="button" data-vvu-acc aria-expanded="false"
                                    aria-controls="vvu-acc-<?php echo (int) $index; ?>">
                                    <span><?php echo vvu_e($item['title']); ?></span>
                                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                                </button>
                            <?php else: ?>
                                <a href="<?php echo vvu_e(vvu_url($item['url'])); ?>">
                                    <span><?php echo vvu_e($item['title']); ?></span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($has_body): ?>
                            <div class="vvu-acc__panel" id="vvu-acc-<?php echo (int) $index; ?>">
                                <div>
                                    <div class="vvu-acc__panel-inner">
                                        <?php
                                        $acc_feat  = $parts['feature'];
                                        $acc_text  = trim((string) ($parts['blurb']['description_text'] ?? ''));
                                        $acc_btn   = trim((string) ($parts['blurb']['button_link'] ?? ''));
                                        $acc_btn_t = trim((string) ($parts['blurb']['button_text'] ?? '')) ?: 'Learn more';
                                        ?>
                                        <?php if ($acc_feat || $acc_text !== '' || $acc_btn !== ''): ?>
                                            <div class="vvu-acc__card">
                                                <?php if ($acc_feat): ?>
                                                    <div class="vvu-acc__pic">
                                                        <img src="<?php echo vvu_e(vvu_url(vvu_thumb($acc_feat['featured_image'], 560, 300))); ?>" alt="" loading="lazy" decoding="async">
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($acc_text !== ''): ?>
                                                    <p class="vvu-acc__text"><?php echo vvu_e($acc_text); ?></p>
                                                <?php endif; ?>
                                                <?php if ($acc_btn !== ''): ?>
                                                    <a class="vvu-acc__btn" href="<?php echo vvu_e(vvu_url($acc_btn)); ?>"><?php echo vvu_e($acc_btn_t); ?> <i aria-hidden="true">&rsaquo;</i></a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php foreach ($parts['groups'] as $group): ?>
                                            <div class="vvu-acc__group">
                                                <?php if (!empty($group['section_title'])): ?>
                                                    <h4><em class="vvu-acc__mark" aria-hidden="true"></em><?php echo vvu_e($group['section_title']); ?></h4>
                                                <?php endif; ?>
                                                <?php foreach ($group['links'] as $link): ?>
                                                    <a href="<?php echo vvu_e(vvu_url($link['url'])); ?>"><b><?php echo vvu_e($link['title']); ?></b><i aria-hidden="true">&rarr;</i></a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($topbar_nav): ?>
                <div class="vvu-drawer__section">
                    <p class="vvu-panel-title">Services</p>
                    <div class="vvu-chips">
                        <?php foreach ($topbar_nav as $item): ?>
                            <a href="<?php echo vvu_e(vvu_url($item['url'])); ?>"
                                target="<?php echo vvu_e($item['target'] ?? '_self'); ?>"
                                rel="noopener"><?php echo vvu_e($item['title']); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="vvu-drawer__cta">
                <a class="vvu-cta" href="<?php echo vvu_e(vvu_url($vvu_apply_url)); ?>">
                    <span>Apply Now</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="vvu-drawer__foot">
            <?php if ($vvu_social): ?>
                <ul class="vvu-social">
                    <?php foreach ($vvu_social as $social): ?>
                        <li>
                            <a href="<?php echo vvu_e(vvu_url($social['url'])); ?>"
                                target="_blank" rel="noopener noreferrer"
                                aria-label="<?php echo vvu_e($social['label']); ?>">
                                <i class="fa-brands <?php echo vvu_e($social['icon_class']); ?>" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="vvu-drawer__contact">
                <a href="<?php echo vvu_e($vvu_tel); ?>">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i><?php echo vvu_e($vvu_phone); ?>
                </a>
                <span>
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i><?php echo vvu_e($vvu_address); ?>
                </span>
            </div>
        </div>
    </aside>

    <span id="main-content" tabindex="-1"></span>
