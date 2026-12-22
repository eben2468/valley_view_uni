<?php
/**
 * ATHE @ Valley View University — Level 3 pre-degree pathway.
 *
 * Every word on this page comes from the shared page CMS under the key
 * 'athe' (academic_pages_content / _sections / _items), so it is edited at
 *     Admin → Admissions Info Pages → ATHE (Pre-Degree)
 * exactly like Mature Entrance, Entry Requirements and the rest of that family.
 * See sql/athe_page_content.sql for the seed content and the section keys.
 *
 * A section that is switched off in the admin simply does not render, so the
 * page stays coherent however much of it is turned on.
 */
$page_title = "ATHE Level 3 Diplomas — Valley View University";
$active_page = "admissions";
include 'includes/header.php';
require_once 'includes/db_connect.php';

$stmt = $pdo->prepare("SELECT * FROM academic_pages_content WHERE page_key = 'athe'");
$stmt->execute();
$page_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt = $pdo->prepare("SELECT * FROM academic_pages_sections WHERE page_key = 'athe' AND is_active = 1 ORDER BY display_order");
$stmt->execute();
$sections = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $sections[$s['section_key']] = $s;
}

$stmt = $pdo->prepare("SELECT * FROM academic_pages_items WHERE page_key = 'athe' AND is_active = 1 ORDER BY display_order, id");
$stmt->execute();
$items = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $i) {
    $items[$i['section_key']][] = $i;
}

// ---------------------------------------------------------------------------
// Small helpers. Presentation only — every value still comes from the CMS.
// ---------------------------------------------------------------------------

/** Escape for attributes and short strings. */
$e = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

/** Body copy: keep the light formatting an editor may add, drop the rest. */
$rich = function ($value) {
    return trim(strip_tags((string)$value, '<strong><b><em><i><br><ul><ol><li><p>'));
};

/** A section, or null when it has been switched off in the admin. */
$sec = function ($key) use ($sections) {
    return $sections[$key] ?? null;
};

/** The active items of a section, in display order. */
$list = function ($key) use ($items) {
    return $items[$key] ?? [];
};

/** First item of a section — used for the one-line pull quotes. */
$first = function ($key) use ($items) {
    return $items[$key][0] ?? null;
};

// Accent pairs: [light-mode ink, dark-mode ink]. Both meet AA on their
// background. Keyed by the base of a stored token such as "amber-500".
$athe_accents = [
    'blue'   => ['#1d4ed8', '#93b4fd'],
    'indigo' => ['#4338ca', '#a5b4fc'],
    'purple' => ['#6d28d9', '#c4b5fd'],
    'green'  => ['#15803d', '#86efac'],
    'teal'   => ['#0f766e', '#5eead4'],
    'amber'  => ['#a16207', '#fcd34d'],
    'yellow' => ['#a16207', '#fcd34d'],
    'orange' => ['#c2410c', '#fdba74'],
    'red'    => ['#b42318', '#fca5a5'],
    'slate'  => ['#334155', '#cbd5e1'],
];
$accent = function ($color) use ($athe_accents) {
    $base = explode('-', (string)($color ?: 'blue'))[0];
    [$light, $dark] = $athe_accents[$base] ?? $athe_accents['blue'];
    return '--acc-l:' . $light . ';--acc-d:' . $dark . ';';
};

/** Human-readable size of a file on disk, or null when it is not there. */
$filesize_of = function ($path) {
    $abs = __DIR__ . '/' . ltrim((string)$path, '/');
    if (!is_file($abs)) {
        return null;
    }
    $bytes = filesize($abs);
    if ($bytes === false) {
        return null;
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, ($i > 0 && $bytes < 100) ? 1 : 0) . ' ' . $units[$i];
};

/** Spaces in an uploaded file name are legal on disk but not in an href. */
$href = function ($path) {
    $path = trim((string)$path);
    // Anchors and absolute URLs are used as-is; an uploaded file name may
    // contain spaces, which are legal on disk but not in an href.
    return preg_match('~^(https?:|mailto:|tel:|#)~i', $path) ? $path : str_replace(' ', '%20', $path);
};

$form_path  = $page_data['cta_button_link'] ?? 'uploads/Download Forms/Athe Application Form.pdf';
$form_size  = $filesize_of($form_path);
$whatsapp   = $page_data['cta_button_link_2'] ?? 'https://wa.me/233243416960';
$apply_text = $page_data['cta_button_text'] ?? 'Download Application Form';

// A form that points at this server but is not actually on it would hand the
// visitor a 404 page saved as ".htm" — the browser follows the download
// attribute whatever comes back. So the button only offers a download when the
// file is really there, and otherwise asks the team for a copy, which is what
// the flyer tells applicants to do anyway.
$form_is_remote = (bool)preg_match('~^(https?:|mailto:|tel:)~i', trim((string)$form_path));
$form_ready     = $form_is_remote || $form_size !== null;
$form_href      = $form_ready ? $href($form_path) : $whatsapp;
$form_label     = $form_ready ? $apply_text : 'Request the application form';
$form_icon      = $form_ready ? 'download' : 'chat';
$form_attrs     = $form_ready
    ? ($form_is_remote ? 'target="_blank" rel="noopener"' : 'download')
    : 'target="_blank" rel="noopener"';

// Jump nav — only the sections that are actually switched on.
$jump = [];
foreach ([
    ['intro',        'overview',    'Overview',      'explore'],
    ['pathways',     'pathways',    'Programmes',    'school'],
    ['why',          'why',         'Why ATHE',      'star'],
    ['eligibility',  'eligibility', 'Eligibility',   'checklist'],
    ['how_it_works', 'how-it-works','How it works',  'timeline'],
    ['progression',  'progression', 'Progression',   'alt_route'],
    ['faqs',         'faqs',        'FAQs',          'quiz'],
    ['apply',        'apply',       'Apply',         'send'],
] as $row) {
    if (isset($sections[$row[0]])) {
        $jump[] = ['id' => $row[1], 'label' => $row[2], 'icon' => $row[3]];
    }
}
?>

<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">
<style>
/* --------------------------------------------------------------------------
   Hero animations. Same keyframes and utility names every other page hero
   uses (freshmen_info, entry-requirement, scholarships, mature-entrance …),
   so this header behaves exactly like the rest of the site.
   -------------------------------------------------------------------------- */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

@keyframes slowZoom {
    0%   { transform: scale(1); }
    100% { transform: scale(1.1); }
}

@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 0 20px rgba(251, 191, 36, .3); }
    50%      { box-shadow: 0 0 40px rgba(251, 191, 36, .5); }
}

.animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
.animate-fadeInUp  { animation: fadeInUp .6s ease-out forwards; }
.animate-pulse-glow { animation: pulse-glow 2s ease-in-out infinite; }

/* ==========================================================================
   ATHE @ VVU
   Scoped under .athe-scope so nothing leaks into the global theme. The palette
   is the one on the ATHE flyer: VVU navy with the ATHE gold.
   Note: bootstrap.css sets html{font-size:10px}, so this block works in px.
   ========================================================================== */
.athe-scope {
    --athe-navy:      #0b2350;
    --athe-navy-soft: #12336d;
    --athe-gold:      #a16207;
    --athe-gold-lit:  #e9b833;
    --athe-ink:       #0f172a;
    --athe-ink-soft:  #475569;
    --athe-ink-muted: #64748b;
    --athe-surface:   #ffffff;
    --athe-canvas:    #f5f7fb;
    --athe-line:      #e2e8f0;
    --athe-shadow:    0 1px 2px rgba(15, 23, 42, .04), 0 14px 30px -18px rgba(15, 23, 42, .3);
    --athe-shadow-lg: 0 2px 4px rgba(15, 23, 42, .04), 0 34px 64px -30px rgba(15, 23, 42, .36);
    font-family: 'Open Sans', system-ui, -apple-system, "Segoe UI", sans-serif;
    color: var(--athe-ink);
}

/* Per-card accent. Each block sets --acc-l / --acc-d inline (see $accent in
   the PHP above); --acc has to be resolved on the element that carries them,
   not once on the scope, or every card would come out the same blue. */
