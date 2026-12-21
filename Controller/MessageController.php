<?php
include_once 'Model/Beneficiary.php';

// Ids picked on the reports page: ?ids[]=1&ids[]=2. Anything that isn't a positive number is left out.
function messageIds(array $query): array
{
    $ids = is_array($query['ids'] ?? null) ? $query['ids'] : [];
    $ids = array_filter($ids, fn($v) => is_string($v) && ctype_digit($v) && (int) $v > 0);
    return array_values(array_unique(array_map('intval', $ids)));
}

// The people to message, in name order. Archived people are left out.
function getMessageRecipients(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $GLOBALS['pdo']->prepare(
        "SELECT * FROM beneficiaries WHERE id IN ($marks) AND deleted_at IS NULL ORDER BY full_name"
    );
    $stmt->execute($ids);
    return $stmt->fetchAll(PDO::FETCH_CLASS, 'Beneficiary');
}

// Back to the reports page with the filters that were used to pick the people
function messageBackLink(string $from): string
{
    parse_str($from, $filters);
    $keep = array_intersect_key($filters, array_flip(['reason_id', 'support_id', 'source_id', 'search', 'has_child', 'date', 'from', 'to']));
    $keep = array_filter($keep, 'is_string');
    return BASE_URL . '/filtering' . ($keep ? '?' . http_build_query($keep) : '');
}
