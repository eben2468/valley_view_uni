<?php
/**
 * img.php?w=1600&src=uploads/about/photo.jpg
 *
 * Makes (once) a resized, compressed copy of a local image and redirects to
 * it. Pages are pointed here only until the copy exists; after that they link
 * to the cached file directly (see includes/vvu_images.php).
 *
 * Only images inside the site, at one of the fixed widths, are processed, so
 * this cannot be used to read other files or fill the disk with variants.
 */

require_once __DIR__ . '/includes/vvu_images.php';

$src   = (string) ($_GET['src'] ?? '');
$width = (int) ($_GET['w'] ?? 1600);

$rel = ltrim(str_replace('\\', '/', $src), '/');
$ok  = $rel !== ''
    && strpos($rel, '..') === false
    && preg_match('#^(uploads|images|Education-Website-and-AdminPanel/images|assets|img)/#i', $rel)
    && preg_match('/\.(jpe?g|png|webp)$/i', $rel)
    && in_array($width, vvu_img_widths(), true);

if (!$ok) {
    http_response_code(404);
    exit;
}

$base = vvu_img_site_base();
$dest = vvu_img_make($rel, $width);

if ($dest === '') {
    // Cannot optimise here (no GD, unreadable file…): send the original.
    header('Location: ' . $base . str_replace('%2F', '/', rawurlencode($rel)), true, 302);
    exit;
}

$cacheRel = vvu_img_cache_rel($rel, $width);
header('Cache-Control: public, max-age=86400');
header('Location: ' . $base . $cacheRel, true, 302);
