<?php
declare(strict_types=1);

/**
 * Small global helpers used by views (and a few by controllers).
 * They only format or look up values — no database access, no business rules.
 */

use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

/** Escape a value for safe output in HTML. Use on EVERY value that came from the database or a user. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** App URL: url('admin/students'). */
function url(string $path = ''): string
{
    return Url::to($path);
}

/** URL of a file under assets/ with a cache-busting version. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = APP_ROOT . '/assets/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return Url::to('assets/' . $path) . $version;
}

/** The hidden CSRF input every POST form must contain. */
function csrf_field(): string
{
    return Csrf::field();
}

/** What the user typed in a field before a validation error (falls back to $default). */
function old(string $key, $default = '')
{
    return View::old($key, $default);
}

/** Inline SVG icon. */
function nav_icon(string $key): string
{
    static $icons = null;
    $icons ??= require APP_PATH . '/Views/icons.php';
    $path = $icons[$key] ?? '<circle cx="12" cy="12" r="4"/>';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}

/** "₱ 1,500.00" */
function peso($amount): string
{
    $v = round((float) $amount, 2);
    return ($v < 0 ? '-' : '') . '₱' . number_format(abs($v), 2);
}

/** "1,500.00" (no sign) */
function money_plain($amount): string
{
    return number_format((float) $amount, 2);
}

/** Philippine time, 12-hour clock: "Oct 21, 2026 3:05 PM". */
function ph_datetime($value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $ts = is_int($value) ? $value : strtotime((string) $value);
    return $ts === false ? (string) $value : date('M j, Y g:i A', $ts);
}

/** "Oct 21, 2026" */
function ph_date($value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $ts = is_int($value) ? $value : strtotime((string) $value);
    return $ts === false ? (string) $value : date('M j, Y', $ts);
}

/** "2026-2027 · 1st Semester" */
function term_label(?array $term): string
{
    if (!$term) {
        return '—';
    }
    return $term['school_year'] . ' · ' . $term['semester'];
}

/** "Dela Cruz, Juan P." */
function student_name(array $s): string
{
    $mi = trim((string) ($s['middle_name'] ?? ''));
    return $s['last_name'] . ', ' . $s['first_name'] . ($mi !== '' ? ' ' . mb_substr($mi, 0, 1) . '.' : '');
}

/** "1st Year" */
function year_label($year): string
{
    $y = (int) $year;
    $suffix = [1 => 'st', 2 => 'nd', 3 => 'rd'][$y] ?? 'th';
    return $y > 0 ? $y . $suffix . ' Year' : '—';
}

/** Coloured pill showing whether an amount is still owed. */
function balance_badge($balance): string
{
    $b = round((float) $balance, 2);
    if ($b > 0) {
        return '<span class="badge badge-due">With balance</span>';
    }
    if ($b < 0) {
        return '<span class="badge badge-credit">Overpaid</span>';
    }
    return '<span class="badge badge-paid">Fully paid</span>';
}

/** A short phrase for an activity-log action code. */
function action_label(string $action): string
{
    static $special = [
        'login' => 'Logged in',
        'logout' => 'Logged out',
        'post_payment' => 'Recorded payment',
        'void_payment' => 'Voided payment',
        'issue_clearance' => 'Issued clearance',
        'revoke_clearance' => 'Revoked clearance',
        'bulk_assess' => 'Assessed fees (bulk)',
    ];
    return $special[$action] ?? ucfirst(trim(str_replace('_', ' ', $action)));
}

/** Pagination links that keep the current query string. */
function pager(int $page, int $pages, array $query, string $path): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<div class="pagination">';
    $link = static function (int $p, string $label, bool $active = false) use ($query, $path): string {
        $query['page'] = $p;
        return '<a class="btn btn-sm ' . ($active ? 'btn-primary' : 'btn-outline') . '" href="' . e(url($path) . '?' . http_build_query($query)) . '">' . $label . '</a>';
    };
    if ($page > 1) {
        $html .= $link($page - 1, '&lsaquo; Prev');
    }
    $last = 0;
    for ($p = 1; $p <= $pages; $p++) {
        if ($p === 1 || $p === $pages || abs($p - $page) <= 2) {
            if ($last && $p - $last > 1) {
                $html .= '<span class="page-gap">…</span>';
            }
            $html .= $link($p, (string) $p, $p === $page);
            $last = $p;
        }
    }
    if ($page < $pages) {
        $html .= $link($page + 1, 'Next &rsaquo;');
    }
    return $html . '</div>';
}
