<?php
/**
 * The swipeable quick-link cards under the homepage banner.
 *
 * One place to create, read and normalise them, so the homepage and the admin
 * screens (Homepage Content → Banner Cards) cannot disagree. The homepage only
 * reads; the table is created the first time the admin tab is opened, and until
 * then the built-in three cards are shown.
 */

/**
 * Card colours an editor can pick from: the glow behind the picture, the main
 * colour, the far edge, then title, second title line, arrow circle and arrow.
 * Add a line here and it appears both in the admin form and on the homepage.
 */
function vvu_deck_styles(): array
{
    $dark  = ['#ffffff', '#fbbf24', '#172554'];   // title, circle, arrow on dark cards
    $light = ['#172554', '#1e3a8a', '#ffffff'];   // the same on light cards
    $list  = [
        // key        label           glow       main       edge       2nd line   set
        'navy'     => ['Navy',        '#3f68c4', '#1e3a8a', '#14235a', '#a9bce8', $dark],
        'midnight' => ['Midnight',    '#33415f', '#111c38', '#080f22', '#9fb0d0', $dark],
        'royal'    => ['Royal blue',  '#6c9bff', '#2b5fd9', '#1b43a8', '#dbe6ff', $dark],
        'teal'     => ['Teal',        '#2aa39b', '#0f6e6a', '#094845', '#c0eee9', $dark],
        'green'    => ['Green',       '#3f9a68', '#166140', '#0b3f29', '#afdfc4', $dark],
        'purple'   => ['Purple',      '#8259c9', '#4c2a8f', '#2f1762', '#cdbaf0', $dark],
        'burgundy' => ['Burgundy',    '#b3425c', '#7a1a33', '#4d0c1e', '#f0b9c5', $dark],
        'red'      => ['Red',         '#e8604f', '#b92a1f', '#861a12', '#ffd3cc', $dark],
        'charcoal' => ['Charcoal',    '#62666f', '#2c2f36', '#16181c', '#b9bec8', $dark],
        'ocean'    => ['Ocean',       '#3a8fc2', '#125a86', '#0a3a59', '#b5dcf3', $dark],
        'indigo'   => ['Indigo',      '#6d74e0', '#3a3fa8', '#24286f', '#c9ccf7', $dark],
        'plum'     => ['Plum',        '#a9529b', '#6b2461', '#43123d', '#ecbfe5', $dark],
        'magenta'  => ['Magenta',     '#e0629f', '#a81f63', '#761041', '#ffd0e4', $dark],
        'olive'    => ['Olive',       '#8f9a4b', '#525c1f', '#353c11', '#dbe3ae', $dark],
        'forest'   => ['Forest',      '#2f6b4f', '#123c2b', '#08241a', '#a5d0bb', $dark],
        'brown'    => ['Brown',       '#a8744a', '#6a4022', '#432611', '#eaccb2', $dark],
        'copper'   => ['Copper',      '#d98a55', '#9a4d1c', '#6e330e', '#ffdcc2', $dark],
        'slate'    => ['Slate',       '#7b8ca6', '#43536c', '#2b384c', '#ccd7e6', $dark],
        'gold'     => ['Gold',        '#ffe39a', '#fbc43a', '#f3a81c', '#7a4a06', ['#172554', '#172554', '#ffffff']],
        'orange'   => ['Orange',      '#ffc98f', '#f98f3c', '#ee7420', '#5c2403', ['#172554', '#172554', '#ffffff']],
        'yellow'   => ['Yellow',      '#fff7c2', '#fde047', '#f7cd1f', '#6b5200', ['#172554', '#172554', '#ffffff']],
        'coral'    => ['Coral',       '#ffd9d0', '#ff9c8a', '#f8806b', '#6a1d10', ['#172554', '#172554', '#ffffff']],
        'aqua'     => ['Aqua',        '#dcfbfa', '#7fdcdc', '#5cc6c9', '#0f4b52', ['#172554', '#172554', '#ffffff']],
        'sky'      => ['Sky blue',    '#f2f8ff', '#cfe2fb', '#b7d2f6', '#3f5a8a', $light],
        'mint'     => ['Mint',        '#f3fcf6', '#cdeeda', '#b3e2c6', '#2f6149', $light],
        'cream'    => ['Cream',       '#fffdf6', '#fbeecb', '#f5e0a8', '#7a5a16', $light],
        'lavender' => ['Lavender',    '#faf7ff', '#e2d8f8', '#cfc0f1', '#56418a', $light],
        'blush'    => ['Blush pink',  '#fff6f9', '#fbd9e4', '#f5c1d2', '#86324f', $light],
        'peach'    => ['Peach',       '#fffaf5', '#ffdfc6', '#fccba6', '#7d4218', $light],
        'grey'     => ['Light grey',  '#f8fafc', '#dde3ec', '#cbd4e1', '#4a5870', $light],
        'white'    => ['White',       '#dbe5fa', '#ffffff', '#ffffff', '#64748b', $light],
    ];
    $styles = [];
    foreach ($list as $key => [$label, $glow, $main, $edge, $second, [$title, $dot, $arrow]]) {
        $styles[$key] = [
            'label' => $label, 'title' => $title, 'second' => $second, 'dot' => $dot, 'arrow' => $arrow, 'main' => $main, 'edge' => $edge, 'glow' => $glow,
            'background' => "radial-gradient(90% 130% at 84% 55%, $glow 0%, $main 48%, $edge 100%)",
        ];
    }
    return $styles;
}

