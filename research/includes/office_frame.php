<?php
/**
 * Research Office pages, served under /research/ instead of /admin/.
 *
 * research/office.php, office-content.php and office-profile.php each call
 * vvro_serve() with the admin page they show. The admin page runs unchanged;
 * this file:
 *   - sends visitors who are not signed in to research/login.php (Research
 *     Office tab) rather than the admin login,
 *   - applies the admin role rules (admin/ scripts get them from admin_auth.php,
 *     which skips them outside admin/),
 *   - rewrites the page's links and redirects so the office pages point at
 *     each other under /research/ and everything else still reaches admin/.
 *
 * research/ and admin/ sit at the same depth, so "../" links work as they are;
 * only same-folder links ("research_office.php", "admin-theme.css") need work.
 */

require_once __DIR__ . '/../../includes/session_bootstrap.php';
require_once __DIR__ . '/../../includes/security_headers.php';
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/admin_roles.php';

/** admin/ file => the research/ page that shows it. */
function vvro_routes(): array
{
    return [
        'research_office.php' => 'office.php',
        'manage_research.php' => 'office-content.php',
        'profile.php'         => 'office-profile.php',
        'logout.php'          => 'office-logout.php',
        'login.php'           => 'login.php?as=office',
    ];
}

/** Rewrites one same-folder admin URL for a page served from research/. */
function vvro_url(string $url): string
{
    if ($url === '' || preg_match('#^(\#|\?|/|\.\./|[a-z][a-z0-9+.-]*:|<\?)#i', $url)) {
        return $url; // fragment, query, absolute, parent-relative, scheme, or PHP
    }
    $file = preg_replace('/[?#].*$/', '', $url);
    $rest = (string) substr($url, strlen($file));
    $routes = vvro_routes();
    if (isset($routes[$file])) {
        $to = $routes[$file];
        if ($rest !== '' && $rest[0] === '?' && strpos($to, '?') !== false) {
            $rest = '&' . substr($rest, 1);
        }
        return $to . $rest;
    }
    return '../admin/' . $url;
}

/** Rewrites the finished page: link attributes, then routed file names left in scripts. */
function vvro_rewrite_html(string $html): string
{
    $html = preg_replace_callback(
        '#\b(href|src|action|data-href)=(["\'])([^"\'<>]*)\2#i',
        function ($m) { return $m[1] . '=' . $m[2] . vvro_url($m[3]) . $m[2]; },
        $html
    );
    // The Ctrl+K search index (window.VVU_PAGE_INDEX) carries its own URLs.
    $html = preg_replace_callback(
        '#"url":"([^"]*)"#',
        function ($m) { return '"url":"' . vvro_url($m[1]) . '"'; },
        $html
    );
    // Plain file names left in inline scripts.
    foreach (vvro_routes() as $from => $to) {
        if ($from === 'login.php') {
            continue;
        }
        $html = preg_replace('#(?<![\w/.-])' . preg_quote($from, '#') . '#', $to, $html);
    }
    return $html;
}

/** Rewrites a relative Location header the admin page set. */
function vvro_fix_redirect(): void
{
    foreach (headers_list() as $h) {
        if (stripos($h, 'Location:') === 0) {
            $to = trim(substr($h, 9));
            $fixed = vvro_url($to);
            if ($fixed !== $to) {
                header('Location: ' . $fixed, true);
            }
        }
    }
}

/** Runs an admin/ page as a Research Office page. Does not return. */
function vvro_serve(string $adminFile): void
{
    global $pdo;

    if (!isset($_SESSION['admin_id'])) {
        $target = $_SERVER['REQUEST_URI'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $target !== '' && $target[0] === '/' && strpos($target, '//') !== 0) {
            $_SESSION['vvro_after_login'] = $target;
        }
        header('Location: login.php?as=office');
        exit;
    }
    if (!vvu_admin_may_open($pdo, $adminFile)) {
        header('Location: ' . vvro_url(vvu_admin_home($pdo)));
        exit;
    }

    header_register_callback('vvro_fix_redirect');
    ob_start('vvro_rewrite_html');

    // The admin page includes header.php, sidebar.php and "../includes/…"
    // relative to its own folder, and reads its own name from SCRIPT_NAME
    // (active menu item, page title).
    $adminDir = realpath(__DIR__ . '/../../admin');
    chdir($adminDir);
    $_SERVER['SCRIPT_NAME'] = preg_replace('#[^/]+$#', $adminFile, $_SERVER['SCRIPT_NAME'], 1);
    $_SERVER['PHP_SELF']    = $_SERVER['SCRIPT_NAME'];

    // Variables the admin page creates must live at file scope for its includes.
    $GLOBALS['vvro_file'] = $adminDir . DIRECTORY_SEPARATOR . $adminFile;
}
