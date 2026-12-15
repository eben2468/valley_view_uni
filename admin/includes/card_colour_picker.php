<?php
/**
 * Colour samples for a homepage card, plus a free colour. Posts `style` and
 * `custom_colour`; read them with vvu_deck_posted_style().
 * Set $picker_value (the stored colour) before including, and $picker_auto =
 * true to offer "Automatic" (stores no colour).
 */
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<style>
.dc-colours { display: grid; grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); gap: 12px; }
.dc-own { display: grid; grid-template-columns: 104px 1fr; gap: 16px; align-items: start; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0; }
.dc-colour { position: relative; margin: 0; cursor: pointer; text-align: center; }
.dc-colour input { position: absolute; opacity: 0; }
.dc-swatch { position: relative; display: block; height: 58px; padding: 8px 10px; border-radius: 10px; border: 1px solid rgba(15, 23, 42, .12); text-align: left; line-height: 1.25; }
.dc-swatch b, .dc-swatch i { display: block; font-size: 12px; font-style: normal; font-weight: 600; }
.dc-swatch em { position: absolute; right: 10px; bottom: 10px; width: 12px; height: 12px; border-radius: 50%; }
.dc-name { display: block; margin-top: 5px; font-size: 12px; color: #475569; }
.dc-colour:hover .dc-swatch { border-color: #1e3a8a; }
.dc-colour input:checked + .dc-swatch { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #1e3a8a; }
.dc-colour input:checked ~ .dc-name { color: #1e3a8a; font-weight: 600; }
.dc-colour input:focus-visible + .dc-swatch { outline: 2px solid #f59e0b; outline-offset: 5px; }
</style>
<fieldset class="mb-3"><legend class="form-label" style="font-size:inherit">Card colour</legend>
    <div class="dc-colours">
        <?php if (!empty($picker_auto)): ?>
        <label class="dc-colour">
            <input type="radio" name="style" value="" <?= trim((string) $picker_value) === '' ? 'checked' : '' ?>>
            <span class="dc-swatch" style="background:linear-gradient(100deg,#1e3a8a,#b0479f,#f5b82e)"></span>
            <span class="dc-name">Automatic</span>
        </label>
        <?php endif; ?>
        <?php foreach (vvu_deck_styles() as $key => $s): ?>
        <label class="dc-colour">
            <input type="radio" name="style" value="<?= $key ?>" <?= $picker_value === $key ? 'checked' : '' ?>>
            <span class="dc-swatch" style="background:<?= $s['background'] ?>"><b style="color:<?= $s['title'] ?>">Title</b><i style="color:<?= $s['second'] ?>">text</i><em style="background:<?= $s['dot'] ?>"></em></span>
            <span class="dc-name"><?= $h($s['label']) ?></span>
        </label>
        <?php endforeach; ?>
    </div>
    <?php $own = vvu_deck_is_custom($picker_value); $own_style = vvu_deck_style($own ? $picker_value : '#1e7fb8'); ?>
    <div class="dc-own">
        <label class="dc-colour">
            <input type="radio" name="style" value="custom" id="dc-own" <?= $own ? 'checked' : '' ?>>
            <span class="dc-swatch" id="dc-own-swatch" style="background:<?= $own_style['background'] ?>"><b style="color:<?= $own_style['title'] ?>">Title</b><i style="color:<?= $own_style['second'] ?>">text</i><em style="background:<?= $own_style['dot'] ?>"></em></span>
            <span class="dc-name">Own colour</span>
        </label>
        <div>
            <input type="color" name="custom_colour" id="dc-pick" class="form-control form-control-color" value="<?= $own ? $h($picker_value) : '#1e7fb8' ?>" aria-label="Pick your own colour">
            <small class="text-muted d-block mt-1">Click the box to pick any colour. The words turn white or navy by themselves, whichever is easier to read.</small>
        </div>
    </div></fieldset>
<script>
// Own colour: picking one selects it and updates the small sample.
document.getElementById('dc-pick').addEventListener('input', function () {
    var hex = this.value, sw = document.getElementById('dc-own-swatch');
    var lum = [1, 3, 5].reduce(function (sum, at, i) {
        var v = parseInt(hex.substr(at, 2), 16) / 255;
        return sum + [.2126, .7152, .0722][i] * (v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4));
    }, 0);
    var dark = 1.05 / (lum + .05) >= (lum + .05) / .0735;     // white or navy words
    document.getElementById('dc-own').checked = true;
    sw.style.background = hex;
    sw.querySelector('b').style.color = sw.querySelector('i').style.color = dark ? '#fff' : '#172554';
    sw.querySelector('em').style.background = dark ? '#fbbf24' : '#172554';
});
</script>
