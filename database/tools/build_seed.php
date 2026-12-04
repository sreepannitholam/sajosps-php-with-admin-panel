<?php
/**
 * Generates database/seed.sql by parsing the legacy static HTML site.
 *
 * Usage (CLI only):
 *   php database/tools/build_seed.php [path-to-legacy-site] [admin-password]
 *
 * Defaults: legacy site = the folder that contains sajosps_php/,
 *           admin password = ChangeMe@2026 (admin is forced to change it on first login).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$appRoot   = dirname(__DIR__, 2);
$legacyDir = rtrim($argv[1] ?? dirname($appRoot), '/\\');
$adminPass = $argv[2] ?? 'ChangeMe@2026';
$outFile   = $appRoot . '/database/seed.sql';

if (!is_file($legacyDir . '/index.html')) {
    fwrite(STDERR, "Legacy site not found in: $legacyDir\n");
    exit(1);
}

$warnings = [];

/** Convert an HTML fragment to plain text, keeping paragraph breaks. */
function clean_text(string $html, bool $keepLines = false): string
{
    $html = preg_replace('~<!--.*?-->~s', '', $html);
    $html = preg_replace('~<br\s*/?>|</p\s*>|<p\b[^>]*>~i', "\x01", $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace("\xC2\xA0", ' ', $text);
    if ($keepLines) {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace("\x01", "\n", $text);
        $lines = array_filter(array_map(function ($l) {
            return trim(preg_replace('/[ \t]+/', ' ', $l), " \t,");
        }, explode("\n", $text)), 'strlen');
        return implode("\n", $lines);
    }
    $text  = preg_replace('/\s+/u', ' ', $text);
    $paras = array_filter(array_map('trim', explode("\x01", $text)), 'strlen');
    return implode("\n\n", $paras);
}

function sql_str(?string $s): string
{
    if ($s === null || $s === '') {
        return 'NULL';
    }
    return "'" . str_replace(
        ['\\', "'", "\0", "\n", "\r", "\x1a"],
        ['\\\\', "\\'", '\\0', '\\n', '\\r', '\\Z'],
        $s
    ) . "'";
}

function roman(int $n): string
{
    $map = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90,
            'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
    $out = '';
    foreach ($map as $r => $v) {
        while ($n >= $v) {
            $out .= $r;
            $n -= $v;
        }
    }
    return $out;
}

/** Volume numbering on the legacy site: July-Dec YYYY = Vol (YYYY-1999) No.1, Jan-June YYYY = Vol (YYYY-2000) No.2. */
function expected_volume(string $half, int $year): array
{
    return $half === 'jul-dec' ? [roman($year - 1999), 1] : [roman($year - 2000), 2];
}

function period_label(string $half, int $year): string
{
    return ($half === 'jan-jun' ? 'Jan - June ' : 'July - Dec ') . $year;
}

function find_cover(string $legacyDir, array $candidates): ?string
{
    foreach ($candidates as $c) {
        foreach (['jpg', 'jpeg', 'png'] as $ext) {
            if (is_file("$legacyDir/issues/$c.$ext")) {
                return "issues/$c.$ext";
            }
        }
    }
    return null;
}

// ---------------------------------------------------------------------------
// 1. Parse every issue page (jan-YYYY.html, dec-YYYY.html, current.html)
// ---------------------------------------------------------------------------
$issues = [];
$files  = array_merge(
    glob($legacyDir . '/jan-*.html') ?: [],
    glob($legacyDir . '/dec-*.html') ?: [],
    [$legacyDir . '/current.html']
);

foreach ($files as $file) {
    $html = file_get_contents($file);
    $base = basename($file, '.html');

    if (!preg_match('~VOL\.?\s*([IVXLC]+)\s*NO\.?\s*(\d+)\s*<span[^>]*>(.*?)</span>~is', $html, $m)) {
        $warnings[] = "$base.html: could not find the VOL/NO heading – skipped.";
        continue;
    }
    $volume      = strtoupper($m[1]);
    $issueNo     = (int) $m[2];
    $periodRaw   = trim(clean_text($m[3]));
    if (!preg_match('/(\d{4})/', $periodRaw, $ym)) {
        $warnings[] = "$base.html: no year in period '$periodRaw' – skipped.";
        continue;
    }
    $year = (int) $ym[1];
    $half = preg_match('/^\s*jan/i', $periodRaw) ? 'jan-jun' : 'jul-dec';
    $slug = ($half === 'jan-jun' ? 'jan-' : 'dec-') . $year;

    if ($base !== 'current' && $base !== $slug) {
        $warnings[] = "$base.html: heading says '$periodRaw' (=> $slug); file name used as slug.";
        $slug = $base;
    }
    if (!preg_match('/^\s*(jan\w*\s*-\s*jun\w*|jul\w*\s*-\s*dec\w*)/i', $periodRaw)) {
        $warnings[] = "$base.html: unusual period text '$periodRaw' normalised to '" . period_label($half, $year) . "'.";
    }
    [$expVol, $expNo] = expected_volume($half, $year);
    if ($expVol !== $volume || $expNo !== $issueNo) {
        $warnings[] = "$base.html: heading says Vol. $volume No. $issueNo, numbering pattern suggests Vol. $expVol No. $expNo.";
    }

    $cover = null;
    if (preg_match('~<div class="col-lg-4 event-right.*?src="(issues/[^"]+)"~is', $html, $cm)) {
        $cover = $cm[1];
        if (!is_file($legacyDir . '/' . $cover)) {
            $warnings[] = "$base.html: cover image '$cover' does not exist.";
            $cover = null;
        }
    }

    // Article list sits between "single-left1" and the "//left side" marker.
    $start = strpos($html, 'class="single-left1"');
    $end   = strpos($html, '<!-- //left side -->');
    $body  = ($start !== false && $end !== false) ? substr($html, $start, $end - $start) : '';
    $body  = preg_replace('~<!--.*?-->~s', '', $body);
    $parts = preg_split('~<h5[^>]*class="card-title"[^>]*>~i', $body);
    array_shift($parts);

    $articles = [];
    foreach ($parts as $i => $part) {
        $title = '';
        if (preg_match('~^(.*?)(?:</a>|</h5>|<p\b)~is', $part, $tm)) {
            $title = clean_text($tm[1]);
        }
        $authors  = '';
        $abstract = '';
        if (preg_match('~<b>\s*<i[^>]*>(.*?)</i>\s*</b>(.*)$~is', $part, $am)) {
            $authors  = clean_text($am[1], true);
            $abstract = clean_text($am[2]);
        } else {
            $abstract = clean_text(preg_replace('~^.*?</h5>~is', '', $part));
            $warnings[] = "$base.html: article #" . ($i + 1) . " ('" . mb_substr($title, 0, 50) . "') has no author block.";
        }
        if ($title === '') {
            $warnings[] = "$base.html: article #" . ($i + 1) . " has no title – skipped.";
            continue;
        }
        $articles[] = ['title' => $title, 'authors' => $authors, 'abstract' => $abstract];
    }

    if (isset($issues[$slug])) {
        $warnings[] = "$base.html duplicates issue $slug – kept the first one.";
        continue;
    }
    $issues[$slug] = [
        'slug' => $slug, 'volume' => $volume, 'issue_number' => $issueNo,
        'half' => $half, 'year' => $year, 'cover' => $cover,
        'articles' => $articles, 'source' => "$base.html",
    ];
}

// ---------------------------------------------------------------------------
// 2. Issues that only appear in navigation links (no page of their own)
// ---------------------------------------------------------------------------
$navSlugs = [];
foreach (glob($legacyDir . '/*.html') as $file) {
    if (preg_match_all('~href="((?:jan|june|dec)-(\d{4}))(?:\.html)?"~i', file_get_contents($file), $nm, PREG_SET_ORDER)) {
        foreach ($nm as $n) {
            $navSlugs[strtolower($n[1])] = basename($file);
        }
    }
}
foreach ($navSlugs as $navSlug => $seenIn) {
    [$prefix, $year] = explode('-', $navSlug);
    $year = (int) $year;
    $half = $prefix === 'dec' ? 'jul-dec' : 'jan-jun';
    $slug = ($half === 'jan-jun' ? 'jan-' : 'dec-') . $year;
    if (isset($issues[$slug])) {
        continue;
    }
    $cover = find_cover($legacyDir, $half === 'jan-jun' ? ["jan-$year", "june-$year"] : ["dec-$year"]);
    if ($cover === null) {
        $warnings[] = "Navigation link '$navSlug' (in $seenIn) has neither a page nor a cover image – not seeded.";
        continue;
    }
    [$vol, $no] = expected_volume($half, $year);
    $issues[$slug] = [
        'slug' => $slug, 'volume' => $vol, 'issue_number' => $no,
        'half' => $half, 'year' => $year, 'cover' => $cover,
        'articles' => [], 'source' => "nav link in $seenIn",
    ];
    $warnings[] = "$slug: seeded from a navigation link + cover image only (no page existed, so no table of contents). Volume Vol. $vol No. $no is inferred.";
}

uasort($issues, function ($a, $b) {
    return [$b['year'], $b['half']] <=> [$a['year'], $a['half']];
});

// ---------------------------------------------------------------------------
// 3. Write seed.sql
// ---------------------------------------------------------------------------
$sql   = [];
$sql[] = '-- ---------------------------------------------------------------------------';
$sql[] = '-- SAJOSPS seed data – generated by database/tools/build_seed.php on ' . date('Y-m-d H:i');
$sql[] = '-- from the legacy static HTML pages. Intended for a FRESH database (import schema.sql first).';
$sql[] = '-- ---------------------------------------------------------------------------';
$sql[] = 'SET NAMES utf8mb4;';
$sql[] = 'START TRANSACTION;';
$sql[] = '';
$sql[] = '-- Default administrator (password must be changed on first login).';
$sql[] = 'INSERT INTO admins (username, email, password_hash, must_change_password) VALUES (' .
    "'admin', 'admin@sajospsglobal.local', " . sql_str(password_hash($adminPass, PASSWORD_DEFAULT)) . ', 1);';
$sql[] = '';

$totalArticles = 0;
foreach ($issues as $iss) {
    $label  = period_label($iss['half'], $iss['year']);
    $title  = "Vol. {$iss['volume']} No. {$iss['issue_number']} – $label";
    $pubDate = $iss['year'] . ($iss['half'] === 'jan-jun' ? '-01-01' : '-07-01');
    $n      = count($iss['articles']);
    $summary = $n > 0
        ? "Bi-annual issue of the South Asian Journal of Socio-Political Studies (Vol. {$iss['volume']} No. {$iss['issue_number']}, $label) featuring $n peer-reviewed research papers and articles."
        : "Bi-annual issue of the South Asian Journal of Socio-Political Studies (Vol. {$iss['volume']} No. {$iss['issue_number']}, $label).";

    $sql[] = "-- {$iss['slug']} (from {$iss['source']}, $n articles)";
    $sql[] = 'INSERT INTO journals (title, slug, volume, issue_number, issue_period, period_half, period_year, publication_date, summary, cover_image, status) VALUES (' .
        implode(', ', [
            sql_str($title), sql_str($iss['slug']), sql_str($iss['volume']), (int) $iss['issue_number'],
            sql_str($label), sql_str($iss['half']), (int) $iss['year'], sql_str($pubDate),
            // Legacy assets are copied to media/ inside the app (media/issues/..., media/images/...).
            sql_str($summary), sql_str($iss['cover'] ? 'media/' . $iss['cover'] : null), "'published'",
        ]) . ');';
    if ($n > 0) {
        $sql[] = 'SET @jid = LAST_INSERT_ID();';
        $rows = [];
        foreach ($iss['articles'] as $k => $a) {
            $rows[] = '(@jid, ' . sql_str($a['title']) . ', ' . sql_str($a['authors']) . ', ' . sql_str($a['abstract']) . ', ' . ($k + 1) . ')';
        }
        $sql[] = "INSERT INTO articles (journal_id, title, authors, abstract, sort_order) VALUES\n  " . implode(",\n  ", $rows) . ';';
    }
    $sql[] = '';
    $totalArticles += $n;
}
$sql[] = 'COMMIT;';

file_put_contents($outFile, implode("\n", $sql) . "\n");

echo 'Wrote ' . $outFile . PHP_EOL;
echo 'Issues: ' . count($issues) . ", articles: $totalArticles" . PHP_EOL;
foreach ($issues as $iss) {
    printf("  %-9s Vol. %-6s No.%d  %-3d articles  cover=%s\n", $iss['slug'], $iss['volume'], $iss['issue_number'], count($iss['articles']), $iss['cover'] ?? '-');
}
if ($warnings) {
    echo PHP_EOL . 'Review notes:' . PHP_EOL;
    foreach ($warnings as $w) {
        echo '  - ' . $w . PHP_EOL;
    }
}
