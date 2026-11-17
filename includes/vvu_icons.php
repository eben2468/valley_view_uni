<?php
/**
 * Fast Material Symbols icons.
 *
 * The full variable icon font (every icon × every weight, fill, grade and
 * optical size) is several megabytes; on a slow connection the icons showed
 * as words ("arrow_forward") until it arrived. Google Fonts can instead serve
 * only the icons a site uses (icon_names=…), which is ~120 KB here.
 *
 * The list is built automatically from
 *   • the templates (any quoted word or icon element that is a real icon
 *     name — data/material-symbols-names.txt holds Google's official list), and
 *   • every database column whose name contains "icon" (department icons,
 *     gallery categories, homepage cards…),
 * cached in uploads/cache/material-icons.json and rebuilt every 30 minutes,
 * so icons an editor picks in the admin appear without anyone touching code.
 *
 * display=block hides an icon for a moment instead of showing its name.
 */

if (!function_exists('vvu_material_icons_href')) {

/** Weights 300–400 and filled/outlined, at the 24px design size. */
define('VVU_ICON_AXES', 'opsz,wght,FILL,GRAD@24,300..400,0..1,0');

/** Icons always included (menus, controls and anything added by scripts). */
function vvu_icons_always()
{
    return ['add', 'arrow_back', 'arrow_downward', 'arrow_forward', 'arrow_upward', 'call', 'check', 'check_circle',
        'chevron_left', 'chevron_right', 'close', 'download', 'east', 'error', 'event', 'expand_less', 'expand_more',
        'favorite', 'help', 'home', 'info', 'keyboard_arrow_down', 'keyboard_arrow_up', 'location_on', 'mail', 'menu',
        'more_horiz', 'north_east', 'open_in_new', 'person', 'photo_library', 'play_arrow', 'remove', 'schedule',
        'school', 'search', 'share', 'star', 'visibility', 'warning', 'zoom_in'];
}

function vvu_icons_cache_file()
{
    return __DIR__ . '/../uploads/cache/material-icons.json';
}

/** Scans templates and the database for the icon names in use. */
function vvu_icons_build()
{
    $root  = realpath(__DIR__ . '/..');
    $valid = @file($root . '/data/material-symbols-names.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$valid) {
        return [];
    }
    $valid = array_flip($valid);
    $used  = array_flip(vvu_icons_always());

    $files = array_merge(
        glob($root . '/*.php') ?: [], glob($root . '/includes/*.php') ?: [],
        glob($root . '/research/*.php') ?: [], glob($root . '/research/includes/*.php') ?: [],
        glob($root . '/js/*.js') ?: [], glob($root . '/research/assets/*.js') ?: []
    );
    foreach ($files as $f) {
        $s = @file_get_contents($f);
        if ($s === false || strpos($s, 'material-symbols') === false && strpos($s, 'icon') === false) {
            continue;
        }
        if (preg_match_all('#material-symbols-(?:outlined|rounded|sharp)[^>]*>\s*([a-z][a-z0-9_]{1,40})\s*<#', $s, $m)) {
            foreach ($m[1] as $n) { if (isset($valid[$n])) { $used[$n] = 1; } }
        }
        if (preg_match_all('#[\'"]([a-z][a-z0-9_]{1,40})[\'"]#', $s, $m)) {
            foreach ($m[1] as $n) { if (isset($valid[$n])) { $used[$n] = 1; } }
        }
    }

    // Icons editors chose in the admin.
    global $pdo;
    if ($pdo instanceof PDO) {
        try {
            $cols = $pdo->query(
                "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME LIKE '%icon%'
                    AND DATA_TYPE IN ('varchar','char','text','tinytext')"
            )->fetchAll(PDO::FETCH_NUM);
            foreach ($cols as $c) {
                foreach ($pdo->query("SELECT DISTINCT `" . str_replace('`', '', $c[1]) . "` FROM `" . str_replace('`', '', $c[0]) . "` LIMIT 2000")->fetchAll(PDO::FETCH_COLUMN) as $v) {
                    $v = trim((string) $v);
                    if (isset($valid[$v])) { $used[$v] = 1; }
                }
            }
        } catch (Exception $e) {
            error_log('VVU icons: database scan failed — ' . $e->getMessage());
        }
    }

    $names = array_keys($used);
    sort($names, SORT_STRING);     // Google requires alphabetical order
    return $names;
}

/** The icon names in use, from the cache (rebuilt every 30 minutes). */
function vvu_icons_used()
{
    $file = vvu_icons_cache_file();
    $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    $namesFile = __DIR__ . '/../data/material-symbols-names.txt';
    $fresh = is_array($data) && !empty($data['names'])
        && (time() - (int) ($data['built'] ?? 0)) < 1800
        && (int) ($data['built'] ?? 0) >= (int) @filemtime($namesFile);   // a newer name list rebuilds at once
    if ($fresh) {
        return $data['names'];
    }
    $names = vvu_icons_build();
    if ($names) {
        $dir = dirname($file);
        if (is_dir($dir) || @mkdir($dir, 0755, true)) {
            @file_put_contents($file, json_encode(['built' => time(), 'names' => $names]), LOCK_EX);
        }
        return $names;
    }
    return is_array($data) ? ($data['names'] ?? []) : [];
}

/** The Google Fonts stylesheet URL for just the icons in use. */
function vvu_material_icons_href()
{
    $base = 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:' . VVU_ICON_AXES;
    $names = vvu_icons_used();
    if (!$names) {
        return $base . '&display=block';     // no list: the whole set, but still fixed axes
    }
    return $base . '&icon_names=' . implode(',', $names) . '&display=block';
}

} // vvu_material_icons_href
