<?php
include_once 'Model/Beneficiary.php';

// The form's date field is a year (e.g. 2026). Anything that isn't one counts as "all years".
function filterYear(array $filters): int
{
    $year = (int) ($filters['year'] ?? 0);
    return $year >= 1900 && $year <= 2100 ? $year : 0;
}

function getFilteredBeneficiaries(array $filters)
{
    $conditions = ["b.deleted_at IS NULL"];
    $params = [];

    if (!empty($filters['reason_id'])) {
        $conditions[] = "b.reason_id = ?";
        $params[] = (int) $filters['reason_id'];
    }

    // Support type, source and year must match the same record. Without a year, every year counts.
    $year = filterYear($filters);
    if (!empty($filters['support_id']) || !empty($filters['source_id']) || $year) {
        $exists = "SELECT 1 FROM beneficiary_supports bs WHERE bs.beneficiary_id = b.id AND bs.deleted_at IS NULL";
        if (!empty($filters['support_id'])) {
            $exists .= " AND bs.support_id = ?";
            $params[] = (int) $filters['support_id'];
        }
        if (!empty($filters['source_id'])) {
            $exists .= " AND bs.source_id = ?";
            $params[] = (int) $filters['source_id'];
        }
        if ($year) {
            $exists .= " AND YEAR(bs.date_given) = ?";
            $params[] = $year;
        }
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
