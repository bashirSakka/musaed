<?php
// Numbers for the Statistics page. Deleted support records are left out, as everywhere else.

// The year asked for with ?year=, or this year
function statisticsYear(array $query): int
{
    $year = $query['year'] ?? '';
    if (is_string($year) && ctype_digit($year) && (int) $year >= 1900 && (int) $year <= 2100) {
        return (int) $year;
    }
    return (int) date('Y');
}

// The support type asked for with ?support_id=, or null for all of them
function statisticsSupport(array $query): ?Support
{
    $id = (int) ($query['support_id'] ?? 0);
    return $id ? findSupportById($id) : null;
}

/**
 * One value per month of the year: [1 => value, ..., 12 => value].
 * Without a support type it counts records (types have different units and can't be added up);
 * with one it adds up the amounts given of that type.
 */
function supportByMonth(int $year, ?int $supportId): array
{
    $value = $supportId ? 'COALESCE(SUM(amount), 0)' : 'COUNT(*)';
    $sql = "SELECT MONTH(date_given) AS m, $value AS v FROM beneficiary_supports
            WHERE deleted_at IS NULL AND date_given >= ? AND date_given <= ?";
    $params = ["$year-01-01", "$year-12-31"];
    if ($supportId) {
        $sql .= " AND support_id = ?";
        $params[] = $supportId;
    }
    $stmt = $GLOBALS["pdo"]->prepare($sql . " GROUP BY MONTH(date_given)");
    $stmt->execute($params);
    $months = array_fill(1, 12, 0.0);
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $m => $v) {
        $months[(int) $m] = (float) $v;
    }
    return $months;
}

/**
 * Records and people helped in the year, by reason or by source: rows of label, records, people,
 * most records first. Records without a reason or source are counted under a null label.
 */
function supportBreakdown(int $year, string $by): array
{
    [$table, $column] = $by === 'source' ? ['support_sources', 'source_id'] : ['support_reason', 'reason_id'];
    $stmt = $GLOBALS["pdo"]->prepare("SELECT t.name AS label, COUNT(*) AS records, COUNT(DISTINCT bs.beneficiary_id) AS people
            FROM beneficiary_supports bs LEFT JOIN $table t ON t.id = bs.$column
            WHERE bs.deleted_at IS NULL AND bs.date_given >= ? AND bs.date_given <= ?
            GROUP BY t.id, t.name ORDER BY records DESC, t.name");
    $stmt->execute(["$year-01-01", "$year-12-31"]);
    return $stmt->fetchAll();
}

// How many different people got support between these dates
function countPeopleHelped(string $from, string $to): int
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT COUNT(DISTINCT beneficiary_id) FROM beneficiary_supports
                                      WHERE deleted_at IS NULL AND date_given >= ? AND date_given <= ?");
    $stmt->execute([$from, $to]);
    return (int) $stmt->fetchColumn();
}

// How many support records were given between these dates
function countRecordsBetween(string $from, string $to): int
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT COUNT(*) FROM beneficiary_supports
                                      WHERE deleted_at IS NULL AND date_given >= ? AND date_given <= ?");
    $stmt->execute([$from, $to]);
    return (int) $stmt->fetchColumn();
}

// The years that have support records, newest first, always with this year and $year
function statisticsYears(int $year): array
{
    $years = $GLOBALS["pdo"]->query("SELECT DISTINCT YEAR(date_given) FROM beneficiary_supports
                                     WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
    $years = array_unique(array_merge(array_map('intval', $years), [(int) date('Y'), $year]));
    rsort($years);
    return $years;
}

/**
 * Bars standing side by side, one per month. $values: [1 => value, ..., 12 => value].
 * Each bar's height is its share of the highest value; the value is written above it.
 */
function monthChart(array $values, ?string $unit, string $caption): void
{
    $max = max($values) ?: 1;
    $current = (int) date('n');
    ?>
    <figure class="month-chart" aria-label="<?= htmlspecialchars($caption) ?>">
        <ol class="month-chart-bars list-unstyled">
            <?php foreach ($values as $m => $v): $month = __(date('M', mktime(0, 0, 0, $m, 1))); ?>
                <li>
                    <span class="month-chart-value"><?= $v ? htmlspecialchars(formatAmount($v, $unit)) : '' ?></span>
                    <span class="month-chart-bar<?= $v ? '' : ' is-empty' ?>" style="height: <?= round($v / $max * 100, 1) ?>%"
                        title="<?= htmlspecialchars($month . ': ' . formatAmount($v, $unit)) ?>"></span>
                    <span class="month-chart-label" aria-hidden="true"><span class="d-none d-md-inline"><?= htmlspecialchars($month) ?></span><span class="d-md-none"><?= $m ?></span></span>
                    <span class="visually-hidden"><?= htmlspecialchars($month) ?></span>
                    <span class="visually-hidden">: <?= htmlspecialchars(formatAmount($v, $unit)) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </figure>
    <?php
}

/**
 * Bars lying down, one per row: a breakdown from supportBreakdown().
 * $none names the rows that had no reason or source.
 */
function breakdownChart(array $rows, string $none): void
{
    if (!$rows) {
        echo '<p class="text-muted mb-0">' . __('No support given in this year') . '</p>';
        return;
    }
    $max = max(array_column($rows, 'records')) ?: 1;
    $total = array_sum(array_column($rows, 'records'));
    ?>
    <ul class="bar-list list-unstyled mb-0">
        <?php foreach ($rows as $r): ?>
            <li>
                <div class="bar-list-head">
                    <bdi class="<?= $r['label'] === null ? 'text-muted' : '' ?>"><?= htmlspecialchars($r['label'] ?? $none) ?></bdi>
                    <span class="text-muted small">
                        <?= sprintf(__('%d records'), $r['records']) ?> · <?= sprintf(__('%d people'), $r['people']) ?>
                        · <?= round($r['records'] / $total * 100) ?>%
                    </span>
                </div>
                <span class="bar-list-track"><span class="bar-list-bar" style="width: <?= round($r['records'] / $max * 100, 1) ?>%"></span></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}
