<?php
/**
 * Renders the full fee schedule from a data file such as
 * includes/fees_2026_27.php. Expects $fees (the array that file returns).
 * Everything is escaped on output; the data file holds plain text only.
 */
if (empty($fees) || !is_array($fees)) return;

$fs_e   = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$fs_n   = fn($n) => $n === null ? '—' : number_format((float) $n);
$fs_id  = fn($s) => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');

$fs_faculties = [];
foreach ($fees['groups'] as $g) $fs_faculties[$g['faculty']] = true;
$fs_faculties = array_keys($fs_faculties);
?>
<style>
    .fs-band { padding: 72px 0; background: #fff; }
    .fs-band--tint { background: #f6f8fc; }
    .fs-shell { max-width: 1180px; margin: 0 auto; padding: 0 16px; }
    .fs-head { text-align: center; max-width: 760px; margin: 0 auto 36px; }
    .fs-kicker { display: block; margin-bottom: 10px; color: #b45309; font-size: 12px; font-weight: 600; letter-spacing: .2em; text-transform: uppercase; }
    .fs-title { font-family: var(--vvu-title-font); color: #1e3a8a; font-size: 34px; font-weight: 600; line-height: 1.2; margin: 0 0 12px; }
    .fs-lead { color: #5b6475; font-size: 16px; line-height: 1.7; margin: 0; }
    .fs-meta { display: inline-flex; flex-wrap: wrap; justify-content: center; gap: 6px 18px; margin-top: 14px; color: #6b7280; font-size: 13px; }
    .fs-meta strong { color: #1e3a8a; font-weight: 600; }

    /* Filter */
    .fs-filter { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin: 0 0 28px; }
    .fs-chip { padding: 8px 16px; border-radius: 999px; border: 1px solid #d6dce8; background: #fff; color: #374151; font-size: 13.5px; font-weight: 600; cursor: pointer; transition: all .2s ease; }
    .fs-chip:hover { border-color: #1e3a8a; color: #1e3a8a; }
    .fs-chip[aria-pressed="true"] { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }

    /* Fee table cards */
    .fs-groups { display: grid; gap: 22px; counter-reset: fsg; }
    .fs-group { counter-increment: fsg; background: #fff; border: 1px solid #e6eaf2; border-radius: 18px; box-shadow: 0 14px 34px -30px rgba(15,23,42,.5); overflow: hidden; }
    .fs-group[hidden] { display: none; }
    .fs-group-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px 24px; padding: 22px 24px 16px; border-bottom: 1px solid #eef1f6; }
    .fs-group-top { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
    .fs-group-num { font-family: var(--vvu-title-font); font-size: 24px; font-weight: 600; line-height: 1; color: #1e3a8a; }
    .fs-group-num::before { content: counter(fsg, decimal-leading-zero); }
    .fs-group-fac { display: inline-flex; align-items: center; gap: 12px; color: #6b7280; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
    .fs-group-fac::before { content: ""; width: 1px; height: 18px; background: #cbd2df; }
    .fs-group-title { color: #1e3a8a; font-size: 18px; font-weight: 600; line-height: 1.35; }
    .fs-group-facts { display: flex; flex-wrap: wrap; gap: 8px; }
    .fs-pill { padding: 5px 12px; border-radius: 999px; background: #f5f7fb; color: #374151; font-size: 12.5px; font-weight: 600; }
    .fs-pill b { color: #b45309; font-weight: 700; }

    .fs-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .fs-table { width: 100%; min-width: 640px; border-collapse: collapse; font-size: 14.5px; font-variant-numeric: tabular-nums; }
    .fs-table th, .fs-table td { padding: 11px 16px; text-align: right; border-bottom: 1px solid #eef1f6; white-space: nowrap; }
    .fs-table th:first-child, .fs-table td:first-child { text-align: left; white-space: normal; }
    .fs-table thead th { color: #6b7280; font-size: 11px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; background: #fafbfd; }
    .fs-table thead tr:first-child th { color: #1e3a8a; font-size: 12px; letter-spacing: .1em; border-bottom-color: #e6eaf2; }
    .fs-table .fs-split { border-left: 1px solid #eef1f6; }
    .fs-table tbody td { color: #374151; }
    .fs-table tbody td:first-child { color: #1f2937; font-weight: 600; }
    .fs-table .fs-total { color: #1e3a8a; font-weight: 700; }
    .fs-table tbody tr:hover td { background: #fbfcfe; }
    .fs-table .fs-subhead td { padding-top: 16px; color: #b45309 !important; font-size: 11.5px; font-weight: 600 !important; letter-spacing: .14em; text-transform: uppercase; background: #fff !important; }
    .fs-table tbody tr:last-child td { border-bottom: 0; }
    .fs-group-foot { display: flex; flex-wrap: wrap; gap: 6px 18px; padding: 14px 24px 18px; border-top: 1px solid #eef1f6; background: #fafbfd; color: #5b6475; font-size: 13.5px; line-height: 1.6; }
    .fs-group-foot strong { color: #1f2937; font-weight: 600; }
    .fs-group-foot a { color: #1e3a8a; font-weight: 600; text-decoration: underline; }
    .fs-note { margin: 0; padding: 14px 24px; border-top: 1px solid #eef1f6; color: #5b6475; font-size: 13.5px; line-height: 1.6; }

    /* Where to pay */
    .fs-accounts { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; }
    .fs-account { position: relative; background: #fff; border: 1px solid #e6eaf2; border-radius: 16px; padding: 20px 22px 22px; }
    .fs-account::after { content: ""; position: absolute; left: 0; bottom: 0; height: 3px; width: 40px; background: #f59e0b; border-radius: 0 3px 0 0; }
    .fs-account-label { display: block; margin-bottom: 12px; color: #b45309; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
    .fs-account-opt + .fs-account-opt { margin-top: 14px; padding-top: 14px; border-top: 1px dashed #e2e8f0; }
    .fs-account-or { display: block; margin: 12px 0 0; color: #9ca3af; font-size: 11px; font-weight: 600; letter-spacing: .16em; }
    .fs-bank { color: #1e3a8a; font-size: 15.5px; font-weight: 600; }
    .fs-acct { margin-top: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; color: #111827; font-size: 17px; font-weight: 600; letter-spacing: .04em; }
    .fs-acct-meta { margin-top: 4px; color: #6b7280; font-size: 13px; }
    .fs-momo { display: inline-block; margin-top: 8px; padding: 3px 10px; border-radius: 6px; background: #fff7e6; color: #92400e; font-size: 13px; font-weight: 600; }
    .fs-momo-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 10px 14px; margin: -8px auto 26px; max-width: 820px; padding: 14px 20px; background: #fff; border: 1px solid #e6eaf2; border-radius: 14px; }
    .fs-momo-bar-lbl { color: #b45309; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
    .fs-momo-code { padding: 6px 14px; border-radius: 8px; background: #1e3a8a; color: #fff; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 17px; font-weight: 700; letter-spacing: .04em; }
    .fs-momo-item { display: inline-flex; flex-direction: column; align-items: center; gap: 4px; }
    .fs-momo-for { color: #6b7280; font-size: 11.5px; font-weight: 600; }
    .fs-momo-bar-txt { flex-basis: 100%; text-align: center; color: #5b6475; font-size: 13.5px; }
    .dark .fs-momo-bar { background: #1f2937; border-color: #374151; }
    .fs-callout { margin: 22px auto 0; max-width: 820px; padding: 14px 18px; border: 1px solid #eef1f6; background: #fff; border-radius: 8px; color: #374151; font-size: 14.5px; line-height: 1.6; text-align: left; }

    /* Policy + other charges */
    .fs-cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
    .fs-panel { background: #fff; border: 1px solid #e6eaf2; border-radius: 16px; padding: 22px 24px 24px; }
    .fs-panel-title { color: #1e3a8a; font-size: 17px; font-weight: 600; margin: 0 0 4px; }
    .fs-panel-sub { color: #6b7280; font-size: 13px; margin: 0 0 16px; }
    .fs-steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .fs-step { padding: 14px 12px; border-radius: 12px; background: #f6f8fc; text-align: center; }
    .fs-step b { display: block; font-family: var(--vvu-title-font); color: #1e3a8a; font-size: 26px; font-weight: 600; line-height: 1; }
    .fs-step span { display: block; margin-top: 6px; color: #5b6475; font-size: 12.5px; line-height: 1.4; }
    .fs-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
    .fs-list li { display: flex; gap: 12px; color: #374151; font-size: 14.5px; line-height: 1.55; }
    .fs-list li::before { content: ""; flex: 0 0 12px; height: 2px; margin-top: .75em; background: #d97706; border-radius: 1px; }
    .fs-list b { color: #1e3a8a; font-weight: 600; }
    .fs-price { width: 100%; border-collapse: collapse; font-size: 14.5px; font-variant-numeric: tabular-nums; }
    .fs-price td { padding: 10px 0; border-bottom: 1px solid #eef1f6; color: #374151; }
    .fs-price td:last-child { text-align: right; color: #1e3a8a; font-weight: 700; white-space: nowrap; }
    .fs-price tr:last-child td { border-bottom: 0; }
    .fs-small { margin: 12px 0 0; color: #6b7280; font-size: 13px; line-height: 1.6; }

    @media (max-width: 640px) {
        .fs-band { padding: 52px 0; }
        .fs-title { font-size: 26px; }
        .fs-steps { grid-template-columns: 1fr; }
        .fs-group-head, .fs-group-foot, .fs-note { padding-left: 18px; padding-right: 18px; }
    }
    .dark .fs-band { background: #111827; } .dark .fs-band--tint { background: #0b1220; }
    .dark .fs-group, .dark .fs-account, .dark .fs-panel, .dark .fs-callout, .dark .fs-chip { background: #1f2937; border-color: #374151; }
    .dark .fs-title, .dark .fs-group-title, .dark .fs-group-num, .dark .fs-bank, .dark .fs-panel-title, .dark .fs-table .fs-total, .dark .fs-price td:last-child { color: #bfdbfe; }
    .dark .fs-table td, .dark .fs-table tbody td:first-child, .dark .fs-acct, .dark .fs-list li, .dark .fs-price td { color: #e5e7eb; }
    .dark .fs-table thead th, .dark .fs-group-foot, .dark .fs-step { background: #111827; }
</style>

<!-- ========== Fee schedule ========== -->
<section class="fs-band" id="fees-<?php echo $fs_id($fees['year']); ?>">
    <div class="fs-shell">
        <div class="fs-head">
            <span class="fs-kicker"><?php echo $fs_e($fees['year']); ?> Academic Year</span>
            <div class="fs-title" role="heading" aria-level="2">Fees per Semester</div>
            <p class="fs-lead">Official fees for all campuses. Amounts are in Ghana cedis (GHS) per semester unless stated otherwise, split into tuition and general fees.</p>
            <div class="fs-meta"><span>Effective <strong><?php echo $fs_e($fees['effective']); ?></strong></span></div>
        </div>

        <div class="fs-filter" role="group" aria-label="Show fees for">
            <button type="button" class="fs-chip" data-fs-filter="all" aria-pressed="true">All programmes</button>
            <?php foreach ($fs_faculties as $fac): ?>
            <button type="button" class="fs-chip" data-fs-filter="<?php echo $fs_e($fs_id($fac)); ?>" aria-pressed="false"><?php echo $fs_e($fac); ?></button>
            <?php endforeach; ?>
        </div>

        <div class="fs-groups">
            <?php foreach ($fees['groups'] as $g): ?>
            <article class="fs-group" data-fs-faculty="<?php echo $fs_e($fs_id($g['faculty'])); ?>">
                <header class="fs-group-head">
                    <div>
                        <div class="fs-group-top" aria-hidden="true"><span class="fs-group-num"></span><span class="fs-group-fac"><?php echo $fs_e($g['faculty']); ?></span></div>
                        <div class="fs-group-title" role="heading" aria-level="3"><?php echo $fs_e($g['title']); ?></div>
                    </div>
                    <div class="fs-group-facts">
                        <span class="fs-pill">All campuses</span>
                        <?php if (!empty($g['credit'])): ?>
                        <span class="fs-pill">Credit limit <b><?php echo (int) $g['credit']; ?></b></span>
                        <?php endif; ?>
                    </div>
                </header>

                <div class="fs-table-wrap">
                    <table class="fs-table">
                        <?php if ($g['type'] === 'split'): ?>
                        <thead>
                            <tr>
                                <th rowspan="2" scope="col">Programme</th>
                                <th colspan="3" scope="colgroup" class="fs-split" style="text-align:center;">Continuing students</th>
                                <th colspan="3" scope="colgroup" class="fs-split" style="text-align:center;">Fresh students</th>
                            </tr>
                            <tr>
                                <th scope="col" class="fs-split">Tuition</th><th scope="col">General</th><th scope="col">Total</th>
                                <th scope="col" class="fs-split">Tuition</th><th scope="col">General</th><th scope="col">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($g['rows'] as $r): ?>
                            <tr>
                                <td><?php echo $fs_e($r[0]); ?></td>
                                <td class="fs-split"><?php echo $fs_n($r[1]); ?></td><td><?php echo $fs_n($r[2]); ?></td><td class="fs-total"><?php echo $fs_n($r[3]); ?></td>
                                <td class="fs-split"><?php echo $fs_n($r[4]); ?></td><td><?php echo $fs_n($r[5]); ?></td><td class="fs-total"><?php echo $fs_n($r[6]); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>

                        <?php elseif ($g['type'] === 'simple'): ?>
                        <thead>
                            <tr><th scope="col">Programme</th><th scope="col" class="fs-split">Continuing students</th><th scope="col">Fresh students</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($g['rows'] as $r): ?>
                            <?php if (isset($r['heading'])): ?>
                            <tr class="fs-subhead"><td colspan="3"><?php echo $fs_e($r['heading']); ?></td></tr>
                            <?php else: ?>
                            <tr><td><?php echo $fs_e($r[0]); ?></td><td class="fs-split fs-total"><?php echo $fs_n($r[1]); ?></td><td class="fs-total"><?php echo $fs_n($r[2]); ?></td></tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>

                        <?php else: /* predegree */ ?>
                        <thead>
                            <tr><th scope="col">Programme</th><th scope="col" class="fs-split">Tuition</th><th scope="col">General</th><th scope="col">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($g['rows'] as $r): ?>
                            <tr>
                                <td><?php echo $fs_e($r[0]); ?><br><span style="font-weight:400;color:#6b7280;font-size:12.5px;"><?php echo $fs_e($r[5]); ?></span></td>
                                <td class="fs-split"><?php echo $fs_n($r[1]); ?></td>
                                <td><?php echo $fs_n($r[2]); ?></td>
                                <td class="fs-total"><?php echo $fs_e($r[4]) . ' ' . $fs_n($r[3]); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <?php endif; ?>
                    </table>
                </div>

                <?php if (!empty($g['note'])): ?>
                <p class="fs-note"><?php echo $fs_e($g['note']); ?></p>
                <?php endif; ?>

                <div class="fs-group-foot">
                    <span><strong>Pay into:</strong>
                    <?php
                    $fs_pay = [];
                    foreach ($g['pay'] as $key) {
                        $acc = $fees['accounts'][$key] ?? null;
                        if (!$acc) continue;
                        $parts = [];
                        foreach ($acc['options'] as $o) $parts[] = $fs_e($o['bank']) . ' ' . $fs_e($o['number']);
                        $fs_pay[] = (count($g['pay']) > 1 ? $fs_e($acc['label']) . ' — ' : '') . implode(' or ', $parts);
                    }
                    echo implode('; ', $fs_pay);
                    ?>. <a href="#where-to-pay">All payment details</a></span>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== Where to pay ========== -->
<section class="fs-band fs-band--tint" id="where-to-pay">
    <div class="fs-shell">
        <div class="fs-head">
            <span class="fs-kicker">Pay all fees together</span>
            <div class="fs-title" role="heading" aria-level="2">Where to Pay</div>
            <p class="fs-lead">Pay into the account for your group of students. All accounts are in the name of <strong style="color:#1e3a8a;">Valley View University</strong>.</p>
        </div>
        <?php if (!empty($fees["momo_codes"])): ?>
        <div class="fs-momo-bar">
            <span class="fs-momo-bar-lbl">Pay by mobile money</span>
            <?php foreach ($fees["momo_codes"] as $code): $code = (array) $code; ?><span class="fs-momo-item"><span class="fs-momo-code"><?php echo $fs_e($code[0]); ?></span><?php if (!empty($code[1])): ?><span class="fs-momo-for"><?php echo $fs_e($code[1]); ?></span><?php endif; ?></span><?php endforeach; ?>
            <span class="fs-momo-bar-txt">Dial a short code on your phone and follow the prompts to pay your fees.</span>
        </div>
        <?php endif; ?>
        <div class="fs-accounts">
            <?php foreach ($fees['accounts'] as $acc): ?>
            <div class="fs-account">
                <span class="fs-account-label"><?php echo $fs_e($acc['label']); ?></span>
                <?php foreach ($acc['options'] as $i => $o): ?>
                <?php if ($i > 0): ?><span class="fs-account-or">OR</span><?php endif; ?>
                <div class="fs-account-opt">
                    <div class="fs-bank"><?php echo $fs_e($o['bank']); ?></div>
                    <div class="fs-acct"><?php echo $fs_e($o['number']); ?></div>
                    <div class="fs-acct-meta">Branch: <?php echo $fs_e($o['branch']); ?></div>
                    <?php if ($o['momo'] !== ''): ?><span class="fs-momo">Mobile money <?php echo $fs_e($o['momo']); ?></span><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="fs-callout">Pay all your fees together into one account and keep your proof of payment. You need it at the Finance Office to claim the 5% waiver for paying in full before reopening.</p>
    </div>
</section>

<!-- ========== Payment policy + other charges ========== -->
<section class="fs-band" id="payment-policy">
    <div class="fs-shell">
        <div class="fs-head">
            <span class="fs-kicker">Fees payment policy</span>
            <div class="fs-title" role="heading" aria-level="2">Payment Plan, Discounts &amp; Other Charges</div>
        </div>

        <div class="fs-cols">
            <div class="fs-panel">
                <div class="fs-panel-title" role="heading" aria-level="3">Paying tuition in instalments</div>
                <p class="fs-panel-sub">Minimum amount paid by each point in the semester</p>
                <div class="fs-steps">
                    <?php foreach ($fees['instalments'] as $s): ?>
                    <div class="fs-step"><b><?php echo $fs_e($s[0]); ?></b><span><?php echo $fs_e($s[1]); ?></span></div>
                    <?php endforeach; ?>
                </div>
                <p class="fs-small"><?php echo $fs_e($fees['extra_credit']); ?></p>
            </div>

            <div class="fs-panel">
                <div class="fs-panel-title" role="heading" aria-level="3">Discounts</div>
                <p class="fs-panel-sub">Undergraduate programmes · given by the Office of Student Financial Services</p>
                <ul class="fs-list">
                    <?php foreach ($fees['discounts'] as $d): ?><li><span><b><?php echo $fs_e($d[0]); ?></b> <?php echo $fs_e($d[1]); ?></span></li><?php endforeach; ?>
                </ul>
                <div class="fs-panel-title" role="heading" aria-level="3" style="margin-top:20px;">Adventist scholarships</div>
                <p class="fs-panel-sub">Given by the Seventh-day Adventist Church in Ghana</p>
                <ul class="fs-list">
                    <?php foreach ($fees['scholarships'] as $d): ?><li><span><b><?php echo $fs_e($d[0]); ?></b> <?php echo $fs_e($d[1]); ?></span></li><?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="fs-cols" style="margin-top:20px;">
            <div class="fs-panel">
                <div class="fs-panel-title" role="heading" aria-level="3">Feeding</div>
                <p class="fs-panel-sub">Meal plan options, per semester (GHS)</p>
                <table class="fs-price"><tbody>
                    <?php foreach ($fees['feeding'] as $f): ?><tr><td><?php echo $fs_e($f[0]); ?></td><td><?php echo $fs_n($f[1]); ?></td></tr><?php endforeach; ?>
                </tbody></table>
            </div>
            <div class="fs-panel">
                <div class="fs-panel-title" role="heading" aria-level="3">Accommodation</div>
                <p class="fs-panel-sub">Residential fee per student, per semester (GHS)</p>
                <table class="fs-price"><tbody>
                    <?php foreach ($fees['residential'] as $f): ?><tr><td><?php echo $fs_e($f[0]); ?></td><td><?php echo $fs_n($f[1]); ?></td></tr><?php endforeach; ?>
                </tbody></table>
                <p class="fs-small"><?php echo $fs_e($fees['residential_note']); ?></p>
            </div>
            <div class="fs-panel">
                <div class="fs-panel-title" role="heading" aria-level="3">Other mandatory charges</div>
                <p class="fs-panel-sub">Undergraduate programmes</p>
                <table class="fs-price"><tbody>
                    <?php foreach ($fees['mandatory'] as $f): ?><tr><td><?php echo $fs_e($f[0]); ?></td><td><?php echo $fs_e($f[1]); ?></td></tr><?php endforeach; ?>
                </tbody></table>
                <p class="fs-small"><?php echo $fs_e($fees['medical_note']); ?></p>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var chips = document.querySelectorAll('[data-fs-filter]');
    var groups = document.querySelectorAll('[data-fs-faculty]');
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var f = chip.getAttribute('data-fs-filter');
            chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
            groups.forEach(function (g) { g.hidden = !(f === 'all' || g.getAttribute('data-fs-faculty') === f); });
        });
    });
})();
</script>