/** True for a colour picked freely by an editor, stored as #rrggbb. */
function vvu_deck_is_custom($style): bool
{
    return (bool) preg_match('/^#[0-9a-f]{6}$/i', (string) $style);
}

/** Display settings for a stored colour: a ready-made key or the editor's own #rrggbb. */
function vvu_deck_style($style): array
{
    $styles = vvu_deck_styles();
    if (!vvu_deck_is_custom($style)) {
        return $styles[$style] ?? $styles['white'];
    }
    $rgb = fn($hex) => array_map('hexdec', str_split(substr($hex, 1), 2));
    $mix = fn($a, $b, $t) => vsprintf('#%02x%02x%02x', array_map(fn($x, $y) => (int) round($x + ($y - $x) * $t), $rgb($a), $rgb($b)));
    $lum = function ($hex) use ($rgb) {
        [$r, $g, $b] = array_map(fn($v) => ($v /= 255) <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4, $rgb($hex));
        return .2126 * $r + .7152 * $g + .0722 * $b;
    };
    $contrast = fn($a, $b) => (max($lum($a), $lum($b)) + .05) / (min($lum($a), $lum($b)) + .05);

    // White or navy words, whichever reads better; the second line is softened
    // only as far as it stays readable.
    $main  = strtolower($style);
    $dark  = $contrast('#ffffff', $main) >= $contrast('#172554', $main);
    $title = $dark ? '#ffffff' : '#172554';
    for ($t = .4; $t > 0 && $contrast($mix($title, $main, $t), $main) < 4.5; $t -= .05);
    $edge  = $mix($main, '#000000', $dark ? .32 : .06);
    $glow  = $mix($main, '#ffffff', $dark ? .26 : .6);
    return [
        'label'      => 'Own colour',
        'main'       => $main, 'edge' => $edge, 'glow' => $glow,
        'title'      => $title,
        'second'     => $mix($title, $main, max(0, $t)),
        'dot'        => $dark ? '#fbbf24' : '#172554',
        'arrow'      => $dark ? '#172554' : '#ffffff',
        'background' => 'radial-gradient(90% 130% at 84% 55%, ' . "$glow 0%, $main 48%, $edge 100%)",
    ];
}

/** A colour posted by the admin colour picker, or $default when it is not valid. */
function vvu_deck_posted_style($default)
{
    $style = (string) ($_POST['style'] ?? '');
    if ($style === 'custom') {
        $style = strtolower(trim((string) ($_POST['custom_colour'] ?? '')));
    }
    return isset(vvu_deck_styles()[$style]) || vvu_deck_is_custom($style) ? $style : $default;
}

/**
 * Colours of a Discover More banner: two blended shades. Without a chosen
 * colour the banners take turns through a fixed set.
 */
function vvu_discover_style($style, int $index): array
{
    // [left, right, words]
    $blends = [
        'navy'     => ['#14235a', '#3f6fd8'], 'gold'   => ['#fdd05a', '#f08c1f'],
        'teal'     => ['#07504e', '#1fae94'], 'purple' => ['#3b1c7d', '#b0479f'],
        'burgundy' => ['#5c0f2a', '#d0514c'], 'ocean'  => ['#0b4a78', '#22a0b8'],
        'green'    => ['#0d4a30', '#5aa845'], 'indigo' => ['#2b2f8c', '#8a5bd8'],
    ];
    $turns = array_keys($blends);
    $auto  = trim((string) $style) === '';
    $key   = $auto ? $turns[$index % count($turns)] : $style;
    $set   = vvu_deck_style($key);
    [$from, $to] = $blends[$key] ?? [$set['edge'], $set['glow']];
    $set['gradient'] = "linear-gradient(100deg, $from 0%, $from 22%, $to 92%)";
    $set['pill']     = $set['title'] === '#ffffff' ? 'rgba(255, 255, 255, .2)' : 'rgba(23, 37, 84, .14)';
    return $set;
}

