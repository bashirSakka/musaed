<?php
include_once 'Model/Beneficiary.php';

// The reports' filters read from the query. With none chosen, everyone is listed. A value that isn't
// valid (an id that isn't a positive number, a date that doesn't exist) is ignored instead of matching nobody.
function reportFilters(array $query): array
{
    $query = array_filter($query, 'is_string');
    $positiveId = fn($v) => ctype_digit((string) $v) && (int) $v > 0 ? (int) $v : null;
    [$from, $to] = date_range_from_query($query, 'date'); // ?date=2026: links from before date ranges
    return [
        'reason_id' => $positiveId($query['reason_id'] ?? ''),
        'support_id' => $positiveId($query['support_id'] ?? ''),
        'source_id' => $positiveId($query['source_id'] ?? ''),
        'search' => trim($query['search'] ?? '') ?: null,
        'has_child' => !empty($query['has_child']) ? 1 : null,
        'date_from' => $from,
        'date_to' => $to,
    ];
}

function getFilteredBeneficiaries(array $filters)
{
    $conditions = ["b.deleted_at IS NULL"];
    $params = [];

    if (!empty($filters['reason_id'])) {
        $conditions[] = "b.reason_id = ?";
        $params[] = (int) $filters['reason_id'];
    }

    // Support type, source and dates must match the same record. Without dates, every date counts.
    $from = $filters['date_from'] ?? null;
    $to = $filters['date_to'] ?? null;
    if (!empty($filters['support_id']) || !empty($filters['source_id']) || $from || $to) {
        $exists = "SELECT 1 FROM beneficiary_supports bs WHERE bs.beneficiary_id = b.id AND bs.deleted_at IS NULL";
        if (!empty($filters['support_id'])) {
            $exists .= " AND bs.support_id = ?";
            $params[] = (int) $filters['support_id'];
        }
        if (!empty($filters['source_id'])) {
            $exists .= " AND bs.source_id = ?";
            $params[] = (int) $filters['source_id'];
        }
        [$dateSql, $dateParams] = date_range_sql('bs.date_given', $from, $to);
        $exists .= $dateSql;
        array_push($params, ...$dateParams);
        $conditions[] = "EXISTS ($exists)";
    }

    if (!empty($filters['search'])) {
        $conditions[] = "b.full_name LIKE ?";
        $params[] = '%' . trim($filters['search']) . '%';
    }

    if (!empty($filters['has_child'])) {
        $conditions[] = "EXISTS (SELECT 1 FROM beneficiary_children bc WHERE bc.parent_id = b.id)";
    }

    $stmt = $GLOBALS['pdo']->prepare("SELECT b.* FROM beneficiaries b WHERE " . implode(" AND ", $conditions)
        . " ORDER BY b.full_name, b.id");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_CLASS, Beneficiary::class);
}

// The filters of one person's "Total given" on the reports: the chosen type, source and dates
function reportTotalsFilters(array $filters, int $beneficiaryId): array
{
    return [
        'beneficiary_id' => $beneficiaryId,
        'support_id' => $filters['support_id'] ?? null,
        'source_id' => $filters['source_id'] ?? null,
        'date_from' => $filters['date_from'] ?? null,
        'date_to' => $filters['date_to'] ?? null,
    ];
}
