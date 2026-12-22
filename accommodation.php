<?php
$page_title = "Accommodation - Valley View University";
$active_page = "life_at_vvu";
include 'includes/header.php';
require_once 'includes/campus_life_content_helper.php';

// Fetch content from database
$content = getAccommodationContent($pdo);

// Use default values if no content found
if (!$content) {
    $content = [
        'hero_title' => 'Accommodation',
        'hero_subtitle' => 'Comfortable and secure housing for students on campus',
        'hero_image' => 'images/accommodation_hero.jpg',
        'intro_heading' => 'Campus Housing',
        'intro_text' => 'Valley View University provides quality accommodation facilities for students who wish to live on campus.',
        'intro_image' => '',
        'facilities_description' => 'Our residence halls offer modern amenities and a safe environment.',
        'room_types_description' => 'Various room types available to suit different needs and budgets.',
        'application_process' => 'Apply through the student portal during registration.',
        'rules_and_regulations' => 'All residents must adhere to university housing policies.',
        'off_campus_heading' => 'Off-Campus Living',
        'off_campus_text' => '',
        'cta_heading' => 'Ready to Apply?',
        'cta_text' => 'Contact the Housing Office for more information about accommodation options.'
    ];
}

$halls    = getAccommodationHalls($pdo);
$features = getAccommodationFeatures($pdo);

// Split halls by residence type so each gets its own labelled group.
$halls_male   = array_values(array_filter($halls, fn($h) => $h['type'] === 'male'));
$halls_female = array_values(array_filter($halls, fn($h) => $h['type'] !== 'male'));

/**
 * "At a glance" figures. Every number is counted from the halls actually in
 * the CMS rather than hard-coded, so the strip stays true as halls are added.
 */
$stats = [
    ['value' => count($halls),        'label' => 'Residence Halls', 'icon' => 'apartment'],
    ['value' => count($halls_male),   'label' => "Men's Halls",     'icon' => 'man'],
    ['value' => count($halls_female), 'label' => "Women's Halls",   'icon' => 'woman'],
    ['value' => '24/7',               'label' => 'Campus Security', 'icon' => 'shield'],
];

// Housing essentials — each panel is filled from a CMS field that the admin
// already maintains under Campus Life → Accommodation.
$essentials = [
    [
        'icon'  => 'meeting_room',
        'eyebrow' => 'Rooms',
        'title' => 'Room Types',
        'text'  => $content['room_types_description'] ?? '',
    ],
    [
        'icon'  => 'domain',
        'eyebrow' => 'Facilities',
        'title' => 'Hall Facilities',
        'text'  => $content['facilities_description'] ?? '',
    ],
    [
        'icon'  => 'assignment_turned_in',
        'eyebrow' => 'Process',
        'title' => 'How to Apply',
        'text'  => $content['application_process'] ?? '',
    ],
    [
        'icon'  => 'gavel',
        'eyebrow' => 'Conduct',
        'title' => 'Rules & Regulations',
        'text'  => $content['rules_and_regulations'] ?? '',
    ],
];
$essentials = array_values(array_filter($essentials, fn($e) => trim((string) $e['text']) !== ''));

// Related pages that already exist on the site.
$related = [
    ['href' => 'food_services.php',              'icon' => 'restaurant',   'title' => 'Food Services',      'text' => 'Cafeteria meals and dining options on campus.'],
    ['href' => 'student_handbook.php',           'icon' => 'menu_book',    'title' => 'Student Handbook',   'text' => 'Policies and standards every resident agrees to.'],
    ['href' => 'campus_map_&_facilities_page.php', 'icon' => 'map',        'title' => 'Campus Map',         'text' => 'Find the halls and facilities around campus.'],
    ['href' => 'student_life.php',               'icon' => 'diversity_3',  'title' => 'Student Life',       'text' => 'Clubs, worship, sport and student associations.'],
];
$related = array_values(array_filter($related, fn($r) => is_file(__DIR__ . '/' . $r['href'])));
?>