.athe-scope,
.athe-scope * { --acc: var(--acc-l, #1d4ed8); }

/* The global stylesheet hard-codes 15px/#636363 on p, li, a and span.
   :where() keeps this reset at zero specificity so every rule below wins. */
.athe-scope :where(p, li, a, span, h2, h3, h4, summary, strong, em) {
    font-size: inherit;
    line-height: inherit;
    color: inherit;
    font-weight: inherit;
}

.dark .athe-scope,
.athe-scope.is-dark {
    --athe-gold:      #f3cf6b;
    --athe-ink:       #f1f5f9;
    --athe-ink-soft:  #cbd5e1;
    --athe-ink-muted: #94a3b8;
    --athe-surface:   #101a2e;
    --athe-canvas:    #0b1220;
    --athe-line:      #23304a;
    --athe-shadow:    0 1px 2px rgba(0, 0, 0, .4), 0 14px 30px -18px rgba(0, 0, 0, .7);
    --athe-shadow-lg: 0 2px 4px rgba(0, 0, 0, .4), 0 34px 64px -30px rgba(0, 0, 0, .8);
}

.dark .athe-scope,
.dark .athe-scope *,
.athe-scope.is-dark,
.athe-scope.is-dark * { --acc: var(--acc-d, #93b4fd); }

@media (prefers-color-scheme: dark) {
    html:not(.light) .athe-scope {
        --athe-gold:      #f3cf6b;
        --athe-ink:       #f1f5f9;
        --athe-ink-soft:  #cbd5e1;
        --athe-ink-muted: #94a3b8;
        --athe-surface:   #101a2e;
        --athe-canvas:    #0b1220;
        --athe-line:      #23304a;
    }

    html:not(.light) .athe-scope,
    html:not(.light) .athe-scope * { --acc: var(--acc-d, #93b4fd); }
}

/* ---------- Shell & bands ---------- */
.athe-shell {
    width: 100%;
    /* 100vw guard: the legacy layout can be wider than the viewport on small
       screens — the content area must not follow it. */
    max-width: min(1240px, 100vw);
    margin-inline: auto;
    padding-inline: clamp(16px, 4vw, 40px);
}

.athe-band {
    padding-block: clamp(52px, 7vw, 96px);
    background: var(--athe-surface);
    scroll-margin-top: 110px;
}

.athe-band-alt { background: var(--athe-canvas); }
.athe-band + .athe-band { border-top: 1px solid var(--athe-line); }

/* ---------- Section headers ---------- */
.athe-head { max-width: 760px; margin-bottom: clamp(26px, 3.6vw, 44px); }
.athe-head.is-centred { margin-inline: auto; text-align: center; }

.athe-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 7px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .16em;
    text-transform: uppercase;
    color: var(--acc);
    background: color-mix(in srgb, var(--acc) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--acc) 22%, transparent);
}

.athe-eyebrow .material-symbols-outlined { font-size: 17px; }

.athe-scope .athe-head h2 {
    margin: 18px 0 0;
    font-size: clamp(25px, 3.2vw, 38px);
    line-height: 1.16;
    letter-spacing: -.025em;
    font-weight: 700;
    color: var(--athe-ink);
}

.athe-scope .athe-lede {
    margin: 13px 0 0;
    font-size: clamp(15px, 1.5vw, 17px);
    line-height: 1.65;
    color: var(--athe-ink-soft);
    font-weight: 400;
}

.athe-scope .athe-note {
    margin-top: 14px;
    font-size: 13.5px;
    line-height: 1.6;
    color: var(--athe-ink-muted);
}

/* ---------- Jump navigation ---------- */
.athe-jump {
    position: sticky;
    top: 12px;
    z-index: 30;
    width: max-content;
    max-width: 100%;
    margin-bottom: clamp(28px, 4vw, 48px);
    padding: 6px;
    display: flex;
    gap: 4px;
    overflow-x: auto;
    scrollbar-width: none;
    background: color-mix(in srgb, var(--athe-surface) 88%, transparent);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid var(--athe-line);
    border-radius: 999px;
    box-shadow: var(--athe-shadow);
}

.athe-jump::-webkit-scrollbar { display: none; }
@media (min-width: 1024px) { .athe-jump { top: 104px; } }

.athe-jump a {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 16px;
    border-radius: 999px;
    font-size: 14px;
    font-weight: 600;
    color: var(--athe-ink-soft);
    text-decoration: none;
    white-space: nowrap;
    transition: background-color .2s ease, color .2s ease;
}

.athe-jump a .material-symbols-outlined { font-size: 18px; }
.athe-jump a:hover,
.athe-jump a:focus-visible { background: var(--athe-canvas); color: var(--athe-ink); }

/* ---------- Grids & cards ---------- */
.athe-grid { display: grid; gap: clamp(14px, 1.8vw, 22px); grid-template-columns: 1fr; }

@media (min-width: 680px) {
    .athe-grid.cols-2,
    .athe-grid.cols-3,
    .athe-grid.cols-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (min-width: 1040px) {
    .athe-grid.cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .athe-grid.cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

.athe-card {
    display: flex;
    flex-direction: column;
    padding: clamp(20px, 2.2vw, 28px);
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 18px;
    box-shadow: var(--athe-shadow);
    transition: transform .28s cubic-bezier(.4, 0, .2, 1), box-shadow .28s ease, border-color .28s ease;
}

.athe-card:hover,
.athe-card:focus-within {
    transform: translateY(-4px);
    border-color: color-mix(in srgb, var(--acc) 35%, transparent);
    box-shadow: var(--athe-shadow-lg);
}

.athe-card-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin-bottom: 18px;
    border-radius: 14px;
    color: var(--acc);
    background: color-mix(in srgb, var(--acc) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--acc) 20%, transparent);
}

.athe-card-icon .material-symbols-outlined { font-size: 24px; }

.athe-scope .athe-card h3 {
    margin: 0;
    font-size: clamp(16px, 1.7vw, 18.5px);
    line-height: 1.3;
    font-weight: 700;
    letter-spacing: -.015em;
    color: var(--athe-ink);
}

.athe-scope .athe-card p {
    margin: 10px 0 0;
    font-size: 15px;
    line-height: 1.65;
    color: var(--athe-ink-soft);
    font-weight: 400;
}

/* ---------- Pathway flow (WASSCE → ATHE → degree → career) ---------- */
.athe-flow {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 26px;
    grid-template-columns: 1fr;
    counter-reset: athe-flow;
}

.athe-flow-node {
    position: relative;
    padding: clamp(16px, 1.8vw, 22px);
    text-align: center;
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 16px;
    box-shadow: var(--athe-shadow);
}

/* The connector: a chevron pointing at the next node. Down the page on a
   phone, along the row once there is width for one. */
.athe-flow-node:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 50%;
    bottom: -18px;
    width: 11px;
    height: 11px;
    border-right: 2.5px solid color-mix(in srgb, var(--athe-ink-muted) 55%, transparent);
    border-bottom: 2.5px solid color-mix(in srgb, var(--athe-ink-muted) 55%, transparent);
    transform: translateX(-50%) rotate(45deg);
}

.athe-flow-dot {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    margin: 0 auto 12px;
    border-radius: 50%;
    color: var(--acc);
    background: color-mix(in srgb, var(--acc) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--acc) 25%, transparent);
}

.athe-flow-dot .material-symbols-outlined { font-size: 22px; }
/* Icon-free: step numbers in the flow dots, numeral + label on cards, dashes in lists */
.athe-flow { counter-reset: athen; }
.athe-flow > .athe-flow-node { counter-increment: athen; }
.athe-flow-n { font-family: var(--vvu-title-font); font-size: 16px; font-weight: 600; line-height: 1; }
.athe-flow-n::before { content: counter(athen, decimal-leading-zero); }
.athe-grid { counter-reset: athec; }
.athe-grid > .athe-card, .athe-grid > .athe-prog { counter-increment: athec; }
.athe-idx { display: inline-flex; align-items: center; gap: 12px; margin-bottom: 14px; }
.athe-idx-num { font-family: var(--vvu-title-font); font-size: 26px; font-weight: 600; line-height: 1; color: #1e3a8a; transition: color .3s ease; }
.athe-idx-num::before { content: counter(athec, decimal-leading-zero); }
.athe-card:hover .athe-idx-num, .athe-prog:hover .athe-idx-num { color: #b45309; }
.athe-idx-lbl { display: inline-flex; align-items: center; gap: 12px; color: #6b7280; font-size: 11.5px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
.athe-idx-lbl::before { content: ""; width: 1px; height: 20px; background: #cbd2df; }
.athe-dash { flex: 0 0 12px; width: 12px; height: 2px; margin-top: .72em; background: var(--acc, #d97706); border-radius: 1px; }
.dark .athe-idx-num { color: #bfdbfe; }
.athe-prog-top .athe-idx-num, .athe-prog:hover .athe-prog-top .athe-idx-num { color: var(--athe-gold-lit, #fcd34d); }
.athe-prog-top .athe-idx-lbl { color: rgba(255,255,255,.75); }
.athe-prog-top .athe-idx-lbl::before { background: rgba(255,255,255,.35); }

.athe-scope .athe-flow-label {
    display: block;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.35;
    letter-spacing: -.01em;
    color: var(--athe-ink);
}

.athe-scope .athe-flow-sub {
    display: block;
    margin-top: 6px;
    font-size: 13px;
    line-height: 1.5;
    color: var(--athe-ink-muted);
    font-weight: 400;
}

@media (min-width: 900px) {
    .athe-flow:not(.is-stacked) {
        grid-auto-flow: column;
        grid-auto-columns: minmax(0, 1fr);
        gap: 30px;
    }

    .athe-flow:not(.is-stacked) .athe-flow-node:not(:last-child)::after {
        left: auto;
        right: -21px;
        top: 50%;
        bottom: auto;
        transform: translateY(-50%) rotate(-45deg);
    }
}

/* ---------- The two programmes ---------- */
.athe-prog {
    position: relative;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 22px;
    box-shadow: var(--athe-shadow);
    transition: transform .3s cubic-bezier(.4, 0, .2, 1), box-shadow .3s ease;
}

.athe-prog:hover { transform: translateY(-6px); box-shadow: var(--athe-shadow-lg); }

.athe-prog-top {
    padding: clamp(22px, 2.6vw, 30px);
    color: #fff;
    background: linear-gradient(135deg, var(--athe-navy) 0%, var(--athe-navy-soft) 100%);
}

.athe-prog-top .athe-card-icon {
    margin-bottom: 16px;
    color: var(--athe-gold-lit);
    background: rgba(255, 255, 255, .12);
    border-color: rgba(255, 255, 255, .22);
}

.athe-scope .athe-prog-top h3 {
    margin: 0;
    font-size: clamp(20px, 2.4vw, 26px);
    line-height: 1.2;
    font-weight: 800;
    letter-spacing: -.02em;
    color: #fff;
}

.athe-scope .athe-prog-level {
    display: inline-block;
    margin-top: 12px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--athe-gold-lit);
    background: rgba(255, 255, 255, .1);
    border: 1px solid rgba(255, 255, 255, .2);
}

.athe-prog-body {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: clamp(22px, 2.6vw, 30px);
}

.athe-scope .athe-prog-body p {
    margin: 0;
    font-size: 15.5px;
    line-height: 1.7;
    color: var(--athe-ink-soft);
    font-weight: 400;
}

.athe-prog-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: auto;
    padding-top: 22px;
}

/* ---------- Buttons ---------- */
.athe-scope .athe-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 24px;
    border-radius: 12px;
    border: 1.5px solid transparent;
    font-size: 15px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -.01em;
    text-decoration: none;
    cursor: pointer;
    transition: transform .2s ease, background-color .2s ease, border-color .2s ease, color .2s ease, box-shadow .2s ease;
}

.athe-scope .athe-btn .material-symbols-outlined { font-size: 20px; }
.athe-scope .athe-btn:hover { transform: translateY(-2px); }

.athe-scope .athe-btn-primary {
    background: var(--athe-navy);
    border-color: var(--athe-navy);
    color: #fff;
    box-shadow: 0 10px 24px -12px rgba(11, 35, 80, .8);
}

.athe-scope .athe-btn-primary:hover { background: var(--athe-navy-soft); border-color: var(--athe-navy-soft); color: #fff; }

.athe-scope .athe-btn-gold {
    background: var(--athe-gold-lit);
    border-color: var(--athe-gold-lit);
    color: #2a1e00;
    box-shadow: 0 10px 24px -12px rgba(233, 184, 51, .9);
}

.athe-scope .athe-btn-gold:hover { background: #f2c94c; border-color: #f2c94c; color: #2a1e00; }

.athe-scope .athe-btn-ghost {
    background: transparent;
    border-color: var(--athe-line);
    color: var(--athe-ink);
}

.athe-scope .athe-btn-ghost:hover {
    border-color: color-mix(in srgb, var(--acc) 45%, transparent);
    color: var(--acc);
}

.athe-scope .athe-btn-wa {
    background: #25d366;
    border-color: #25d366;
    color: #06301a;
}

.athe-scope .athe-btn-wa:hover { background: #1fbe5b; border-color: #1fbe5b; color: #06301a; }

/* ---------- Bullet lists ---------- */
.athe-bullets { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }

.athe-bullets li {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 12px 14px;
    border-radius: 12px;
    background: var(--athe-canvas);
    border: 1px solid var(--athe-line);
    font-size: 15px;
    line-height: 1.5;
    font-weight: 500;
    color: var(--athe-ink);
}

.athe-bullets .material-symbols-outlined {
    flex: 0 0 auto;
    font-size: 20px;
    color: var(--acc);
    margin-top: 1px;
}

/* ---------- Programme detail block ---------- */
.athe-detail-head {
    display: grid;
    gap: clamp(20px, 3vw, 40px);
    align-items: start;
    margin-bottom: clamp(26px, 3.4vw, 44px);
}

@media (min-width: 940px) {
    .athe-detail-head { grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr); }
}

.athe-detail-grid { display: grid; gap: clamp(18px, 2.4vw, 30px); grid-template-columns: 1fr; }

@media (min-width: 940px) {
    .athe-detail-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
}

.athe-panel {
    padding: clamp(20px, 2.4vw, 30px);
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 20px;
    box-shadow: var(--athe-shadow);
}

.athe-band-alt .athe-panel { background: var(--athe-surface); }

.athe-scope .athe-panel-title {
    margin: 0 0 16px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: var(--acc);
}

/* ---------- Degree routes ---------- */
.athe-routes { margin-top: clamp(18px, 2.4vw, 30px); }

.athe-route-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 10px;
    grid-template-columns: 1fr;
}

@media (min-width: 640px) { .athe-route-list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1100px) { .athe-route-list { grid-template-columns: repeat(3, minmax(0, 1fr)); } }

.athe-route-list li {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 13px 15px;
    border-radius: 12px;
    background: var(--athe-canvas);
    border: 1px solid var(--athe-line);
    border-left: 3px solid var(--acc);
    font-size: 15px;
    font-weight: 600;
    line-height: 1.35;
    color: var(--athe-ink);
    transition: transform .2s ease, border-color .2s ease;
}

.athe-route-list li:hover { transform: translateY(-2px); }

.athe-route-list .material-symbols-outlined {
    flex: 0 0 auto;
    font-size: 20px;
    color: var(--acc);
}

/* ---------- Quote ---------- */
.athe-quote {
    display: flex;
    align-items: center;
    gap: clamp(14px, 2vw, 22px);
    margin-top: clamp(26px, 3.4vw, 40px);
    padding: clamp(20px, 2.6vw, 30px);
    border-radius: 20px;
    background: linear-gradient(135deg, var(--athe-navy) 0%, var(--athe-navy-soft) 100%);
    color: #fff;
}

.athe-quote .material-symbols-outlined {
    flex: 0 0 auto;
    font-size: clamp(30px, 4vw, 44px);
    color: var(--athe-gold-lit);
}

.athe-scope .athe-quote strong {
    display: block;
    font-size: clamp(18px, 2.4vw, 26px);
    line-height: 1.25;
    font-weight: 800;
    letter-spacing: -.02em;
    color: #fff;
}

.athe-scope .athe-quote span {
    display: block;
    margin-top: 6px;
    font-size: clamp(14px, 1.6vw, 17px);
    line-height: 1.55;
    color: rgba(255, 255, 255, .82);
    font-weight: 400;
}

/* ---------- Numbered steps ---------- */
.athe-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: clamp(14px, 1.8vw, 20px); }

.athe-step {
    position: relative;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: clamp(14px, 2vw, 22px);
    align-items: start;
    padding: clamp(18px, 2.2vw, 26px);
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 18px;
    box-shadow: var(--athe-shadow);
}

.athe-step-num {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    border-radius: 16px;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.02em;
    color: var(--acc);
    background: color-mix(in srgb, var(--acc) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--acc) 22%, transparent);
}

.athe-scope .athe-step h3 {
    margin: 0;
    font-size: clamp(16.5px, 1.8vw, 19px);
    font-weight: 700;
    letter-spacing: -.015em;
    color: var(--athe-ink);
}

.athe-scope .athe-step p {
    margin: 8px 0 0;
    font-size: 15px;
    line-height: 1.65;
    color: var(--athe-ink-soft);
    font-weight: 400;
}

/* ---------- Chips ---------- */
.athe-chips { display: flex; flex-wrap: wrap; gap: 10px; }

.athe-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 999px;
    font-size: 14.5px;
    font-weight: 600;
    color: var(--athe-ink);
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    box-shadow: var(--athe-shadow);
}

.athe-chip .material-symbols-outlined { font-size: 19px; color: var(--acc); }

/* ---------- FAQ ---------- */
.athe-faq { display: grid; gap: 12px; }

.athe-faq-item {
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    border-radius: 16px;
    box-shadow: var(--athe-shadow);
    overflow: hidden;
}

.athe-scope .athe-faq-item summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: clamp(16px, 2vw, 22px);
    cursor: pointer;
    list-style: none;
    font-size: clamp(15.5px, 1.7vw, 17.5px);
    font-weight: 700;
    line-height: 1.4;
    letter-spacing: -.015em;
    color: var(--athe-ink);
}

.athe-faq-item summary::-webkit-details-marker { display: none; }

.athe-faq-item summary .material-symbols-outlined {
    flex: 0 0 auto;
    font-size: 24px;
    color: var(--acc);
    transition: transform .25s ease;
}

.athe-faq-item[open] summary .material-symbols-outlined { transform: rotate(180deg); }

.athe-scope .athe-faq-answer {
    margin: 0;
    padding: 0 clamp(16px, 2vw, 22px) clamp(18px, 2.2vw, 24px);
    font-size: 15px;
    line-height: 1.7;
    color: var(--athe-ink-soft);
    font-weight: 400;
}

/* ---------- Apply block ---------- */
.athe-apply-grid { display: grid; gap: clamp(20px, 2.8vw, 34px); grid-template-columns: 1fr; }

@media (min-width: 1000px) {
    .athe-apply-grid { grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); align-items: start; }
}

.athe-flyer {
    position: sticky;
    top: 100px;
    overflow: hidden;
    border-radius: 20px;
    border: 1px solid var(--athe-line);
    background: var(--athe-surface);
    box-shadow: var(--athe-shadow-lg);
}

.athe-flyer img { display: block; width: 100%; height: auto; }

.athe-flyer-foot { padding: clamp(16px, 2vw, 22px); display: grid; gap: 12px; }

.athe-scope .athe-flyer-foot p { margin: 0; font-size: 14px; line-height: 1.6; color: var(--athe-ink-muted); font-weight: 400; }

@media (max-width: 999px) { .athe-flyer { position: static; } }

/* ---------- Contact tiles ---------- */
.athe-contact { display: grid; gap: 12px; grid-template-columns: 1fr; }

@media (min-width: 680px) { .athe-contact { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

.athe-contact a,
.athe-contact div {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 14px;
    background: var(--athe-surface);
    border: 1px solid var(--athe-line);
    box-shadow: var(--athe-shadow);
    text-decoration: none;
    transition: transform .2s ease, border-color .2s ease;
}

.athe-contact a:hover { transform: translateY(-3px); border-color: color-mix(in srgb, var(--acc) 40%, transparent); }

.athe-contact .material-symbols-outlined {
    flex: 0 0 auto;
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    font-size: 22px;
    color: var(--acc);
    background: color-mix(in srgb, var(--acc) 12%, transparent);
}

.athe-scope .athe-contact-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--athe-ink-muted);
}

.athe-scope .athe-contact-value {
    display: block;
    margin-top: 3px;
    font-size: 15.5px;
    font-weight: 700;
    line-height: 1.35;
    color: var(--athe-ink);
    word-break: break-word;
}

/* ---------- Closing call to action ---------- */
.athe-cta-band {
    padding-block: clamp(56px, 7vw, 100px);
    background: linear-gradient(135deg, var(--athe-navy) 0%, #071837 100%);
    color: #fff;
}

.athe-cta-inner { max-width: 860px; margin-inline: auto; text-align: center; }

.athe-scope .athe-cta-inner h2 {
    margin: 0;
    font-size: clamp(28px, 4.2vw, 46px);
    line-height: 1.12;
    font-weight: 800;
    letter-spacing: -.03em;
    color: #fff;
}

.athe-scope .athe-cta-inner p {
    margin: 18px auto 0;
    max-width: 640px;
    font-size: clamp(15px, 1.7vw, 18px);
    line-height: 1.7;
    color: rgba(255, 255, 255, .8);
    font-weight: 400;
}

.athe-cta-actions { display: flex; flex-wrap: wrap; gap: 14px; justify-content: center; margin-top: clamp(26px, 3.4vw, 38px); }

.athe-cta-tag {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 22px;
    padding: 8px 16px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .18em;
    text-transform: uppercase;
    color: var(--athe-gold-lit);
    background: rgba(255, 255, 255, .08);
    border: 1px solid rgba(255, 255, 255, .18);
}

/* ---------- Hero extras ---------- */
.athe-hero-chip {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: clamp(13px, 1.4vw, 15px);
    font-weight: 700;
    color: #fff;
    background: rgba(255, 255, 255, .1);
    border: 1px solid rgba(255, 255, 255, .22);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

.athe-hero-chip .material-symbols-outlined { font-size: 20px; color: #e9b833; }

@media (prefers-reduced-motion: reduce) {
    .athe-scope * { transition: none !important; animation: none !important; }
}

/* ==========================================================================
   ATHE page body, redesigned (hero and closing call to action keep their
   own styles above). Prefix ax-. University blue, gold, and a few tones.
   ========================================================================== */
.ax-band { padding: 88px 0; background: #fff; }
.ax-band--soft { background: #f6f8fc; }
.ax-shell { width: 100%; max-width: 1180px; margin: 0 auto; padding: 0 20px; }
.ax-head { max-width: 760px; margin-bottom: 40px; }
.ax-head--center { margin-left: auto; margin-right: auto; text-align: center; }
.athe-scope .ax-h2 { margin: 0 0 12px; font-size: 40px !important; line-height: 1.15; color: #1e3a8a !important; text-wrap: balance; }
.ax-lede { margin: 0 0 12px; font-size: 16.5px; line-height: 1.75; color: #5b6476; }
.ax-lede:last-child { margin-bottom: 0; }
.ax-lede--strong { font-size: 17px; font-weight: 600; color: #1e3a8a; }

/* tones */
.ax-tone, .ax-t-blue { --g1: #1e3a8a; --g2: #3f6fd8; --ink: #1e3a8a; --soft: #eef2fa; }
.ax-t-teal     { --g1: #07504e; --g2: #1fae94; --ink: #0f6e6a; --soft: #e6f5f2; }
.ax-t-purple   { --g1: #3b1c7d; --g2: #b0479f; --ink: #4c2a8f; --soft: #f1ecfa; }
.ax-t-burgundy { --g1: #5c0f2a; --g2: #d0514c; --ink: #7a1a33; --soft: #fbeef0; }
.ax-t-gold     { --g1: #8a4b06; --g2: #e0a526; --ink: #8a4b06; --soft: #fdf3e1; }

/* buttons */
.ax-btns { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
.ax-btn {
    display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 999px;
    font-size: 14.5px; font-weight: 600; line-height: 1.2; text-decoration: none !important;
    transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
}
.ax-btn:hover { transform: translateY(-2px); }
.ax-btn--blue  { background: #1e3a8a; color: #fff !important; box-shadow: 0 12px 22px -14px rgba(30, 58, 138, .9); }
.ax-btn--blue:hover { background: #1b3480; }
.ax-btn--gold  { background: #fbbf24; color: #1e293b !important; box-shadow: 0 12px 22px -14px rgba(161, 98, 7, .9); }
.ax-btn--gold:hover { background: #f5b20c; }
.ax-btn--line  { background: #fff; border: 1px solid #d6deee; color: #1e3a8a !important; }
.ax-btn--line:hover { border-color: #1e3a8a; }
.ax-btn--white { background: #fff; color: #1e3a8a !important; }
.ax-btn--glass { background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .35); color: #fff !important; }
.ax-btn--glass:hover { background: rgba(255, 255, 255, .24); }
.ax-btn small { font-size: 12.5px; font-weight: 500; opacity: .75; }

/* rings used on coloured panels */
.ax-rings { position: relative; isolation: isolate; overflow: hidden; }
.ax-rings::before, .ax-rings::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; border: 1.5px solid #fff; opacity: .14; pointer-events: none; }
.ax-rings::before { top: -110px; right: -110px; width: 300px; height: 300px; }
.ax-rings::after  { top: -50px; right: -50px; width: 180px; height: 180px; }

/* jump bar */
.ax-jump { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 48px; }
.ax-jump a {
    padding: 8px 16px; border-radius: 999px; background: #f3f6fc; border: 1px solid #e3e9f5;
    font-size: 13.5px; font-weight: 500; color: #1e3a8a !important; text-decoration: none !important;
    transition: background .2s ease, border-color .2s ease;
}
.ax-jump a:hover { background: #e8eefb; border-color: #c9d6f0; }

/* overview */
.ax-intro { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr); gap: 48px; align-items: center; }
.ax-intro .ax-head { margin-bottom: 0; }
.ax-quote {
    padding: 40px 36px; border-radius: 26px; color: #fff;
    background: linear-gradient(135deg, #1e3a8a 0%, #2f56b8 100%);
    box-shadow: 0 30px 50px -34px rgba(30, 58, 138, .9);
}
.ax-quote-mark { display: block; height: 46px; font-family: var(--vvu-title-font) !important; font-size: 80px; line-height: 1; color: #fbbf24 !important; }
.ax-quote-title { margin: 0 0 8px; font-family: var(--vvu-title-font) !important; font-size: 28px; line-height: 1.2; color: #fff !important; }
.ax-quote-sub { margin: 0; font-size: 16px; color: rgba(255, 255, 255, .82) !important; }

/* horizontal timeline */
.ax-line { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(var(--n, 5), minmax(0, 1fr)); gap: 18px; }
.ax-line > li { position: relative; text-align: center; }
.ax-line > li::after {
    content: ""; position: absolute; top: 28px; left: calc(50% + 38px); width: calc(100% - 76px + 18px);
    border-top: 2px dashed #c3cfe6;
}
.ax-line > li:last-child::after { display: none; }
.ax-dot {
    position: relative; z-index: 1; display: flex; align-items: center; justify-content: center;
    width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 50%;
    background: #1e3a8a; box-shadow: 0 0 0 6px var(--ax-bg, #fff), 0 0 0 7px #c7d4ee;
    font-family: var(--vvu-title-font) !important; font-size: 19px; color: #fbbf24 !important;
}
.ax-band--soft { --ax-bg: #f6f8fc; }
.ax-line > li:last-child .ax-dot { background: #fbbf24; color: #1e3a8a !important; box-shadow: 0 0 0 6px var(--ax-bg, #fff), 0 0 0 7px #f3d98a; }
.ax-line-label { display: block; font-size: 15.5px; font-weight: 600; line-height: 1.35; color: #1e293b; }
.ax-line-sub { display: block; margin-top: 4px; font-size: 13.5px; line-height: 1.5; color: #64748b; }

/* vertical timeline */
.ax-vline { list-style: none; margin: 0; padding: 0; }
.ax-vline > li { position: relative; display: flex; align-items: center; gap: 14px; padding-bottom: 14px; }
.ax-vline > li:last-child { padding-bottom: 0; }
.ax-vline > li::after { content: ""; position: absolute; top: 40px; bottom: 0; left: 19px; border-left: 2px dashed #c3cfe6; }
.ax-vline > li:last-child::after { display: none; }
.ax-vdot {
    flex: none; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%;
    background: var(--soft, #eef2fa); font-family: var(--vvu-title-font) !important; font-size: 15px; color: var(--ink, #1e3a8a) !important;
}
.ax-vline > li:last-child .ax-vdot { background: linear-gradient(135deg, var(--g1, #1e3a8a), var(--g2, #3f6fd8)); color: #fff !important; }
.ax-vlabel { font-size: 15px; font-weight: 600; color: #1e293b; }

/* programme cards */
.ax-progs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.ax-prog {
    display: flex; flex-direction: column; padding: 34px; border-radius: 26px; color: #fff;
    background: linear-gradient(135deg, var(--g1) 0%, var(--g2) 100%);
    box-shadow: 0 30px 50px -36px rgba(15, 23, 42, .9); transition: transform .3s ease;
}
.ax-prog:hover { transform: translateY(-4px); }
.ax-prog-num { font-family: var(--vvu-title-font) !important; font-size: 52px; line-height: 1; color: #fff !important; opacity: .35; }
.ax-prog-level {
    align-self: flex-start; margin: 18px 0 10px; padding: 5px 12px; border-radius: 999px;
    background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .3);
    font-size: 12.5px; font-weight: 600; color: #fff !important;
}
.athe-scope .ax-prog-title { margin: 0 0 12px; font-size: 28px !important; line-height: 1.2; color: #fff !important; }
.ax-prog-text { margin: 0; font-size: 15.5px; line-height: 1.7; color: rgba(255, 255, 255, .86) !important; }
.ax-prog .ax-btns { margin-top: auto; padding-top: 24px; }
.ax-prog-time { display: inline-flex; align-items: center; padding: 12px 4px; font-size: 14px; color: rgba(255, 255, 255, .85) !important; }

/* reason cards */
.ax-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
.ax-cards--2 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.ax-card {
    padding: 26px; border-radius: 20px; background: #fff; border: 1px solid #e8ecf4;
    box-shadow: 0 14px 28px -26px rgba(15, 23, 42, .55); transition: transform .3s ease, box-shadow .3s ease;
}
.ax-card:hover { transform: translateY(-4px); box-shadow: 0 24px 40px -28px rgba(15, 23, 42, .6); }
.ax-cards > .ax-card:nth-child(5n+1) { --g1: #1e3a8a; --g2: #3f6fd8; }
.ax-cards > .ax-card:nth-child(5n+2) { --g1: #07504e; --g2: #1fae94; }
.ax-cards > .ax-card:nth-child(5n+3) { --g1: #3b1c7d; --g2: #b0479f; }
.ax-cards > .ax-card:nth-child(5n+4) { --g1: #5c0f2a; --g2: #d0514c; }
.ax-cards > .ax-card:nth-child(5n+5) { --g1: #8a4b06; --g2: #e0a526; }
.ax-num {
    display: flex; align-items: center; gap: 12px; margin-bottom: 14px;
    font-family: var(--vvu-title-font) !important; font-size: 34px; font-weight: 500; line-height: 1; color: var(--g1, #1e3a8a) !important;
}
.ax-num::after { content: ""; width: 38px; height: 2px; border-radius: 2px; background: linear-gradient(90deg, var(--g1, #1e3a8a), var(--g2, #3f6fd8)); opacity: .7; transition: width .3s ease; }
.ax-card:hover .ax-num::after { width: 58px; }
.athe-scope .ax-card-title { margin: 0 0 8px; font-size: 19px !important; line-height: 1.3; color: #1e3a8a !important; }
.ax-card-text { margin: 0; font-size: 14.5px; line-height: 1.7; color: #5b6476; }
.ax-card--row { display: flex; gap: 16px; padding: 20px 22px; }
.ax-card--row .ax-num { flex: none; margin: 0; width: 42px; height: 42px; font-size: 15px; }

/* eligibility */
.ax-elig { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 40px; align-items: center; padding: 48px; border-radius: 30px; background: linear-gradient(135deg, #1e3a8a 0%, #2f56b8 100%); }
.athe-scope .ax-elig .ax-h2 { color: #fff !important; }
.ax-elig .ax-lede { color: rgba(255, 255, 255, .85); }
.ax-elig-note { margin: 18px 0 0; font-size: 14px; line-height: 1.7; color: rgba(255, 255, 255, .72) !important; }
.ax-reqs { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
.ax-req { display: flex; gap: 16px; align-items: flex-start; padding: 18px 20px; border-radius: 18px; background: #fff; box-shadow: 0 18px 30px -24px rgba(8, 20, 60, .8); }
.ax-req-n { flex: none; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: #fdf3e1; font-family: var(--vvu-title-font) !important; font-size: 14px; color: #8a4b06 !important; }
.ax-req-t { display: block; font-size: 15.5px; font-weight: 600; color: #1e293b; }
.ax-req-d { display: block; margin-top: 3px; font-size: 14px; line-height: 1.55; color: #64748b; }

/* programme detail */
.ax-detail-top { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, .75fr); gap: 40px; align-items: start; margin-bottom: 28px; }
.ax-detail-top .ax-head { margin-bottom: 0; }
.ax-detail-tag { display: inline-block; margin-bottom: 14px; padding: 6px 14px; border-radius: 999px; background: var(--soft); font-size: 13px; font-weight: 600; color: var(--ink) !important; }
.athe-scope .ax-detail-top .ax-h2 { color: var(--ink) !important; }
.ax-panel { padding: 28px; border-radius: 22px; background: #fff; border: 1px solid #e8ecf4; box-shadow: 0 14px 28px -26px rgba(15, 23, 42, .55); }
.athe-scope .ax-panel-title { margin: 0 0 6px; font-size: 20px !important; line-height: 1.25; color: #1e3a8a !important; }
.ax-panel-sub { margin: 0 0 18px; font-size: 14.5px; line-height: 1.6; color: #64748b; }
.ax-detail-grid { display: grid; grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: 24px; align-items: start; margin-bottom: 24px; }
.ax-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.ax-chip { display: inline-block; padding: 8px 14px; border-radius: 999px; background: var(--soft, #eef2fa); font-size: 14px; font-weight: 500; color: var(--ink, #1e3a8a) !important; }
.ax-degrees { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.ax-degrees li {
    display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 14px;
    background: #f8fafd; border: 1px solid #edf1f8; font-size: 14.5px; font-weight: 500; color: #1e293b;
}
.ax-degrees li::before { content: ""; flex: none; width: 8px; height: 8px; border-radius: 50%; background: linear-gradient(135deg, var(--g1), var(--g2)); }
.ax-banner {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 22px;
    margin-top: 24px; padding: 34px 38px; border-radius: 26px; color: #fff;
    background: linear-gradient(120deg, var(--g1) 0%, var(--g2) 100%);
}
.ax-banner-title { display: block; font-family: var(--vvu-title-font) !important; font-size: 26px; line-height: 1.2; color: #fff !important; }
.ax-banner-sub { display: block; margin-top: 6px; font-size: 15.5px; color: rgba(255, 255, 255, .85) !important; }
.ax-banner .ax-btns { margin-top: 0; }

/* how it works */
.ax-how .ax-line-label { font-family: var(--vvu-title-font) !important; font-size: 18px; font-weight: 500; color: #1e3a8a; }
.ax-now {
    display: flex; flex-wrap: wrap; align-items: center; gap: 18px 28px; margin-top: 44px; padding: 26px 30px;
    border-radius: 22px; background: #fff; border: 1px solid #f3e3bd;
}
.ax-now-text { flex: 1 1 280px; }
.athe-scope .ax-now .ax-panel-title { color: #8a4b06 !important; }
.ax-now .ax-panel-sub { margin: 0; }
.ax-now .ax-chips { flex: 2 1 420px; }

/* progression */
.ax-prog-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 34px; }
.ax-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-top: 40px; }
.ax-ticks { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
.ax-ticks li { display: flex; align-items: center; gap: 12px; font-size: 15px; color: #334155; }
.ax-ticks li::before {
    content: ""; flex: none; width: 20px; height: 20px; border-radius: 50%;
    background: #e6f5f2 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath d='M5.5 10.5l3 3 6-7' fill='none' stroke='%230f6e6a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/16px no-repeat;
}

/* faq */
.ax-faq-wrap { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 48px; align-items: start; }
.ax-faq-side { position: sticky; top: 110px; }
.ax-faq-side .ax-head { margin-bottom: 22px; }
.ax-faq { display: grid; gap: 10px; }
.ax-faq details { border-radius: 16px; background: #fff; border: 1px solid #e8ecf4; transition: border-color .2s ease, box-shadow .2s ease; }
.ax-faq details[open] { border-color: #c9d6f0; box-shadow: 0 18px 30px -26px rgba(15, 23, 42, .6); }
.ax-faq summary {
    display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 22px;
    cursor: pointer; list-style: none; font-size: 15.5px; font-weight: 600; color: #1e293b;
}
.ax-faq summary::-webkit-details-marker { display: none; }
.ax-faq summary::after {
    content: "+"; flex: none; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%;
    background: #eef2fa; font-size: 20px; font-weight: 400; line-height: 1; color: #1e3a8a; transition: transform .25s ease, background .25s ease;
}
.ax-faq details[open] summary::after { transform: rotate(45deg); background: #1e3a8a; color: #fff; }
.ax-faq-a { margin: 0; padding: 0 22px 20px; font-size: 15px; line-height: 1.75; color: #5b6476; }

/* apply */
.ax-apply { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: 40px; align-items: start; }
.ax-steps { list-style: none; margin: 0; padding: 0; }
.ax-steps > li { position: relative; display: flex; gap: 18px; padding-bottom: 26px; }
.ax-steps > li:last-child { padding-bottom: 0; }
.ax-steps > li::after { content: ""; position: absolute; top: 50px; bottom: 6px; left: 23px; border-left: 2px dashed #c3cfe6; }
.ax-steps > li:last-child::after { display: none; }
.ax-steps .ax-dot { flex: none; width: 48px; height: 48px; margin: 0; font-size: 16px; box-shadow: 0 0 0 6px #fff, 0 0 0 7px #c7d4ee; }
.athe-scope .ax-step-title { margin: 10px 0 4px; font-size: 19px !important; line-height: 1.3; color: #1e3a8a !important; }
.ax-step-text { margin: 0; font-size: 15px; line-height: 1.7; color: #5b6476; }
.ax-contact { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.ax-contact > * {
    display: block; padding: 16px 18px; border-radius: 16px; background: #f6f8fc; border: 1px solid #edf1f8;
    text-decoration: none !important; transition: border-color .2s ease, background .2s ease;
}
.ax-contact > a:hover { border-color: #c9d6f0; background: #eef2fa; }
.ax-contact-l { display: block; font-size: 12.5px; color: #64748b !important; }
.ax-contact-v { display: block; margin-top: 3px; font-size: 15.5px; font-weight: 600; color: #1e3a8a !important; }
.ax-flyer { margin: 0; overflow: hidden; border-radius: 24px; background: #fff; border: 1px solid #e8ecf4; box-shadow: 0 30px 50px -36px rgba(15, 23, 42, .7); }
.ax-flyer img { display: block; width: 100%; height: auto; }
.ax-flyer figcaption { padding: 22px; }
.ax-flyer .ax-btns { margin-top: 0; }
.ax-flyer .ax-btn { flex: 1 1 100%; justify-content: center; }
.ax-flyer p { margin: 14px 0 0; font-size: 13.5px; line-height: 1.6; color: #64748b; }

/* dark mode */
.dark .ax-band { background: #111827; }
.dark .ax-band--soft { background: #0b1220; --ax-bg: #0b1220; }
.dark .ax-card, .dark .ax-panel, .dark .ax-faq details, .dark .ax-now, .dark .ax-flyer { background: #1f2937; border-color: #374151; }
.dark .athe-scope .ax-h2, .dark .athe-scope .ax-card-title, .dark .athe-scope .ax-panel-title, .dark .athe-scope .ax-step-title { color: #e2e8f0 !important; }
.dark .ax-lede, .dark .ax-card-text, .dark .ax-step-text, .dark .ax-faq-a, .dark .ax-panel-sub { color: #cbd5e1; }
.dark .ax-line-label, .dark .ax-vlabel, .dark .ax-faq summary, .dark .ax-degrees li { color: #f1f5f9; }
.dark .ax-degrees li, .dark .ax-contact > * { background: #111827; border-color: #374151; }

/* responsive */
@media (max-width: 1023px) {
    .ax-intro, .ax-detail-top, .ax-detail-grid, .ax-faq-wrap, .ax-apply, .ax-elig { grid-template-columns: 1fr; }
    .ax-faq-side { position: static; }
    .ax-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ax-degrees { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ax-line { grid-template-columns: repeat(3, minmax(0, 1fr)); row-gap: 30px; }
    .ax-line > li::after { display: none; }
}
@media (max-width: 767px) {
    .ax-band { padding: 60px 0; }
    .athe-scope .ax-h2 { font-size: 28px !important; }
    .ax-lede { font-size: 15.5px; }
    .ax-head { margin-bottom: 28px; }
    .ax-jump { flex-wrap: nowrap; overflow-x: auto; margin-bottom: 32px; padding-bottom: 4px; scrollbar-width: none; }
    .ax-jump a { flex: none; }
    .ax-quote { padding: 28px 24px; }
    .ax-quote-title { font-size: 22px; }
    .ax-progs, .ax-cards, .ax-cards--2, .ax-two, .ax-degrees, .ax-contact { grid-template-columns: 1fr; }
    .ax-prog { padding: 26px 22px; }
    .athe-scope .ax-prog-title { font-size: 23px !important; }
    .ax-elig { padding: 28px 20px; border-radius: 24px; }
    .ax-panel { padding: 22px 18px; }
    .ax-banner { padding: 26px 22px; }
    .ax-banner-title { font-size: 21px; }
    .ax-line { grid-template-columns: 1fr; row-gap: 0; }
    .ax-line > li { display: flex; align-items: flex-start; gap: 16px; text-align: left; padding-bottom: 18px; }
    .ax-line > li::after { display: block; top: 50px; left: 23px; width: 0; height: calc(100% - 50px); border-top: 0; border-left: 2px dashed #c3cfe6; }
    .ax-line > li:last-child::after { display: none; }
    .ax-line .ax-dot { flex: none; width: 46px; height: 46px; margin: 0; font-size: 16px; }
    .ax-line-label { padding-top: 12px; }
    .ax-now { padding: 22px 20px; }
}
@media (prefers-reduced-motion: reduce) {
    .ax-btn, .ax-prog, .ax-card, .ax-faq summary::after { transition: none !important; }
    .ax-btn:hover, .ax-prog:hover, .ax-card:hover { transform: none; }
}
</style>

<main class="flex-grow bg-gray-50 dark:bg-gray-900">

    <!-- ================= HERO =================
         Same structure, overlay, type scale and animations as every other
         page header on the site (see entry-requirement.php, scholarships.php,
         mature-entrance.php). Only the wording and the two chips below the
         buttons are particular to this page. -->
    <section class="vm-hx relative min-h-[60vh] flex items-center overflow-hidden bg-gray-900">
        <div class="absolute inset-0 z-0">
            <img src="<?php echo $e($page_data['hero_image'] ?? 'images/happy_students.png'); ?>"
                 alt="ATHE @ Valley View University" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>

        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-8 py-3 mb-8 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-2.5 h-2.5 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-base md:text-lg font-black tracking-widest uppercase text-yellow-400"><?php echo $e($page_data['hero_badge'] ?? 'ATHE @ Valley View University'); ?></span>
                </div>

                <h1 class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-black leading-none tracking-tighter text-white mb-8 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    <?php echo $e($page_data['hero_title'] ?? 'Your university journey'); ?> <br>
                    <span class="text-4xl sm:text-5xl md:text-6xl lg:text-6xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-3"><?php echo $e($page_data['hero_subtitle'] ?? 'is not over.'); ?></span>
                </h1>

                <p class="text-lg sm:text-xl md:text-2xl text-white/90 leading-relaxed max-w-4xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    <?php echo vvu_unquote($e($page_data['hero_description'] ?? 'Your results are not your destination.')); ?>
                </p>

                <?php $hero_pathways = $list('pathways'); ?>
                <?php if ($hero_pathways): ?>
                <div class="flex flex-wrap justify-center gap-3 mt-10 animate-fadeInUp" style="animation-delay: 0.3s;">
                    <?php foreach ($hero_pathways as $p): ?>
                    <span class="athe-hero-chip">
                        <span class="material-symbols-outlined" aria-hidden="true"><?php echo $e($p['item_icon'] ?: 'school'); ?></span>
                        <?php echo $e($p['item_title']); ?><?php if (!empty($p['item_subtitle'])): ?> &middot; <?php echo $e($p['item_subtitle']); ?><?php endif; ?>
                    </span>
                    <?php endforeach; ?>
                    <span class="athe-hero-chip">
                        <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                        Approximately 6 months
                    </span>
                </div>
                <?php endif; ?>

                <div class="mt-12 flex flex-col sm:flex-row gap-6 justify-center animate-fadeInUp" style="animation-delay: 0.4s;">
                    <a href="<?php echo $e($form_href); ?>" <?php echo $form_attrs; ?>
                       class="px-10 py-5 bg-yellow-400 hover:bg-yellow-300 text-blue-900 text-xl font-bold rounded-2xl transition-all transform hover:scale-105 shadow-xl flex items-center justify-center gap-3 animate-pulse-glow">
                        <span class="material-symbols-outlined text-2xl"><?php echo $e($form_icon); ?></span>
                        <?php echo $e($form_label); ?>
                    </a>
                    <a href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener"
                       class="px-10 py-5 bg-white/10 hover:bg-white/20 text-white text-xl font-bold rounded-2xl transition-all backdrop-blur-md border-2 border-white/30 transform hover:scale-105 shadow-lg flex items-center justify-center gap-3">
                        <span class="material-symbols-outlined text-2xl">chat</span>
                        <?php echo $e($page_data['cta_button_text_2'] ?? 'Chat on WhatsApp'); ?>
                    </a>
                </div>

                <p class="mt-8 text-sm font-semibold tracking-wider uppercase text-white/60">
                    In partnership with ATHE, United Kingdom
                </p>
            </div>
        </div>
    </section>

    <div class="athe-scope">

        <?php
        // Colour for each programme: the pathway card, its detail section and
        // its banner all share it.
        $ax_tone = ['idt' => 'ax-t-blue', 'business' => 'ax-t-teal'];
        $ax_pathway_tones = array_values($ax_tone);
        $ax_n = fn($i) => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        ?>

        <!-- ================= OVERVIEW ================= -->
        <?php if ($intro = $sec('intro')): ?>
        <section class="ax-band" id="overview">
            <div class="ax-shell">
                <?php if (count($jump) > 1): ?>
                <div class="ax-jump" role="navigation" aria-label="Sections on this page">
                    <?php foreach ($jump as $j): ?>
                    <a href="#<?php echo $e($j['id']); ?>"><?php echo $e($j['label']); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="ax-intro">
                    <div class="ax-head">
                        <h2 class="ax-h2"><?php echo $e($intro['section_title']); ?></h2>
                        <?php if ($body = $rich($intro['section_description'])): ?>
                        <p class="ax-lede"><?php echo $body; ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($quote = $first('intro')): ?>
                    <div class="ax-quote ax-rings">
                        <b class="ax-quote-mark" aria-hidden="true">&ldquo;</b>
                        <p class="ax-quote-title"><?php echo $e($quote['item_title']); ?></p>
                        <?php if (!empty($quote['item_subtitle'])): ?>
                        <p class="ax-quote-sub"><?php echo $e($quote['item_subtitle']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= THE JOURNEY ================= -->
        <?php if (($journey = $sec('journey')) && $list('journey')): ?>
        <section class="ax-band ax-band--soft">
            <div class="ax-shell">
                <div class="ax-head ax-head--center">
                    <h2 class="ax-h2"><?php echo $e($journey['section_title']); ?></h2>
                    <?php if (!empty($journey['section_subtitle'])): ?>
                    <p class="ax-lede"><?php echo $e($journey['section_subtitle']); ?></p>
                    <?php endif; ?>
                </div>
                <ol class="ax-line" style="--n:<?php echo count($list('journey')); ?>">
                    <?php foreach ($list('journey') as $i => $step): ?>
                    <li>
                        <div class="ax-dot" aria-hidden="true"><?php echo $ax_n($i); ?></div>
                        <div>
                            <b class="ax-line-label"><?php echo $e($step['item_title']); ?></b>
                            <?php if (!empty($step['item_subtitle'])): ?>
                            <em class="ax-line-sub" style="font-style:normal"><?php echo $e($step['item_subtitle']); ?></em>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= CHOOSE YOUR PATHWAY ================= -->
        <?php if (($pathways = $sec('pathways')) && $list('pathways')): ?>
        <section class="ax-band" id="pathways">
            <div class="ax-shell">
                <div class="ax-head ax-head--center">
                    <h2 class="ax-h2"><?php echo $e($pathways['section_title']); ?></h2>
                    <?php if (!empty($pathways['section_subtitle'])): ?>
                    <p class="ax-lede"><?php echo $e($pathways['section_subtitle']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="ax-progs">
                    <?php foreach ($list('pathways') as $i => $prog): ?>
                    <article class="ax-prog ax-rings <?php echo $ax_pathway_tones[$i % count($ax_pathway_tones)]; ?>">
                        <div class="ax-prog-num" aria-hidden="true"><?php echo $ax_n($i); ?></div>
                        <?php if (!empty($prog['item_subtitle'])): ?>
                        <div class="ax-prog-level"><?php echo $e($prog['item_subtitle']); ?></div>
                        <?php endif; ?>
                        <h3 class="ax-prog-title"><?php echo $e($prog['item_title']); ?></h3>
                        <p class="ax-prog-text"><?php echo $rich($prog['item_description']); ?></p>
                        <div class="ax-btns">
                            <?php if (!empty($prog['item_link'])): ?>
                            <a class="ax-btn ax-btn--white" href="<?php echo $e($href($prog['item_link'])); ?>">Explore programme &rarr;</a>
                            <?php endif; ?>
                            <?php if (!empty($prog['item_stat_value'])): ?>
                            <div class="ax-prog-time"><?php echo $e($prog['item_stat_value']); ?></div>
                            <?php endif; ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= WHY ATHE @ VVU ================= -->
        <?php if (($why = $sec('why')) && $list('why')): ?>
        <section class="ax-band ax-band--soft" id="why">
            <div class="ax-shell">
                <div class="ax-head ax-head--center">
                    <h2 class="ax-h2"><?php echo $e($why['section_title']); ?></h2>
                    <?php if (!empty($why['section_subtitle'])): ?>
                    <p class="ax-lede"><?php echo $e($why['section_subtitle']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="ax-cards">
                    <?php foreach ($list('why') as $i => $card): ?>
                    <article class="ax-card">
                        <div class="ax-num" aria-hidden="true"><?php echo $ax_n($i); ?></div>
                        <h3 class="ax-card-title"><?php echo $e($card['item_title']); ?></h3>
                        <p class="ax-card-text"><?php echo $rich($card['item_description']); ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= ELIGIBILITY ================= -->
        <?php if ($elig = $sec('eligibility')): ?>
        <section class="ax-band" id="eligibility">
            <div class="ax-shell">
                <div class="ax-elig ax-rings">
                    <div>
                        <h2 class="ax-h2"><?php echo $e($elig['section_title']); ?></h2>
                        <?php if (!empty($elig['section_subtitle'])): ?>
                        <p class="ax-lede"><?php echo $e($elig['section_subtitle']); ?></p>
                        <?php endif; ?>
                        <?php if ($note = $rich($elig['section_description'])): ?>
                        <p class="ax-elig-note"><?php echo $note; ?></p>
                        <?php endif; ?>
                        <div class="ax-btns">
                            <a class="ax-btn ax-btn--gold" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener">Check my eligibility on WhatsApp</a>
                        </div>
                    </div>
                    <?php if ($list('eligibility')): ?>
                    <ul class="ax-reqs">
                        <?php foreach ($list('eligibility') as $i => $req): ?>
                        <li class="ax-req">
                            <div class="ax-req-n" aria-hidden="true"><?php echo $i + 1; ?></div>
                            <div>
                                <b class="ax-req-t"><?php echo $e($req['item_title']); ?></b>
                                <?php if (!empty($req['item_description'])): ?>
                                <em class="ax-req-d" style="font-style:normal"><?php echo $e($req['item_description']); ?></em>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= PROGRAMME DETAIL BLOCKS ================= -->
        <?php
        $detail_blocks = [
            ['key' => 'idt',      'anchor' => 'idt',      'alt' => true],
            ['key' => 'business', 'anchor' => 'business', 'alt' => false],
        ];
        foreach ($detail_blocks as $block):
            $detail = $sec($block['key']);
            if (!$detail) { continue; }
            $audience = $sec($block['key'] . '_audience');
            $journeyS = $sec($block['key'] . '_journey');
            $reasons  = $sec($block['key'] . '_why') ?: $sec($block['key'] . '_build');
            $reason_key = $sec($block['key'] . '_why') ? $block['key'] . '_why' : $block['key'] . '_build';
            $tagline  = $first($block['key']);
            $routes   = $sec($block['key'] . '_progression');
        ?>
        <section class="ax-band<?php echo $block['alt'] ? ' ax-band--soft' : ''; ?> <?php echo $ax_tone[$block['key']]; ?>" id="<?php echo $e($block['anchor']); ?>">
            <div class="ax-shell">
                <div class="ax-detail-top">
                    <div class="ax-head">
                        <?php if (!empty($detail['section_subtitle'])): ?>
                        <div class="ax-detail-tag"><?php echo $e($detail['section_subtitle']); ?></div>
                        <?php endif; ?>
                        <h2 class="ax-h2"><?php echo $e($detail['section_title']); ?></h2>
                        <?php if ($body = $rich($detail['section_description'])): ?>
                        <p class="ax-lede"><?php echo $body; ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($journeyS && $list($block['key'] . '_journey')): ?>
                    <div class="ax-panel">
                        <h3 class="ax-panel-title" style="margin-bottom:18px"><?php echo $e($journeyS['section_title']); ?></h3>
                        <ol class="ax-vline">
                            <?php foreach ($list($block['key'] . '_journey') as $i => $step): ?>
                            <li>
                                <div class="ax-vdot" aria-hidden="true"><?php echo $i + 1; ?></div>
                                <div class="ax-vlabel"><?php echo $e($step['item_title']); ?></div>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="ax-detail-grid">
                    <?php if ($audience && $list($block['key'] . '_audience')): ?>
                    <div class="ax-panel">
                        <h3 class="ax-panel-title"><?php echo $e($audience['section_title']); ?></h3>
                        <?php if (!empty($audience['section_subtitle'])): ?>
                        <p class="ax-panel-sub"><?php echo $e($audience['section_subtitle']); ?></p>
                        <?php endif; ?>
                        <div class="ax-chips">
                            <?php foreach ($list($block['key'] . '_audience') as $bullet): ?>
                            <div class="ax-chip"><?php echo $e($bullet['item_title']); ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($reasons && $list($reason_key)): ?>
                    <div>
                        <h3 class="ax-panel-title" style="margin-bottom:14px"><?php echo $e($reasons['section_title']); ?></h3>
                        <div class="ax-cards ax-cards--2">
                            <?php foreach ($list($reason_key) as $i => $card): ?>
                            <article class="ax-card">
                                <div class="ax-num" aria-hidden="true"><?php echo $ax_n($i); ?></div>
                                <h4 class="ax-card-title" style="font-size:18px !important"><?php echo $e($card['item_title']); ?></h4>
                                <p class="ax-card-text"><?php echo $rich($card['item_description']); ?></p>
                            </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($routes && $list($block['key'] . '_progression')): ?>
                <div class="ax-panel" id="<?php echo $e($block['anchor']); ?>-routes">
                    <h3 class="ax-panel-title"><?php echo $e($routes['section_title']); ?></h3>
                    <?php if (!empty($routes['section_subtitle'])): ?>
                    <p class="ax-panel-sub"><?php echo $e($routes['section_subtitle']); ?></p>
                    <?php endif; ?>
                    <ul class="ax-degrees">
                        <?php foreach ($list($block['key'] . '_progression') as $route): ?>
                        <li><?php echo $e($route['item_title']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="ax-banner ax-rings">
                    <div>
                        <?php if ($tagline): ?>
                        <b class="ax-banner-title"><?php echo $e($tagline['item_title']); ?></b>
                        <?php if (!empty($tagline['item_description'])): ?>
                        <em class="ax-banner-sub" style="font-style:normal"><?php echo $e($tagline['item_description']); ?></em>
                        <?php endif; ?>
                        <?php else: ?>
                        <b class="ax-banner-title"><?php echo $e($detail['section_title']); ?></b>
                        <?php endif; ?>
                    </div>
                    <div class="ax-btns">
                        <a class="ax-btn ax-btn--gold" href="<?php echo $e($form_href); ?>" <?php echo $form_attrs; ?>><?php echo $form_ready ? 'Apply for ' . $e($detail['section_title']) : $e($form_label); ?></a>
                        <a class="ax-btn ax-btn--glass" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener">Chat with an adviser</a>
                    </div>
                </div>
            </div>
        </section>
        <?php endforeach; ?>

        <!-- ================= HOW ATHE WORKS ================= -->
        <?php if ($how = $sec('how_it_works')): ?>
        <section class="ax-band ax-band--soft" id="how-it-works">
            <div class="ax-shell">
                <div class="ax-head ax-head--center">
                    <h2 class="ax-h2"><?php echo $e($how['section_title']); ?></h2>
                    <?php if (!empty($how['section_subtitle'])): ?>
                    <p class="ax-lede ax-lede--strong"><?php echo $e($how['section_subtitle']); ?></p>
                    <?php endif; ?>
                    <?php if ($body = $rich($how['section_description'])): ?>
                    <p class="ax-lede"><?php echo $body; ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($list('how_it_works')): ?>
                <ol class="ax-line ax-how" style="--n:<?php echo count($list('how_it_works')); ?>">
                    <?php foreach ($list('how_it_works') as $i => $step): ?>
                    <li>
                        <div class="ax-dot" aria-hidden="true"><?php echo $e($step['item_stat_value'] ?: $ax_n($i)); ?></div>
                        <div>
                            <b class="ax-line-label"><?php echo $e($step['item_title']); ?></b>
                            <em class="ax-line-sub" style="font-style:normal"><?php echo strip_tags($rich($step['item_description']), '<a><strong><b><em><br>'); ?></em>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>

                <?php if (($why_now = $sec('why_now')) && $list('why_now')): ?>
                <div class="ax-now ax-t-gold">
                    <div class="ax-now-text">
                        <h3 class="ax-panel-title"><?php echo $e($why_now['section_title']); ?></h3>
                        <?php if (!empty($why_now['section_subtitle'])): ?>
                        <p class="ax-panel-sub"><?php echo $e($why_now['section_subtitle']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="ax-chips">
                        <?php foreach ($list('why_now') as $chip): ?>
                        <div class="ax-chip"><?php echo $e($chip['item_title']); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= PROGRESSION ================= -->
        <?php if ($prog_sec = $sec('progression')): ?>
        <section class="ax-band" id="progression">
            <div class="ax-shell">
                <div class="ax-head ax-head--center">
                    <h2 class="ax-h2"><?php echo $e($prog_sec['section_title']); ?></h2>
                    <?php if (!empty($prog_sec['section_subtitle'])): ?>
                    <p class="ax-lede ax-lede--strong"><?php echo $e($prog_sec['section_subtitle']); ?></p>
                    <?php endif; ?>
                    <?php if ($body = $rich($prog_sec['section_description'])): ?>
                    <p class="ax-lede"><?php echo $body; ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($list('progression')): ?>
                <ol class="ax-line" style="--n:<?php echo count($list('progression')); ?>">
                    <?php foreach ($list('progression') as $i => $step): ?>
                    <li>
                        <div class="ax-dot" aria-hidden="true"><?php echo $ax_n($i); ?></div>
                        <div><b class="ax-line-label"><?php echo $e($step['item_title']); ?></b></div>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>

                <?php
                // The concrete answer to "where can ATHE take you" lives with
                // each programme; point readers who jumped straight here at it.
                $route_links = [];
                foreach ([['idt', 'Information & Digital Technologies'], ['business', 'Business']] as $r) {
                    if ($sec($r[0] . '_progression') && $list($r[0] . '_progression')) {
                        $route_links[] = ['anchor' => $r[0] . '-routes', 'label' => $r[1]];
                    }
                }
                ?>
                <?php if ($route_links): ?>
                <div class="ax-prog-links">
                    <?php foreach ($route_links as $rl): ?>
                    <a class="ax-btn ax-btn--line" href="#<?php echo $e($rl['anchor']); ?>">Degrees after <?php echo $e($rl['label']); ?> &rarr;</a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="ax-two">
                    <?php if (($backwards = $sec('progression_backwards')) && $list('progression_backwards')): ?>
                    <div class="ax-panel">
                        <h3 class="ax-panel-title"><?php echo $e($backwards['section_title']); ?></h3>
                        <?php if (!empty($backwards['section_subtitle'])): ?>
                        <p class="ax-panel-sub"><?php echo $e($backwards['section_subtitle']); ?></p>
                        <?php endif; ?>
                        <ol class="ax-vline">
                            <?php foreach ($list('progression_backwards') as $i => $step): ?>
                            <li>
                                <div class="ax-vdot" aria-hidden="true"><?php echo $i + 1; ?></div>
                                <div class="ax-vlabel"><?php echo $e($step['item_title']); ?></div>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                    <?php endif; ?>

                    <?php if (($help = $sec('progression_help')) && $list('progression_help')): ?>
                    <div class="ax-panel">
                        <h3 class="ax-panel-title"><?php echo $e($help['section_title']); ?></h3>
                        <?php if (!empty($help['section_subtitle'])): ?>
                        <p class="ax-panel-sub"><?php echo $e($help['section_subtitle']); ?></p>
                        <?php endif; ?>
                        <ul class="ax-ticks">
                            <?php foreach ($list('progression_help') as $bullet): ?>
                            <li><?php echo $e($bullet['item_title']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="ax-btns">
                            <a class="ax-btn ax-btn--blue" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener">Talk to an adviser &rarr;</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= FAQ ================= -->
        <?php if (($faq = $sec('faqs')) && $list('faqs')): ?>
        <section class="ax-band ax-band--soft" id="faqs">
            <div class="ax-shell">
                <div class="ax-faq-wrap">
                    <div class="ax-faq-side">
                        <div class="ax-head">
                            <h2 class="ax-h2"><?php echo $e($faq['section_title']); ?></h2>
                            <?php if (!empty($faq['section_subtitle'])): ?>
                            <p class="ax-lede"><?php echo $e($faq['section_subtitle']); ?></p>
                            <?php endif; ?>
                        </div>
                        <a class="ax-btn ax-btn--blue" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener">Ask us on WhatsApp &rarr;</a>
                    </div>
                    <div class="ax-faq">
                        <?php foreach ($list('faqs') as $index => $qa): ?>
                        <details <?php echo $index === 0 ? 'open' : ''; ?>>
                            <summary><?php echo $e($qa['item_title']); ?></summary>
                            <p class="ax-faq-a"><?php echo $rich($qa['item_description']); ?></p>
                        </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= APPLY ================= -->
        <?php if ($apply = $sec('apply')): ?>
        <section class="ax-band" id="apply">
            <div class="ax-shell">
                <div class="ax-head">
                    <h2 class="ax-h2"><?php echo $e($apply['section_title']); ?></h2>
                    <?php if (!empty($apply['section_subtitle'])): ?>
                    <p class="ax-lede ax-lede--strong"><?php echo $e($apply['section_subtitle']); ?></p>
                    <?php endif; ?>
                    <?php if ($body = $rich($apply['section_description'])): ?>
                    <p class="ax-lede"><?php echo $body; ?></p>
                    <?php endif; ?>
                </div>

                <div class="ax-apply">
                    <div>
                        <?php if ($list('apply')): ?>
                        <ol class="ax-steps">
                            <?php foreach ($list('apply') as $i => $step): ?>
                            <li>
                                <div class="ax-dot" aria-hidden="true"><?php echo $e($step['item_stat_value'] ?: $ax_n($i)); ?></div>
                                <div>
                                    <h3 class="ax-step-title"><?php echo $e($step['item_title']); ?></h3>
                                    <p class="ax-step-text"><?php echo $rich($step['item_description']); ?></p>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>

                        <?php if (($contact = $sec('contact')) && $list('contact')): ?>
                        <div class="ax-panel" style="margin-top:34px">
                            <h3 class="ax-panel-title" style="margin-bottom:16px"><?php echo $e($contact['section_title']); ?></h3>
                            <div class="ax-contact">
                                <?php foreach ($list('contact') as $tile): ?>
                                <?php $link = trim((string)$tile['item_link']); ?>
                                <?php if ($link !== ''): ?>
                                <a href="<?php echo $e($href($link)); ?>" <?php echo preg_match('#^https?://#i', $link) ? 'target="_blank" rel="noopener"' : ''; ?>>
                                    <em class="ax-contact-l" style="font-style:normal"><?php echo $e($tile['item_title']); ?></em>
                                    <b class="ax-contact-v"><?php echo $e($tile['item_description']); ?></b>
                                </a>
                                <?php else: ?>
                                <div>
                                    <em class="ax-contact-l" style="font-style:normal"><?php echo $e($tile['item_title']); ?></em>
                                    <b class="ax-contact-v"><?php echo $e($tile['item_description']); ?></b>
                                </div>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <?php if (!empty($apply['section_image'])): ?>
                        <figure class="ax-flyer">
                            <img src="<?php echo $e($href($apply['section_image'])); ?>" alt="ATHE @ Valley View University programme flyer" loading="lazy">
                            <figcaption>
                                <div class="ax-btns">
                                    <a class="ax-btn ax-btn--gold" href="<?php echo $e($form_href); ?>" <?php echo $form_attrs; ?>><?php echo $e($form_label); ?><?php if ($form_size): ?> <small>(PDF, <?php echo $e($form_size); ?>)</small><?php endif; ?></a>
                                    <a class="ax-btn ax-btn--blue" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener"><?php echo $e($page_data['cta_button_text_2'] ?? 'Chat on WhatsApp'); ?></a>
                                </div>
                                <p>Scan the QR code on the flyer, or download the form here, complete it and submit it at the Main Campus or by email.</p>
                            </figcaption>
                        </figure>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ================= CLOSING CALL TO ACTION ================= -->
        <?php if (!empty($page_data['cta_title'])): ?>
        <section class="athe-cta-band">
            <div class="athe-shell">
                <div class="vm-cx">
                    <span class="vm-cx-kicker">Start. Progress. Achieve.</span>
                    <div class="vm-cx-title" role="heading" aria-level="2"><?php echo $e($page_data['cta_title']); ?></div>
                    <div class="vm-cx-rule" aria-hidden="true"></div>
                    <?php if (!empty($page_data['cta_subtitle'])): ?>
                    <p class="vm-cx-text"><?php echo $e($page_data['cta_subtitle']); ?></p>
                    <?php endif; ?>

                    <div class="vm-cx-actions">
                        <a class="vm-cx-btn vm-cx-btn--gold" href="<?php echo $e($form_href); ?>" <?php echo $form_attrs; ?>><?php echo $e($form_label); ?> <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                        <a class="vm-cx-btn vm-cx-btn--ghost" href="<?php echo $e($whatsapp); ?>" target="_blank" rel="noopener"><?php echo $e($page_data['cta_button_text_2'] ?? 'Chat on WhatsApp'); ?></a>
                    </div>

                    <?php if (!empty($page_data['help_description'])): ?>
                    <p style="margin:26px auto 0;max-width:600px;font-size:13.5px;line-height:1.6;color:rgba(255,255,255,.62);">
                        <?php echo $e($page_data['help_description']); ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </div><!-- /.athe-scope -->
</main>

<?php
include 'includes/footer.php';
?>
