<?php
// Sources: who the support came from. The list is kept in Settings.

include_once __DIR__ . '/../Model/Source.php';

function getSources(): array
{
    return $GLOBALS["pdo"]->query("SELECT * FROM support_sources ORDER BY name")->fetchAll(PDO::FETCH_CLASS, "Source");
}

function findSourceById(int $id): ?Source
{
    $stmt = $GLOBALS["pdo"]->prepare("SELECT * FROM support_sources WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchObject("Source") ?: null;
}

function addSource(): void
{
    $name = trim($_POST['source_name'] ?? '');
    checkSettingName('support_sources', $name);

    $GLOBALS["pdo"]->prepare("INSERT INTO support_sources (name) VALUES (?)")->execute([$name]);
    redirect_with_success('Saved.', '/settings?tab=sources');
}

function updateSource(): void
{
    $id = (int) ($_POST['source_id'] ?? 0);
    $name = trim($_POST['source_name'] ?? '');
    checkSettingName('support_sources', $name, $id);

    $GLOBALS["pdo"]->prepare("UPDATE support_sources SET name = ? WHERE id = ?")->execute([$name, $id]);
    redirect_with_success('Saved.', '/settings?tab=sources');
}
