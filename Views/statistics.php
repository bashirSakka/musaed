<?php
$year = statisticsYear($_GET);
$type = statisticsSupport($_GET);
$thisYear = $year === (int) date('Y');
$monthFrom = date('Y-m-01');
$monthTo = date('Y-m-t');
$yearLabel = $thisYear ? __('Given this year') : sprintf(__('Given in %d'), $year);
?>
<?php $pageTitle = __('Statistics'); ?>

    <main class="container py-4">
        <div class="page-header">
            <h1><?= __('Statistics') ?></h1>
            <form method="GET" class="d-flex flex-wrap align-items-end gap-2" data-submit-on-change>
                <div>
                    <label class="form-label small text-muted mb-1" for="stats_year"><?= __('Year') ?></label>
                    <select name="year" id="stats_year" class="form-select form-select-sm">
                        <?php foreach (statisticsYears($year) as $y): ?>
                            <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label small text-muted mb-1" for="stats_support"><?= __('Support Type') ?></label>
                    <select name="support_id" id="stats_support" class="form-select form-select-sm">
                        <option value=""><?= __('All') ?></option>
                        <?php foreach (getSupports() as $s): ?>
                            <option value="<?= $s->getId() ?>" <?= $type && $type->getId() === $s->getId() ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Choosing a year or type shows it at once (index.js); the button is only for browsers without scripts -->
                <noscript><button type="submit" class="btn btn-primary btn-sm"><?= __('Show') ?></button></noscript>
            </form>
        </div>

        <dl class="stats mb-4">
            <div>
                <dt><i class="bi bi-calendar-event icon-tile icon-tile-orange" aria-hidden="true"></i><?= __('Given this month') ?></dt>
                <dd><?= countRecordsBetween($monthFrom, $monthTo) ?></dd>
            </div>
            <div>
                <dt><i class="bi bi-box2-heart icon-tile icon-tile-green" aria-hidden="true"></i><?= htmlspecialchars($yearLabel) ?></dt>
                <dd><?= countRecordsBetween("$year-01-01", "$year-12-31") ?></dd>
            </div>
            <div>
                <dt><i class="bi bi-people icon-tile icon-tile-violet" aria-hidden="true"></i><?= __('People helped') ?></dt>
                <dd><?= countPeopleHelped("$year-01-01", "$year-12-31") ?></dd>
            </div>
        </dl>

        <div class="card shadow-sm mb-4">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap column-gap-4 row-gap-1">
                    <?php foreach ([
                        __('Given this month') => ['date_from' => $monthFrom, 'date_to' => $monthTo],
                        $yearLabel => ['year' => $year],
                    ] as $label => $period): ?>
                        <div>
                            <span class="text-muted small me-1"><?= htmlspecialchars($label) ?>:</span>
                            <?php $totals = getSupportTotals($period); ?>
                            <?php if ($totals) { showTotals($totals); } else { echo '-'; } ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php
        $caption = $type
            ? sprintf(__('%s given each month'), $type->getName()) . ($type->getUnit() ? ' (' . $type->getUnit() . ')' : '')
            : __('Support records each month');
        ?>
        <section class="card shadow-sm mb-4">
            <h2 class="card-header h6 fw-bold mb-0"><?= htmlspecialchars($caption) ?> · <?= $year ?></h2>
            <div class="card-body">
                <?php monthChart(supportByMonth($year, $type?->getId()), $type?->getUnit(), $caption); ?>
            </div>
        </section>

        <div class="row g-4">
            <section class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <h2 class="card-header h6 fw-bold mb-0"><?= __('By reason') ?> · <?= $year ?></h2>
                    <div class="card-body">
                        <?php breakdownChart(supportBreakdown($year, 'reason'), __('No reason')); ?>
                    </div>
                </div>
            </section>
            <section class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <h2 class="card-header h6 fw-bold mb-0"><?= __('By source') ?> · <?= $year ?></h2>
                    <div class="card-body">
                        <?php breakdownChart(supportBreakdown($year, 'source'), __('No source')); ?>
                    </div>
                </div>
            </section>
        </div>
    </main>
