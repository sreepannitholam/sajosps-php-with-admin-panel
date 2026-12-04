<?php
/**
 * Small, dependency-free helpers shared by the public site and the admin panel.
 */
defined('APP_ROOT') || exit;

/** Read a config value using dot notation, e.g. config('db.host'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML-escape for output. Use on EVERY dynamic value printed into a page. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);
}

/** URL path prefix of the application ("" when installed at the web root). */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = config('base_path');
    if ($configured !== null && $configured !== '') {
        return $base = '/' . trim($configured, '/');
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (basename($dir) === 'admin') {
        $dir = dirname($dir);
    }
    $dir = str_replace('\\', '/', $dir);
    return $base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
}

/** Public route URL, e.g. url('issues/jan-2026'). */
function url(string $route = '', array $query = []): string
{
    $route = trim($route, '/');
    if (config('pretty_urls')) {
        $u = base_path() . '/' . $route;
    } else {
        $u = base_path() . '/' . ($route === '' ? '' : 'index.php');
        if ($route !== '') {
            $query = ['r' => $route] + $query;
        }
    }
    return $query ? $u . '?' . http_build_query($query) : $u;
}

/** URL for a static file inside the app (css, images, uploads...). */
function asset(string $path): string
{
    $segments = array_map('rawurlencode', explode('/', ltrim($path, '/')));
    return base_path() . '/' . implode('/', $segments);
}

function admin_url(string $page = '', array $query = []): string
{
    $u = base_path() . '/admin/' . ltrim($page, '/');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function redirect(string $to, int $status = 303): void
{
    header('Location: ' . $to, true, $status);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function render_flashes(): string
{
    $out = '';
    foreach (take_flashes() as $f) {
        $type = in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
        $role = $type === 'error' ? 'alert' : 'status';
        $out .= '<div class="alert alert-' . $type . '" role="' . $role . '"><span>' . e($f['message']) . '</span>'
            . '<button type="button" class="alert-close" data-dismiss-alert aria-label="Dismiss">&times;</button></div>';
    }
    return $out ? '<div class="flash-stack">' . $out . '</div>' : '';
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed string from an input array (GET/POST), never an array. */
function input(array $source, string $key, string $default = ''): string
{
    $v = $source[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** array_filter callback: keep non-empty scalars (0 is kept). */
function filled($v): bool
{
    return $v !== null && $v !== '' && $v !== false;
}

function format_date(?string $date, string $format = 'j M Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function excerpt(?string $text, int $length = 220): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $sp  = mb_strrpos($cut, ' ');
    return rtrim($sp ? mb_substr($cut, 0, $sp) : $cut, " ,.;:") . '…';
}

/** Render plain text (with blank-line paragraphs) as safe HTML paragraphs. */
function paragraphs(?string $text): string
{
    $out = '';
    foreach (preg_split("/\n\s*\n/", trim((string) $text)) as $p) {
        if (trim($p) !== '') {
            $out .= '<p>' . nl2br(e(trim($p)), false) . '</p>';
        }
    }
    return $out;
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Pagination numbers. Returns ['page','pages','offset','per_page','total'].
 */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per_page' => $perPage, 'total' => $total];
}

/** Pagination nav. $makeUrl receives a page number and returns its URL. */
function render_pagination(array $p, callable $makeUrl): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html  = '<nav class="pagination" aria-label="Pagination"><ul>';
    $html .= $p['page'] > 1
        ? '<li><a href="' . e($makeUrl($p['page'] - 1)) . '" rel="prev">&laquo; Prev</a></li>'
        : '<li><span class="disabled">&laquo; Prev</span></li>';
    $last = 0;
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i !== 1 && $i !== $p['pages'] && abs($i - $p['page']) > 2) {
            continue;
        }
        if ($last && $i - $last > 1) {
            $html .= '<li><span class="gap">…</span></li>';
        }
        $html .= $i === $p['page']
            ? '<li><span class="current" aria-current="page">' . $i . '</span></li>'
            : '<li><a href="' . e($makeUrl($i)) . '">' . $i . '</a></li>';
        $last = $i;
    }
    $html .= $p['page'] < $p['pages']
        ? '<li><a href="' . e($makeUrl($p['page'] + 1)) . '" rel="next">Next &raquo;</a></li>'
        : '<li><span class="disabled">Next &raquo;</span></li>';
    return $html . '</ul></nav>';
}

/** Include a template with variables, return nothing (echoes). */
function view(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP_ROOT . '/' . $template . '.php';
}