<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">
<style>
    /* ==========================================================================
       ACCOMMODATION PAGE
       Namespaced `acc-` so nothing here can leak into other templates.
       ========================================================================== */
    .acc {
        --acc-navy: #002147;
        --acc-navy-deep: #00152e;
        --acc-gold: #f0b429;
        --acc-ember: #f26838;
        --acc-ink: #12233b;
        --acc-muted: #5b6b80;
        --acc-hair: #e4e9f0;
        --acc-paper: #fbfaf7;
        --acc-ease: cubic-bezier(.16, .84, .44, 1);
        background: #fff;
    }

    .acc-shell {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 0 22px;
    }

    .acc-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 7px 16px;
        border-radius: 999px;
        background: rgba(240, 180, 41, .16);
        color: #8a6410;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: .16em;
        text-transform: uppercase;
    }

    .acc-eyebrow .material-symbols-outlined {
        font-size: 17px;
    }

    .acc-h2 {
        margin: 18px 0 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: clamp(26px, 3.4vw, 42px) !important;
        line-height: 1.18;
        color: var(--acc-navy) !important;
    }

    .acc-lede {
        margin: 16px auto 0;
        max-width: 62ch;
        font-size: clamp(15px, 1.3vw, 17px);
        line-height: 1.75;
        color: var(--acc-muted);
    }

    .acc-center {
        text-align: center;
    }

    .acc-rule {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        margin: 18px auto 0;
        max-width: 190px;
    }

    .acc-rule::before,
    .acc-rule::after {
        content: "";
        flex: 1 1 auto;
        height: 1px;
        background: linear-gradient(90deg, rgba(240, 180, 41, 0), var(--acc-gold));
    }

    .acc-rule::after {
        transform: rotate(180deg);
    }

    .acc-rule i {
        width: 6px;
        height: 6px;
        background: var(--acc-gold);
        transform: rotate(45deg);
    }

    /* ---------------------------------------------------------------- hero
       The hero keeps its original Core Values design and Tailwind markup —
       only the sections below it were rebuilt. */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slowZoom {
        0% {
            transform: scale(1);
        }

        100% {
            transform: scale(1.1);
        }
    }

    .animate-slow-zoom {
        animation: slowZoom 20s linear infinite alternate;
    }

    .animate-fadeInUp {
        animation: fadeInUp 0.6s ease-out forwards;
    }

    .acc-hero__cta {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 30px;
    }

    .acc-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 14px 26px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: .11em;
        text-transform: uppercase;
        text-decoration: none;
        transition: transform .22s var(--acc-ease), box-shadow .22s var(--acc-ease),
            background-color .22s var(--acc-ease), color .22s var(--acc-ease);
    }

    .acc-btn .material-symbols-outlined {
        font-size: 19px;
    }

    .acc-btn--gold {
        background: linear-gradient(135deg, #f7d67e, var(--acc-gold));
        color: var(--acc-navy-deep) !important;
        box-shadow: 0 12px 26px -14px rgba(240, 180, 41, .95);
    }

    .acc-btn--ghost {
        background: rgba(255, 255, 255, .1);
        border: 1px solid rgba(255, 255, 255, .3);
        color: #fff !important;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }

    .acc-btn--navy {
        background: var(--acc-navy);
        color: #fff !important;
    }

    .acc-btn--outline {
        background: transparent;
        box-shadow: inset 0 0 0 1.5px var(--acc-navy);
        color: var(--acc-navy) !important;
    }

    .acc-btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
    }

    .acc-btn--ghost:hover {
        background: rgba(255, 255, 255, .2);
    }

    .acc-btn--navy:hover {
        background: var(--acc-navy-deep);
    }

    .acc-btn--outline:hover {
        background: var(--acc-navy);
        color: #fff !important;
    }

    /* --------------------------------------------------------------- stats */
    /* Sits below the restored hero rather than overlapping it. */
    .acc-stats {
        position: relative;
        z-index: 2;
        padding-top: 46px;
    }

    .acc-stats__grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1px;
        background: var(--acc-hair);
        border: 1px solid var(--acc-hair);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 26px 50px -30px rgba(0, 33, 71, .45);
    }

    .acc-stat {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 26px 14px;
        background: #fff;
        text-align: center;
    }

    .acc-stat .material-symbols-outlined {
        font-size: 26px;
        color: var(--acc-gold);
    }

    .acc-stat b {
        font-family: 'Cinzel', Georgia, serif;
        font-size: clamp(22px, 2.6vw, 32px);
        font-weight: 600;
        line-height: 1;
        color: var(--acc-navy);
    }

    .acc-stat span.lbl {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--acc-muted);
    }

    /* ------------------------------------------------------------- section */
    .acc-section {
        padding: 76px 0;
    }

    .acc-section--tint {
        background: var(--acc-paper);
        border-top: 1px solid var(--acc-hair);
        border-bottom: 1px solid var(--acc-hair);
    }

    /* ---------------------------------------------------------------- intro */
    .acc-intro {
        display: grid;
        grid-template-columns: 1.05fr .95fr;
        gap: 56px;
        align-items: center;
    }

    .acc-intro__body p {
        margin: 16px 0 0;
        font-size: 16px;
        line-height: 1.8;
        color: var(--acc-muted);
    }

    .acc-intro__figure {
        position: relative;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 30px 60px -34px rgba(0, 33, 71, .55);
    }

    .acc-intro__figure img {
        display: block;
        width: 100%;
        height: 100%;
        min-height: 320px;
        object-fit: cover;
    }

    /* ---------------------------------------------------------------- halls */
    .acc-group + .acc-group {
        margin-top: 54px;
    }

    .acc-group__head {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 24px;
    }

    .acc-group__head h3 {
        margin: 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: 15px !important;
        font-weight: 700 !important;
        letter-spacing: .17em;
        text-transform: uppercase;
        color: var(--acc-navy) !important;
        white-space: nowrap;
    }

    .acc-group__head .line {
        flex: 1 1 auto;
        height: 1px;
        background: linear-gradient(90deg, var(--acc-gold), rgba(240, 180, 41, 0));
    }

    .acc-group__head .count {
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(0, 33, 71, .07);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .1em;
        color: var(--acc-muted);
        white-space: nowrap;
    }

    .acc-halls {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
        gap: 26px;
    }

    .acc-hall {
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid var(--acc-hair);
        border-radius: 18px;
        overflow: hidden;
        transition: transform .3s var(--acc-ease), box-shadow .3s var(--acc-ease),
            border-color .3s var(--acc-ease);
    }

    .acc-hall:hover {
        transform: translateY(-6px);
        border-color: rgba(240, 180, 41, .55);
        box-shadow: 0 28px 46px -26px rgba(0, 33, 71, .5);
    }

    .acc-hall__media {
        position: relative;
        aspect-ratio: 4 / 3;
        overflow: hidden;
        background: var(--acc-navy);
    }

    .acc-hall__media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .7s var(--acc-ease);
    }

    .acc-hall:hover .acc-hall__media img {
        transform: scale(1.07);
    }

    .acc-hall__media::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(0, 21, 46, 0) 45%, rgba(0, 21, 46, .72) 100%);
    }

    .acc-tag {
        position: absolute;
        z-index: 2;
        top: 14px;
        left: 14px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 13px;
        border-radius: 999px;
        background: rgba(0, 21, 46, .72);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        color: #fff;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .acc-tag .material-symbols-outlined {
        font-size: 15px;
        color: var(--acc-gold);
    }

    .acc-hall__body {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        padding: 22px 22px 24px;
    }

    .acc-hall__body h4 {
        margin: 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: 19px !important;
        line-height: 1.3;
        color: var(--acc-navy) !important;
    }

    .acc-hall__body p {
        margin: 10px 0 0;
        font-size: 14.5px;
        line-height: 1.65;
        color: var(--acc-muted);
    }

    .acc-hall__foot {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid var(--acc-hair);
        font-size: 12.5px;
        font-weight: 600;
        color: var(--acc-muted);
    }

    .acc-hall__foot .material-symbols-outlined {
        font-size: 17px;
        color: var(--acc-gold);
    }

    /* ----------------------------------------------------------- essentials */
    .acc-essentials {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
        gap: 22px;
        margin-top: 44px;
    }

    .acc-card {
        position: relative;
        padding: 30px 26px 28px;
        background: #fff;
        border: 1px solid var(--acc-hair);
        border-radius: 18px;
        overflow: hidden;
        transition: transform .28s var(--acc-ease), box-shadow .28s var(--acc-ease),
            border-color .28s var(--acc-ease);
    }

    .acc-card::before {
        content: "";
        position: absolute;
        inset: 0 0 auto 0;
        height: 3px;
        background: linear-gradient(90deg, var(--acc-gold), rgba(240, 180, 41, 0));
        transform: scaleX(0);
        transform-origin: left;
        transition: transform .38s var(--acc-ease);
    }

    .acc-card:hover {
        transform: translateY(-5px);
        border-color: rgba(240, 180, 41, .5);
        box-shadow: 0 26px 44px -28px rgba(0, 33, 71, .45);
    }

    .acc-card:hover::before {
        transform: scaleX(1);
    }

    .acc-card__icon {
        display: grid;
        place-items: center;
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: rgba(0, 33, 71, .06);
        color: var(--acc-navy);
        margin-bottom: 18px;
    }

    .acc-card__icon .material-symbols-outlined {
        font-size: 26px;
    }

    .acc-card small {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .16em;
        text-transform: uppercase;
        color: var(--acc-gold);
    }

    .acc-card h3 {
        margin: 7px 0 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: 19px !important;
        color: var(--acc-navy) !important;
    }

    .acc-card p {
        margin: 11px 0 0;
        font-size: 14.5px;
        line-height: 1.7;
        color: var(--acc-muted);
    }

    /* ------------------------------------------------------------ amenities */
    .acc-amenities {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
        gap: 20px;
        margin-top: 44px;
    }

    .acc-amenity {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        padding: 24px 22px;
        background: #fff;
        border: 1px solid var(--acc-hair);
        border-radius: 16px;
        transition: border-color .25s var(--acc-ease), box-shadow .25s var(--acc-ease);
    }

    .acc-amenity:hover {
        border-color: rgba(240, 180, 41, .55);
        box-shadow: 0 20px 36px -26px rgba(0, 33, 71, .45);
    }

    .acc-amenity__icon {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: rgba(240, 180, 41, .16);
        color: #8a6410;
    }

    .acc-amenity__icon .material-symbols-outlined {
        font-size: 22px;
    }

    .acc-amenity h3 {
        margin: 0;
        font-size: 15px !important;
        font-family: 'Open Sans', sans-serif !important;
        font-weight: 700 !important;
        color: var(--acc-navy) !important;
    }

    .acc-amenity p {
        margin: 6px 0 0;
        font-size: 13.5px;
        line-height: 1.6;
        color: var(--acc-muted);
    }

    /* ----------------------------------------------------------- off campus */
    .acc-offcampus {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 26px;
        align-items: start;
        padding: 38px;
        background: linear-gradient(135deg, #fff, var(--acc-paper));
        border: 1px solid var(--acc-hair);
        border-left: 4px solid var(--acc-gold);
        border-radius: 18px;
    }

    .acc-offcampus__icon {
        display: grid;
        place-items: center;
        width: 62px;
        height: 62px;
        border-radius: 16px;
        background: var(--acc-navy);
        color: var(--acc-gold);
    }

    .acc-offcampus__icon .material-symbols-outlined {
        font-size: 30px;
    }

    .acc-offcampus h3 {
        margin: 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: clamp(20px, 2.2vw, 26px) !important;
        color: var(--acc-navy) !important;
    }

    .acc-offcampus p {
        margin: 12px 0 0;
        font-size: 15px;
        line-height: 1.78;
        color: var(--acc-muted);
    }

    /* -------------------------------------------------------------- related */
    .acc-related {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 20px;
        margin-top: 44px;
    }

    .acc-related a {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 26px 24px;
        background: #fff;
        border: 1px solid var(--acc-hair);
        border-radius: 16px;
        text-decoration: none;
        transition: transform .25s var(--acc-ease), border-color .25s var(--acc-ease),
            box-shadow .25s var(--acc-ease);
    }

    .acc-related a:hover {
        transform: translateY(-4px);
        border-color: rgba(240, 180, 41, .55);
        box-shadow: 0 22px 38px -26px rgba(0, 33, 71, .45);
        text-decoration: none;
    }

    .acc-related .material-symbols-outlined {
        font-size: 26px;
        color: var(--acc-gold);
    }

    .acc-related strong {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: 'Cinzel', Georgia, serif;
        font-size: 16px;
        font-weight: 600;
        color: var(--acc-navy);
    }

    .acc-related strong .material-symbols-outlined {
        font-size: 16px;
        color: var(--acc-muted);
        transition: transform .25s var(--acc-ease);
    }

    .acc-related a:hover strong .material-symbols-outlined {
        transform: translateX(4px);
        color: var(--acc-gold);
    }

    .acc-related span.txt {
        font-size: 13.5px;
        line-height: 1.6;
        color: var(--acc-muted);
    }

    /* ------------------------------------------------------------------ cta */
    .acc-cta {
        position: relative;
        padding: 78px 0;
        overflow: hidden;
        background:
            linear-gradient(115deg, var(--acc-navy-deep) 0%, var(--acc-navy) 52%, #0a3161 100%);
    }

    .acc-cta::before {
        content: "";
        position: absolute;
        inset: 0;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='.06' stroke-width='1'%3E%3Cpath d='M28 0 56 28 28 56 0 28z'/%3E%3Cpath d='M28 18 38 28 28 38 18 28z'/%3E%3C/g%3E%3C/svg%3E");
    }

    .acc-cta__inner {
        position: relative;
        z-index: 1;
        text-align: center;
    }

    .acc-cta h2 {
        margin: 18px 0 0;
        font-family: 'Cinzel', Georgia, serif;
        font-size: clamp(27px, 3.8vw, 46px) !important;
        line-height: 1.16;
        color: #fff !important;
    }

    .acc-cta p {
        margin: 16px auto 0;
        max-width: 60ch;
        font-size: clamp(15px, 1.3vw, 17px);
        line-height: 1.75;
        color: rgba(255, 255, 255, .82);
    }

    .acc-cta__btns {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 14px;
        margin-top: 32px;
    }

    .acc-cta .acc-eyebrow {
        background: rgba(240, 180, 41, .18);
        color: var(--acc-gold);
    }

    /* -------------------------------------------------------------- responsive */
    @media (max-width: 900px) {
        .acc-intro {
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .acc-stats__grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .acc-offcampus {
            grid-template-columns: 1fr;
            padding: 28px;
        }
    }

    @media (max-width: 600px) {
        .acc-section {
            padding: 54px 0;
        }

        .acc-stats {
            padding-top: 34px;
        }

        .acc-stat {
            padding: 20px 10px;
        }

        .acc-halls {
            grid-template-columns: 1fr;
        }

        .acc-btn {
            width: 100%;
            justify-content: center;
        }

        .acc-hero__cta {
            flex-direction: column;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .acc * {
            transition-duration: .01ms !important;
        }
    }
    /* Icon-free numbering for essentials and amenities */
    .acc-essentials, .acc-amenities { counter-reset: accn; }
    .acc-card, .acc-amenity { counter-increment: accn; }
    .acc-num { display: block; margin-bottom: 14px; font-family: var(--vvu-title-font); font-size: 26px; font-weight: 600; line-height: 1; color: #1e3a8a; transition: color .3s ease; }
    .acc-num::before { content: counter(accn, decimal-leading-zero); }
    .acc-offcampus { grid-template-columns: 1fr !important; border-left: 3px solid #f59e0b; }
    .acc-num--row { flex: 0 0 auto; min-width: 36px; margin: 0; font-size: 24px; padding-top: 2px; }
    .acc-card:hover .acc-num, .acc-amenity:hover .acc-num { color: #b45309; }
    .dark .acc-num { color: #bfdbfe; }

    /* ==========================================================================
       Accommodation body (acx-). Hero and call to action keep their styles.
       ========================================================================== */
    .acx-band { padding: 88px 0; background: #fff; }
    .acx-band--soft { background: #f6f8fc; }
    .acx-shell { width: 100%; max-width: 1180px; margin: 0 auto; padding: 0 20px; }
    .acx-head { max-width: 680px; }
    .acx-head--center { margin: 0 auto 40px; text-align: center; }
    .acx-h2 { margin: 0 0 12px !important; font-size: 40px !important; line-height: 1.15 !important; color: #1e3a8a !important; }
    .acx-lede { margin: 0; font-size: 16.5px; line-height: 1.75; color: #5b6476; }

    .acx-btns { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 28px; }
    .acx-btn {
        display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; border-radius: 999px;
        font-size: 14.5px; font-weight: 600; text-decoration: none !important;
        transition: transform .2s ease, background .2s ease, border-color .2s ease;
    }
    .acx-btn:hover { transform: translateY(-2px); }
    .acx-btn--blue { background: #1e3a8a; color: #fff !important; box-shadow: 0 12px 22px -14px rgba(30, 58, 138, .9); }
    .acx-btn--line { background: #fff; border: 1px solid #d6deee; color: #1e3a8a !important; }
    .acx-btn--line:hover { border-color: #1e3a8a; }

    /* intro */
    .acx-intro { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 60px; align-items: center; }
    .acx-stats {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 30px; overflow: hidden;
        border-radius: 18px; background: linear-gradient(120deg, #1e3a8a, #2f56b8);
        box-shadow: 0 22px 40px -30px rgba(30, 58, 138, .9);
    }
    .acx-stat { padding: 18px 10px; text-align: center; }
    .acx-stat + .acx-stat { border-left: 1px solid rgba(255, 255, 255, .14); }
    .acx-stat b { display: block; font-family: var(--vvu-title-font) !important; font-size: 28px; font-weight: 500; line-height: 1.1; color: #fff; }
    .acx-stat em { display: block; margin-top: 4px; font-style: normal; font-size: 12.5px; line-height: 1.3; color: rgba(255, 255, 255, .78); }

    .acx-collage { position: relative; }
    .acx-collage.has-two { padding: 0 0 70px 0; }
    .acx-photo { margin: 0; overflow: hidden; border-radius: 24px; box-shadow: 0 30px 50px -34px rgba(15, 23, 42, .7); }
    .acx-photo img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .acx-photo--main { height: 400px; }
    .acx-collage.has-two .acx-photo--main { width: 86%; margin-left: auto; }
    .acx-photo--small {
        position: absolute; left: 0; bottom: 0; width: 48%; height: 210px;
        border: 6px solid #fff; border-radius: 22px;
    }

    /* halls */
    .acx-head-row { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 22px; margin-bottom: 34px; }
    .acx-filter { display: flex; flex-wrap: wrap; gap: 6px; padding: 5px; border-radius: 999px; background: #fff; border: 1px solid #e3e9f5; }
    .acx-filter button {
        display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border: 0; border-radius: 999px;
        background: transparent; font-size: 14px; font-weight: 600; color: #1e3a8a; cursor: pointer;
        transition: background .2s ease, color .2s ease;
    }
    .acx-filter button b { display: inline-flex; align-items: center; justify-content: center; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: #eef2fb; font-size: 12px; font-weight: 600; color: #1e3a8a; }
    .acx-filter button:hover { background: #f3f6fc; }
    .acx-filter button.is-on { background: #1e3a8a; color: #fff; }
    .acx-filter button.is-on b { background: rgba(255, 255, 255, .2); color: #fff; }

    .acx-halls { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
    .acx-hall {
        position: relative; isolation: isolate; overflow: hidden; display: flex; flex-direction: column; justify-content: flex-end;
        min-height: 400px; border-radius: 26px; background: #1e3a8a;
        box-shadow: 0 30px 50px -36px rgba(15, 23, 42, .8);
    }
    .acx-hall[hidden] { display: none; }
    .acx-hall img { position: absolute; inset: 0; z-index: -2; width: 100%; height: 100%; object-fit: cover; transition: transform .8s cubic-bezier(.16, .84, .44, 1); }
    .acx-hall::after { content: ""; position: absolute; inset: 0; z-index: -1; background: linear-gradient(180deg, rgba(10, 22, 60, 0) 35%, rgba(10, 22, 60, .55) 62%, rgba(10, 22, 60, .92) 100%); }
    .acx-hall:hover img { transform: scale(1.05); }
    .acx-hall-tag {
        position: absolute; top: 18px; left: 18px; padding: 7px 14px; border-radius: 999px;
        background: rgba(255, 255, 255, .92); font-size: 12.5px; font-weight: 600; color: #7a1a33;
    }
    .acx-hall-tag.is-male { color: #1e3a8a; }
    .acx-hall-body { padding: 26px 28px 26px; }
    .acx-hall-title { margin: 0 0 6px !important; font-size: 26px !important; line-height: 1.2 !important; color: #fff !important; }
    .acx-hall-text { margin: 0 0 14px; font-size: 15px; line-height: 1.6; color: rgba(255, 255, 255, .85) !important; }
    .acx-hall-place { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: rgba(255, 255, 255, .78); }
    .acx-hall-place::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #f0b429; }

    /* essentials */
    .acx-essentials { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .acx-ess { padding: 28px; border-radius: 20px; background: #fff; border: 1px solid #e8ecf4; box-shadow: 0 14px 28px -26px rgba(15, 23, 42, .55); }
    .acx-ess-num { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; font-family: var(--vvu-title-font) !important; font-size: 30px; line-height: 1; color: #1e3a8a; }
    .acx-ess-num::after { content: ""; width: 36px; height: 2px; border-radius: 2px; background: #f0b429; }
    .acx-ess-title { margin: 0 0 8px !important; font-size: 20px !important; color: #1e3a8a !important; }
    .acx-ess-text { margin: 0; font-size: 15px; line-height: 1.75; color: #5b6476; }

    /* amenities */
    .acx-amen {
        position: relative; isolation: isolate; overflow: hidden;
        display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 48px; align-items: center;
        padding: 52px; border-radius: 30px; background: linear-gradient(135deg, #1e3a8a 0%, #2f56b8 100%);
    }
    .acx-amen::before, .acx-amen::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; border: 1.5px solid #f0b429; opacity: .16; }
    .acx-amen::before { left: -120px; bottom: -140px; width: 320px; height: 320px; }
    .acx-amen::after  { left: -60px; bottom: -80px; width: 200px; height: 200px; }
    .acx-amen .acx-h2 { color: #fff !important; }
    .acx-amen .acx-lede { color: rgba(255, 255, 255, .82); }
    .acx-amen-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .acx-amen-item {
        display: flex; gap: 16px; align-items: flex-start; padding: 20px; border-radius: 18px;
        background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .16);
        transition: background .25s ease, transform .25s ease;
    }
    .acx-amen-item:hover { background: rgba(255, 255, 255, .16); transform: translateY(-3px); }
    .acx-amen-num { flex: none; font-family: var(--vvu-title-font) !important; font-size: 24px; line-height: 1.1; color: #f0b429; }
    .acx-amen-title { margin: 0 0 4px !important; font-size: 17px !important; line-height: 1.3 !important; color: #fff !important; }
    .acx-amen-text { margin: 0; font-size: 14px; line-height: 1.6; color: rgba(255, 255, 255, .78) !important; }

    /* off campus */
    .acx-off { max-width: 820px; margin: 0 auto; padding: 36px 40px; border-radius: 24px; background: #fff; border: 1px solid #e8ecf4; text-align: center; }

    /* related */
    .acx-related { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
    .acx-tile {
        --t: linear-gradient(135deg, #1e3a8a 0%, #3f6fd8 100%);
        position: relative; isolation: isolate; overflow: hidden; display: flex; flex-direction: column;
        min-height: 190px; padding: 24px; border-radius: 22px; background: var(--t);
        text-decoration: none !important; box-shadow: 0 18px 30px -26px rgba(15, 23, 42, .8);
        transition: transform .3s ease;
    }
    .acx-tile:nth-child(4n+2) { --t: linear-gradient(135deg, #07504e 0%, #1fae94 100%); }
    .acx-tile:nth-child(4n+3) { --t: linear-gradient(135deg, #3b1c7d 0%, #b0479f 100%); }
    .acx-tile:nth-child(4n+4) { --t: linear-gradient(135deg, #5c0f2a 0%, #d0514c 100%); }
    .acx-tile::before, .acx-tile::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; border: 1.5px solid #fff; opacity: .16; transition: transform .5s ease; }
    .acx-tile::before { top: -60px; right: -60px; width: 170px; height: 170px; }
    .acx-tile::after  { top: -28px; right: -28px; width: 100px; height: 100px; }
    .acx-tile:hover { transform: translateY(-5px); }
    .acx-tile:hover::before, .acx-tile:hover::after { transform: scale(1.12); }
    .acx-tile-title { margin: 0 0 6px !important; font-size: 20px !important; line-height: 1.25 !important; color: #fff !important; }
    .acx-tile-text { margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: rgba(255, 255, 255, .82) !important; }
    .acx-tile-go {
        align-self: flex-start; margin-top: auto; padding: 6px 14px; border-radius: 999px;
        background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .28);
        font-size: 13px; font-weight: 600; color: #fff;
    }

    .dark .acx-band { background: #111827; }
    .dark .acx-band--soft { background: #0b1220; }
    .dark .acx-h2 { color: #e2e8f0 !important; }
    .dark .acx-lede, .dark .acx-ess-text { color: #cbd5e1; }
    .dark .acx-ess, .dark .acx-off, .dark .acx-filter { background: #1f2937; border-color: #374151; }

    @media (max-width: 1023px) {
        .acx-intro, .acx-amen { grid-template-columns: 1fr; gap: 36px; }
        .acx-related { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .acx-band { padding: 60px 0; }
        .acx-h2 { font-size: 28px !important; }
        .acx-lede { font-size: 15.5px; }
        .acx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .acx-stat:nth-child(3) { border-left: 0; }
        .acx-stat:nth-child(n+3) { border-top: 1px solid rgba(255, 255, 255, .14); }
        .acx-photo--main { height: 280px; }
        .acx-collage.has-two { padding-bottom: 50px; }
        .acx-photo--small { height: 150px; }
        .acx-halls, .acx-essentials, .acx-amen-list, .acx-related { grid-template-columns: 1fr; }
        .acx-hall { min-height: 320px; border-radius: 22px; }
        .acx-hall-title { font-size: 22px !important; }
        .acx-amen { padding: 30px 20px; border-radius: 24px; }
        .acx-off { padding: 26px 20px; }
        .acx-filter { width: 100%; justify-content: space-between; }
        .acx-filter button { flex: 1 1 auto; justify-content: center; padding: 9px 10px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .acx-btn, .acx-hall img, .acx-amen-item, .acx-tile, .acx-tile::before, .acx-tile::after { transition: none !important; }
    }
</style>

<main class="acc">

    <!-- Hero Section (Core Values Design) -->
    <section class="vm-hx relative min-h-[65vh] flex items-center overflow-hidden bg-gray-900">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="<?php echo strip_tags($content['hero_image']); ?>"
                 alt="VVU Accommodation" class="w-full h-full object-cover animate-slow-zoom opacity-50">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>

        <div class="container relative z-10 py-24">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-3 px-10 py-4 mb-10 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-3 h-3 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-xl md:text-2xl font-black tracking-widest uppercase text-yellow-400">Student Life</span>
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

    <?php
    // Two photos for the intro collage: the intro image (or first hall), then
    // a different hall so the pair never repeats.
    $acx_imgs = [];
    if (!empty($content['intro_image'])) $acx_imgs[] = $content['intro_image'];
    foreach ($halls as $h) {
        if (!empty($h['image']) && !in_array($h['image'], $acx_imgs, true)) $acx_imgs[] = $h['image'];
        if (count($acx_imgs) >= 2) break;
    }
    $acx_has_both = $halls_male && $halls_female;
    $acx_n = fn($i) => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
    ?>

    <!-- =============================== INTRO =============================== -->
    <section class="acx-band">
        <div class="acx-shell acx-intro">
            <div class="acx-intro-text">
                <h2 class="acx-h2"><?php echo htmlspecialchars(strip_tags($content['intro_heading'])); ?></h2>
                <p class="acx-lede"><?php echo nl2br(htmlspecialchars(strip_tags($content['intro_text']))); ?></p>
                <div class="acx-stats">
                    <?php foreach ($stats as $s): ?>
                    <div class="acx-stat">
                        <b><?php echo htmlspecialchars((string) $s['value']); ?></b>
                        <em><?php echo htmlspecialchars($s['label']); ?></em>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="acx-btns">
                    <?php if ($halls): ?><a class="acx-btn acx-btn--blue" href="#halls">See the halls &darr;</a><?php endif; ?>
                    <?php if ($essentials): ?><a class="acx-btn acx-btn--line" href="#essentials">Housing essentials</a><?php endif; ?>
                </div>
            </div>
            <?php if ($acx_imgs): ?>
            <div class="acx-collage<?php echo count($acx_imgs) > 1 ? ' has-two' : ''; ?>">
                <figure class="acx-photo acx-photo--main">
                    <img src="<?php echo htmlspecialchars(vvu_thumb(strip_tags($acx_imgs[0]), 900, 700)); ?>" alt="Campus housing at Valley View University" loading="lazy" decoding="async">
                </figure>
                <?php if (count($acx_imgs) > 1): ?>
                <figure class="acx-photo acx-photo--small">
                    <img src="<?php echo htmlspecialchars(vvu_thumb(strip_tags($acx_imgs[1]), 600, 460)); ?>" alt="" loading="lazy" decoding="async">
                </figure>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- =============================== HALLS =============================== -->
    <?php if ($halls): ?>
    <section class="acx-band acx-band--soft" id="halls">
        <div class="acx-shell">
            <div class="acx-head-row">
                <div class="acx-head">
                    <h2 class="acx-h2">Where You&rsquo;ll Live</h2>
                    <p class="acx-lede">Separate halls of residence for men and women, each supervised by
                        resident staff and within walking distance of lecture halls, the library and the cafeteria.</p>
                </div>
                <?php if ($acx_has_both): ?>
                <div class="acx-filter" role="group" aria-label="Show halls">
                    <button type="button" class="is-on" data-acx-filter="all" aria-pressed="true">All halls <b><?php echo count($halls); ?></b></button>
                    <button type="button" data-acx-filter="female" aria-pressed="false">Women&rsquo;s <b><?php echo count($halls_female); ?></b></button>
                    <button type="button" data-acx-filter="male" aria-pressed="false">Men&rsquo;s <b><?php echo count($halls_male); ?></b></button>
                </div>
                <?php endif; ?>
            </div>

            <div class="acx-halls">
                <?php foreach (array_merge($halls_female, $halls_male) as $hall):
                    $is_male = $hall['type'] === 'male';
                ?>
                <article class="acx-hall" data-acx-type="<?php echo $is_male ? 'male' : 'female'; ?>">
                    <?php if (!empty($hall['image'])): ?>
                    <img src="<?php echo htmlspecialchars(vvu_thumb(strip_tags($hall['image']), 900, 640)); ?>"
                         alt="<?php echo htmlspecialchars(strip_tags($hall['title'])); ?>" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <div class="acx-hall-tag<?php echo $is_male ? ' is-male' : ''; ?>"><?php echo $is_male ? 'Men&rsquo;s residence' : 'Women&rsquo;s residence'; ?></div>
                    <div class="acx-hall-body">
                        <h3 class="acx-hall-title"><?php echo htmlspecialchars(strip_tags($hall['title'])); ?></h3>
                        <?php if (!empty($hall['description'])): ?>
                        <p class="acx-hall-text"><?php echo htmlspecialchars(strip_tags($hall['description'])); ?></p>
                        <?php endif; ?>
                        <div class="acx-hall-place">Main Campus, Oyibi</div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================ ESSENTIALS ============================ -->
    <?php if ($essentials): ?>
    <section class="acx-band" id="essentials">
        <div class="acx-shell">
            <div class="acx-head acx-head--center">
                <h2 class="acx-h2">What You Need to Know</h2>
                <p class="acx-lede">Room options, hall facilities, how to secure a place and the standards
                    every resident agrees to.</p>
            </div>
            <div class="acx-essentials">
                <?php foreach ($essentials as $i => $item): ?>
                <div class="acx-ess">
                    <div class="acx-ess-num" aria-hidden="true"><?php echo $acx_n($i); ?></div>
                    <h3 class="acx-ess-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                    <p class="acx-ess-text"><?php echo nl2br(htmlspecialchars(strip_tags($item['text']))); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================= AMENITIES ============================= -->
    <?php if ($features): ?>
    <section class="acx-band">
        <div class="acx-shell">
            <div class="acx-amen">
                <div class="acx-amen-head">
                    <h2 class="acx-h2">Facilities &amp; Amenities</h2>
                    <p class="acx-lede">Everything you need for a comfortable, secure and study-friendly stay on campus.</p>
                </div>
                <div class="acx-amen-list">
                    <?php foreach ($features as $i => $feature): ?>
                    <div class="acx-amen-item">
                        <div class="acx-amen-num" aria-hidden="true"><?php echo $acx_n($i); ?></div>
                        <div>
                            <h3 class="acx-amen-title"><?php echo htmlspecialchars(strip_tags($feature['title'])); ?></h3>
                            <?php if (!empty($feature['description'])): ?>
                            <p class="acx-amen-text"><?php echo htmlspecialchars(strip_tags($feature['description'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================ OFF CAMPUS ============================ -->
    <?php if (!empty($content['off_campus_text'])): ?>
    <section class="acx-band acx-band--soft">
        <div class="acx-shell">
            <div class="acx-off">
                <h2 class="acx-h2"><?php echo htmlspecialchars(strip_tags($content['off_campus_heading'])); ?></h2>
                <p class="acx-lede"><?php echo nl2br(htmlspecialchars(strip_tags($content['off_campus_text']))); ?></p>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================== RELATED ============================== -->
    <?php if ($related): ?>
    <section class="acx-band acx-band--soft">
        <div class="acx-shell">
            <div class="acx-head acx-head--center">
                <h2 class="acx-h2">Life Around Your Hall</h2>
            </div>
            <div class="acx-related">
                <?php foreach ($related as $r): ?>
                <a class="acx-tile" href="<?php echo htmlspecialchars($r['href']); ?>">
                    <h3 class="acx-tile-title"><?php echo htmlspecialchars($r['title']); ?></h3>
                    <p class="acx-tile-text"><?php echo htmlspecialchars($r['text']); ?></p>
                    <div class="acx-tile-go">Open &rarr;</div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($acx_has_both): ?>
    <script>
    (function () {
        var btns = document.querySelectorAll('[data-acx-filter]');
        var cards = document.querySelectorAll('.acx-hall');
        btns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var want = btn.getAttribute('data-acx-filter');
                btns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-on', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                cards.forEach(function (card) {
                    card.hidden = want !== 'all' && card.getAttribute('data-acx-type') !== want;
                });
            });
        });
    })();
    </script>
    <?php endif; ?>

    <!-- ================================ CTA ================================ -->
    <section class="acc-cta">
        <div class="acc-shell acc-cta__inner">
            <div class="vm-cx">
                <span class="vm-cx-kicker">Housing</span>
                <div class="vm-cx-title" role="heading" aria-level="2"><?php echo htmlspecialchars(strip_tags($content['cta_heading'] ?: 'Ready to Live on Campus?')); ?></div>
                <div class="vm-cx-rule" aria-hidden="true"></div>
                <p class="vm-cx-text" style="margin: 0 auto 30px; max-width: 600px; font-size: 16.5px; color: rgba(255,255,255,.82);"><?php echo htmlspecialchars(strip_tags($content['cta_text'] ?: 'Apply for a place in our residence halls, or contact the Housing Office with any questions.')); ?></p>
                <div class="vm-cx-actions">
                    <a class="vm-cx-btn vm-cx-btn--gold" href="https://admissions.vvu.edu.gh/">Apply for Housing <span class="vm-cx-arrow" aria-hidden="true">&rarr;</span></a>
                    <a class="vm-cx-btn vm-cx-btn--ghost" href="contact_us.php">Contact Housing Office</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
include 'includes/footer.php';
