<?php
// /export?report=donations&format=csv&from=...: what a page lists, as a file or a page to print.
// Each report needs the permission of the page it comes from.
$report = $_GET['report'] ?? '';
$format = $_GET['format'] ?? '';
if (!is_string($report) || !isset(EXPORT_REPORTS[$report]) || !in_array($format, EXPORT_FORMATS, true)) {
    http_response_code(404);
    exit('Unknown download');
}
require_permission(EXPORT_REPORTS[$report]);

$table = exportTable($report, $_GET);

if ($format === 'csv') {
    sendDownload(buildCsv($table['headers'], $table['rows']), exportFileName($report, 'csv'), 'text/csv; charset=UTF-8');
}
if ($format === 'xlsx') {
    sendDownload(buildXlsx($table['title'], $table['headers'], $table['rows'], $lang === 'ar'),
        exportFileName($report, 'xlsx'), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
}
// format=print: the browser's print window opens, where "Save as PDF" makes the PDF
?>
<?php pageHead($table['title']); ?>
<body class="bg-white print-page" data-print-on-load>
    <main class="container-fluid py-3">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1"><?= htmlspecialchars($table['title']) ?> · <span lang="ar"><?= APP_NAME ?></span></h1>
                <?php if ($table['subtitle'] !== ''): ?>
                    <p class="mb-0"><bdi><?= htmlspecialchars($table['subtitle']) ?></bdi></p>
                <?php endif; ?>
                <p class="small text-muted mb-0">
                    <?= htmlspecialchars(sprintf(__('%d rows, made on %s by %s'), count($table['rows']),
                        formatDateGiven(date('Y-m-d')), current_user()['username'])) ?></p>
            </div>
            <button type="button" class="btn btn-primary d-print-none" data-print>
                <i class="bi bi-printer" aria-hidden="true"></i> <?= __('Print or save as PDF') ?></button>
        </div>
        <?php if (!$table['rows']): ?>
            <p class="text-muted"><?= __('Nothing to list.') ?></p>
        <?php else: ?>
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <?php foreach ($table['headers'] as $h): ?>
                            <th><?= htmlspecialchars($h) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($table['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $cell): ?>
                                <td><bdi><?= htmlspecialchars(is_float($cell) ? formatAmount($cell, null) : (string) $cell) ?></bdi></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
    <?php pageScripts(); ?>
</body>

</html>