/**
 * Size (percent) and position of a card's picture, kept in range. A cut-out
 * moves freely; an ordinary photo always fills its space, so it cannot go
 * below 100 and its position only chooses which part shows (0 = the middle).
 */
function vvu_discover_fit(array $card): array
{
    $cut = !empty($card['is_cutout']);
    return [
        'zoom' => max($cut ? 50 : 100, min(300, (int) ($card['image_zoom'] ?? 100))),
        'x'    => max($cut ? -60 : -50, min($cut ? 60 : 50, (int) ($card['image_x'] ?? 0))),
        'y'    => max($cut ? -60 : -50, min($cut ? 100 : 50, (int) ($card['image_y'] ?? 0))),
    ];
}

/**
 * Where the words and buttons of a Choose Your Path card sit: x moves them
 * left (minus) or right in pixels, width is their share of the card (61 = usual).
 */
function vvu_study_text_fit(array $card): array
{
    return [
        'x'     => max(-24, min(80, (int) ($card['text_x'] ?? 0))),
        'width' => max(40, min(95, (int) ($card['text_width'] ?? 61) ?: 61)),
    ];
}

/** Adds the colour, cut-out and picture size columns to a homepage card table when missing. */
function vvu_card_columns(PDO $pdo, string $table, array $more = []): bool
{
    try {
        foreach ($more + ['style' => 'VARCHAR(20) DEFAULT NULL', 'is_cutout' => 'TINYINT(1) NOT NULL DEFAULT 0',
                  'image_zoom' => 'SMALLINT NOT NULL DEFAULT 100', 'image_x' => 'SMALLINT NOT NULL DEFAULT 0', 'image_y' => 'SMALLINT NOT NULL DEFAULT 0'] as $col => $type) {
            if (!$pdo->query("SHOW COLUMNS FROM $table LIKE '$col'")->fetch()) {
                $pdo->exec("ALTER TABLE $table ADD COLUMN $col $type");
            }
        }
        return true;
    } catch (PDOException $e) {
        error_log("VVU: $table card columns: " . $e->getMessage());
        return false;
    }
}

function vvu_discover_install(PDO $pdo): bool
{
    return vvu_card_columns($pdo, 'homepage_discover_cards');
}

/**
 * Colour of a faculty/school on the Academic Programs page, shared by its
 * category card, its heading and all its programme cards. $style is the saved
 * colour (a colour name or #hex); without one the faculties take turns through
 * a fixed set. 'accent' is the colour used for words on white.
 */
function vvu_program_tone($style, int $index): array
{
    $turns = ['teal', 'purple', 'burgundy', 'ocean', 'green', 'indigo', 'navy'];
    $style = trim((string) $style);
    $tone  = vvu_discover_style($style !== '' ? $style : $turns[$index % count($turns)], 0);
    $tone['accent'] = $tone['title'] === '#ffffff' ? $tone['main'] : '#172554';
    return $tone;
}

/** The picture a Choose Your Path card starts with, by its place in the row. */
function vvu_study_picture_default(int $index): array
{
    $start = [
        ['image_url' => 'images/deck/hall.webp', 'is_cutout' => 1, 'image_zoom' => 116, 'image_x' => 5],
        ['image_url' => 'images/deck/student.webp', 'is_cutout' => 1, 'image_zoom' => 100, 'image_x' => 0],
    ];
    return $start[$index] ?? ['image_url' => '', 'is_cutout' => 0, 'image_zoom' => 100, 'image_x' => 0];
}

