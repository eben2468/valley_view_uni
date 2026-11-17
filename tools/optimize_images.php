<?php
/**
 * Prepares the optimised image copies in advance, so the first visitor to a
 * page does not wait while its photos are converted (see includes/vvu_images.php).
 *
 *   php tools/optimize_images.php            # every image over 120 KB, at 1600 and 1920 px
 *   php tools/optimize_images.php 800 1600   # chosen widths
 *
 * Safe to run again: images that already have a copy are skipped. Run from
 * the command line only (tools/ is blocked from the web).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['DOCUMENT_ROOT'] = $_SERVER['DOCUMENT_ROOT'] ?? '';
require_once __DIR__ . '/../includes/vvu_images.php';

if (!vvu_img_enabled()) {
    fwrite(STDERR, "The PHP GD extension is not installed, so images cannot be optimised.\n"
        . "On Ubuntu: sudo apt install php8.3-gd && sudo systemctl reload php8.3-fpm\n");
    exit(1);
}

$widths = array_values(array_intersect(array_map('intval', array_slice($argv, 1)), vvu_img_widths())) ?: [1600, 1920];
$root   = vvu_img_site_root();
$dirs   = ['uploads', 'images', 'Education-Website-and-AdminPanel/images'];

$done = $skipped = $failed = 0;
$saved = 0;
foreach ($dirs as $dir) {
    if (!is_dir("$root/$dir")) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (strpos($path, '/uploads/cache/') !== false || !preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
            continue;
        }
        if ($file->getSize() < vvu_img_min_bytes()) {
            continue;
        }
        $rel = substr($path, strlen($root) + 1);
        foreach ($widths as $w) {
            $dest = $root . '/' . vvu_img_cache_rel($rel, $w);
            if (is_file($dest) || is_file($dest . '.skip')) {
                $skipped++;
                continue;
            }
            $out = vvu_img_make($rel, $w);
            if ($out !== '') {
                $done++;
                $saved += $file->getSize() - filesize($out);
                echo sprintf("%-70s %5d px  %6d KB -> %5d KB\n", substr($rel, -70), $w, $file->getSize() / 1024, filesize($out) / 1024);
            } elseif (is_file($dest . '.skip')) {
                $skipped++;
            } else {
                $failed++;
            }
        }
    }
}
printf("\nDone: %d copies made, %d already there or not worth it, %d failed. About %d MB smaller per full view.\n",
    $done, $skipped, $failed, $saved / 1048576);
