<?php
$page_title = "Valley View University";
$active_page = "home";
require_once 'includes/db_connect.php';
require_once 'includes/slider_settings.php';
require_once 'includes/slider_buttons.php';

// Hero slider timing (admin-controlled, see Manage Homepage → Hero Sliders)
$slider_timing = vvu_slider_settings($pdo);
$slider_default_ms = $slider_timing['interval_seconds'] * 1000;

// Fetch CMS homepage content
$cms_content = [];
try {
    $stmt = $pdo->query("SELECT section, content, image FROM homepage_content");
    while ($row = $stmt->fetch()) {
        $cms_content[$row['section']] = $row;
    }
} catch (Exception $e) {
    // Table might not exist yet
}

// Helper function to get CMS content
function getCMSContent($section, $default = '') {
    global $cms_content;
    return isset($cms_content[$section]) ? $cms_content[$section]['content'] : $default;
}

function getCMSImage($section, $default = '') {
    global $cms_content;
    return isset($cms_content[$section]) ? $cms_content[$section]['image'] : $default;
}

// Fetch homepage content from database
$sliders = $pdo->query("SELECT * FROM homepage_sliders WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$discover_cards = $pdo->query("SELECT * FROM homepage_discover_cards WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$programs = $pdo->query("SELECT * FROM homepage_programs WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$gallery = $pdo->query("SELECT * FROM homepage_gallery WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$news = $pdo->query("SELECT * FROM homepage_news WHERE is_active=1 ORDER BY display_order ASC LIMIT 4")->fetchAll();
$video = $pdo->query("SELECT * FROM homepage_video WHERE is_active=1 LIMIT 1")->fetch();

// Stats Banner & Study Options
$stats_banner = $pdo->query("SELECT * FROM homepage_stats_banner WHERE is_active=1 LIMIT 1")->fetch();
$stats_items = $pdo->query("SELECT * FROM homepage_stats_items WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();
$study_options = $pdo->query("SELECT * FROM homepage_study_options WHERE is_active=1 ORDER BY display_order ASC")->fetchAll();

// Fetch section titles
$sections_data = $pdo->query("SELECT * FROM homepage_sections WHERE is_active=1")->fetchAll(PDO::FETCH_ASSOC);
$sections = [];
foreach ($sections_data as $sec) {
    $sections[$sec['section_key']] = $sec;
}

include 'includes/header.php';
?>

<!-- SLIDER -->
<section class="home-slider-section">
    <div id="myCarousel" class="carousel" data-ride="carousel"
         data-interval="<?php echo $slider_timing['autoplay'] ? (int)$slider_default_ms : 'false'; ?>"
         data-pause="<?php echo $slider_timing['pause_on_hover'] ? 'hover' : 'false'; ?>"
         data-wrap="true">
        <!-- Wrapper for slides -->
        <div class="carousel-inner">
            <?php 
            $first = true;
            foreach ($sliders as $slider):
                // Check if this slider has content (title, description, or buttons)
                $hasTitle = !empty(trim($slider['title']));
                $hasDescription = !empty(trim($slider['description']));
                $buttons = vvu_slide_button_config($slider);
                $hasButtons = !empty($buttons['buttons']);
                // Buttons only belong in the caption when the editor asked for
                // them to sit with the text; every other placement puts them in
                // their own layer over the slide.
                $buttonsInCaption = $hasButtons && $buttons['position'] === 'inherit';
                $hasCaption = $hasTitle || $hasDescription || $buttonsInCaption;
                $hasContent = $hasTitle || $hasDescription || $hasButtons;
            ?>
            <div class="item <?php echo $first ? 'active' : ''; ?><?php echo !$hasContent ? ' no-overlay' : ''; ?> pos-<?php echo strip_tags(!empty($slider['content_position']) ? $slider['content_position'] : 'middle-center'); ?>"
                 <?php if ($slider_timing['autoplay'] && !empty($slider['slide_interval'])): ?>data-interval="<?php echo (int)$slider['slide_interval'] * 1000; ?>"<?php endif; ?>>
                <img src="<?php echo htmlspecialchars(vvu_img_src(strip_tags($slider['image_url']), 1920)); ?>" alt="">
                <?php if ($hasCaption): ?>
                <div class="carousel-caption slider-con">
                    <?php if ($hasTitle): ?>
                    <h2><?php echo strip_tags($slider['title']); ?> <?php if ($slider['highlight_text']): ?><span><?php echo strip_tags($slider['highlight_text']); ?></span><?php endif; ?></h2>
                    <?php endif; ?>
                    
                    <?php if ($hasDescription): ?>
                    <p><?php echo $slider['description']; ?></p>
                    <?php endif; ?>
                    
                    <?php if ($buttonsInCaption) echo vvu_slide_buttons_group_html($buttons); ?>
                </div>
                <?php endif; ?>

                <?php if ($hasButtons && !$buttonsInCaption) echo vvu_slide_buttons_html($buttons); ?>
            </div>
            <?php 
            $first = false;
            endforeach; 
            ?>
        </div>

        <!-- Left and right controls -->
        <a class="left carousel-control" href="#myCarousel" data-slide="prev">
            <i class="fa fa-chevron-left slider-arr"></i>
        </a>
        <a class="right carousel-control" href="#myCarousel" data-slide="next">
            <i class="fa fa-chevron-right slider-arr"></i>
        </a>
    </div>
</section>

<!-- QUICK LINKS (under the banner): three small cards, a swipeable stack on phones -->
<?php
// Edited in the admin panel: Homepage Content → Banner Cards.
require_once 'includes/homepage_cards.php';
require_once 'includes/image_helper.php';
$hp_quick = vvu_deck_cards($pdo);
?>
<?php if ($hp_quick): ?>
<style>
.hp-deck { background: #f1f4f9; padding: 66px 0 48px; overflow: hidden; }
.hp-deck-stage { display: grid; grid-template-columns: repeat(<?php echo min(3, count($hp_quick)); ?>, minmax(0, 408px)); justify-content: center; gap: 46px 26px; }

.hp-card {
    position: relative; display: block; isolation: isolate; height: 208px; border-radius: 18px;
    text-decoration: none !important; transition: transform .35s ease, box-shadow .35s ease;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .06), 0 10px 24px -12px rgba(15, 23, 42, .28);
}
.hp-card:focus-visible { outline: 3px solid #1e3a8a; outline-offset: 3px; }
.hp-card-body { position: relative; z-index: 2; display: flex; flex-direction: column; justify-content: space-between; align-items: flex-start; width: 62%; height: 100%; padding: 30px 0 28px 30px; }
.hp-card-title { font-family: var(--vvu-title-font) !important; font-size: 23px; font-weight: 600; line-height: 1.28; overflow-wrap: break-word; }
.hp-card-title span { display: block; font: inherit !important; }
.hp-card-go { display: flex; align-items: center; gap: 10px; font-size: 12px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; }
.hp-card-dot { display: grid; place-items: center; flex: none; width: 31px; height: 31px; border-radius: 50%; transition: transform .35s ease; }
.hp-card-dot svg { display: block; width: 11px; height: 11px; }
/* the student steps out of the card: the head rises above its top edge */
.hp-card-img { position: absolute; z-index: 1; right: 0; bottom: 0; width: 50% !important; height: calc(100% + 26px) !important; max-width: none !important; border-radius: 0 0 18px 0; object-fit: cover; object-position: 50% 0; pointer-events: none; transform-origin: 100% 100%; transition: transform .5s ease; }
/* an ordinary photo melts into the card colour; a cut-out stands free */
.hp-card-img.is-photo { width: 58% !important; height: 100% !important; border-radius: 0 18px 18px 0; object-position: 50% 30%; -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 55%); mask-image: linear-gradient(90deg, transparent 0, #000 55%); }

/* colours come from vvu_deck_styles() */
.hp-card { background: var(--c-bg); }
.hp-card .t1, .hp-card .hp-card-go { color: var(--c-title) !important; }
.hp-card .t2 { color: var(--c-second) !important; }
.hp-card .hp-card-dot { background: var(--c-dot); color: var(--c-arrow) !important; }

/* a little effect: a soft disc and ring behind the student, a light shadow
   around the cut-out, and one sweep of light when the card is pointed at */
.hp-card-fx { position: absolute; inset: 0; z-index: 0; overflow: hidden; border-radius: inherit; pointer-events: none; }
.hp-card-fx i { position: absolute; right: 25%; top: 56%; width: 168px; height: 168px; margin: -84px -84px 0 0; border-radius: 50%; background: var(--c-second); opacity: .13; transition: transform .6s ease; }
.hp-card-fx i + i { width: 232px; height: 232px; margin: -116px -116px 0 0; background: none; border: 1.5px solid var(--c-second); opacity: .24; }
.hp-card-fx::after { content: ""; position: absolute; top: 0; bottom: 0; left: -45%; width: 32%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .16), transparent); transform: skewX(-18deg); }
.hp-card-img:not(.is-photo) { filter: drop-shadow(-4px -2px 6px rgba(15, 23, 42, .2)); }

.hp-deck-nav { display: none; }
@media (hover: hover) {
    .hp-card:hover .hp-card-fx i { transform: scale(1.07); }
    .hp-card:hover .hp-card-fx::after { left: 115%; transition: left .9s ease; }
    .hp-deck:not(.is-stack) .hp-card:hover { transform: translateY(-4px); box-shadow: 0 2px 4px rgba(15, 23, 42, .06), 0 20px 34px -14px rgba(15, 23, 42, .36); }
    .hp-card:hover .hp-card-img { transform: scale(1.05); }
    .hp-card:hover .hp-card-dot { transform: rotate(45deg); }
}
/* narrow cards: a little smaller, and the picture keeps clear of the title */
@media (max-width: 1199px) and (min-width: 992px), (max-width: 480px) {
    .hp-card { height: 188px; }
    .hp-card-title { font-size: 19px; }
    .hp-card-body { padding: 24px 0 22px 22px; }
    .hp-card-img:not(.is-photo) { width: 45% !important; object-position: 10% 0; }
}
@media (max-width: 991px) { .hp-deck { padding: 44px 0 28px; } .hp-deck-stage { grid-template-columns: minmax(0, 420px); gap: 16px; } }

/* phones and tablets: the cards become a stack to swipe through */
.hp-deck.is-stack .hp-deck-stage { padding: 14px 12px 0 0; }
.hp-deck.is-stack .hp-card { grid-area: 1 / 1; touch-action: pan-y; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; transform-origin: 50% 100%; clip-path: inset(-40px -60px -60px round 18px); transition: transform .5s cubic-bezier(.22, .9, .3, 1), clip-path .4s ease; }
/* only the top card's student stands out */
.hp-deck.is-stack .hp-card[data-pos="1"], .hp-deck.is-stack .hp-card[data-pos="2"] { clip-path: inset(0 round 18px); }
.hp-deck.is-stack .hp-card[data-pos="1"] { transform: translate3d(7px, -8px, 0) rotate(1.5deg) scale(.98); }
.hp-deck.is-stack .hp-card[data-pos="2"] { transform: translate3d(13px, -15px, 0) rotate(3deg) scale(.96); }
.hp-deck.is-stack .hp-card.is-drag { transition: none; }
.hp-deck.is-stack .hp-card.is-out { z-index: 99 !important; transition: transform .32s cubic-bezier(.4, 0, .7, .4); }
.hp-deck.is-stack .hp-deck-nav { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 18px; }
.hp-deck-step { width: 38px; height: 38px; padding: 0; border: 1px solid #cbd5e1; border-radius: 50%; background: #fff; color: #1e3a8a; font-size: 16px; line-height: 1; cursor: pointer; }
.hp-deck-step:focus-visible { outline: 2px solid #1e3a8a; outline-offset: 3px; }
.hp-deck-hint { font-size: 13px; font-weight: 400; color: #64748b !important; }
@media (prefers-reduced-motion: reduce) { .hp-deck * { transition: none !important; } .hp-card-fx::after { display: none; } }
</style>

<section class="hp-deck" id="hpDeck" aria-label="Quick links">
    <div class="container">
        <div class="hp-deck-stage">
            <?php foreach ($hp_quick as $q):
                $q_style = vvu_deck_style($q['style']);
                $q_link  = trim($q['link_url']) !== '' ? $q['link_url'] : ($vvu_apply_url ?? 'apply.php');
                [$q_t1, $q_t2] = vvu_deck_title_lines($q['title']);
            ?>
            <a class="hp-card" style="--c-bg:<?php echo $q_style['background']; ?>;--c-title:<?php echo $q_style['title']; ?>;--c-second:<?php echo $q_style['second']; ?>;--c-dot:<?php echo $q_style['dot']; ?>;--c-arrow:<?php echo $q_style['arrow']; ?>" draggable="false" href="<?php echo htmlspecialchars(vvu_url($q_link)); ?>">
                <div class="hp-card-fx" aria-hidden="true"><i></i><i></i></div>
                <img class="hp-card-img<?php echo $q['is_cutout'] ? '' : ' is-photo'; ?>" src="<?php echo htmlspecialchars(vvu_img_src($q['image_url'], 800)); ?>" alt="" loading="eager" decoding="sync" draggable="false">
                <div class="hp-card-body">
                    <div class="hp-card-title" role="heading" aria-level="2"><span class="t1"><?php echo htmlspecialchars($q_t1); ?></span> <?php if ($q_t2 !== ''): ?><span class="t2"><?php echo htmlspecialchars($q_t2); ?></span><?php endif; ?></div>
                    <div class="hp-card-go">
                        <div class="hp-card-dot" aria-hidden="true"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 10 10 2M3.5 2H10v6.5"/></svg></div>
                        <?php echo htmlspecialchars($q['button_text']); ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="hp-deck-nav">
            <button type="button" class="hp-deck-step" data-step="-1" aria-label="Previous card">&larr;</button>
            <span class="hp-deck-hint">Swipe the cards</span>
            <button type="button" class="hp-deck-step" data-step="1" aria-label="Next card">&rarr;</button>
        </div>
    </div>
</section>
<script>
(function () {
    var deck = document.getElementById('hpDeck');
    if (!deck || !window.PointerEvent) return;
    var stage = deck.querySelector('.hp-deck-stage');
    var cards = [].slice.call(stage.querySelectorAll('.hp-card'));
    if (cards.length < 2) return;
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var small = window.matchMedia('(max-width: 991px)');
    var order = cards.map(function (c, i) { return i; });   // order[0] is the top card
    var stacked = false, busy = false, start = null, dragged = false;

    function lay() {
        order.forEach(function (n, pos) {
            cards[n].dataset.pos = Math.min(pos, 2);         // deeper cards hide behind the third
            cards[n].style.zIndex = stacked ? cards.length - pos : '';
            cards[n].inert = stacked && pos !== 0;
        });
    }
    function setMode() {
        stacked = small.matches;
        deck.classList.toggle('is-stack', stacked);
        cards.forEach(function (c) { c.style.transform = ''; c.classList.remove('is-drag', 'is-out'); });
        start = null;
        lay();
    }
    function off(card, dir) {
        card.style.transform = 'translate3d(' + dir * stage.offsetWidth * .95 + 'px, 8px, 0) rotate(' + dir * 12 + 'deg)';
    }
    // Throw the top card aside, then slide it in at the bottom of the stack.
    function next(dir) {
        if (busy) return;
        var card = cards[order[0]];
        if (still) { card.style.transform = ''; order.push(order.shift()); lay(); return; }
        busy = true;
        card.classList.add('is-out');
        off(card, dir);
        setTimeout(function () {
            card.classList.remove('is-out');
            order.push(order.shift()); lay();
            card.style.transform = '';
            setTimeout(function () { busy = false; }, 220);
        }, 300);
    }
    // Pull the bottom card out and lay it on top.
    function prev() {
        if (busy) return;
        var card = cards[order[order.length - 1]];
        if (still) { order.unshift(order.pop()); lay(); return; }
        busy = true;
        off(card, -1);
        setTimeout(function () {
            order.unshift(order.pop()); lay();
            card.style.transform = '';
            setTimeout(function () { busy = false; }, 350);
        }, 320);
    }

    stage.addEventListener('pointerdown', function (e) {
        dragged = false;
        var card = e.target.closest('.hp-card');
        if (!stacked || busy || e.button || card !== cards[order[0]]) return;
        start = { x: e.clientX, y: e.clientY, t: e.timeStamp, id: e.pointerId, card: card };
    });
    stage.addEventListener('pointermove', function (e) {
        if (!start || e.pointerId !== start.id) return;
        var dx = e.clientX - start.x, dy = e.clientY - start.y;
        if (!dragged) {
            if (Math.abs(dx) < 7 || Math.abs(dx) < Math.abs(dy)) return;
            dragged = true;
            stage.setPointerCapture(e.pointerId);
            start.card.classList.add('is-drag');
        }
        start.card.style.transform = 'translate3d(' + dx + 'px,0,0) rotate(' + dx * .03 + 'deg)';
    });
    function release(e) {
        if (!start || e.pointerId !== start.id) return;
        var s = start, dx = e.clientX - s.x; start = null;
        if (!dragged) return;
        s.card.classList.remove('is-drag');
        var quick = Math.abs(dx) > 25 && Math.abs(dx) / Math.max(1, e.timeStamp - s.t) > .4;
        if (e.type === 'pointerup' && (Math.abs(dx) > 80 || quick)) next(dx < 0 ? -1 : 1);
        else s.card.style.transform = '';
    }
    stage.addEventListener('pointerup', release);
    stage.addEventListener('pointercancel', release);
    // A swipe must not open the card's link.
    stage.addEventListener('click', function (e) { if (dragged) { e.preventDefault(); e.stopPropagation(); dragged = false; } }, true);
    stage.addEventListener('dragstart', function (e) { e.preventDefault(); });
    deck.querySelectorAll('.hp-deck-step').forEach(function (b) {
        b.addEventListener('click', function () { b.dataset.step === '1' ? next(-1) : prev(); });
    });
    small.addEventListener('change', setMode);
    setMode();

    // Desktop: the cards start as a stack and are dealt out into the row once.
    if (!still && !stacked && 'IntersectionObserver' in window && stage.animate) {
        var mid = stage.offsetWidth / 2;
        var deal = cards.map(function (c, i) {
            var x = mid - (c.offsetLeft - stage.offsetLeft + c.offsetWidth / 2);
            c.style.zIndex = cards.length - i;
            var a = c.animate([
                { transform: 'translate(' + x + 'px, 0) rotate(' + (i - 1) * 4 + 'deg)' },
                { transform: 'none' }
            ], { duration: 800, delay: 120 + i * 70, easing: 'cubic-bezier(.22, .9, .3, 1)', fill: 'backwards' });
            a.pause();
            a.onfinish = function () { if (!stacked) c.style.zIndex = ''; };
            return a;
        });
        var io = new IntersectionObserver(function (en) {
            if (!en[0].isIntersecting) return;
            io.disconnect();
            deal.forEach(function (a) { a.play(); });
        }, { threshold: .4 });
        io.observe(stage);
    }
})();
</script>
<?php endif; ?>

<!-- DISCOVER MORE -->
<?php
// Fallback line under each discover card title, picked by keyword. Only used
// until discover_card_descriptions.sql adds the editable description column.
function vvuDiscoverTagline($title) {
    $map = [
        'admission' => 'Entry requirements and how to apply',
        'academic'  => 'Schools, faculties and programmes',
        'student'   => 'Clubs, halls and campus community',
        'research'  => 'Projects, publications and units',
        'faculty'   => 'Find lecturers and staff contacts',
        'library'   => 'Books, journals and e-resources',
        'campus'    => 'Our grounds, halls and facilities',
        'facilit'   => 'Our grounds, halls and facilities',
        'event'     => "What's happening around VVU",
        'news'      => "What's happening around VVU",
        'sport'     => 'Teams, fitness and recreation',
        'alumni'    => 'Stay connected with VVU',
        'contact'   => 'Get in touch with the university',
    ];
    $t = strtolower($title);
    foreach ($map as $needle => $text) {
        if (strpos($t, $needle) !== false) return $text;
    }
    return '';
}

// Section titles are stored with markup ("Discover <span>More</span>");
// the new headings show them as plain text in one style.
function vvuSectionTitle($sections, $key, $default) {
    return isset($sections[$key]) ? trim(strip_tags($sections[$key]['section_title'])) : $default;
}
function vvuSectionSubtitle($sections, $key, $default) {
    return isset($sections[$key]) ? trim(strip_tags($sections[$key]['section_subtitle'])) : $default;
}
?>

<style>
/* ==========================================================================
   Homepage sections, in the style of the About pages (Mission & Vision etc.)
   Palette: navy #1e3a8a / #172554, gold #fbbf24 / #f59e0b, greys.
   Headings are divs with role="heading" given the site's title font
   (Cinzel). The universal `*` rule in custom-fixes.css sets the body font
   on every element, and the legacy theme paints every <span> grey, so
   spans get explicit colours below.
   ========================================================================== */
.hp-heading, .hp-glance-title {
    font-family: var(--vvu-title-font);
    font-weight: var(--vvu-title-weight);
    letter-spacing: normal;
}
.hp-section { padding: 88px 0; }
.hp-section--white { background: #fff; }
.hp-section--tint { background: #f5f7fb; }

.hp-head { max-width: 820px; margin: 0 auto 52px; text-align: center; }
.hp-kicker {
    display: inline-flex; align-items: center; gap: 8px; margin-bottom: 14px;
    font-size: 14px; font-weight: 700; letter-spacing: .28em;
    text-transform: uppercase; color: #b45309;
}
.hp-kicker .fa { letter-spacing: 0; color: inherit; }
.hp-heading { color: #1e3a8a; font-size: clamp(28px, 3.5vw, 42px); line-height: 1.15; }
.hp-heading::after {
    content: ""; display: block; width: 56px; height: 4px; border-radius: 4px;
    background: #fbbf24; margin: 20px auto 0;
}
.hp-lead { margin: 20px 0 0; color: #4b5563; font-size: 19px; line-height: 1.65; font-weight: 400; }


/* ── Discover More: wide gradient banners, two to a row. The photo sits on
   the right behind a flowing curved edge; a picture with a see-through
   background stands free instead. Colours: vvu_discover_style(). ── */
.vvu-discover { background: #fff; }
.vvu-discover-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; max-width: 1120px; margin: 0 auto; }
.vvu-dcard {
    position: relative; display: block; height: 168px; border-radius: 18px; isolation: isolate;
    background: var(--c-grad); text-decoration: none !important;
    box-shadow: 0 10px 20px -16px rgba(15, 23, 42, .4);
    transform: translateY(30px); opacity: 0;
    transition: transform .55s cubic-bezier(.2, .7, .3, 1), opacity .55s ease, box-shadow .35s ease;
}
.vvu-dcard.is-visible { opacity: 1; transform: none; transition-delay: var(--d, 0ms); }
/* one faint ring */
.vvu-dcard-deco { position: absolute; inset: 0; z-index: -2; width: 100%; height: 100%; border-radius: inherit; color: #fff !important; }
.vvu-dcard-edge, .vvu-dcard-photo { position: absolute; z-index: -1; top: 0; right: 0; bottom: 0; width: 44%; overflow: hidden; border-radius: 0 18px 18px 0; clip-path: polygon(15% 0, 100% 0, 100% 100%, 0 100%); }
.vvu-dcard-edge { width: calc(44% + 4px); background: #fff; opacity: .35; }
.vvu-dcard-photo img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: var(--px, 50%) var(--py, 50%); transform-origin: var(--px, 50%) var(--py, 50%); scale: var(--pz, 1); transition: scale .9s cubic-bezier(.2, .7, .3, 1); }
/* cut-out: size and position come from the admin panel; it may rise a little
   above the banner but never spills out of the sides */
.vvu-dcard-cut { position: absolute; z-index: -1; inset: 0; clip-path: inset(-26px 0 0 0 round 0 0 18px 18px); }
.vvu-dcard-cut img { position: absolute; right: 18px; bottom: 0; width: 42%; height: calc(100% + 22px); max-width: none; object-fit: contain; object-position: 50% 100%; transform-origin: 50% 100%; translate: var(--px, 0%) var(--py, 0%); scale: var(--pz, 1); transition: scale .5s ease; }
.vvu-dcard-body { display: flex; flex-direction: column; justify-content: center; align-items: flex-start; width: 56%; height: 100%; padding: 0 8px 0 28px; }
.vvu-dcard-text { margin: 0 0 4px; font-size: 13px; font-weight: 400; line-height: 1.45; color: var(--c-title); opacity: .9; }
.vvu-dcard-title { font-family: var(--vvu-title-font) !important; font-size: 21px; font-weight: 600; line-height: 1.2; color: var(--c-title); }
.vvu-dcard-btn { margin-top: 14px; padding: 7px 21px; border-radius: 999px; background: var(--c-pill); color: var(--c-title); font-size: 12.5px; font-weight: 600; line-height: 1.4; transition: background .3s ease, color .3s ease; }
.vvu-dcard-btn i { display: inline-block; margin-left: 6px; font-style: normal; color: inherit; transition: transform .3s ease; }

.vvu-dcard:focus-visible { outline: 3px solid #f59e0b; outline-offset: 4px; }
@media (hover: hover) {
    .vvu-dcard:hover { transform: translateY(-2px); transition-delay: 0ms; box-shadow: 0 14px 24px -16px rgba(15, 23, 42, .45); }
    .vvu-dcard:hover .vvu-dcard-photo img { scale: calc(var(--pz, 1) * 1.02); }
    .vvu-dcard:hover .vvu-dcard-cut img { scale: calc(var(--pz, 1) * 1.02); }
    .vvu-dcard:hover .vvu-dcard-btn { background: var(--c-dot); color: var(--c-arrow); }
    .vvu-dcard:hover .vvu-dcard-btn i { transform: translateX(4px); }
}
@media (max-width: 1199px) {
    .vvu-dcard { height: 154px; }
    .vvu-dcard-body { padding-left: 22px; }
    .vvu-dcard-title { font-size: 18px; }
    .vvu-dcard-text { font-size: 12.5px; }
    .vvu-dcard-btn { margin-top: 12px; padding: 6px 18px; font-size: 12px; }
}
@media (max-width: 860px) { .vvu-discover-grid { grid-template-columns: minmax(0, 520px); justify-content: center; gap: 18px; } }
@media (max-width: 480px) {
    .vvu-dcard { height: 138px; border-radius: 16px; }
    .vvu-dcard-photo, .vvu-dcard-edge { border-radius: 0 16px 16px 0; }
    .vvu-dcard-body { width: 56%; padding-left: 18px; }
    .vvu-dcard-title { font-size: 16px; }
    .vvu-dcard-text { font-size: 12px; line-height: 1.35; }
    .vvu-dcard-btn { margin-top: 10px; padding: 6px 16px; font-size: 12px; }
}
/* ── VVU at a glance (stats): original centred layout with white stat
   cards, on the navy gradient ── */
.vvu-stats-banner {
    position: relative;
    background-color: #1e3a8a;
    background-size: cover;
    background-position: center;
    padding: 60px 0 50px;
    overflow: hidden;
}
.vvu-stats-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(120deg, rgba(29, 78, 216, .92) 0%, rgba(30, 58, 138, .94) 55%, rgba(23, 37, 84, .97) 100%);
}
.vvu-stats-inner {
    position: relative;
    z-index: 2;
    text-align: center;
}
.vvu-stats-banner .hp-kicker { color: #fbbf24; }
.hp-glance-title { color: #fff; font-size: clamp(26px, 3vw, 38px); line-height: 1.2; }
.hp-glance-title::after {
    content: ""; display: block; width: 56px; height: 4px; border-radius: 4px;
    background: #fbbf24; margin: 20px auto 0;
}
.vvu-stats-text {
    color: rgba(255, 255, 255, .86);
    font-size: 1.8rem;
    line-height: 1.5;
    text-align: center;
    max-width: 1050px;
    margin: 22px auto 50px;
    font-weight: 500;
}
.vvu-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    max-width: 1100px;
    margin: 0 auto;
    text-align: left;
}
.vvu-stat-card {
    background: #fff;
    border-radius: 10px;
    padding: 22px 24px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: transform 0.3s;
}
.vvu-stat-card:hover {
    transform: translateY(-4px);
}
.vvu-stat-label {
    font-size: 1.2rem;
    font-weight: 600;
    color: #555;
    text-transform: capitalize;
}
.vvu-stat-value {
    font-size: 4rem;
    font-weight: 900;
    color: #1e3a8a;
    line-height: 1;
}

/* ── Study options: a coloured back panel shows along the left and bottom
   of a white card that sits over it, with its top-left corner cut on a
   slant. ── */
.vvu-study-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 32px;
    max-width: 1200px;
    margin: 0 auto;
}
.vvu-study-card {
    position: relative;
    padding: 0 0 18px 44px;
}
.vvu-study-back {
    position: absolute;
    left: 0; right: 18px; top: 34px; bottom: 0;
    border-radius: 24px;
    background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 60%, #172554 100%);
    box-shadow: 0 22px 40px -26px rgba(23, 37, 84, .7);
}
.vvu-study-card:nth-child(even) .vvu-study-back {
    background: linear-gradient(135deg, #fcd34d 0%, #fbbf24 45%, #f59e0b 100%);
    box-shadow: 0 22px 40px -26px rgba(180, 83, 9, .6);
}
/* drop-shadow (not box-shadow) so the shadow follows the slanted corner */
.vvu-study-front {
    position: relative; z-index: 2;
    padding: 34px 40px 32px;
    text-align: center;
    background: #fff;
    border-radius: 24px;
    clip-path: polygon(64px 0, 100% 0, 100% 100%, 0 100%, 0 64px);
}
.vvu-study-card { filter: drop-shadow(0 18px 26px rgba(15, 23, 42, .14)); }

.vvu-study-title {
    margin: 0 0 16px;
    color: #1e3a8a;
    font-size: 1.9rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    line-height: 1.2;
}
.vvu-study-desc {
    font-size: 1.35rem;
    color: #444;
    line-height: 1.7;
    margin: 0 0 24px;
}
.vvu-study-btns {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: center;
}
.vvu-study-btn {
    padding: 12px 24px;
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: 0.03em;
    text-decoration: none;
    border-radius: 999px;
    transition: all 0.3s;
    display: inline-block;
}
.vvu-study-btn-outline {
    background: transparent;
    border: 2px solid #1e3a8a;
    color: #1e3a8a;
}
.vvu-study-btn-outline:hover {
    background: #1e3a8a;
    color: #fff !important;
}
.vvu-study-btn-filled {
    background: #1e3a8a;
    color: #fff;
    border: 2px solid #1e3a8a;
}
.vvu-study-btn-filled:hover {
    opacity: 0.85;
    transform: translateY(-2px);
    color: #fff;
}

/* ── Popular programs: compact split cards of one fixed size. The photo
   panel (about 8:9, the cropper's programme shape) always fills its space,
   so the card never grows; it carries a small level chip. On the right:
   title + rating pill, a one-line description, the faculty, and the
   Learn More / View Details / Apply buttons. ── */
.hp-progs {
    display: grid;
    grid-template-columns: minmax(0, 480px) minmax(0, 1fr) minmax(0, 480px);
    gap: 18px 24px;
}
.hp-prog--left  { grid-column: 1; grid-row: var(--row); }
.hp-prog--right { grid-column: 3; grid-row: var(--row); }

/* Centre column: line, a dot per row, and the sticky programme-count hub */
.hp-progs-mid { grid-column: 2; position: relative; display: flex; justify-content: center; min-width: 0; }
.hp-progs-line {
    position: absolute; top: 0; bottom: 0; left: 50%; width: 2px; transform: translateX(-50%);
    border-radius: 2px; background: linear-gradient(180deg, rgba(30, 58, 138, .15) 0%, #1e3a8a 30%, #f59e0b 100%);
}
.hp-progs-dots {
    position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: space-around;
    align-items: center; pointer-events: none;
}
.hp-progs-dots span {
    width: 14px; height: 14px; border-radius: 50%; background: #fbbf24;
    border: 3px solid #fff; box-shadow: 0 0 0 2px #1e3a8a;
}
/* "Not sure what to study?" help card, sticky in the centre column */
.hp-progs-hub {
    position: sticky; top: 140px; align-self: flex-start; z-index: 1; margin-top: 40px;
    width: 100%; max-width: 210px; padding: 22px 18px 18px; text-align: center;
    display: flex; flex-direction: column; align-items: center;
    background: #fff; border: 1px solid #e8edf5; border-radius: 18px;
    box-shadow: 0 18px 36px -22px rgba(23, 37, 84, .45);
}
/* Navy cap along the top edge */
.hp-progs-hub::before {
    content: ""; position: absolute; left: 18px; right: 18px; top: -1px; height: 4px;
    border-radius: 0 0 4px 4px; background: #1e3a8a;
}
.hp-progs-hub-icon {
    display: inline-flex; align-items: center; justify-content: center;
    width: 48px; height: 48px; border-radius: 50%; background: #1e3a8a;
}
.hp-progs-hub-icon .material-symbols-outlined {
    font-size: 26px; color: #fbbf24;
    font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24;
}
.hp-progs-hub-title { margin-top: 12px; color: #1e3a8a; font-size: 15px; font-weight: 700; line-height: 1.3; }
.hp-progs-hub-text { margin: 6px 0 0; color: #6b7280; font-size: 12.5px; line-height: 1.5; }
.hp-progs-hub-btn {
    display: block; width: 100%; margin-top: 14px; padding: 9px 12px; border-radius: 10px;
    background: #1e3a8a; color: #fff !important; font-size: 12.5px; font-weight: 700;
    text-decoration: none !important; transition: background-color .25s ease;
}
.hp-progs-hub-btn:hover { background: #172554; }
.hp-progs-hub-link {
    display: inline-flex; align-items: center; gap: 5px; margin-top: 10px;
    color: #b45309 !important; font-size: 12px; font-weight: 700; text-decoration: none !important;
}
.hp-progs-hub-link .fa { color: inherit; transition: transform .25s ease; }
.hp-progs-hub-link:hover .fa { transform: translateX(3px); }
/* Narrower desktops (1101-1279px, e.g. 1920px screens at 150% scaling):
   a slimmer centre column and a compact hub, so the help card stays visible.
   The cards get a little narrower, so their footer may wrap to two lines. */
@media (min-width: 1101px) and (max-width: 1279px) {
    .hp-progs { grid-template-columns: minmax(0, 1fr) 170px minmax(0, 1fr); gap: 18px 20px; }
    .hp-progs-hub { max-width: 162px; padding: 18px 12px 14px; margin-top: 24px; }
    .hp-progs-hub-icon { width: 40px; height: 40px; }
    .hp-progs-hub-icon .material-symbols-outlined { font-size: 22px; }
    .hp-progs-hub-title { font-size: 14px; }
    .hp-progs-hub-text { font-size: 12px; }
    .hp-progs-hub-btn { padding: 8px 8px; font-size: 12px; }
    .hp-progs .hp-prog { height: auto; min-height: 168px; }
    .hp-progs .hp-prog-foot { flex-wrap: wrap; row-gap: 8px; }
}
@media (max-width: 1100px) {
    .hp-progs-hub { display: none; }
}
.hp-prog {
    position: relative; display: flex; height: 168px; overflow: hidden; border-radius: 16px;
    background: #fff; border: 1px solid #e8edf5;
    box-shadow: 0 10px 26px -20px rgba(15, 23, 42, .4);
    transition: transform .35s ease, box-shadow .35s ease, border-color .35s ease;
}
.hp-prog:hover {
    transform: translateY(-4px); border-color: #c7d2e6;
    box-shadow: 0 20px 38px -24px rgba(30, 58, 138, .45);
}
.hp-prog-media {
    flex: 0 0 150px; position: relative; display: block; overflow: hidden; background: #eef1f6;
}
.hp-prog-media img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .8s ease; }
.hp-prog:hover .hp-prog-media img { transform: scale(1.07); }
/* Soft shade at the bottom of the photo so the level chip reads */
.hp-prog-media::after {
    content: ""; position: absolute; inset: 0; pointer-events: none;
    background: linear-gradient(to top, rgba(23, 37, 84, .45) 0%, transparent 45%);
}
.hp-prog-level {
    position: absolute; left: 8px; bottom: 8px; z-index: 1;
    padding: 3px 9px; border-radius: 999px; background: rgba(255, 255, 255, .92);
    color: #1e3a8a; font-size: 10.5px; font-weight: 700; letter-spacing: .04em;
}
.hp-prog-body {
    flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column;
    padding: 13px 15px 13px 16px;
}
.hp-prog-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.hp-prog-title {
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    color: #111827 !important; font-size: 15px; font-weight: 700; line-height: 1.3;
    text-decoration: none !important; transition: color .25s ease;
}
.hp-prog:hover .hp-prog-title { color: #1e3a8a !important; }
.hp-prog-rating {
    flex: 0 0 auto; display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 8px; border-radius: 999px; background: #fef3c7;
    color: #92400e; font-size: 11.5px; font-weight: 700; line-height: 1.3;
}
.hp-prog-rating .fa { color: #f59e0b; font-size: 10px; }
.hp-prog-desc {
    margin: 3px 0 0; color: #6b7280; font-size: 12.5px; line-height: 1.4;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.hp-prog-spec { display: flex; align-items: center; gap: 8px; min-width: 0; margin-top: 9px; }
.hp-prog-spec-icon {
    flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center;
    width: 26px; height: 26px; border-radius: 50%; background: rgba(30, 58, 138, .08);
}
.hp-prog-spec-icon .material-symbols-outlined {
    font-size: 15px; color: #1e3a8a;
    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
}
.hp-prog-spec-value {
    min-width: 0; color: #374151; font-size: 12px; font-weight: 600; line-height: 1.35;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.hp-prog-foot {
    margin-top: auto; padding-top: 10px; border-top: 1px solid #f0f3f8;
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
}
.hp-prog-more {
    display: inline-flex; align-items: center; gap: 4px;
    color: #1e3a8a !important; font-size: 12px; font-weight: 700; text-decoration: none !important;
    white-space: nowrap;
}
.hp-prog-more .fa { color: inherit; font-size: 11px; transition: transform .25s ease; }
.hp-prog-more:hover .fa { transform: translateX(3px); }
.hp-prog-btns { display: flex; gap: 6px; }
.hp-prog-btn {
    display: inline-flex; align-items: center; padding: 6px 11px; border-radius: 8px;
    font-size: 11.5px; font-weight: 700; text-decoration: none !important; white-space: nowrap;
    transition: background-color .25s ease, color .25s ease;
}
.hp-prog-btn--light { background: #f1f4f9; color: #1f2937 !important; }
.hp-prog-btn--light:hover { background: #e2e8f0; }
.hp-prog-btn--main { background: #1e3a8a; color: #fff !important; }
.hp-prog-btn--main:hover { background: #172554; }


/* ── Campus life: original gallery and video cards, new labels ── */
.hp-media-label {
    display: flex; align-items: center; gap: 10px; margin-bottom: 16px;
    color: #1e3a8a; font-size: 20px; font-weight: 700;
}
.hp-media-label .fa {
    display: inline-flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; border-radius: 50%; background: #1e3a8a; color: #fff; font-size: 16px;
}
/* Photo gallery panel: mosaic grid (styles over css/custom-fixes.css) */
.hp-gal-panel {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 20px; overflow: hidden;
    box-shadow: 0 22px 44px -34px rgba(15, 23, 42, .5);
}
.hp-gal-titles { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.hp-gal-count { color: #6b7280; font-size: 12.5px; font-weight: 500; }
.hp-gal-all { border: 0; background: none; padding: 0; cursor: pointer; font-family: inherit; }
.hp-gal { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; padding: 14px; }
.hp-gal .modern-gallery-item { border-radius: 12px; box-shadow: none; }
.hp-gal .modern-gallery-item:hover { transform: none; }
.hp-gal .hp-gal-item--lead { grid-column: span 2; grid-row: span 2; aspect-ratio: auto; }
.hp-gal .hp-gal-item--extra { display: none !important; }

.hp-gal .gallery-item-overlay {
    justify-content: flex-end; align-items: flex-start; text-align: left; padding: 10px 12px;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0) 40%, rgba(15, 23, 42, .82) 100%);
}
.hp-gal-zoom {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(.85);
    width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
    background: rgba(255, 255, 255, .92); color: #1e3a8a; font-size: 22px; transition: transform .3s ease;
}
.hp-gal .modern-gallery-item:hover .hp-gal-zoom { transform: translate(-50%, -50%) scale(1); }
.hp-gal .gallery-item-caption {
    color: #fff; font-size: 12px; font-weight: 600; line-height: 1.35;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
/* Lead photo: caption always shown, a little larger */
.hp-gal .hp-gal-item--lead .gallery-item-overlay { opacity: 1; padding: 16px 18px; }
.hp-gal .hp-gal-item--lead .gallery-item-caption { font-size: 15px; }
.hp-gal .hp-gal-item--lead .hp-gal-zoom { opacity: 0; transition: opacity .3s ease, transform .3s ease; }
.hp-gal .hp-gal-item--lead:hover .hp-gal-zoom { opacity: 1; }

/* "+N more photos" tile */
.hp-gal-more {
    position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;
    background: rgba(23, 37, 84, .72); transition: background .3s ease;
}
.hp-gal-item--more:hover .hp-gal-more { background: rgba(23, 37, 84, .82); }
.hp-gal-more-num { color: #fff; font-size: 26px; font-weight: 700; line-height: 1; }
.hp-gal-more-text { margin-top: 4px; color: #fbbf24; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }

.dark .hp-gal-panel { background: #1f2937; border-color: #374151; }

@media (max-width: 600px) {
    .hp-gal { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; padding: 10px; }
    .hp-gal .gallery-item-caption { display: none; }
    .hp-gal .hp-gal-item--lead .gallery-item-caption { display: -webkit-box; font-size: 13px; }
}

.media-container .video-info h5 { color: #1e3a8a; }
.media-container .video-info p { color: #4b5563; }

/* ── Responsive ── */
@media (max-width: 1100px) {
    .hp-progs { grid-template-columns: minmax(0, 560px); justify-content: center; }
    .hp-progs-mid { display: none; }
    .hp-prog--left, .hp-prog--right { grid-column: 1; grid-row: auto; }
}
@media (max-width: 1199px) {
}
@media (max-width: 900px) {
}
@media (max-width: 768px) {
    .vvu-stats-grid { grid-template-columns: repeat(2, 1fr); }
    .vvu-study-grid { grid-template-columns: 1fr; gap: 28px; }

    .vvu-stats-text { font-size: 1.05rem; padding: 0 15px; }
    .vvu-stat-value { font-size: 2rem; }
}
@media (max-width: 767px) {
    .hp-section { padding: 60px 0; }
    .hp-head { margin-bottom: 34px; }
    .hp-kicker { font-size: 12px; }
    .hp-lead { font-size: 16px; }
}
@media (max-width: 480px) {
    .vvu-stats-grid { grid-template-columns: 1fr 1fr; gap: 12px; }
    .vvu-study-btns { flex-direction: column; }
    .vvu-study-btn { text-align: center; }
    .vvu-study-card { padding-left: 28px; }
    .vvu-study-front { padding: 28px 24px 24px; clip-path: polygon(44px 0, 100% 0, 100% 100%, 0 100%, 0 44px); }
    .vvu-study-title { font-size: 1.5rem; }
    .vvu-study-desc { font-size: 1.2rem; }
    .hp-prog { height: auto; min-height: 156px; }
    .hp-prog-media { flex: 0 0 116px; }
    .hp-prog-body { padding: 12px 12px 12px 13px; }
    .hp-prog-title { font-size: 14px; }
    .hp-progs .hp-prog-foot { flex-wrap: wrap; row-gap: 8px; }
    .hp-prog-btns { width: 100%; }
    .hp-prog-btn { flex: 1 1 0; justify-content: center; }
}


/* ---- News, events & notices: three matching panels ---------------------- */
.hp-upd {
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px;
    max-width: 1240px; margin: 0 auto; align-items: start;
}
.hp-upd-panel {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 20px; overflow: hidden;
    box-shadow: 0 22px 44px -34px rgba(15, 23, 42, .5);
}
.hp-upd-head {
    display: flex; align-items: center; gap: 12px; padding: 16px 18px;
    border-bottom: 1px solid #eef1f5; background: linear-gradient(180deg, #f8fafc, #fff);
}
.hp-upd-icon {
    flex: 0 0 auto; display: flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; border-radius: 12px; background: #1e3a8a;
}
.hp-upd-icon .material-symbols-outlined { font-size: 21px; color: #fff; }
.hp-upd-title {
    flex: 1; min-width: 0; color: #1e3a8a; font-family: var(--vvu-title-font); font-weight: var(--vvu-title-weight);
    font-size: 19px; line-height: 1.2; letter-spacing: normal;
}
.hp-upd-all {
    flex: 0 0 auto; display: inline-flex; align-items: center; gap: 3px;
    color: #b45309 !important; font-size: 13px; font-weight: 700; text-decoration: none !important;
}
.hp-upd-all .material-symbols-outlined { font-size: 17px; color: inherit; transition: transform .25s ease; }
.hp-upd-all:hover .material-symbols-outlined { transform: translateX(3px); }

.hp-upd-list { display: flex; flex-direction: column; padding: 8px; }

/* Shared text pieces */
.hp-upd-name {
    color: #172554; font-size: 15px; font-weight: 600; line-height: 1.4;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    transition: color .25s ease;
}
.hp-upd-name--lg { font-size: 17px; }
.hp-upd-label { color: #b45309; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
.hp-upd-date { display: inline-flex; align-items: center; gap: 5px; color: #6b7280; font-size: 13px; font-weight: 400; }
.hp-upd-date .material-symbols-outlined { font-size: 15px; color: #9ca3af; }

/* Featured news story */
.hp-upd-feature {
    display: block; margin-bottom: 4px; border-radius: 14px; overflow: hidden;
    text-decoration: none !important; transition: background .25s ease;
}
.hp-upd-feature-media { position: relative; display: block; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 14px; background: #e5e7eb; }
.hp-upd-feature-media img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .6s ease; }
.hp-upd-feature:hover .hp-upd-feature-media img { transform: scale(1.05); }
.hp-upd-chip {
    position: absolute; left: 12px; top: 12px; padding: 4px 10px; border-radius: 999px;
    background: #fbbf24; color: #172554; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
}
.hp-upd-feature-body { display: flex; flex-direction: column; gap: 6px; padding: 14px 10px 12px; }
.hp-upd-feature:hover .hp-upd-name { color: #1d4ed8; }

/* Compact rows */
.hp-upd-row {
    display: flex; align-items: center; gap: 14px; padding: 12px 10px; border-radius: 14px;
    text-decoration: none !important; transition: background .25s ease;
}
.hp-upd-row + .hp-upd-row, .hp-upd-feature + .hp-upd-row { border-top: 1px solid #f1f4f8; border-radius: 0 0 14px 14px; }
.hp-upd-row:hover { background: #f5f7fb; border-radius: 14px; }
.hp-upd-row:hover .hp-upd-name { color: #1d4ed8; }
.hp-upd-row-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.hp-upd-thumb { flex: 0 0 76px; height: 64px; border-radius: 10px; overflow: hidden; background: #e5e7eb; }
.hp-upd-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s ease; }
.hp-upd-row:hover .hp-upd-thumb img { transform: scale(1.08); }

/* Event date tile */
.hp-upd-cal {
    flex: 0 0 64px; height: 68px; display: flex; flex-direction: column; align-items: center; justify-content: center;
    border-radius: 14px; background: linear-gradient(150deg, #1e3a8a, #172554);
    box-shadow: 0 10px 20px -14px rgba(15, 23, 42, .8);
}
.hp-upd-cal-day { color: #fff; font-size: 24px; font-weight: 700; line-height: 1; }
.hp-upd-cal-mon { margin-top: 4px; color: #fbbf24; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }

/* Notice pin */
.hp-upd-pin {
    flex: 0 0 auto; display: flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; border-radius: 50%; background: rgba(251, 191, 36, .16);
    align-self: flex-start; margin-top: 2px;
}
.hp-upd-pin .material-symbols-outlined { font-size: 19px; color: #b45309; }
.hp-upd-go { flex: 0 0 auto; font-size: 22px; color: #9ca3af; transition: transform .25s ease, color .25s ease; }
.hp-upd-row:hover .hp-upd-go { color: #1e3a8a; transform: translateX(3px); }

.hp-upd-empty { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 34px 16px; text-align: center; }
.hp-upd-empty .material-symbols-outlined { font-size: 36px; color: #cbd5e1; }
.hp-upd-empty-text { color: #6b7280; font-size: 14px; }

.dark .hp-upd-panel { background: #1f2937; border-color: #374151; }
.dark .hp-upd-head { background: #1f2937; border-color: #374151; }
.dark .hp-upd-title { color: #fff; }
.dark .hp-upd-name { color: #f3f4f6; }
.dark .hp-upd-row + .hp-upd-row, .dark .hp-upd-feature + .hp-upd-row { border-color: #374151; }
.dark .hp-upd-row:hover { background: #111827; }

@media (max-width: 1100px) {
    .hp-upd { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .hp-upd-panel:first-child { grid-row: span 2; }
}
@media (max-width: 767px) {
    .hp-upd { grid-template-columns: minmax(0, 1fr); gap: 18px; }
    .hp-upd-panel:first-child { grid-row: auto; }
}
@media (prefers-reduced-motion: reduce) {
    .vvu-dcard { opacity: 1; transform: none; }
    .vvu-dcard *, .vvu-dcard:hover { transition: none !important; transform: none !important; }
}
</style>

<section class="vvu-discover hp-section">
    <div class="container">
        <div class="hp-head">
            <span class="hp-kicker">Explore VVU</span>
            <div class="hp-heading" role="heading" aria-level="2"><?php echo htmlspecialchars(vvuSectionTitle($sections, 'discover_more', 'Discover More')); ?></div>
            <p class="hp-lead"><?php echo htmlspecialchars(vvuSectionSubtitle($sections, 'discover_more', "Explore Valley View University's comprehensive academic programs, vibrant student life, and cutting-edge research opportunities.")); ?></p>
        </div>
        <div class="vvu-discover-grid">
            <?php $d_i = 0; foreach ($discover_cards as $card): $d_i++; $d_title = strip_tags($card['title']);
                // Editable in the admin panel (discover_card_descriptions.sql adds the
                // column). Before that migration runs, fall back to the built-in line.
                $d_text = array_key_exists('description', $card) ? trim(strip_tags((string) $card['description'])) : vvuDiscoverTagline($d_title);
                $d_style = vvu_discover_style($card['style'] ?? null, $d_i - 1);
            ?>
            <a class="vvu-dcard" href="<?php echo htmlspecialchars(vvu_url(strip_tags($card['link_url']))); ?>" style="--c-grad:<?php echo $d_style['gradient']; ?>;--c-title:<?php echo $d_style['title']; ?>;--c-pill:<?php echo $d_style['pill']; ?>;--c-dot:<?php echo $d_style['dot']; ?>;--c-arrow:<?php echo $d_style['arrow']; ?>;--d:<?php echo (($d_i - 1) % 2) * 110; ?>ms">
                <svg class="vvu-dcard-deco" viewBox="0 0 640 196" preserveAspectRatio="xMinYMid slice" aria-hidden="true" fill="none">
                    <g stroke="currentColor" stroke-opacity=".06"><circle cx="<?php echo $d_i % 2 ? 300 : 250; ?>" cy="<?php echo $d_i % 2 ? 190 : 8; ?>" r="70" stroke-width="22"/></g>
                </svg>
                <?php $d_fit = vvu_discover_fit($card); if (!empty($card['is_cutout'])): ?>
                <div class="vvu-dcard-cut"><img style="--pz:<?php echo $d_fit['zoom'] / 100; ?>;--px:<?php echo $d_fit['x']; ?>%;--py:<?php echo $d_fit['y']; ?>%" src="<?php echo htmlspecialchars(vvu_img_src(strip_tags($card['image_url']), $d_fit['zoom'] > 130 ? 1600 : 800)); ?>" alt="" loading="lazy"></div>
                <?php else: ?>
                <div class="vvu-dcard-edge"></div>
                <div class="vvu-dcard-photo"><img style="--pz:<?php echo $d_fit['zoom'] / 100; ?>;--px:<?php echo 50 - $d_fit['x']; ?>%;--py:<?php echo 50 - $d_fit['y']; ?>%" src="<?php echo htmlspecialchars(vvu_img_src(strip_tags($card['image_url']), 1200)); ?>" alt="" loading="lazy"></div>
                <?php endif; ?>
                <div class="vvu-dcard-body">
                    <?php if ($d_text !== ''): ?><p class="vvu-dcard-text"><?php echo htmlspecialchars($d_text); ?></p><?php endif; ?>
                    <div class="vvu-dcard-title" role="heading" aria-level="3"><?php echo htmlspecialchars($d_title); ?></div>
                    <div class="vvu-dcard-btn">Explore <i aria-hidden="true">&rarr;</i></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
// Staggered scroll reveal for the Discover More cards
document.addEventListener('DOMContentLoaded', function () {
    var cards = document.querySelectorAll('.vvu-dcard');
    if (!cards.length) return;

    if (!('IntersectionObserver' in window)) {
        cards.forEach(function (c) { c.classList.add('is-visible'); });
        return;
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

    cards.forEach(function (c) { io.observe(c); });
});
</script>

<!-- VVU AT A GLANCE (STATS BANNER) -->
<?php if ($stats_banner): ?>
<section class="vvu-stats-banner" <?php if (!empty($stats_banner['bg_image'])): ?>style="background-image:url('<?php echo htmlspecialchars(vvu_img_src(strip_tags($stats_banner['bg_image']), 1920)); ?>')"<?php endif; ?>>
    <div class="vvu-stats-overlay"></div>
    <div class="container">
        <div class="vvu-stats-inner">
            <span class="hp-kicker">VVU at a Glance</span>
            <div class="hp-glance-title" role="heading" aria-level="2">A Community That Shapes the World</div>
            <p class="vvu-stats-text"><?php echo strip_tags($stats_banner['banner_text']); ?></p>
            <div class="vvu-stats-grid">
                <?php foreach ($stats_items as $stat): ?>
                <div class="vvu-stat-card">
                    <span class="vvu-stat-label"><?php echo strip_tags($stat['label']); ?></span>
                    <span class="vvu-stat-value" data-target="<?php echo strip_tags($stat['value']); ?>"><?php echo strip_tags($stat['value']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// Count the stat numbers up when they scroll into view
document.addEventListener('DOMContentLoaded', function() {
    const grid = document.querySelector('.vvu-stats-grid');
    if (!grid || !('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.querySelectorAll('.vvu-stat-value').forEach(el => {
                    const target = parseInt(el.getAttribute('data-target').replace(/,/g, ''));
                    if (isNaN(target)) return;
                    let current = 0;
                    const step = Math.ceil(target / 60);
                    const timer = setInterval(() => {
                        current += step;
                        if (current >= target) { current = target; clearInterval(timer); }
                        el.textContent = current.toLocaleString();
                    }, 25);
                });
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.3 });
    observer.observe(grid);
});
</script>

<!-- STUDY OPTIONS -->
<?php if (!empty($study_options)): ?>
<section class="hp-section hp-section--white">
    <div class="container">
        <div class="hp-head">
            <span class="hp-kicker">Study With Us</span>
            <div class="hp-heading" role="heading" aria-level="2">Choose Your Path</div>
        </div>
        <!-- Each path: a coloured back panel with a white card laid over it
             whose top-left corner is cut on a slant -->
        <div class="vvu-study-grid">
            <?php foreach ($study_options as $i => $opt):
                // A mis-encoded em dash is stored as " ù " in some descriptions
                $desc = str_replace(' ù ', ' — ', strip_tags($opt['description']));
            ?>
            <div class="vvu-study-card">
                <span class="vvu-study-back" aria-hidden="true"></span>
                <div class="vvu-study-front">
                    <h3 class="vvu-study-title"><?php echo strip_tags($opt['title']); ?></h3>
                    <p class="vvu-study-desc"><?php echo htmlspecialchars($desc); ?></p>
                    <div class="vvu-study-btns">
                        <?php if (!empty($opt['btn1_text'])): ?>
                        <a href="<?php echo strip_tags($opt['btn1_link']); ?>" class="vvu-study-btn vvu-study-btn-outline"><?php echo htmlspecialchars(ucwords(strtolower(strip_tags($opt['btn1_text'])))); ?></a>
                        <?php endif; ?>
                        <?php if (!empty($opt['btn2_text'])): ?>
                        <a href="<?php echo strip_tags($opt['btn2_link']); ?>" class="vvu-study-btn vvu-study-btn-filled"><?php echo htmlspecialchars(ucwords(strtolower(strip_tags($opt['btn2_text'])))); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- POPULAR PROGRAMS -->
<?php require_once 'includes/image_helper.php'; ?>
<section class="hp-section hp-section--tint">
    <div class="container">
        <div class="hp-head">
            <span class="hp-kicker">Academics</span>
            <div class="hp-heading" role="heading" aria-level="2"><?php echo htmlspecialchars(vvuSectionTitle($sections, 'popular_programs', 'Popular Programs')); ?></div>
            <p class="hp-lead"><?php echo htmlspecialchars(vvuSectionSubtitle($sections, 'popular_programs', 'Explore our most sought-after academic programs designed to prepare you for success in your chosen field.')); ?></p>
        </div>
        <?php $prog_rows = max(1, (int) ceil(count($programs) / 2)); ?>
        <div class="hp-progs">
            <!-- Centre column (wide screens only): a navy-to-gold line with a
                 dot level with each row, and a hub showing the programme count -->
            <div class="hp-progs-mid" style="grid-row: 1 / span <?php echo $prog_rows; ?>;">
                <span class="hp-progs-line" aria-hidden="true"></span>
                <div class="hp-progs-dots" aria-hidden="true">
                    <?php for ($r = 0; $r < $prog_rows; $r++): ?><span></span><?php endfor; ?>
                </div>
                <div class="hp-progs-hub">
                    <span class="hp-progs-hub-icon" aria-hidden="true"><span class="material-symbols-outlined">support_agent</span></span>
                    <div class="hp-progs-hub-title" role="heading" aria-level="3">Not sure what to study?</div>
                    <p class="hp-progs-hub-text">Our admissions team will help you choose the right programme.</p>
                    <a class="hp-progs-hub-btn" href="contact_us.php">Talk to Admissions</a>
                    <a class="hp-progs-hub-link" href="academic_programs_overview.php">View all programmes <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
            <?php foreach ($programs as $prog_i => $prog):
                $p_title = strip_tags($prog['title']);
                $p_desc  = trim(strip_tags($prog['description']));
                // Skip descriptions that just repeat the title or are a stray label
                $show_desc = $p_desc !== '' && strcasecmp($p_desc, $p_title) !== 0 && strcasecmp($p_desc, 'Apply Now') !== 0;
                $learn   = strip_tags($prog['button1_link'] ?: '#');
                $details = strip_tags($prog['button2_link'] ?: $learn);
                // Study level, read from the programme name and faculty
                // Whole words, case-sensitive, so "Mathematics" is not read as "MA"
                $level = preg_match('/\b(MBA|MSc|MA|MPhil|PhD|Masters?|Doctor(ate)?|Graduate)\b/', $p_title . ' ' . $prog['category'])
                       ? 'Postgraduate' : 'Undergraduate';
            ?>
            <article class="hp-prog <?php echo $prog_i % 2 === 0 ? 'hp-prog--left' : 'hp-prog--right'; ?>" style="--row: <?php echo intdiv($prog_i, 2) + 1; ?>;">
                <a class="hp-prog-media" href="<?php echo htmlspecialchars($details); ?>" tabindex="-1" aria-hidden="true">
                    <img src="<?php echo htmlspecialchars(vvu_thumb(strip_tags($prog['image_url']), 300, 336)); ?>" width="300" height="336" loading="lazy" decoding="async" alt="">
                    <span class="hp-prog-level"><?php echo $level; ?></span>
                </a>
                <div class="hp-prog-body">
                    <div class="hp-prog-top">
                        <a class="hp-prog-title" href="<?php echo htmlspecialchars($learn); ?>"><?php echo htmlspecialchars($p_title); ?></a>
                        <?php if (trim((string) $prog['rating']) !== ''): ?>
                        <span class="hp-prog-rating" title="Rating"><i class="fa fa-star" aria-hidden="true"></i><?php echo htmlspecialchars(strip_tags($prog['rating'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($show_desc): ?>
                    <p class="hp-prog-desc" title="<?php echo htmlspecialchars($p_desc); ?>"><?php echo htmlspecialchars($p_desc); ?></p>
                    <?php endif; ?>

                    <div class="hp-prog-spec" title="<?php echo htmlspecialchars(strip_tags($prog['category'])); ?>">
                        <span class="hp-prog-spec-icon"><span class="material-symbols-outlined" aria-hidden="true">account_balance</span></span>
                        <span class="hp-prog-spec-value"><?php echo htmlspecialchars(strip_tags($prog['category'])); ?></span>
                    </div>

                    <div class="hp-prog-foot">
                        <a class="hp-prog-more" href="<?php echo htmlspecialchars($learn); ?>"><?php echo htmlspecialchars(strip_tags($prog['button1_text'] ?: 'Learn More')); ?> <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
                        <div class="hp-prog-btns">
                            <a class="hp-prog-btn hp-prog-btn--light" href="<?php echo htmlspecialchars($details); ?>"><?php echo htmlspecialchars(strip_tags($prog['button2_text'] ?: 'View Details')); ?></a>
                            <?php if (!empty($prog['button3_text'])): ?>
                            <a class="hp-prog-btn hp-prog-btn--main" href="<?php echo htmlspecialchars(strip_tags($prog['button3_link'])); ?>"><?php echo htmlspecialchars(strip_tags($prog['button3_text'])); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
// Fetch latest news, events, and notices for the update columns
try {
    $stmt_news = $pdo->query("SELECT * FROM news_articles WHERE status='published' AND category='news' ORDER BY publish_date DESC LIMIT 3");
    $home_news = $stmt_news->fetchAll();

    $stmt_events = $pdo->query("SELECT * FROM news_articles WHERE status='published' AND category='events' ORDER BY publish_date DESC LIMIT 3");
    $home_events = $stmt_events->fetchAll();

    $stmt_notices = $pdo->query("SELECT * FROM news_articles WHERE status='published' AND category='announcements' ORDER BY publish_date DESC LIMIT 3");
    $home_notices = $stmt_notices->fetchAll();
} catch (Exception $e) {
    $home_news = $home_events = $home_notices = [];
}

// Helper to get image path
function getHImg($path, $cat) {
    if (!empty($path)) return $path;
    $defaults = [
        'news' => 'Education-Website-and-AdminPanel/images/h-res1.jpg',
        'events' => 'Education-Website-and-AdminPanel/images/h-cam.jpg',
        'announcements' => 'Education-Website-and-AdminPanel/images/h-about2.jpg'
    ];
    return $defaults[$cat] ?? 'Education-Website-and-AdminPanel/images/h-res1.jpg';
}
?>

<!-- MODERN NEWS, EVENTS & NOTICES SECTION -->
<section class="modern-news-section">
    <div class="container com-sp">
        <div class="hp-head">
            <span class="hp-kicker">What's Happening</span>
            <div class="hp-heading" role="heading" aria-level="2"><?php echo htmlspecialchars(vvuSectionTitle($sections, 'news_events', 'Latest News & Events')); ?></div>
            <p class="hp-lead"><?php echo htmlspecialchars(vvuSectionSubtitle($sections, 'news_events', 'Stay informed with the most recent news, upcoming institutional events, and official announcements from Valley View University.')); ?></p>
        </div>
        <div class="hp-upd">
            <!-- COLUMN 1: LATEST NEWS -->
            <div class="hp-upd-panel">
                <div class="hp-upd-head">
                    <span class="hp-upd-icon"><span class="material-symbols-outlined">newspaper</span></span>
                    <div class="hp-upd-title" role="heading" aria-level="3">Latest News</div>
                    <a href="news_&_events.php" class="hp-upd-all">View all <span class="material-symbols-outlined">arrow_forward</span></a>
                </div>
                <div class="hp-upd-list">
                    <?php if (empty($home_news)): ?>
                        <div class="hp-upd-empty"><span class="material-symbols-outlined">article</span><span class="hp-upd-empty-text">No news articles available.</span></div>
                    <?php else: foreach ($home_news as $i => $item):
                        $n_img = strip_tags(getHImg($item['featured_image'], 'news'));
                        $n_title = strip_tags($item['title']);
                        $n_date = date('M d, Y', strtotime($item['publish_date']));
                        if ($i === 0): ?>
                        <a href="news_detail.php?slug=<?php echo urlencode($item['slug']); ?>" class="hp-upd-feature">
                            <span class="hp-upd-feature-media">
                                <img src="<?php echo htmlspecialchars(vvu_thumb($n_img, 640, 360)); ?>" width="640" height="360"
                                     loading="lazy" decoding="async" alt="<?php echo htmlspecialchars($n_title); ?>">
                                <span class="hp-upd-chip">University News</span>
                            </span>
                            <span class="hp-upd-feature-body">
                                <span class="hp-upd-date"><span class="material-symbols-outlined">calendar_today</span><?php echo $n_date; ?></span>
                                <span class="hp-upd-name hp-upd-name--lg"><?php echo htmlspecialchars($n_title); ?></span>
                            </span>
                        </a>
                        <?php else: ?>
                        <a href="news_detail.php?slug=<?php echo urlencode($item['slug']); ?>" class="hp-upd-row">
                            <span class="hp-upd-thumb">
                                <img src="<?php echo htmlspecialchars(vvu_thumb($n_img, 300, 300)); ?>" width="300" height="300"
                                     loading="lazy" decoding="async" alt="<?php echo htmlspecialchars($n_title); ?>">
                            </span>
                            <span class="hp-upd-row-body">
                                <span class="hp-upd-name"><?php echo htmlspecialchars($n_title); ?></span>
                                <span class="hp-upd-date"><span class="material-symbols-outlined">calendar_today</span><?php echo $n_date; ?></span>
                            </span>
                        </a>
                        <?php endif; ?>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- COLUMN 2: UPCOMING EVENTS -->
            <div class="hp-upd-panel">
                <div class="hp-upd-head">
                    <span class="hp-upd-icon"><span class="material-symbols-outlined">event</span></span>
                    <div class="hp-upd-title" role="heading" aria-level="3">Upcoming Events</div>
                    <a href="events.php" class="hp-upd-all">View all <span class="material-symbols-outlined">arrow_forward</span></a>
                </div>
                <div class="hp-upd-list">
                    <?php if (empty($home_events)): ?>
                        <div class="hp-upd-empty"><span class="material-symbols-outlined">event_busy</span><span class="hp-upd-empty-text">No upcoming events.</span></div>
                    <?php else: foreach ($home_events as $item):
                        $e_ts = strtotime($item['event_date'] ?? $item['publish_date']); ?>
                        <a href="event_detail.php?slug=<?php echo urlencode($item['slug']); ?>" class="hp-upd-row hp-upd-row--event">
                            <span class="hp-upd-cal">
                                <span class="hp-upd-cal-day"><?php echo date('d', $e_ts); ?></span>
                                <span class="hp-upd-cal-mon"><?php echo date('M', $e_ts); ?></span>
                            </span>
                            <span class="hp-upd-row-body">
                                <span class="hp-upd-label">Event</span>
                                <span class="hp-upd-name"><?php echo htmlspecialchars(strip_tags($item['title'])); ?></span>
                                <span class="hp-upd-date"><span class="material-symbols-outlined">location_on</span><?php echo htmlspecialchars(strip_tags($item['event_location'] ?: 'VVU Campus')); ?></span>
                            </span>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- COLUMN 3: OFFICIAL NOTICES -->
            <div class="hp-upd-panel">
                <div class="hp-upd-head">
                    <span class="hp-upd-icon"><span class="material-symbols-outlined">campaign</span></span>
                    <div class="hp-upd-title" role="heading" aria-level="3">Notices</div>
                    <a href="notices.php" class="hp-upd-all">View all <span class="material-symbols-outlined">arrow_forward</span></a>
                </div>
                <div class="hp-upd-list">
                    <?php if (empty($home_notices)): ?>
                        <div class="hp-upd-empty"><span class="material-symbols-outlined">notifications_off</span><span class="hp-upd-empty-text">No official notices.</span></div>
                    <?php else: foreach ($home_notices as $item): ?>
                        <a href="notices_detail.php?slug=<?php echo urlencode($item['slug']); ?>" class="hp-upd-row hp-upd-row--notice">
                            <span class="hp-upd-pin"><span class="material-symbols-outlined">push_pin</span></span>
                            <span class="hp-upd-row-body">
                                <span class="hp-upd-label">Announcement</span>
                                <span class="hp-upd-name"><?php echo htmlspecialchars(strip_tags($item['title'])); ?></span>
                                <span class="hp-upd-date"><span class="material-symbols-outlined">schedule</span>Posted <?php echo date('M d, Y', strtotime($item['publish_date'])); ?></span>
                            </span>
                            <span class="material-symbols-outlined hp-upd-go">chevron_right</span>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CAMPUS LIFE: GALLERY & VIDEO -->
<?php
require_once 'includes/video_helper.php';

// The video box plays either an uploaded file (uploads/videos/...) or a
// YouTube embed, whichever the admin chose. A row with neither — an upload
// whose file was deleted and no link to fall back on — shows the empty state
// rather than a broken player.
$video_is_upload = $video ? vvu_video_is_upload($video) : false;
$video_embed     = ($video && !$video_is_upload) ? vvu_video_embed(strip_tags($video['video_url'] ?? '')) : '';
$video_playable  = $video && ($video_is_upload || $video_embed !== '');
?>
<section class="modern-media-section">
    <div class="container">
        <div class="hp-head">
            <span class="hp-kicker">Campus Life</span>
            <div class="hp-heading" role="heading" aria-level="2">Life at VVU</div>
            <p class="hp-lead">Moments from the Oyibi campus, and the university through our lens.</p>
        </div>
        <div class="media-container">
            <!-- PHOTO GALLERY -->
            <div class="modern-gallery-box hp-gal-panel">
                <?php
                // Mosaic: one large tile + 8 small ones fill a 4 x 3 grid. Photos
                // beyond that stay in the DOM (hidden) so the lightbox still pages
                // through all of them; the last visible tile says how many remain.
                $gal_total   = count($gallery);
                $gal_visible = 9;
                $gal_extra   = max(0, $gal_total - $gal_visible);
                ?>
                <div class="hp-upd-head hp-gal-head">
                    <span class="hp-upd-icon"><span class="material-symbols-outlined">photo_camera</span></span>
                    <div class="hp-gal-titles">
                        <div class="hp-upd-title" role="heading" aria-level="3">Campus Photo Gallery</div>
                        <?php if ($gal_total): ?><span class="hp-gal-count"><?php echo $gal_total; ?> photo<?php echo $gal_total === 1 ? '' : 's'; ?></span><?php endif; ?>
                    </div>
                    <?php if ($gal_total): ?>
                    <button type="button" class="hp-upd-all hp-gal-all" id="vvuGalleryAll">View all <span class="material-symbols-outlined">arrow_forward</span></button>
                    <?php endif; ?>
                </div>
                <div class="modern-gallery-grid hp-gal" id="vvuGallery">
                    <?php foreach ($gallery as $i => $img):
                        $full    = vvu_img_src(strip_tags($img['image_url']), 1600);
                        $caption = strip_tags($img['caption']);
                        $is_more  = ($gal_extra > 0 && $i === $gal_visible - 1);
                        $is_extra = ($i >= $gal_visible);
                        $cls = 'modern-gallery-item' . ($i === 0 ? ' hp-gal-item--lead' : '') . ($is_more ? ' hp-gal-item--more' : '') . ($is_extra ? ' hp-gal-item--extra' : '');
                    ?>
                        <button type="button" class="<?php echo $cls; ?>"
                                data-index="<?php echo $i; ?>"
                                data-full="<?php echo htmlspecialchars($full); ?>"
                                data-caption="<?php echo htmlspecialchars($caption); ?>"
                                aria-label="View photo: <?php echo htmlspecialchars($caption); ?>">
                            <?php if (!$is_extra): ?>
                            <img src="<?php echo htmlspecialchars(vvu_thumb($full, $i === 0 ? 800 : 500, $i === 0 ? 800 : 500)); ?>"
                                 alt="<?php echo htmlspecialchars($caption); ?>"
                                 width="500" height="500" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <?php if ($is_more): ?>
                            <span class="hp-gal-more"><span class="hp-gal-more-num">+<?php echo $gal_extra; ?></span><span class="hp-gal-more-text">more photos</span></span>
                            <?php elseif (!$is_extra): ?>
                            <span class="gallery-item-overlay">
                                <span class="material-symbols-outlined hp-gal-zoom" aria-hidden="true">zoom_in</span>
                                <?php if ($caption !== ''): ?><span class="gallery-item-caption"><?php echo htmlspecialchars($caption); ?></span><?php endif; ?>
                            </span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- CAMPUS VIDEO -->
            <div class="modern-video-box">
                <div class="hp-media-label"><i class="fa fa-play"></i>Latest Campus Video</div>
                <?php if ($video_playable): ?>
                    <div class="modern-video-wrapper">
                        <div class="video-frame">
                            <?php if ($video_is_upload):
                                $video_file = strip_tags($video['video_file']); ?>
                                <video controls preload="metadata" playsinline
                                       title="<?php echo htmlspecialchars(strip_tags($video['title'])); ?>">
                                    <source src="<?php echo htmlspecialchars($video_file); ?>"
                                            type="<?php echo htmlspecialchars(vvu_video_mime($video_file)); ?>">
                                    Your browser cannot play this video.
                                    <a href="<?php echo htmlspecialchars($video_file); ?>">Download it instead</a>.
                                </video>
                            <?php else: ?>
                                <iframe src="<?php echo htmlspecialchars($video_embed); ?>"
                                        title="<?php echo htmlspecialchars(strip_tags($video['title'])); ?>"
                                        frameborder="0" loading="lazy"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen></iframe>
                            <?php endif; ?>
                        </div>
                        <div class="video-info">
                            <h5><?php echo strip_tags($video['title']); ?></h5>
                            <p><?php echo nl2br(strip_tags($video['description'])); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="modern-video-wrapper media-empty">
                        <i class="fa fa-video-camera" aria-hidden="true"></i>
                        <p>No video available at this time.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- LIGHTBOX -->
    <div class="vvu-lightbox" id="vvuLightbox" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden>
        <button type="button" class="vvu-lb-btn vvu-lb-close" data-lb="close" aria-label="Close viewer">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
        <button type="button" class="vvu-lb-btn vvu-lb-nav vvu-lb-prev" data-lb="prev" aria-label="Previous photo">
            <i class="fa fa-angle-left" aria-hidden="true"></i>
        </button>
        <figure class="vvu-lb-stage">
            <div class="vvu-lb-imgwrap">
                <div class="vvu-lb-spinner" aria-hidden="true"></div>
                <img id="vvuLbImg" src="" alt="">
            </div>
            <figcaption>
                <span id="vvuLbCaption"></span>
                <span id="vvuLbCounter" class="vvu-lb-counter"></span>
            </figcaption>
        </figure>
        <button type="button" class="vvu-lb-btn vvu-lb-nav vvu-lb-next" data-lb="next" aria-label="Next photo">
            <i class="fa fa-angle-right" aria-hidden="true"></i>
        </button>
    </div>
</section>

<script>
(function () {
    var grid = document.getElementById('vvuGallery');
    var box  = document.getElementById('vvuLightbox');
    if (!grid || !box) return;

    var items    = [].slice.call(grid.querySelectorAll('.modern-gallery-item'));
    var img      = document.getElementById('vvuLbImg');
    var caption  = document.getElementById('vvuLbCaption');
    var counter  = document.getElementById('vvuLbCounter');
    var wrap     = box.querySelector('.vvu-lb-imgwrap');
    var current  = 0;
    var lastFocus = null;

    function show(i) {
        current = (i + items.length) % items.length;
        var el = items[current];
        wrap.classList.add('is-loading');
        img.src = el.getAttribute('data-full');
        img.alt = el.getAttribute('data-caption') || '';
        caption.textContent = el.getAttribute('data-caption') || '';
        counter.textContent = (current + 1) + ' / ' + items.length;
    }

    img.addEventListener('load', function () { wrap.classList.remove('is-loading'); });
    img.addEventListener('error', function () { wrap.classList.remove('is-loading'); });

    function open(i) {
        lastFocus = document.activeElement;
        box.hidden = false;
        document.body.classList.add('vvu-lb-open');
        show(i);
        // let the [hidden] removal paint before transitioning in
        requestAnimationFrame(function () { box.classList.add('is-open'); });
        box.querySelector('.vvu-lb-close').focus();
    }

    function close() {
        box.classList.remove('is-open');
        document.body.classList.remove('vvu-lb-open');
        window.setTimeout(function () {
            box.hidden = true;
            img.src = '';
        }, 200);
        if (lastFocus) lastFocus.focus();
    }

    items.forEach(function (el, i) {
        el.addEventListener('click', function () { open(i); });
    });

    var viewAll = document.getElementById('vvuGalleryAll');
    if (viewAll) viewAll.addEventListener('click', function () { open(0); });

    box.addEventListener('click', function (e) {
        var action = e.target.closest('[data-lb]');
        if (action) {
            var what = action.getAttribute('data-lb');
            if (what === 'close') close();
            if (what === 'prev')  show(current - 1);
            if (what === 'next')  show(current + 1);
            return;
        }
        // click on the backdrop (not the photo itself) closes
        if (!e.target.closest('.vvu-lb-imgwrap')) close();
    });

    document.addEventListener('keydown', function (e) {
        if (box.hidden) return;
        if (e.key === 'Escape')     close();
        if (e.key === 'ArrowLeft')  show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });

    // Swipe between photos on touch devices
    var startX = null;
    box.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
        if (startX === null) return;
        var dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
        startX = null;
    }, { passive: true });
})();
</script>

<?php
include 'includes/footer.php';
?>
