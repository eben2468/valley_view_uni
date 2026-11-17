<?php
/**
 * Faster images for the whole public site.
 *
 * Editors upload photos straight from cameras — some banners are 20+ MB — and
 * every visitor downloads them in full. This serves a resized, compressed
 * WebP copy instead:
 *
 *   uploads/about/IMG_9271.jpg (23 MB)
 *     → uploads/cache/img/1600/3f2a…-IMG_9271.webp (~250 KB)
 *
 * The copy is made once, the first time the image is requested
 * (img.php does the work), and reused from then on. Images that are already
 * small, or anything that is not a local JPEG/PNG/WebP, are left alone; when
 * the server has no GD library, nothing changes at all.
 *
 * vvu_optimize_html() is run over every public page by includes/header.php.
 * It also adds loading="lazy" to images and embeds below the first screen,
 * so a slow connection fetches what the visitor can actually see first.
 */

if (!function_exists('vvu_img_enabled')) {

/** Widths copies are made at — a small, fixed set keeps the cache small. */
function vvu_img_widths()
{
    return [480, 800, 1200, 1600, 1920];
}

/** Below this size an image is served as it is. */
function vvu_img_min_bytes()
{
    return 120 * 1024;
}

/** True when this server can resize images. */
function vvu_img_enabled()
{
    static $ok = null;
    if ($ok === null) {
        $ok = extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }
    return $ok;
}

/** Absolute filesystem path of the site root (the folder above includes/). */
function vvu_img_site_root()
{
    static $root = null;
    if ($root === null) {
        $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    }
    return $root;
}

/** The site's URL path, e.g. "/" on the live site or "/valley_view_uni/" locally. */
function vvu_img_site_base()
{
    static $base = null;
    if ($base === null) {
        $doc  = str_replace('\\', '/', rtrim((string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
        $root = vvu_img_site_root();
        $base = ($doc !== '' && stripos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
        $base = '/' . trim($base, '/') . '/';
        $base = $base === '//' ? '/' : $base;
    }
    return $base;
}

/** The cached copy's path relative to the site root. */
function vvu_img_cache_rel($rel, $width)
{
    $name = pathinfo($rel, PATHINFO_FILENAME);
    $name = substr(preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), 0, 60);
    $ext  = function_exists('imagewebp') ? 'webp' : 'jpg';
    return 'uploads/cache/img/' . (int) $width . '/' . substr(sha1($rel), 0, 12) . '-' . $name . '.' . $ext;
}

/**
 * Resolves an image URL as written in a page ("uploads/x.jpg",
 * "../uploads/x.jpg", "/valley_view_uni/uploads/x.jpg") to a path relative
 * to the site root, or '' when it is not a local, optimisable image.
 */
function vvu_img_local_rel($src)
{
    $src = html_entity_decode(trim((string) $src), ENT_QUOTES);
    if ($src === '' || preg_match('#^(data:|https?:|//)#i', $src)) {
        return '';
    }
    $path = parse_url($src, PHP_URL_PATH);
    if (!$path || !preg_match('/\.(jpe?g|png|webp)$/i', $path) || strpos($path, 'uploads/cache/') !== false) {
        return '';
    }
    $path = rawurldecode($path);
    if ($path[0] === '/') {
        $base = vvu_img_site_base();
        if (stripos($path, $base) !== 0) {
            return '';
        }
        $rel = substr($path, strlen($base));
    } else {
        // Relative to the page's own folder (research/ pages use "../").
        $pageDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
        $abs = realpath($pageDir . '/' . $path);
        if (!$abs) {
            return '';
        }
        $abs  = str_replace('\\', '/', $abs);
        $root = vvu_img_site_root();
        if (stripos($abs, $root . '/') !== 0) {
            return '';
        }
        $rel = substr($abs, strlen($root) + 1);
    }
    $rel = ltrim($rel, '/');
    return (strpos($rel, '..') === false && is_file(vvu_img_site_root() . '/' . $rel)) ? $rel : '';
}

/**
 * The URL to use for a local image at (up to) $width pixels wide: the cached
 * copy when it exists, img.php (which makes it) when it does not, or the
 * original when it is small or cannot be optimised.
 */
function vvu_img_url($src, $width = 1600)
{
    if (!vvu_img_enabled()) {
        return $src;
    }
    $rel = vvu_img_local_rel($src);
    if ($rel === '') {
        return $src;
    }
    $file = vvu_img_site_root() . '/' . $rel;
    $size = @filesize($file);
    if ($size === false || $size < vvu_img_min_bytes()) {
        return $src;
    }
    // Snap to the nearest copy width at or above what was asked for.
    $w = 1920;
    foreach (vvu_img_widths() as $cw) {
        if ($cw >= $width) { $w = $cw; break; }
    }
    $cacheRel = vvu_img_cache_rel($rel, $w);
    $cacheAbs = vvu_img_site_root() . '/' . $cacheRel;
    // Already as small as it gets (see vvu_img_make): serve the original.
    if (is_file($cacheAbs . '.skip') && @filemtime($cacheAbs . '.skip') >= @filemtime($file)) {
        return $src;
    }
    if (is_file($cacheAbs) && @filemtime($cacheAbs) >= @filemtime($file)) {
        return vvu_img_site_base() . $cacheRel;
    }
    // Extensionless: the site's clean-URL rules redirect GET /img.php to /img.
    return vvu_img_site_base() . 'img?w=' . $w . '&src=' . rawurlencode($rel);
}

/**
 * Makes the cached copy. Returns its absolute path, or '' on failure.
 * Only ever shrinks; never upscales.
 */
function vvu_img_make($rel, $width)
{
    if (!vvu_img_enabled() || !in_array((int) $width, vvu_img_widths(), true)) {
        return '';
    }
    $rel = ltrim(str_replace('\\', '/', (string) $rel), '/');
    if ($rel === '' || strpos($rel, '..') !== false || !preg_match('/\.(jpe?g|png|webp)$/i', $rel)) {
        return '';
    }
    $src = vvu_img_site_root() . '/' . $rel;
    if (!is_file($src)) {
        return '';
    }
    $dest = vvu_img_site_root() . '/' . vvu_img_cache_rel($rel, $width);
    if (is_file($dest) && filemtime($dest) >= filemtime($src)) {
        return $dest;
    }
    if (is_file($dest . '.skip') && filemtime($dest . '.skip') >= filemtime($src)) {
        return '';
    }

    @ini_set('memory_limit', '768M');
    @set_time_limit(120);
    $info = @getimagesize($src);
    if (!$info) {
        return '';
    }
    switch ($info[2]) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($src); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($src);  break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
        default:             $img = false;
    }
    if (!$img) {
        return '';
    }

    // Camera photos often store their rotation in EXIF rather than the pixels.
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $rot = ['3' => 180, '6' => -90, '8' => 90][(string) ($exif['Orientation'] ?? '')] ?? 0;
        if ($rot) {
            $r = imagerotate($img, $rot, 0);
            if ($r) { imagedestroy($img); $img = $r; }
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, $width / max(1, $w));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
    // Halve first for big reductions — one bilinear pass from 6000px to
    // 1600px skips pixels and leaves photos soft.
    $step = $img;
    $sw = $w;
    $sh = $h;
    while ($sw / 2 >= $nw && $sh / 2 >= $nh) {
        $hw = (int) floor($sw / 2);
        $hh = (int) floor($sh / 2);
        $half = imagecreatetruecolor($hw, $hh);
        imagealphablending($half, false);
        imagesavealpha($half, true);
        imagecopyresampled($half, $step, 0, 0, 0, 0, $hw, $hh, $sw, $sh);
        if ($step !== $img) { imagedestroy($step); }
        $step = $half;
        $sw = $hw;
        $sh = $hh;
    }
    imagecopyresampled($out, $step, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
    if ($step !== $img) { imagedestroy($step); }
    imagedestroy($img);

    $dir = dirname($dest);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        imagedestroy($out);
        return '';
    }
    $tmp = $dest . '.' . getmypid() . '.tmp';
    $ok = function_exists('imagewebp') ? @imagewebp($out, $tmp, 78) : @imagejpeg($out, $tmp, 82);
    imagedestroy($out);
    if (!$ok || !@rename($tmp, $dest)) {
        @unlink($tmp);
        return '';
    }
    @chmod($dest, 0644);
    // A copy that is not smaller than the original is pointless: drop it and
    // leave a marker, so pages keep linking straight to the original.
    if (filesize($dest) >= filesize($src)) {
        @unlink($dest);
        @touch($dest . '.skip');
        return '';
    }
    @unlink($dest . '.skip');
    return $dest;
}

/**
 * Rewrites a finished page: local images and CSS backgrounds point at their
 * optimised copies, and everything below the first screen loads lazily.
 */
function vvu_optimize_html($html)
{
    if (!is_string($html) || $html === '' || stripos($html, '<html') === false) {
        return $html;
    }
    $seen = 0;

    // <img …>
    $html = preg_replace_callback('#<img\b[^>]*>#i', function ($m) use (&$seen) {
        $tag = $m[0];
        $seen++;
        if (preg_match('#\bsrc\s*=\s*(["\'])(.*?)\1#i', $tag, $s)) {
            $width = 1600;
            if (preg_match('#\bwidth\s*=\s*["\']?(\d+)#i', $tag, $wm) && (int) $wm[1] > 0) {
                $width = min(1920, max(480, (int) $wm[1] * 2));      // 2x for sharp screens
            }
            $new = vvu_img_url($s[2], $width);
            if ($new !== $s[2]) {
                $tag = str_replace($s[0], 'src=' . $s[1] . htmlspecialchars($new, ENT_QUOTES) . $s[1], $tag);
            }
        }
        // The logo and the first banner should arrive at once; the rest can wait.
        if ($seen > 3 && !preg_match('#\bloading\s*=#i', $tag)) {
            $tag = preg_replace('#^<img\b#i', '<img loading="lazy"', $tag);
        }
        if (!preg_match('#\bdecoding\s*=#i', $tag)) {
            $tag = preg_replace('#^<img\b#i', '<img decoding="async"', $tag);
        }
        return $tag;
    }, $html);

    // style="background-image:url('…')" — the page banners
    $html = preg_replace_callback('#url\(\s*(["\']?)([^"\')]+\.(?:jpe?g|png|webp))\1\s*\)#i', function ($m) {
        $new = vvu_img_url($m[2], 1920);
        return $new === $m[2] ? $m[0] : 'url(' . $m[1] . htmlspecialchars($new, ENT_QUOTES) . $m[1] . ')';
    }, $html);

    // Maps and videos are heavy; load them when scrolled to.
    $html = preg_replace('#<iframe\b(?![^>]*\bloading\s*=)#i', '<iframe loading="lazy"', $html);

    return $html;
}

} // vvu_img_enabled
