<?php
include_once 'Model/Beneficiary.php';

function getFilteredBeneficiaries(array $filters)
{
    global $pdo;
    $params = [];
    $sql = "SELECT DISTINCT b.* FROM beneficiaries b";

    // The form's date field is a year (e.g. 2026). Ignore anything that isn't one.
    $year = (int) ($filters['year'] ?? 0);
    if ($year < 1900 || $year > 2100) {
        $year = 0;
    }

    // Join support records only when filtering by support type or year
    $joinSupport = !empty($filters['support_id']) || $year > 0;
    if ($joinSupport) {
        $sql .= " INNER JOIN beneficiary_supports bs ON bs.beneficiary_id = b.id";
    }

    // Conditions array
    $conditions = [];

    // Reason filter
    if (!empty($filters['reason_id'])) {
        $conditions[] = "b.reason_id = :reason_id";
        $params[':reason_id'] = (int) $filters['reason_id'];
    }

    // Support type filter
    if (!empty($filters['support_id'])) {
        $conditions[] = "bs.support_id = :support_id";
        $params[':support_id'] = (int) $filters['support_id'];
    }

    // Year filter: support given in the chosen year,
    // or the current year when only a support type is chosen
    if ($joinSupport) {
        $conditions[] = "YEAR(bs.date_given) = :year";
        $params[':year'] = $year > 0 ? $year : (int) date('Y');
    }

    // Name search
    if (!empty($filters['search'])) {
        $conditions[] = "b.full_name LIKE :search";
        $params[':search'] = '%' . trim($filters['search']) . '%';
    }

    // Child filter
    if (!empty($filters['has_child'])) {
        $conditions[] = "b.child_in_kottab IS NOT NULL";
    }

    // Build WHERE clause
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }


    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_CLASS, Beneficiary::class);
}