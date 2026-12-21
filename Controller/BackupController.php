<?php
// Backups of the whole database, made and restored from Settings > Backups (Super admins only).
// Written in plain PHP with PDO, so it works on shared hosting that has no mysqldump.
//
// File format: SQL, one statement per line. Values are escaped by PDO::quote(), which also escapes line breaks,
// so a statement never spans lines. The first line marks the file as one of these backups;
// restore accepts nothing else, so a random .sql file can't be run against the database.

const BACKUP_MARKER = '-- Musaed backup v1';
const BACKUP_ROWS_PER_INSERT = 200;
const BACKUP_DIR = BASE_PATH . '/backups'; // safety copies made before a restore; blocked by .htaccess

const BACKUP_ACTIONS = [
    'download_backup' => 'downloadBackup',
    'restore_backup' => 'restoreBackup',
    'download_safety_copy' => 'downloadSafetyCopy',
];

// The app's tables, in an order where each comes after the tables it points to
function backupTables(PDO $pdo): array
{
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    sort($tables);
    return $tables;
}

// Write the whole database to $out (a stream), table by table
function writeBackup(PDO $pdo, $out): void
{
    $quoteName = fn(string $name) => '`' . str_replace('`', '``', $name) . '`';
    fwrite($out, BACKUP_MARKER . ' ' . gmdate('Y-m-d H:i:s') . " UTC\n");
    fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n");

    foreach (backupTables($pdo) as $table) {
        $name = $quoteName($table);
        $create = $pdo->query("SHOW CREATE TABLE $name")->fetch(PDO::FETCH_NUM)[1];
        fwrite($out, "DROP TABLE IF EXISTS $name;\n");
        fwrite($out, preg_replace('/\s*\n\s*/', ' ', $create) . ";\n");

        $rows = $pdo->query("SELECT * FROM $name", PDO::FETCH_ASSOC);
        $batch = [];
        $columns = null;
        foreach ($rows as $row) {
            $columns ??= implode(', ', array_map($quoteName, array_keys($row)));
            $batch[] = '(' . implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
            if (count($batch) === BACKUP_ROWS_PER_INSERT) {
                fwrite($out, "INSERT INTO $name ($columns) VALUES " . implode(', ', $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            fwrite($out, "INSERT INTO $name ($columns) VALUES " . implode(', ', $batch) . ";\n");
        }
    }
    fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n-- end of backup\n");
}

/**
 * Check that a file is a complete backup made by this app. Returns null if it is, or an error message.
 * A file cut short during upload has no end line, and is refused before anything is changed.
 */
function checkBackupFile(string $path): ?string
{
    $in = @fopen($path, 'rb');
    if (!$in) {
        return 'The file could not be read.';
    }
    $first = (string) fgets($in);
    fseek($in, max(0, filesize($path) - 64));
    $tail = (string) stream_get_contents($in);
    fclose($in);
    if (!str_starts_with($first, BACKUP_MARKER)) {
        return 'This is not a backup made by this app.';
    }
    if (!str_ends_with(rtrim($tail), '-- end of backup')) {
        return 'This backup is incomplete. Download it again and retry.';
    }
    return null;
}

// Run every statement of a checked backup file. Tables not in the backup are left alone.
function runBackup(PDO $pdo, string $path): void
{
    $in = fopen($path, 'rb');
    try {
        while (($line = fgets($in)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === '' || str_starts_with($line, '--')) {
                continue;
            }
            $pdo->exec($line);
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        fclose($in);
    }
}

// Settings > Backups: send the database as a file to download
function downloadBackup(): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="musaed-backup-' . date('Y-m-d-His') . '.sql"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'wb');
    writeBackup($GLOBALS['pdo'], $out);
    fclose($out);
    exit;
}

// Save a copy of the database as it is now in backups/, before a restore replaces it. Returns the file name.
function saveSafetyCopy(PDO $pdo): string
{
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0700, true);
    }
    if (!is_file(BACKUP_DIR . '/.htaccess')) { // a second lock, besides the rule in the main .htaccess
        file_put_contents(BACKUP_DIR . '/.htaccess', "Require all denied\n");
    }
    $name = 'before-restore-' . date('Y-m-d-His') . '-' . bin2hex(random_bytes(4)) . '.sql';
    $out = fopen(BACKUP_DIR . '/' . $name, 'xb');
    writeBackup($pdo, $out);
    fclose($out);
    return $name;
}

// Settings > Backups: replace the whole database with an uploaded backup
function restoreBackup(): never
{
    $back = '/settings?tab=backups';
    $file = $_FILES['backup'] ?? null;
    if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'])) {
        $tooBig = in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        redirect_with_errors([$tooBig ? 'The file is larger than this server accepts.' : 'Choose a backup file.'], $back);
    }
    if (($_POST['confirm'] ?? '') !== 'RESTORE') {
        redirect_with_errors(['Type RESTORE to confirm.'], $back);
    }
    $error = checkBackupFile($file['tmp_name']);
    if ($error !== null) {
        redirect_with_errors([$error], $back);
    }

    $pdo = $GLOBALS['pdo'];
    set_time_limit(0);
    $copy = saveSafetyCopy($pdo);
    try {
        runBackup($pdo, $file['tmp_name']);
    } catch (Throwable $e) {
        error_log((string) $e);
        redirect_with_errors([sprintf(__('The restore stopped partway. The data as it was before is saved on the server as backups/%s.'), $copy)], $back);
    }
    // The admins were replaced too: the restore applies to this session at the next page, which may sign this admin out
    redirect_with_success(sprintf(__('Backup restored. The data as it was before is saved on the server as backups/%s.'), $copy), $back);
}

// Safety copies on the server, newest first: [name, size in bytes, time]
function listSafetyCopies(): array
{
    $files = glob(BACKUP_DIR . '/*.sql') ?: [];
    $list = array_map(fn($f) => [basename($f), filesize($f), filemtime($f)], $files);
    usort($list, fn($a, $b) => $b[2] <=> $a[2]);
    return $list;
}

// Settings > Backups: download one of the copies saved before a restore. Only names from the list are accepted.
function downloadSafetyCopy(): never
{
    $name = $_POST['name'] ?? '';
    if (!is_string($name) || !in_array($name, array_column(listSafetyCopies(), 0), true)) {
        redirect_with_errors(['This file no longer exists.'], '/settings?tab=backups');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize(BACKUP_DIR . '/' . $name));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile(BACKUP_DIR . '/' . $name);
    exit;
}

// The largest upload this server takes, in bytes
function maxUploadBytes(): int
{
    $bytes = function (string $v): int {
        $n = (int) $v;
        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
        };
    };
    $limits = array_filter([$bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))]);
    return $limits ? min($limits) : 0;
}
