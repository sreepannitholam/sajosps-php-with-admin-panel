<?php
/**
 * Public front controller – every public URL is routed through here.
 *
 *   /                         home
 *   /current                  latest published issue
 *   /issues                   archive (filters: q, year, half, page)
 *   /issues/{slug}            a single issue, e.g. /issues/jan-2026
 *   /about … /contact         static pages
 *   POST /contact, /order-form, /subscribe
 *
 * Old *.html URLs from the static site are 301-redirected to their new address.
 */
define('APP_ROOT', __DIR__);

// PHP built-in dev server (php -S localhost:8000 index.php): let it serve real static files,
// but never expose the internal folders.
if (PHP_SAPI === 'cli-server') {
    $p = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (preg_match('~^/(includes|pages|database)(/|$)|/\.~', $p)) {
        http_response_code(403);
        exit('Forbidden');
    }
    if ($p !== '/' && is_dir(__DIR__ . $p) && is_file(rtrim(__DIR__ . $p, '/') . '/index.php')) {
        return false; // e.g. /admin/
    }
    if ($p !== '/' && is_file(__DIR__ . $p)) {
        if (substr($p, -4) === '.php' && strpos($p, '/admin/') === 0) {
            return false; // run admin scripts directly
        }
        if (substr($p, -4) !== '.php') {
            return false;
        }
    }
}

require APP_ROOT . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Resolve the requested route
// ---------------------------------------------------------------------------
if (isset($_GET['r']) && is_string($_GET['r'])) {
    $route = $_GET['r'];
} else {
    $path  = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $base  = base_path();
    if ($base !== '' && strpos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    $route = $path;
}
$route = trim(preg_replace('~/+~', '/', $route), '/');
if ($route === 'index.php') {
    $route = '';
}

// ---------------------------------------------------------------------------
// Legacy static-site URLs → permanent redirects
// ---------------------------------------------------------------------------
$legacy = [
    'index.html'                => '',
    'current.html'              => 'current',
    'issues.html'               => 'issues',
    'about.html'                => 'about',
    'about-editor.html'         => 'about-editor',
    'editorial-board.html'      => 'editorial-board',
    'editorial-adv--board.html' => 'editorial-advisory-board',
    'study-sajosps.html'        => 'study-sajosps',
    'bookreview.html'           => 'book-review',
    'orderform.html'            => 'order-form',
    'rate.html'                 => 'subscription-rates',
    'contact.html'              => 'contact',
];
if (isset($legacy[strtolower($route)])) {
    redirect(url($legacy[strtolower($route)]), 301);
}
if (preg_match('~^(jan|june|dec)-(\d{4})(?:\.html)?$~i', $route, $m)) {
    $slug = (strtolower($m[1]) === 'dec' ? 'dec-' : 'jan-') . $m[2];
    redirect(url('issues/' . $slug), 301);
}

// ---------------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------------
$pages = [
    ''                         => 'home',
    'current'                  => 'issue',
    'issues'                   => 'archive',
    'about'                    => 'about',
    'about-editor'             => 'about-editor',
    'editorial-board'          => 'editorial-board',
    'editorial-advisory-board' => 'editorial-advisory-board',
    'study-sajosps'            => 'study-sajosps',
    'book-review'              => 'book-review',
    'order-form'               => 'order-form',
    'subscription-rates'       => 'subscription-rates',
    'contact'                  => 'contact',
    'subscribe'                => 'subscribe',
];

$params = [];
if (isset($pages[$route])) {
    $page = $pages[$route];
} elseif (preg_match('~^issues/([a-z0-9-]{1,64})$~', $route, $m)) {
    $page = 'issue';
    $params['slug'] = $m[1];
} else {
    $page = '404';
}

// Only the form pages accept POST.
if (is_post() && !in_array($page, ['contact', 'order-form', 'subscribe'], true)) {
    http_response_code(405);
    header('Allow: GET');
    exit('Method not allowed');
}

view('pages/' . $page, ['params' => $params, 'route' => $route]);