/** Adds the picture and colour columns to the Choose Your Path cards, once, with the starting pictures. */
function vvu_study_install(PDO $pdo): bool
{
    try {
        $first = !$pdo->query("SHOW COLUMNS FROM homepage_study_options LIKE 'image_url'")->fetch();
    } catch (PDOException $e) {
        return false;
    }
    // image_url goes last, so a half-finished run is picked up again next time.
    if (!vvu_card_columns($pdo, 'homepage_study_options', ['text_x' => 'SMALLINT NOT NULL DEFAULT 0', 'text_width' => 'SMALLINT NOT NULL DEFAULT 61'])) {
        return false;
    }
    if ($first) {
        if (!vvu_card_columns($pdo, 'homepage_study_options', ['image_url' => "VARCHAR(500) NOT NULL DEFAULT ''"])) {
            return false;
        }
        $set = $pdo->prepare("UPDATE homepage_study_options SET image_url = ?, is_cutout = ?, image_zoom = ?, image_x = ? WHERE id = ?");
        foreach ($pdo->query("SELECT id FROM homepage_study_options WHERE is_active = 1 ORDER BY display_order")->fetchAll(PDO::FETCH_COLUMN) as $i => $id) {
            $pic = vvu_study_picture_default($i);
            $set->execute([$pic['image_url'], $pic['is_cutout'], $pic['image_zoom'], $pic['image_x'], $id]);
        }
    }
    return true;
}

/** The cards the section was launched with. */
function vvu_deck_defaults(): array
{
    return [
        ['title' => 'Programmes offered', 'button_text' => 'Explore', 'link_url' => 'academic_programs_overview.php', 'image_url' => 'images/deck/graduate.webp', 'style' => 'navy', 'is_cutout' => 1, 'display_order' => 1, 'is_active' => 1],
        ['title' => 'Tuition and other fees', 'button_text' => 'Find out', 'link_url' => 'fees-structure.php', 'image_url' => 'images/deck/student.webp', 'style' => 'gold', 'is_cutout' => 1, 'display_order' => 2, 'is_active' => 1],
        // An empty link follows the site-wide Apply link from the header settings.
        ['title' => 'Make your application', 'button_text' => 'Apply today', 'link_url' => '', 'image_url' => 'images/deck/walker.webp', 'style' => 'white', 'is_cutout' => 1, 'display_order' => 3, 'is_active' => 1],
    ];
}

/** Creates and fills the table on first use. Deleted cards never come back. */
function vvu_deck_install(PDO $pdo): bool
{
    try {
        if ($pdo->query("SHOW TABLES LIKE 'homepage_deck_cards'")->fetch()) {
            return true;
        }
        $pdo->exec("
            CREATE TABLE homepage_deck_cards (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(120) NOT NULL,
                button_text VARCHAR(40) NOT NULL DEFAULT '',
                link_url VARCHAR(500) NOT NULL DEFAULT '',
                image_url VARCHAR(500) NOT NULL DEFAULT '',
                style VARCHAR(20) NOT NULL DEFAULT 'white',
                is_cutout TINYINT(1) NOT NULL DEFAULT 0,
                display_order INT NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $add = $pdo->prepare("INSERT INTO homepage_deck_cards (title, button_text, link_url, image_url, style, is_cutout, display_order, is_active) VALUES (:title, :button_text, :link_url, :image_url, :style, :is_cutout, :display_order, :is_active)");
        foreach (vvu_deck_defaults() as $card) {
            $add->execute($card);
        }
        return true;
    } catch (PDOException $e) {
        error_log('VVU: homepage cards table: ' . $e->getMessage());
        return false;
    }
}

/** Splits a title into its strong first line and its softer second line. */
function vvu_deck_title_lines(string $title): array
{
    $words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY);
    $first = (int) ceil(count($words) / 2);
    return [implode(' ', array_slice($words, 0, $first)), implode(' ', array_slice($words, $first))];
}

/** Cards shown on the homepage, in order. */
function vvu_deck_cards(PDO $pdo): array
{
    try {
        return $pdo->query("SELECT * FROM homepage_deck_cards WHERE is_active = 1 ORDER BY display_order, id")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return vvu_deck_defaults();
    }
}

/**
 * True when a stored picture has a see-through background (a cut-out).
 * Looks at the top corners, which are empty in any cut-out of a person.
 */
function vvu_deck_is_cutout(string $path): bool
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    if ($path === '' || preg_match('#^(https?:)?//#i', $path) || !is_file($file) || !function_exists('imagecreatefromstring')) {
        return false;
    }
    // JPEGs are never see-through, and a very large photo would not fit in memory.
    $info = @getimagesize($file);
    if (!$info || $info[2] === IMAGETYPE_JPEG || $info[0] * $info[1] > 12000000) {
        return false;
    }
    $img = @imagecreatefromstring((string) file_get_contents($file));
    if (!$img) {
        return false;
    }
    if (!imageistruecolor($img)) {
        imagepalettetotruecolor($img);
    }
    foreach ([2, imagesx($img) - 3] as $x) {
        if (((imagecolorat($img, max(0, $x), min(2, imagesy($img) - 1)) >> 24) & 127) > 100) {
            return true;
        }
    }
    return false;
}
