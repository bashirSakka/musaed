<?php
// Date ranges for the report and donation filters: ?from=2026-03-01&to=2026-03-31.
// Either end may be left out. Pure functions, so tests can call them without a database.

// A date typed as YYYY-MM-DD (years 1900-2100), or null for anything else
function parse_date(mixed $value): ?string
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) { // 2026-02-31 is not a date
        return null;
    }
    $year = (int) $date->format('Y');
    return $year >= 1900 && $year <= 2100 ? $value : null;
}

/**
 * [from, to] read from a query. Links made before ranges existed carry only a year
 * (?date=2026 on the reports, ?year=2026 on donations): that year becomes the range.
 * The two ends are swapped if typed the wrong way round.
 */
function date_range_from_query(array $query, string $yearKey = 'year'): array
{
    $from = parse_date($query['from'] ?? null);
    $to = parse_date($query['to'] ?? null);
    if ($from === null && $to === null) {
        $year = $query[$yearKey] ?? '';
        if (is_string($year) && ctype_digit($year) && (int) $year >= 1900 && (int) $year <= 2100) {
            return ["$year-01-01", "$year-12-31"];
        }
    }
    if ($from !== null && $to !== null && $from > $to) {
        [$from, $to] = [$to, $from];
    }
    return [$from, $to];
}

// " AND col >= ? AND col <= ?" and its values; empty when neither end is set. $column never comes from input.
function date_range_sql(string $column, ?string $from, ?string $to): array
{
    $sql = '';
    $params = [];
    if ($from !== null) {
        $sql .= " AND $column >= ?";
        $params[] = $from;
    }
    if ($to !== null) {
        $sql .= " AND $column <= ?";
        $params[] = $to;
    }
    return [$sql, $params];
}

// Quick choices next to the date fields: label => [from, to]
function date_range_presets(?DateTimeImmutable $today = null): array
{
    $today ??= new DateTimeImmutable('today');
    $month = $today->modify('first day of this month');
    $lastMonth = $month->modify('-1 month');
    $year = (int) $today->format('Y');
    return [
        'This month' => [$month->format('Y-m-d'), $month->modify('last day of this month')->format('Y-m-d')],
        'Last month' => [$lastMonth->format('Y-m-d'), $lastMonth->modify('last day of this month')->format('Y-m-d')],
        'This year' => ["$year-01-01", "$year-12-31"],
        'Last year' => [($year - 1) . '-01-01', ($year - 1) . '-12-31'],
    ];
}

// The range in words, e.g. "2026", "Mar 2026", "01 Mar 2026 – 15 Apr 2026", "from 01 Mar 2026". Empty with no range.
function date_range_label(?string $from, ?string $to): string
{
    if ($from === null && $to === null) {
        return '';
    }
    $f = $from ? new DateTimeImmutable($from) : null;
    $t = $to ? new DateTimeImmutable($to) : null;
    if ($f && $t) {
        if ($f->format('m-d') === '01-01' && $t->format('m-d') === '12-31' && $f->format('Y') === $t->format('Y')) {
            return $f->format('Y');
        }
        if ($f->format('d') === '01' && $f->format('Y-m') === $t->format('Y-m')
            && $t->format('Y-m-d') === $t->modify('last day of this month')->format('Y-m-d')) {
            return __($f->format('M')) . ' ' . $f->format('Y');
        }
        return formatDateGiven($from) . ' – ' . formatDateGiven($to);
    }
    return $f ? sprintf(__('from %s'), formatDateGiven($from)) : sprintf(__('until %s'), formatDateGiven($to));
}
