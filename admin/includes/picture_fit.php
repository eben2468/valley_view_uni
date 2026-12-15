<?php
/**
 * Size and position of the picture on a Discover More banner, with a live
 * preview that can also be dragged. Posts image_zoom, image_x and image_y; read
 * them with vvu_discover_fit(). Uses $item from the page.
 *
 * Two kinds of picture: a see-through cut-out stands free and moves anywhere,
 * an ordinary photo always fills its slanted space.
 */
$fit = vvu_discover_fit($item ?? []);
$fit_colour = vvu_discover_style($item['style'] ?? null, max(0, (int) ($item['display_order'] ?? 1) - 1));
$fit_cut = !empty($item['is_cutout']);
$fit_src = trim((string) ($item['image_url'] ?? '')) !== '' ? vvu_admin_img_preview($item['image_url'], 1200) : '';
$fit_rows = [
    'zoom' => ['Picture size', $fit_cut ? 50 : 100, 300, 'Smaller', 'Bigger'],
    'x'    => ['Left / right', $fit_cut ? -60 : -50, $fit_cut ? 60 : 50, 'Left', 'Right'],
    'y'    => ['Up / down', $fit_cut ? -60 : -50, $fit_cut ? 100 : 50, 'Up', 'Down'],
];
?>
<style>
.cf-box { margin-bottom: 1rem; padding: 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; }
.cf-stage { padding-top: 28px; }
.cf-card { position: relative; width: 100%; max-width: 549px; height: 168px; border-radius: 18px; isolation: isolate; }
.cf-clip { position: absolute; cursor: grab; touch-action: none; user-select: none; }
.cf-clip.is-dragging { cursor: grabbing; }
.cf-clip img { pointer-events: none; max-width: none; }
.is-photo > .cf-clip { top: 0; right: 0; bottom: 0; width: 44%; overflow: hidden; border-radius: 0 18px 18px 0; clip-path: polygon(15% 0, 100% 0, 100% 100%, 0 100%); }
.is-photo > .cf-clip img { display: block; width: 100%; height: 100%; object-fit: cover; }
.is-cut > .cf-clip { inset: 0; clip-path: inset(-26px 0 0 0 round 0 0 18px 18px); }
.is-cut > .cf-clip img { position: absolute; right: 18px; bottom: 0; width: 42%; height: calc(100% + 22px); object-fit: contain; object-position: 50% 100%; transform-origin: 50% 100%; }
.cf-words { position: relative; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; width: 56%; height: 100%; padding: 0 8px 0 28px; pointer-events: none; }
.cf-words div { font: 400 13px/1.45 'Open Sans', sans-serif; }
.cf-words .cf-title { font: 600 21px/1.2 Cinzel, serif; margin-top: 4px; }
.cf-row { display: grid; grid-template-columns: 110px 60px 1fr 60px 52px; gap: 10px; align-items: center; max-width: 549px; margin-top: 12px; font-size: 13px; }
.cf-row label { margin: 0; font-weight: 600; }
.cf-row small { color: #64748b; }
.cf-row small:first-of-type, .cf-row output { text-align: right; }
@media (max-width: 575px) { .cf-row { grid-template-columns: 96px 1fr 48px; } .cf-row small { display: none; } }
</style>
<div class="cf-box" id="cf-box" <?= $fit_src !== '' ? '' : 'hidden' ?>>
    <label class="form-label mb-0">Picture size and position</label>
    <small class="text-muted d-block">Drag the picture with your mouse, or use the sliders. This is how it looks on a computer.</small>
    <div class="cf-stage"><div class="cf-card <?= $fit_cut ? 'is-cut' : 'is-photo' ?>" id="cf-card" style="background:<?= $fit_colour['gradient'] ?>;color:<?= $fit_colour['title'] ?>">
        <div class="cf-clip" id="cf-clip"><img id="cf-img" src="<?= htmlspecialchars($fit_src) ?>" alt="" draggable="false"></div>
        <div class="cf-words"><div><?= htmlspecialchars($item['description'] ?? '') ?></div><div class="cf-title"><?= htmlspecialchars($item['title'] ?? 'Title') ?></div></div>
    </div></div>
    <?php foreach ($fit_rows as $key => [$label, $min, $max, $less, $more]): ?>
    <div class="cf-row">
        <label for="cf-<?= $key ?>"><?= $label ?></label><small><?= $less ?></small>
        <input type="range" class="form-range" id="cf-<?= $key ?>" name="image_<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" step="1" value="<?= $fit[$key] ?>">
        <small><?= $more ?></small><output id="cf-<?= $key ?>-out"></output>
    </div>
    <?php endforeach; ?>
    <div class="small text-muted mt-2" id="cf-stuck" hidden></div>
    <button type="button" class="btn btn-sm btn-secondary mt-3" id="cf-reset">Reset</button>
</div>
<script>
(function () {
    function el(id) { return document.getElementById('cf-' + id); }
    var box = el('box'), card = el('card'), clip = el('clip'), img = el('img'), stuck = el('stuck');
    var zoom = el('zoom'), x = el('x'), y = el('y');
    function isCut() { return card.classList.contains('is-cut'); }

    // How far (in pixels) an ordinary photo can travel each way at this size.
    function room() {
        var w = clip.clientWidth, h = clip.clientHeight, z = zoom.value / 100;
        if (!img.naturalWidth || !w) return { x: 0, y: 0 };
        var fill = Math.max(w / img.naturalWidth, h / img.naturalHeight) * z;
        return { x: img.naturalWidth * fill - w, y: img.naturalHeight * fill - h };
    }
    function show() {
        img.style.scale = zoom.value / 100;
        if (isCut()) {
            img.style.translate = x.value + '% ' + y.value + '%';
            img.style.objectPosition = img.style.transformOrigin = '';
        } else {
            img.style.translate = '';
            img.style.objectPosition = img.style.transformOrigin = (50 - x.value) + '% ' + (50 - y.value) + '%';
        }
        el('zoom-out').textContent = zoom.value + '%';
        el('x-out').textContent = x.value;
        el('y-out').textContent = y.value;
        var r = room(), noX = r.x < 4, noY = r.y < 4;
        stuck.hidden = isCut() || !img.naturalWidth || !(noX || noY);
        stuck.textContent = 'To move this photo ' + (noX && noY ? 'in any direction' : noX ? 'left or right' : 'up or down') + ', make it a little bigger first.';
    }
    function reset() { zoom.value = 100; x.value = 0; y.value = 0; show(); }
    function kind(cut) {
        card.classList.toggle('is-cut', cut);
        card.classList.toggle('is-photo', !cut);
        zoom.min = cut ? 50 : 100;
        x.min = cut ? -60 : -50; x.max = cut ? 60 : 50;
        y.min = cut ? -60 : -50; y.max = cut ? 100 : 50;
    }
    [zoom, x, y].forEach(function (r) { r.addEventListener('input', show); });
    el('reset').addEventListener('click', reset);
    img.addEventListener('load', show);
    window.addEventListener('resize', show);
    show();

    // Dragging the picture moves the sliders.
    var from = null;
    clip.addEventListener('pointerdown', function (e) {
        e.preventDefault();
        clip.setPointerCapture(e.pointerId);
        clip.classList.add('is-dragging');
        from = { px: e.clientX, py: e.clientY, x: +x.value, y: +y.value };
    });
    clip.addEventListener('pointermove', function (e) {
        if (!from) return;
        var span = isCut() ? { x: img.offsetWidth, y: img.offsetHeight } : room();
        if (span.x > 1) x.value = Math.round(from.x + (e.clientX - from.px) / span.x * 100);
        if (span.y > 1) y.value = Math.round(from.y + (e.clientY - from.py) / span.y * 100);
        show();
    });
    ['pointerup', 'pointercancel'].forEach(function (name) {
        clip.addEventListener(name, function () { from = null; clip.classList.remove('is-dragging'); });
    });

    // A newly chosen file starts fresh. See-through top corners = a cut-out.
    document.querySelector('input[name="image_file"]').addEventListener('change', function () {
        var file = this.files[0];
        if (!file) return;
        var pic = new Image();
        pic.onload = function () {
            var c = document.createElement('canvas'), g = c.getContext('2d');
            c.width = pic.naturalWidth; c.height = pic.naturalHeight;
            g.drawImage(pic, 0, 0);
            kind(file.type !== 'image/jpeg' && [2, c.width - 3].some(function (px) {
                return g.getImageData(Math.max(0, px), Math.min(2, c.height - 1), 1, 1).data[3] < 27;
            }));
            box.hidden = false;
            img.src = pic.src;
            reset();
        };
        pic.src = URL.createObjectURL(file);
    });

    // Follow the colour, title and description as they are edited.
    var words = box.querySelectorAll('.cf-words div');
    document.addEventListener('input', function (e) {
        if (e.target.name === 'title') words[1].textContent = e.target.value;
        if (e.target.name === 'description') words[0].textContent = e.target.value;
        if (e.target.name !== 'style' && e.target.name !== 'custom_colour') return;
        setTimeout(function () {
            var on = document.querySelector('input[name="style"]:checked');
            if (!on || on.value === '') return;
            var sw = on.parentNode.querySelector('.dc-swatch');
            card.style.background = sw.style.background;
            card.style.color = sw.querySelector('b').style.color;
        });
    });
})();
</script>
