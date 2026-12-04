<?php
/**
 * Data access for journals (issues) and their articles.
 * Public functions only ever return status = 'published' rows.
 */
defined('APP_ROOT') || exit;

const JOURNAL_HALVES = ['jan-jun' => 'January – June', 'jul-dec' => 'July – December'];

function journal_period_label(string $half, int $year): string
{
    return ($half === 'jan-jun' ? 'Jan - June ' : 'July - Dec ') . $year;
}

function journal_default_slug(string $half, int $year): string
{
    return ($half === 'jan-jun' ? 'jan-' : 'dec-') . $year;
}

function journal_cover_url(array $j): string
{
    return !empty($j['cover_image']) ? asset($j['cover_image']) : asset('assets/img/cover-placeholder.svg');
}

/** The newest published issue. */
function current_journal(): ?array
{
    return db_one("SELECT * FROM journals WHERE status = 'published'
                   ORDER BY period_year DESC, period_half DESC, publication_date DESC, id DESC LIMIT 1");
}

function published_journal_by_slug(string $slug): ?array
{
    return db_one("SELECT * FROM journals WHERE slug = ? AND status = 'published'", [$slug]);
}

function latest_journals(int $limit = 3): array
{
    return db_all("SELECT j.*, (SELECT COUNT(*) FROM articles a WHERE a.journal_id = j.id) AS article_count
                   FROM journals j WHERE j.status = 'published'
                   ORDER BY j.period_year DESC, j.period_half DESC, j.id DESC LIMIT ?", [$limit]);
}

/** Lightweight list for navigation menus (cached per request). */
function nav_journals(): array
{
    static $list = null;
    if ($list === null) {
        try {
            $list = db_all("SELECT slug, issue_period, period_year, period_half FROM journals WHERE status = 'published'
                            ORDER BY period_year DESC, period_half DESC, id DESC");
        } catch (PDOException $e) {
            error_log('[SAJOSPS] nav_journals: ' . $e->getMessage());
            $list = [];
        }
    }
    return $list;
}

function journal_articles(int $journalId): array
{
    return db_all('SELECT * FROM articles WHERE journal_id = ? ORDER BY sort_order, id', [$journalId]);
}

/**
 * Archive / admin search. Filters: q, status (admin only), half, year.
 * Returns [rows, pagination].
 */
function search_journals(array $f, int $page, int $perPage, bool $publicOnly): array
{
    $where  = [];
    $params = [];
    if ($publicOnly) {
        $where[] = "j.status = 'published'";
    } elseif (in_array($f['status'] ?? '', ['published', 'unpublished'], true)) {
        $where[]          = 'j.status = :status';
        $params['status'] = $f['status'];
    }
    if (isset(JOURNAL_HALVES[$f['half'] ?? ''])) {
        $where[]        = 'j.period_half = :half';
        $params['half'] = $f['half'];
    }
    if (!empty($f['year']) && ctype_digit((string) $f['year'])) {
        $where[]        = 'j.period_year = :year';
        $params['year'] = (int) $f['year'];
    }
    if (($f['q'] ?? '') !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        $where[] = '(j.title LIKE :q1 OR j.issue_period LIKE :q2 OR j.volume LIKE :q3 OR j.slug LIKE :q4
                     OR EXISTS (SELECT 1 FROM articles a WHERE a.journal_id = j.id AND (a.title LIKE :q5 OR a.authors LIKE :q6)))';
        foreach (['q1', 'q2', 'q3', 'q4', 'q5', 'q6'] as $k) {
            $params[$k] = $like;
        }
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $total = (int) db_value("SELECT COUNT(*) FROM journals j $sqlWhere", $params);
    $p     = paginate($total, $perPage, $page);

    $rows = db_all("SELECT j.*, (SELECT COUNT(*) FROM articles a WHERE a.journal_id = j.id) AS article_count
                    FROM journals j $sqlWhere
                    ORDER BY j.period_year DESC, j.period_half DESC, j.id DESC
                    LIMIT :lim OFFSET :off", $params + ['lim' => $p['per_page'], 'off' => $p['offset']]);
    return [$rows, $p];
}

function journal_years(bool $publicOnly): array
{
    $sql = 'SELECT DISTINCT period_year FROM journals' . ($publicOnly ? " WHERE status = 'published'" : '') . ' ORDER BY period_year DESC';
    return array_map('intval', array_column(db_all($sql), 'period_year'));
}

function journal_stats(): array
{
    $row = db_one("SELECT COUNT(*) AS total,
                          COALESCE(SUM(status = 'published'), 0) AS published,
                          COALESCE(SUM(status = 'unpublished'), 0) AS unpublished
                   FROM journals");
    $row['articles']        = (int) db_value('SELECT COUNT(*) FROM articles');
    $row['new_submissions'] = (int) db_value("SELECT COUNT(*) FROM submissions WHERE status = 'new'");
    return array_map('intval', $row);
}
